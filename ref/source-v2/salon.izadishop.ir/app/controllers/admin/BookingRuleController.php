<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Format;
use App\Services\AuditService;
use App\Services\LiveBoardService;
use App\Services\OperationsSchemaService;
use App\Services\SettingsService;

/**
 * موتور رزرو — /admin/booking-rules
 *
 * Every field here is consumed by App\Services\AppointmentService at booking
 * time (working window, slot step, buffer, lead time, double-booking guard,
 * auto-assign, cancellation window, no-show penalty). Nothing on this screen
 * is decorative.
 */
final class BookingRuleController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('settings.manage');
        OperationsSchemaService::ensure();

        $db       = Database::instance();
        $branchId = $request->int('branch');
        $branchId = $branchId !== null && $branchId > 0 ? $branchId : null;

        $rule = $db->selectOne(
            $branchId === null
                ? 'SELECT * FROM booking_rules WHERE branch_id IS NULL LIMIT 1'
                : 'SELECT * FROM booking_rules WHERE branch_id = :b LIMIT 1',
            $branchId === null ? [] : ['b' => $branchId]
        );
        // A branch with no row of its own inherits the global rule.
        $inherited = $branchId !== null && $rule === null;
        if ($rule === null) {
            $rule = $db->selectOne('SELECT * FROM booking_rules WHERE branch_id IS NULL LIMIT 1') ?? self::defaults();
        }

        return $this->view('admin/booking/index', [
            'title'      => 'موتور رزرو',
            'rule'       => array_merge(self::defaults(), $rule),
            'branchId'   => $branchId,
            'branches'   => $db->select(
                "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
            ),
            'inherited'  => $inherited,
            'thresholds' => LiveBoardService::thresholds(),
            'rules'      => $db->select(
                'SELECT br.*, b.name AS branch_name FROM booking_rules br
                 LEFT JOIN branches b ON b.id = br.branch_id ORDER BY br.branch_id IS NOT NULL, b.name'
            ),
        ]);
    }

    public function save(Request $request): Response
    {
        $this->authorize('settings.manage');
        OperationsSchemaService::ensure();

        $db       = Database::instance();
        $branchId = $request->int('branch_id');
        $branchId = $branchId !== null && $branchId > 0 ? $branchId : null;

        $workStart = self::time($request->str('work_start'), '09:00');
        $workEnd   = self::time($request->str('work_end'), '21:00');
        if (strtotime('2000-01-01 ' . $workEnd) <= strtotime('2000-01-01 ' . $workStart)) {
            return $this->back('error', 'ساعت پایان کار باید بعد از ساعت شروع باشد.');
        }

        $data = [
            'work_start'               => $workStart . ':00',
            'work_end'                 => $workEnd . ':00',
            'slot_step_minutes'        => self::clamp($request->int('slot_step_minutes', 15), 5, 240),
            'buffer_minutes'           => self::clamp($request->int('buffer_minutes', 0), 0, 240),
            'min_lead_minutes'         => self::clamp($request->int('min_lead_minutes', 60), 0, 10080),
            'max_advance_days'         => self::clamp($request->int('max_advance_days', 60), 1, 365),
            'max_concurrent_per_staff' => self::clamp($request->int('max_concurrent_per_staff', 1), 1, 10),
            'cancellation_hours'       => self::clamp($request->int('cancellation_hours', 6), 0, 720),
            'block_double_booking'     => $request->bool('block_double_booking') ? 1 : 0,
            'auto_assign_specialist'   => $request->bool('auto_assign_specialist') ? 1 : 0,
            'allow_online_booking'     => $request->bool('allow_online_booking') ? 1 : 0,
            'require_deposit'          => $request->bool('require_deposit') ? 1 : 0,
            'deposit_percent'          => number_format(max(0, min(100, (float)$request->float('deposit_percent', 0))), 2, '.', ''),
            'no_show_penalty_amount'   => number_format(max(0, (float)$request->float('no_show_penalty_amount', 0)), 2, '.', ''),
        ];

        $existing = $db->selectOne(
            $branchId === null
                ? 'SELECT * FROM booking_rules WHERE branch_id IS NULL LIMIT 1'
                : 'SELECT * FROM booking_rules WHERE branch_id = :b LIMIT 1',
            $branchId === null ? [] : ['b' => $branchId]
        );

        if ($existing !== null) {
            $db->update('booking_rules', $data, 'id = :id', ['id' => (int)$existing['id']]);
        } else {
            $db->insert('booking_rules', array_merge($data, ['branch_id' => $branchId]));
        }
        AuditService::log('booking_rules_saved', 'booking_rules', $existing['id'] ?? null, $existing, $data);

        return $this->redirect(
            '/admin/booking-rules' . ($branchId !== null ? '?branch=' . $branchId : ''),
            'success',
            'قواعد موتور رزرو ذخیره شد و از همین لحظه اعمال می‌شود.'
        );
    }

    /** Live-board alert thresholds live in `settings`, not in booking_rules. */
    public function saveThresholds(Request $request): Response
    {
        $this->authorize('settings.manage');
        OperationsSchemaService::ensure();

        SettingsService::set('ops_live_poll_seconds', self::clamp($request->int('poll_seconds', 15), 5, 300), 'INT', 'operations', 'فاصله بروزرسانی تخته زنده (ثانیه)');
        SettingsService::set('ops_overrun_minutes', self::clamp($request->int('overrun_minutes', 10), 1, 240), 'INT', 'operations', 'آستانه هشدار تأخیر پایان کار (دقیقه)');
        SettingsService::set('ops_idle_minutes', self::clamp($request->int('idle_minutes', 20), 1, 480), 'INT', 'operations', 'آستانه هشدار بیکاری پرسنل (دقیقه)');
        SettingsService::set('ops_waiting_minutes', self::clamp($request->int('waiting_minutes', 15), 1, 240), 'INT', 'operations', 'آستانه هشدار انتظار مشتری (دقیقه)');
        SettingsService::set('ops_no_checkin_minutes', self::clamp($request->int('no_checkin_minutes', 15), 1, 480), 'INT', 'operations', 'آستانه هشدار عدم ثبت ورود پرسنل (دقیقه)');
        SettingsService::set('ops_notify_chair_free', $request->bool('notify_chair_free') ? '1' : '0', 'BOOL', 'operations', 'ارسال اعلان هنگام آزاد شدن صندلی');

        AuditService::log('live_board_thresholds_saved', 'settings', null, null, LiveBoardService::thresholds());

        return $this->back('success', 'آستانه‌های هشدار تخته زنده ذخیره شد.');
    }

    /* ------------------------------------------------------------------ */

    public static function defaults(): array
    {
        return [
            'id'                       => null,
            'branch_id'                => null,
            'work_start'               => '09:00:00',
            'work_end'                 => '21:00:00',
            'slot_step_minutes'        => 15,
            'buffer_minutes'           => 0,
            'min_lead_minutes'         => 60,
            'max_advance_days'         => 60,
            'max_concurrent_per_staff' => 1,
            'cancellation_hours'       => 6,
            'block_double_booking'     => 1,
            'auto_assign_specialist'   => 0,
            'allow_online_booking'     => 1,
            'require_deposit'          => 0,
            'deposit_percent'          => '0.00',
            'no_show_penalty_amount'   => '0.00',
        ];
    }

    private static function clamp(?int $value, int $min, int $max): int
    {
        return max($min, min($max, (int)$value));
    }

    private static function time(string $value, string $fallback): string
    {
        $value = Format::toEnglishDigits(trim($value));
        return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : $fallback;
    }
}
