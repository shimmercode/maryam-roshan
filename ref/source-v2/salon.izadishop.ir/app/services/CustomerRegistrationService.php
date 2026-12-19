<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Repositories\CustomerRepository;

/**
 * ثبت‌نام مشتری از وب‌سایت.
 *
 * یک مشتری ممکن است از قبل در سیستم پرونده داشته باشد (مثلاً پذیرش او را
 * هنگام نوبت‌گیری تلفنی ثبت کرده). در آن حالت نباید پرونده تکراری ساخته
 * شود؛ باید همان پرونده به حساب کاربری تازه وصل شود تا سابقه، امتیاز
 * وفاداری و کیف پولش حفظ بماند.
 *
 * سه حالت ممکن:
 *   ۱. شماره ناشناس            → کاربر + پرونده مشتری، هر دو ساخته می‌شوند
 *   ۲. پرونده هست، حساب ندارد  → فقط کاربر ساخته و به پرونده وصل می‌شود
 *   ۳. پرونده هست و حساب دارد  → خطا؛ کاربر باید وارد شود، نه ثبت‌نام کند
 */
final class CustomerRegistrationService
{
    /** آیا ثبت‌نام خودکار از وب‌سایت باز است؟ */
    public static function enabled(): bool
    {
        try {
            return (bool)SettingsService::get('customer_registration_enabled', true);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array{first_name:string,last_name:string,mobile:string,email?:string,password:string,gender?:string} $input
     * @return int شناسه کاربر تازه
     */
    public static function register(array $input): int
    {
        if (!self::enabled()) {
            throw new ValidationException(['mobile' => ['ثبت‌نام از وب‌سایت در حال حاضر غیرفعال است.']]);
        }

        $db     = Database::instance();
        $mobile = self::normalizeMobile((string)($input['mobile'] ?? ''));
        $email  = trim((string)($input['email'] ?? '')) ?: null;

        if ($db->scalar('SELECT id FROM users WHERE mobile = :m AND deleted_at IS NULL LIMIT 1', ['m' => $mobile])) {
            throw new ValidationException([
                'mobile' => ['با این شماره قبلاً حساب ساخته شده است. لطفاً وارد شوید یا رمز عبور را بازیابی کنید.'],
            ]);
        }
        if ($email !== null
            && $db->scalar('SELECT id FROM users WHERE email = :e AND deleted_at IS NULL LIMIT 1', ['e' => $email])) {
            throw new ValidationException(['email' => ['این ایمیل قبلاً ثبت شده است.']]);
        }

        $roleId = (int)$db->scalar("SELECT id FROM roles WHERE slug = 'CUSTOMER' LIMIT 1");
        if ($roleId === 0) {
            throw new ValidationException(['mobile' => ['نقش مشتری در سیستم تعریف نشده است. با پشتیبانی تماس بگیرید.']]);
        }

        $first = trim((string)$input['first_name']);
        $last  = trim((string)$input['last_name']);

        return $db->transaction(static function () use ($db, $input, $mobile, $email, $roleId, $first, $last): int {
            $userId = $db->insert('users', [
                'first_name'    => $first,
                'last_name'     => $last,
                'mobile'        => $mobile,
                'email'         => $email,
                'password_hash' => password_hash((string)$input['password'], PASSWORD_DEFAULT),
                'status'        => 'ACTIVE',
            ]);

            $db->execute(
                'INSERT INTO user_roles (user_id, role_id) VALUES (:u, :r)',
                ['u' => $userId, 'r' => $roleId]
            );

            // پرونده موجود را ترجیح بده تا سابقه مشتری از بین نرود
            $existing = $db->selectOne(
                'SELECT id, user_id FROM customers WHERE mobile = :m AND deleted_at IS NULL LIMIT 1',
                ['m' => $mobile]
            );

            if ($existing !== null && (int)($existing['user_id'] ?? 0) === 0) {
                $db->execute(
                    'UPDATE customers SET user_id = :u, updated_at = NOW() WHERE id = :id',
                    ['u' => $userId, 'id' => (int)$existing['id']]
                );
            } elseif ($existing === null) {
                $gender = in_array($input['gender'] ?? '', ['FEMALE', 'MALE', 'OTHER'], true)
                    ? (string)$input['gender']
                    : 'FEMALE';

                $db->insert('customers', [
                    'user_id'          => $userId,
                    'code'             => (new CustomerRepository())->nextCode(),
                    'first_name'       => $first,
                    'last_name'        => $last,
                    'mobile'           => $mobile,
                    'email'            => $email,
                    'gender'           => $gender,
                    'source'           => 'WEBSITE',
                    'status'           => 'ACTIVE',
                    'marketing_opt_in' => 1,
                ]);
            }

            return $userId;
        });
    }

    /**
     * یکدست‌سازی شماره موبایل ایرانی.
     *
     * کاربر ممکن است ۰۹۱۲…، +۹۸۹۱۲…، ۹۸۹۱۲… یا با ارقام فارسی بنویسد؛
     * همه باید به یک شکل ذخیره شوند وگرنه «شماره تکراری» تشخیص داده نمی‌شود.
     */
    public static function normalizeMobile(string $raw): string
    {
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $s = str_replace($fa, $en, $raw);
        $s = str_replace($ar, $en, $s);
        $s = preg_replace('/\D+/', '', $s) ?? '';

        if (str_starts_with($s, '0098')) {
            $s = '0' . substr($s, 4);
        } elseif (str_starts_with($s, '98') && strlen($s) === 12) {
            $s = '0' . substr($s, 2);
        } elseif (strlen($s) === 10 && str_starts_with($s, '9')) {
            $s = '0' . $s;
        }

        return $s;
    }
}
