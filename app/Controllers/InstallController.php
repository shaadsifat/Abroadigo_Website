<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Installer;

/** Browser installer at /install — available only until storage/installed.lock exists. */
final class InstallController extends Controller
{
    public function show(Request $request): Response
    {
        $dbError = null;
        try {
            Installer::prepareEnv();
            Installer::database();
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }
        return Response::html(View::render('admin/auth/install', [
            'requirements' => Installer::requirements(),
            'canInstall'   => Installer::requirementsMet() && $dbError === null,
            'dbError'      => $dbError,
            'hasAdmin'     => $dbError === null && Installer::hasAdmin(),
            'error'        => Session::get('_install_error'),
        ]), 200, Response::CACHE_PRIVATE);
    }

    public function store(Request $request): Response
    {
        Session::forget('_install_error');
        if (!Csrf::verify($request)) {
            Session::set('_install_error', 'Your session expired. Please try again.');
            return Response::redirect('/install', 303);
        }
        if (!Installer::requirementsMet()) {
            return Response::redirect('/install', 303);
        }
        Installer::prepareEnv();
        Installer::database();

        if (!Installer::hasAdmin()) {
            $error = Installer::createAdmin($request->str('name'), $request->str('email'), (string) ($request->post['password'] ?? ''));
            if ($error !== null) {
                Session::keepInput($request->post);
                Session::set('_install_error', $error);
                return Response::redirect('/install', 303);
            }
        }
        Installer::lock();
        Session::flash('success', 'Abroadigo is installed. Sign in with the account you just created.');
        return Response::redirect(admin_url('login'), 303);
    }
}
