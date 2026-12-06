<?php

declare(strict_types=1);

/**
 * Bootstrap: environment, autoloader, error handling, timezone.
 * Included by public/index.php and every CLI script.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_START', microtime(true));

// PSR-4 autoloader for the App\ namespace (no Composer needed for our own code).
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

// Composer packages (PHPMailer, HTMLPurifier) when present.
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

require BASE_PATH . '/app/helpers.php';

App\Core\Env::load(BASE_PATH . '/.env');

date_default_timezone_set((string) config('app.timezone', 'Asia/Dhaka'));
mb_internal_encoding('UTF-8');

App\Core\ErrorHandler::register((bool) config('app.debug', false));
