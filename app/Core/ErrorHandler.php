<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/** Converts PHP errors to exceptions, logs them, shows a friendly 500 page. */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;
        error_reporting(E_ALL);
        ini_set('display_errors', $debug && is_cli() ? '1' : '0');

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handle']);
    }

    public static function handle(Throwable $e): void
    {
        Logger::error($e->getMessage(), [
            'type' => $e::class,
            'file' => $e->getFile() . ':' . $e->getLine(),
            'url'  => $_SERVER['REQUEST_URI'] ?? 'cli',
        ]);

        if (is_cli()) {
            fwrite(STDERR, $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL);
            exit(1);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store, private');
        }

        if (self::$debug) {
            echo '<pre style="font:14px/1.5 monospace;padding:24px;white-space:pre-wrap">'
                . e($e::class . ': ' . $e->getMessage()) . "\n\n" . e($e->getFile() . ':' . $e->getLine())
                . "\n\n" . e($e->getTraceAsString()) . '</pre>';
            return;
        }

        $view = base_path('app/Views/site/errors/500.php');
        if (is_file($view)) {
            try {
                echo View::render('site/errors/500', ['code' => 500], null);
                return;
            } catch (Throwable) {
                // fall through to plain text
            }
        }
        echo 'Something went wrong. Please try again later.';
    }
}
