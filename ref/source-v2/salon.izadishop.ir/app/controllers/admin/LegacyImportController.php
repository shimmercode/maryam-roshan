<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Services\Import\LegacyImportService;
use RuntimeException;

/**
 * جادوگر ورود اطلاعات قدیمی — /admin/import/legacy
 *
 * گام‌ها: بارگذاری → پیش‌نمایش/نقشه‌برداری → تأیید صریح → اجرای گروهی
 * (chunk با چک‌پوینت، قابل ازسرگیری پس از رفرش) → تاریخچه دسته‌ها.
 */
final class LegacyImportController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('settings.manage');
        $db = \App\Core\Database::instance();
        $batches = $db->select(
            'SELECT id, batch_key, input_type, original_filename, file_size, file_sha256,
                    status, rows_read, rows_imported, rows_duplicate, rows_invalid,
                    rows_quarantined, rows_error, created_at, finished_at
             FROM legacy_import_batches ORDER BY id DESC LIMIT 30'
        );
        foreach ($batches as &$b) {
            $b['sha_short'] = substr((string)$b['file_sha256'], 0, 12);
            unset($b['file_sha256']);
        }
        unset($b);

        return $this->view('admin/legacy_import/index', [
            'title'      => 'ورود اطلاعات اکسل',
            'inputs'     => array_map(
                static fn ($k, $v) => ['key' => $k, 'label' => $v['label'], 'description' => $v['description'], 'order' => $v['order']],
                array_keys(LegacyImportService::INPUTS),
                LegacyImportService::INPUTS
            ),
            'maxMb'      => (int)round(LegacyImportService::maxBytes() / 1048576),
            'batches'    => $batches,
            'exts'       => LegacyImportService::ALLOWED_EXT,
        ]);
    }

    /** بارگذاری فایل + ساخت/اتصال دسته */
    public function upload(Request $request): Response
    {
        $this->authorize('settings.manage');
        $inputType = (string)$request->input('input_type', '');
        $file = $request->file('file');
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $code = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            return Response::error('UPLOAD_FAILED', 'بارگذاری ناموفق بود (کد ' . $code . ').', 422);
        }
        $errors = LegacyImportService::preflight($file, $inputType);
        if ($errors !== []) {
            return Response::error('PREFLIGHT_FAILED', implode(' | ', $errors), 422, ['errors' => $errors]);
        }
        $user = $this->user();
        $res = LegacyImportService::store($file, $inputType, (int)$user['id']);
        if (!$res['ok']) {
            return Response::error('DUPLICATE_FILE', (string)$res['message'], 409);
        }
        $preview = LegacyImportService::preview((int)$res['batch']['id']);
        return Response::success([
            'batch'   => $preview['batch'],
            'preview' => $preview,
            'message' => $res['message'] ?? null,
        ]);
    }

    /** پیش‌نمایش تازه (مثلاً پس از رفرش) */
    public function preview(Request $request): Response
    {
        $this->authorize('settings.manage');
        $id = (int)$request->input('batch_id', 0);
        try {
            return Response::success(['preview' => LegacyImportService::preview($id)]);
        } catch (RuntimeException $e) {
            return Response::error('BATCH_NOT_FOUND', $e->getMessage(), 404);
        }
    }

    /** تأیید صریح مدیر + ثبت نقشه */
    public function confirm(Request $request): Response
    {
        $this->authorize('settings.manage');
        $id = (int)$request->input('batch_id', 0);
        $mapping = $request->input('mapping', []);
        if (!is_array($mapping)) {
            $mapping = json_decode((string)$mapping, true) ?: [];
        }
        // تبدیل نام ستون → شاخص عددی اگر رشته بود
        $clean = [];
        foreach ($mapping as $k => $v) {
            if (is_numeric($v)) {
                $clean[(string)$k] = (int)$v;
            } elseif (is_string($v) && $v !== '') {
                $clean[(string)$k] = $v;
            }
        }
        $user = $this->user();
        try {
            $res = LegacyImportService::confirm($id, $clean, (int)$user['id']);
        } catch (RuntimeException $e) {
            return Response::error('BATCH_NOT_FOUND', $e->getMessage(), 404);
        }
        if (!$res['ok']) {
            return Response::error('CONFIRM_REJECTED', (string)$res['message'], 422);
        }
        return Response::success(['batch' => LegacyImportService::status($id)['batch']]);
    }

    /** یک چانک اجرا — کلاینت تا اتمام تکرار می‌کند */
    public function run(Request $request): Response
    {
        $this->authorize('settings.manage');
        $id = (int)$request->input('batch_id', 0);
        try {
            $res = LegacyImportService::runChunk($id);
        } catch (RuntimeException $e) {
            return Response::error('BATCH_NOT_FOUND', $e->getMessage(), 404);
        }
        if (!$res['ok']) {
            return Response::error('NOT_RUNNING', (string)($res['message'] ?? 'اجرا ممکن نیست'), 409);
        }
        return Response::success($res);
    }

    public function status(Request $request): Response
    {
        $this->authorize('settings.manage');
        $id = (int)$request->input('batch_id', 0);
        try {
            return Response::success(LegacyImportService::status($id));
        } catch (RuntimeException $e) {
            return Response::error('BATCH_NOT_FOUND', $e->getMessage(), 404);
        }
    }

    public function cancel(Request $request): Response
    {
        $this->authorize('settings.manage');
        $id = (int)$request->input('batch_id', 0);
        try {
            $res = LegacyImportService::cancel($id);
        } catch (RuntimeException $e) {
            return Response::error('BATCH_NOT_FOUND', $e->getMessage(), 404);
        }
        if (!$res['ok']) {
            return Response::error('CANCEL_REJECTED', (string)$res['message'], 409);
        }
        return Response::success(['ok' => true]);
    }

    /** دانلود فایل قرنطینه (فایل خصوصی، فقط با perm) */
    public function quarantine(Request $request): Response
    {
        $this->authorize('settings.manage');
        $id = (int)$request->input('batch_id', 0);
        $db = \App\Core\Database::instance();
        $batch = $db->selectOne('SELECT batch_key, quarantine_path FROM legacy_import_batches WHERE id = :i', ['i' => $id]);
        if ($batch === null || empty($batch['quarantine_path']) || !is_file((string)$batch['quarantine_path'])) {
            return Response::error('NO_QUARANTINE', 'فایل قرنطینه‌ای برای این دسته وجود ندارد.', 404);
        }
        $content = (string)file_get_contents((string)$batch['quarantine_path']);
        return Response::download($content, 'quarantine-' . $batch['batch_key'] . '.jsonl', 'application/x-ndjson');
    }
}
