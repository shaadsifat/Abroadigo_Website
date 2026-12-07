<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Logger;

/** Consultation + quick inquiry leads (PLAN 8.1–8.3): validation mirrors forms.js, server is authoritative. */
final class LeadService
{
    /** Country prefixes offered in the WhatsApp field. Bangladesh first (default). */
    public const COUNTRIES = [
        '880' => ['BD', 'Bangladesh'], '60' => ['MY', 'Malaysia'], '91' => ['IN', 'India'], '977' => ['NP', 'Nepal'],
        '92' => ['PK', 'Pakistan'], '94' => ['LK', 'Sri Lanka'], '971' => ['AE', 'UAE'], '966' => ['SA', 'Saudi Arabia'],
        '974' => ['QA', 'Qatar'], '44' => ['GB', 'United Kingdom'], '1' => ['US', 'USA / Canada'],
    ];

    /** Normalise to E.164 (digits only, with +). Returns null when invalid. */
    public static function phone(string $cc, string $raw): ?string
    {
        $cc = preg_replace('/\D/', '', $cc) ?: '880';
        $raw = trim($raw);
        $digits = preg_replace('/\D/', '', $raw);
        if ($digits === '') {
            return null;
        }
        // A full international number typed into the box wins over the prefix select.
        if (str_starts_with($raw, '+') || str_starts_with($raw, '00')) {
            $digits = ltrim(str_starts_with($raw, '00') ? substr($digits, 2) : $digits, '0');
            if (str_starts_with($digits, '880')) {
                $cc = '880';
                $digits = substr($digits, 3);
            } else {
                return preg_match('/^\d{7,15}$/', $digits) ? '+' . $digits : null;
            }
        }
        if ($cc === '880') {
            if (str_starts_with($digits, '880')) {
                $digits = substr($digits, 3);
            }
            $digits = ltrim($digits, '0');
            return preg_match('/^1[3-9]\d{8}$/', $digits) ? '+880' . $digits : null;
        }
        $digits = ltrim($digits, '0');
        $full = $cc . $digits;
        return preg_match('/^\d{7,15}$/', $full) && strlen($digits) >= 6 ? '+' . $full : null;
    }

    /** Validate posted fields. Returns [clean data, errors keyed by field]. */
    public static function validate(array $in, string $type): array
    {
        $err = [];
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['full_name'] ?? '')));
        if ($name === '') {
            $err['full_name'] = 'Please enter your full name.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 80 || !preg_match("/^[\\p{L}\\p{M} .\\-']+$/u", $name)) {
            $err['full_name'] = 'Use 2 to 80 letters (spaces, dots, hyphens and apostrophes are fine).';
        }
        $wa = self::phone((string) ($in['wa_cc'] ?? '880'), (string) ($in['whatsapp'] ?? ''));
        if (trim((string) ($in['whatsapp'] ?? '')) === '') {
            $err['whatsapp'] = 'Please enter your WhatsApp number.';
        } elseif ($wa === null) {
            $err['whatsapp'] = ($in['wa_cc'] ?? '880') === '880'
                ? 'Enter a Bangladeshi mobile number, e.g. 01712-345678.'
                : 'Enter a valid WhatsApp number (7 to 15 digits).';
        }
        $level = (string) ($in['level_id'] ?? '');
        $levelId = null;
        if ($level === '') {
            $err['level_id'] = 'Please choose a study level.';
        } elseif ($level !== 'unsure') {
            $levelId = (int) DB::value('SELECT id FROM programme_levels WHERE id = ? AND is_visible = 1', [(int) $level]) ?: null;
            if (!$levelId) {
                $err['level_id'] = 'Please choose a study level.';
            }
        }
        $data = ['form_type' => $type, 'full_name' => $name, 'whatsapp_e164' => $wa, 'level_id' => $levelId];

        if ($type === 'full') {
            $email = trim((string) ($in['email'] ?? ''));
            if ($email === '') {
                $err['email'] = 'Please enter your email.';
            } elseif (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $err['email'] = 'Please enter a valid email address.';
            }
            $msg = trim((string) ($in['message'] ?? ''));
            if (mb_strlen($msg) > 1000) {
                $err['message'] = 'Please keep your message under 1000 characters.';
            }
            if (empty($in['consent'])) {
                $err['consent'] = 'Please agree to be contacted on WhatsApp.';
            }
            $data += [
                'email' => $email,
                'field_id' => (int) DB::value('SELECT id FROM study_fields WHERE id = ?', [(int) ($in['field_id'] ?? 0)]) ?: null,
                'course_text' => mb_substr(trim((string) ($in['course_text'] ?? '')), 0, 120) ?: null,
                'university_id' => (int) DB::value("SELECT id FROM universities WHERE id = ? AND status = 'published'", [(int) ($in['university_id'] ?? 0)]) ?: null,
                'intake' => mb_substr(trim((string) ($in['intake'] ?? '')), 0, 30) ?: null,
                'message' => $msg !== '' ? $msg : null,
            ];
        }
        return [$data, $err];
    }

    public static function save(array $data, array $meta): int
    {
        $utm = array_filter(array_intersect_key((array) ($meta['utm'] ?? []), array_flip(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'])),
            static fn ($v) => is_string($v) && $v !== '');
        $id = DB::insert('leads', $data + [
            'source_url' => mb_substr((string) ($meta['source'] ?? ''), 0, 255) ?: null,
            'utm' => $utm ? json_encode(array_map(static fn ($v) => mb_substr($v, 0, 100), $utm)) : null,
            'ip' => @inet_pton((string) ($meta['ip'] ?? '')) ?: null,
            'user_agent' => mb_substr((string) ($meta['ua'] ?? ''), 0, 255) ?: null,
            'consent_at' => date('Y-m-d H:i:s'),
        ]);
        self::notify($id, $data);
        return $id;
    }

    /** "Continue on WhatsApp" pre-filled text for the thank-you page (PLAN 8.1). */
    public static function waText(array $data): string
    {
        $level = $data['level_id'] ? (string) DB::value('SELECT name FROM programme_levels WHERE id = ?', [$data['level_id']]) : 'Not sure yet';
        $field = !empty($data['field_id']) ? ' - ' . DB::value('SELECT name FROM study_fields WHERE id = ?', [$data['field_id']]) : '';
        $uni = !empty($data['university_id']) ? ', ' . DB::value('SELECT name FROM universities WHERE id = ?', [$data['university_id']]) : '';
        return "Hi Abroadigo, I'm {$data['full_name']}. I just submitted the form on your website. I'm interested in {$level}{$field}{$uni}. My WhatsApp: {$data['whatsapp_e164']}.";
    }

    private static function notify(int $id, array $data): void
    {
        $to = array_filter(array_map('trim', explode(',', (string) setting('email.lead_recipients', ''))));
        if (!$to) {
            return;
        }
        $rows = '';
        foreach (['Name' => $data['full_name'], 'WhatsApp' => $data['whatsapp_e164'], 'Email' => $data['email'] ?? '', 'Form' => $data['form_type'] === 'quick' ? 'Quick inquiry' : 'Consultation form'] as $k => $v) {
            if ($v !== '') {
                $rows .= '<tr><td style="padding:4px 12px 4px 0;color:#5B6B80">' . e($k) . '</td><td style="padding:4px 0"><strong>' . e((string) $v) . '</strong></td></tr>';
            }
        }
        $html = '<p>A new lead (#' . $id . ') arrived from the website.</p><table>' . $rows . '</table>'
            . '<p><a href="' . e(rtrim((string) config('app.url'), '/') . admin_url('leads/' . $id)) . '">Open it in the admin</a></p>';
        foreach ($to as $addr) {
            try {
                MailService::send($addr, 'New lead: ' . $data['full_name'], $html);
            } catch (\Throwable $ex) {
                Logger::error('Lead email failed: ' . $ex->getMessage());
            }
        }
    }
}
