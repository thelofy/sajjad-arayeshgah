<?php
// Local development only: creates (or resets) a QA admin used for browser testing.
// Usage: php tools/make-qa-admin.php <password>
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_HOST'] = 'localhost';
require __DIR__ . '/../site/app/bootstrap.php';
$pass = $argv[1] ?? '';
if (strlen($pass) < 10) { fwrite(STDERR, "password too short\n"); exit(1); }
$mobile = '09129999999';
$u = DB::one('SELECT id FROM users WHERE mobile=?', [$mobile]);
$data = ['name' => 'QA تست', 'role' => 'admin', 'status' => 'active', 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'updated_at' => now()];
if ($u) DB::update('users', $data, 'id=?', [$u['id']]);
else DB::insert('users', $data + ['mobile' => $mobile, 'referral_code' => Auth::newReferralCode(), 'created_at' => now()]);
echo "ok\n";
