<?php
/**
 * Set (or reset) an admin's password from the command line. Local / server use only.
 *   php scripts/set_admin_password.php you@example.com "new password"
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\DB;

[$email, $password] = [trim((string) ($argv[1] ?? '')), (string) ($argv[2] ?? '')];
if ($email === '' || $password === '') {
    fwrite(STDERR, "Usage: php scripts/set_admin_password.php EMAIL PASSWORD\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "The password must be at least 10 characters.\n");
    exit(1);
}
$admin = DB::one('SELECT id FROM admins WHERE email = ?', [$email]);
if (!$admin) {
    $list = implode(', ', array_column(DB::all('SELECT email FROM admins ORDER BY id'), 'email'));
    fwrite(STDERR, "No admin with that email. Admins: $list\n");
    exit(1);
}
$hash = Auth::hashPassword($password);
DB::update('admins', ['password_hash' => $hash, 'is_active' => 1], 'id = ?', [(int) $admin['id']]);
// Same change for the live site: paste this file into phpMyAdmin (SQL tab) on the live database.
$dir = storage_path('deploy');
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
file_put_contents($dir . '/fix-admin-login.sql', "-- Paste into phpMyAdmin (SQL tab) on the LIVE database: sets the same password there and clears lockouts.
"
    . 'UPDATE admins SET password_hash = ' . DB::pdo()->quote($hash) . ', is_active = 1 WHERE email = ' . DB::pdo()->quote($email) . ";
"
    . "DELETE FROM login_attempts;
DELETE FROM rate_limits;
");
echo "Live site: paste storage/deploy/fix-admin-login.sql into phpMyAdmin (SQL tab) on the live database.
";
DB::query("DELETE FROM rate_limits WHERE k LIKE 'login:%'");
echo "Password updated for $email. Sign in at " . rtrim((string) config('app.url'), '/') . '/' . config('app.admin_path', 'admin') . "\n";
