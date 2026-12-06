<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Services\SystemHealth;

final class SystemController extends Controller
{
    public function health(Request $request): Response
    {
        return $this->admin('system', ['checks' => SystemHealth::checks()]);
    }

    public function clearCache(Request $request): Response
    {
        $n = 0;
        foreach (glob(storage_path('cache/pages/*')) ?: [] as $file) {
            @unlink($file) && $n++;
        }
        Settings::clear();
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        ActivityLog::log('cache_clear', 'system', null, "Cleared page cache ($n files) and settings cache");
        return $this->back(admin_url('system'), 'success', 'Cache cleared. Visitors will see the latest content.');
    }
}
