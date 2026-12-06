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
DB::update('admins', ['password_hash' => Auth::hashPassword($password), 'is_active' => 1], 'id = ?', [(int) $admin['id']]);
DB::query("DELETE FROM rate_limits WHERE k LIKE 'login:%'");
echo "Password updated for $email. Sign in at " . rtrim((string) config('app.url'), '/') . '/' . config('app.admin_path', 'admin') . "\n";
