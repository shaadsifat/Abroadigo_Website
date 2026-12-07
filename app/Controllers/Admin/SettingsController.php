<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\ErrorPages;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;
use App\Core\DB;
use App\Services\ImageService;

final class SettingsController extends Controller
{
    private function groups(): array
    {
        return require base_path('app/config/settings_fields.php');
    }

    public function index(Request $request): Response
    {
        return Response::redirect(admin_url('settings/general'));
    }

    public function edit(Request $request, string $group): Response
    {
        $groups = $this->groups();
        if (!isset($groups[$group])) {
            return ErrorPages::notFound($request);
        }
        $errors = Session::get('_errors', []);
        Session::forget('_errors');
        return $this->admin('settings', [
            'groups' => $groups,
            'active' => $group,
            'values' => Settings::group($group),
            'rules'  => require base_path('app/config/field_rules.php'),
            'errors' => $errors,
        ]);
    }

    public function update(Request $request, string $group): Response
    {
        $groups = $this->groups();
        if (!isset($groups[$group])) {
            return ErrorPages::notFound($request);
        }
        $rules = require base_path('app/config/field_rules.php');
        $values = [];
        $errors = [];
        $images = [];

        foreach ($groups[$group]['fields'] as $field) {
            $key = $field['key'];
            $raw = $request->post[$key] ?? null;

            if ($field['type'] === 'bool') {
                $values["$group.$key"] = !empty($raw);
                continue;
            }
            if ($field['type'] === 'links') {
                $list = [];
                foreach (is_array($raw) ? $raw : [] as $i => $r) {
                    if ($i === '__present' || !is_array($r)) {
                        continue;
                    }
                    $url = trim((string) ($r['url'] ?? ''));
                    $k = trim((string) ($r['key'] ?? ''));
                    $label = mb_substr(trim((string) ($r['label'] ?? '')), 0, 40);
                    if ($url === '' && $label === '') {
                        continue;
                    }
                    if ($url === '' || !preg_match('#^(https?://|/|\#|mailto:)#i', $url)) {
                        $errors[$key] = 'Each link must start with https://, a / for a page on this site, or # as a placeholder.';
                        break;
                    }
                    if (!empty($field['choices']) && !array_key_exists($k, $field['choices'])) {
                        $errors[$key] = 'Choose a platform for every row.';
                        break;
                    }
                    if (empty($field['choices']) && $label === '') {
                        $errors[$key] = 'Give every link a text.';
                        break;
                    }
                    $list[] = !empty($field['choices']) ? ['key' => $k, 'url' => mb_substr($url, 0, 300)] : ['label' => $label, 'url' => mb_substr($url, 0, 300)];
                }
                $values["$group.$key"] = json_encode(array_slice($list, 0, (int) ($field['max'] ?? 10)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                continue;
            }
            if ($field['type'] === 'image') {
                $id = (int) $raw;
                if ($id && !DB::value('SELECT id FROM media WHERE id = ?', [$id])) {
                    $errors[$key] = 'This image no longer exists. Please choose another.';
                    continue;
                }
                $values["$group.$key"] = $id ?: '';
                $images[$key] = $id ?: null;
                continue;
            }
            $value = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';

            if ($field['type'] === 'password' && $value === '') {
                continue; // keep existing secret
            }

            $max = $rules[$field['rule'] ?? '']['max'] ?? 1000;
            $error = match (true) {
                mb_strlen($value) > $max => "Keep this under $max characters.",
                $value !== '' && $field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL) => 'Enter a valid email address.',
                $value !== '' && $field['type'] === 'url' && !preg_match('#^https?://#i', $value) => 'Links must start with https:// (or http://).',
                $value !== '' && $field['type'] === 'number' && !is_numeric($value) => 'Enter a number.',
                $value !== '' && isset($field['pattern']) && !preg_match('/' . $field['pattern'] . '/', $value) => 'This format is not valid — see the hint below the field.',
                $field['type'] === 'select' && !array_key_exists($value, $field['options'] ?? []) => 'Choose one of the options.',
                default => null,
            };
            if ($error !== null) {
                $errors[$key] = $error;
            }
            $values["$group.$key"] = $value;
        }

        if ($errors) {
            Session::keepInput($request->post);
            Session::set('_errors', $errors);
            Session::set('_old_keep', true);
            return $this->back(admin_url("settings/$group"), 'error', 'Please fix the highlighted fields.');
        }

        Session::forget('_errors');
        Settings::save($values);
        foreach ($images as $key => $mediaId) {
            ImageService::track('settings', 0, "$group.$key", $mediaId); // "Used on" + delete protection
        }
        ActivityLog::log('update', 'settings', null, 'Updated settings: ' . $groups[$group]['label']);
        return $this->back(admin_url("settings/$group"), 'success', $groups[$group]['label'] . ' settings saved.');
    }
}
