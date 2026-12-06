<?php

declare(strict_types=1);

/**
 * CLI installer.
 *   php scripts/install.php                      (asks for the admin details)
 *   php scripts/install.php --name="Admin" --email=you@example.com --password=...
 *   php scripts/install.php --migrate            (only run new migrations)
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Installer;

if (!is_cli()) {
    exit('Run from the command line.');
}

$opts = getopt('', ['name:', 'email:', 'password:', 'migrate']);
$out = static fn (string $s) => fwrite(STDOUT, $s . PHP_EOL);

$out('');
$out('Abroadigo Education — installer');
$out('================================');

$out('Checking requirements…');
foreach (Installer::requirements() as $r) {
    $out(sprintf('  %s %s%s', $r['ok'] ? '✓' : (!empty($r['optional']) ? '!' : '✗'), $r['label'], isset($r['value']) ? " ({$r['value']})" : ''));
}
if (!Installer::requirementsMet()) {
    $out('Fix the items marked ✗ and run again.');
    exit(1);
}

Installer::prepareEnv();
$out('Database "' . config('db.name') . '" — running migrations…');
$ran = Installer::database($out);
$out($ran ? '  ' . count($ran) . ' migration(s) applied.' : '  Already up to date.');

if (isset($opts['migrate'])) {
    exit(0);
}

if (!Installer::hasAdmin()) {
    $ask = static function (string $q, bool $hidden = false): string {
        fwrite(STDOUT, $q);
        return trim((string) fgets(STDIN));
    };
    $name = $opts['name'] ?? $ask('Admin name: ');
    $email = $opts['email'] ?? $ask('Admin email: ');
    $password = $opts['password'] ?? $ask('Admin password (min 10 chars): ');
    if ($error = Installer::createAdmin($name, $email, $password)) {
        $out('✗ ' . $error);
        exit(1);
    }
    $out("Super admin created: $email");
} else {
    $out('An admin account already exists — skipped.');
}

Installer::lock();
$out('Installed. Sign in at ' . config('app.url') . admin_url('login'));
