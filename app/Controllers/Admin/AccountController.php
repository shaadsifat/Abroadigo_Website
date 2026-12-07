<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/** My account: change your own name, email and password (current password required). */
final class AccountController extends Controller
{
    public function edit(Request $request): Response
    {
        $errors = Session::get('_errors', []);
        Session::forget('_errors');
        return $this->admin('account', ['me' => DB::one('SELECT id, name, email FROM admins WHERE id = ?', [Auth::id()]), 'errors' => $errors]);
    }

    public function update(Request $request): Response
    {
        $me = DB::one('SELECT * FROM admins WHERE id = ?', [Auth::id()]);
        $back = admin_url('account');
        $name = trim((string) ($request->post['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($request->post['email'] ?? '')));
        $current = (string) ($request->post['current_password'] ?? '');
        $new = (string) ($request->post['new_password'] ?? '');
        $confirm = (string) ($request->post['confirm_password'] ?? '');
        $errors = [];
        if (!$me || !password_verify($current, (string) $me['password_hash'])) {
            $errors['current_password'] = 'Your current password is not correct.';
        }
        if ($name === '' || mb_strlen($name) > 80) {
            $errors['name'] = 'Enter your name (up to 80 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (DB::value('SELECT id FROM admins WHERE email = ? AND id <> ?', [$email, Auth::id()])) {
            $errors['email'] = 'Another admin already uses this email.';
        }
        if ($new !== '' || $confirm !== '') {
            if (strlen($new) < 10) {
                $errors['new_password'] = 'Use at least 10 characters.';
            } elseif ($new !== $confirm) {
                $errors['confirm_password'] = 'The two new passwords do not match.';
            }
        }
        if ($errors) {
            Session::set('_errors', $errors);
            return $this->back($back, 'error', 'Please fix the highlighted fields.');
        }
        $row = ['name' => $name, 'email' => $email];
        if ($new !== '') {
            $row['password_hash'] = Auth::hashPassword($new);
        }
        DB::update('admins', $row, 'id = ?', [Auth::id()]);
        ActivityLog::log('update', 'admin', Auth::id(), $new !== '' ? 'Changed own account details and password' : 'Changed own account details');
        return $this->back($back, 'success', $new !== '' ? 'Saved. Use your new password next time you sign in.' : 'Account details saved.');
    }
}
