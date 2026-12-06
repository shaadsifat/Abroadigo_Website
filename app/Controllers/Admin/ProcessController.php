<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\EntityService;
use App\Services\ProcessService;
use App\Services\Sections;

/** Process Steps (PLAN 10.6): all steps in one editor with a live mini preview of the timeline. */
final class ProcessController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->admin('process', [
            'state' => ProcessService::state(), 'lastEdit' => ProcessService::lastEdit(),
            'revisionCount' => EntityService::revisionCount('process', 0), 'links' => Sections::linkTargets(),
        ]);
    }

    public function save(Request $request): Response
    {
        $in = json_decode($request->str('state'), true);
        if (!is_array($in)) {
            return Response::json(['error' => 'The editor sent an unreadable request. Reload the page and try again.'], 400);
        }
        [$state, $errors, $warnings] = ProcessService::validate($in);
        if ($errors) {
            return Response::json(['error' => 'Please fix the highlighted fields.', 'errors' => $errors, 'warnings' => $warnings], 422);
        }
        ProcessService::save($state);
        return Response::json([
            'ok' => true, 'warnings' => $warnings, 'updated_at' => date('Y-m-d H:i:s'), 'url' => '/process',
            'revisions' => EntityService::revisionCount('process', 0),
        ]);
    }

    /** Re-render the steps from a posted state (restoring an autosaved draft). */
    public function panels(Request $request): Response
    {
        $in = json_decode($request->str('state'), true);
        if (!is_array($in)) {
            return Response::json(['error' => 'Bad request.'], 400);
        }
        [$state] = ProcessService::validate($in);
        return Response::json(['html' => View::render('admin/partials/process-panel', ['p' => $state['page']])]);
    }

    public function revisions(Request $request): Response
    {
        return Response::json(['items' => EntityService::revisions('process', 0)]);
    }

    public function restore(Request $request, string $rev): Response
    {
        $state = EntityService::revisionState('process', 0, (int) $rev);
        if (!$state) {
            return Response::json(['error' => 'That version no longer exists.'], 404);
        }
        [$clean] = ProcessService::validate($state);
        ProcessService::save($clean, 'Before restoring an older version');
        ActivityLog::log('restore', 'process', null, 'Restored process steps from revision #' . (int) $rev);
        return Response::json(['ok' => true]);
    }
}
