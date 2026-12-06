<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;

/**
 * The 11-step apply process (PLAN 7, 10.6). Steps live in process_steps; the admin edits them all
 * at once as one repeater (page-editor.js), the public timeline reads the visible ones.
 */
final class ProcessService
{
    public const MIN = 3;
    public const MAX = 16;

    /** Field definitions of one step (sf.php / Sections::cleanSet format). */
    public static function stepFields(): array
    {
        return [
            ['key' => 'title', 'label' => 'Step title', 'type' => 'text', 'rule' => 'step_title', 'required' => true],
            ['key' => 'short_text', 'label' => 'Short text', 'type' => 'textarea', 'rule' => 'step_short', 'required' => true],
            ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon', 'half' => true],
            ['key' => 'duration_hint', 'label' => 'Estimated time', 'type' => 'text', 'rule' => 'duration_hint', 'half' => true],
            ['key' => 'long_text', 'label' => 'More detail (process page only)', 'type' => 'textarea', 'rule' => 'step_long', 'rows' => 4],
            ['key' => 'image', 'label' => 'Photo (optional)', 'type' => 'image', 'slot' => 'gallery_4x3', 'help' => 'Shown inside the step card on the process page. Leave empty for a clean text card.'],
            ['key' => 'cta', 'label' => 'Button (optional)', 'type' => 'button'],
            ['key' => 'visible', 'label' => 'Show this step', 'type' => 'toggle', 'default' => true],
        ];
    }

    public static function fields(): array
    {
        return [['key' => 'steps', 'label' => 'Steps', 'type' => 'repeater', 'min' => self::MIN, 'max' => self::MAX, 'item' => 'Step', 'fields' => self::stepFields()]];
    }

    /** Admin state: every step (also hidden ones). */
    public static function state(): array
    {
        $steps = array_map(static function ($r) {
            $link = json_decode((string) $r['cta_url'], true);
            return [
                'title' => (string) $r['title'], 'short_text' => (string) $r['short_text'], 'long_text' => (string) ($r['long_text'] ?? ''),
                'icon' => (string) $r['icon'], 'duration_hint' => (string) ($r['duration_hint'] ?? ''),
                'image' => $r['media_id'] ? (int) $r['media_id'] : null,
                'cta' => ['label' => (string) ($r['cta_label'] ?? ''), 'style' => 'link', 'link' => is_array($link) ? $link + Sections::emptyLink() : Sections::emptyLink()],
                'visible' => (bool) $r['is_visible'],
            ];
        }, DB::all('SELECT * FROM process_steps ORDER BY sort_order, id'));
        return ['page' => ['steps' => $steps]];
    }

    /** @return array{0: array, 1: array, 2: array} [state, errors, warnings] */
    public static function validate(array $in): array
    {
        [$data, $errors, $warnings] = Sections::cleanSet(self::fields(), (array) ($in['page'] ?? []), 'page.');
        $steps = array_values(array_filter($data['steps'] ?? [], static fn ($s) => trim($s['title']) !== '' || trim($s['short_text']) !== ''));
        foreach ($steps as $i => $s) {
            if (trim($s['title']) === '') {
                $errors["page.steps.$i.title"] = 'Give this step a title.';
            }
            if (trim($s['short_text']) === '') {
                $errors["page.steps.$i.short_text"] = 'Add a short text — it is shown on the timeline.';
            }
            foreach (['title' => 40, 'short_text' => 200, 'long_text' => 600, 'duration_hint' => 40] as $k => $max) {
                if (mb_strlen((string) $s[$k]) > $max && !isset($errors["page.steps.$i.$k"])) {
                    $errors["page.steps.$i.$k"] = "Keep this under $max characters.";
                }
            }
        }
        $visible = count(array_filter($steps, static fn ($s) => $s['visible']));
        if ($visible < self::MIN) {
            $errors['page.steps'] = 'Show at least ' . self::MIN . ' steps — the timeline needs them.';
        }
        if (count($steps) > self::MAX) {
            $errors['page.steps'] = 'Use at most ' . self::MAX . ' steps.';
        }
        return [['page' => ['steps' => $steps]], $errors, $warnings];
    }

    public static function save(array $state, string $note = 'Saved'): void
    {
        $before = self::state();
        DB::transaction(static function () use ($state): void {
            DB::query('DELETE FROM process_steps');
            DB::query("DELETE FROM media_usage WHERE entity_type = 'process'");
            foreach ($state['page']['steps'] as $i => $s) {
                $link = $s['cta']['link'] ?? Sections::emptyLink();
                DB::insert('process_steps', [
                    'title' => $s['title'], 'short_text' => $s['short_text'], 'long_text' => $s['long_text'] !== '' ? $s['long_text'] : null,
                    'icon' => $s['icon'] !== '' ? $s['icon'] : 'circle-check', 'media_id' => $s['image'] ?: null,
                    'duration_hint' => $s['duration_hint'] !== '' ? $s['duration_hint'] : null,
                    'cta_label' => ($s['cta']['label'] ?? '') !== '' ? $s['cta']['label'] : null,
                    'cta_url' => ($link['type'] ?? 'none') !== 'none' ? json_encode($link, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                    'sort_order' => $i, 'is_visible' => (int) $s['visible'],
                ]);
                if ($s['image']) {
                    ImageService::track('process', 0, 'step.' . $i, (int) $s['image']);
                }
            }
        });
        if (json_encode($before) !== json_encode(self::state())) {
            EntityService::revision('process', 0, $before, $note); // keep the version before this save
        }
        ActivityLog::log('update', 'process', null, 'Updated the process steps');
    }

    /** Visible steps for the public timeline, with the CTA resolved. */
    public static function steps(): array
    {
        return array_values(array_map(static function ($s) {
            $s['href'] = $s['cta']['label'] !== '' ? Sections::href($s['cta']['link']) : null;
            return $s;
        }, array_filter(self::state()['page']['steps'], static fn ($s) => $s['visible'])));
    }

    public static function lastEdit(): ?array
    {
        return DB::one("SELECT a.name, l.created_at FROM activity_log l LEFT JOIN admins a ON a.id = l.admin_id
                         WHERE l.entity_type = 'process' ORDER BY l.id DESC LIMIT 1");
    }

    public static function editorId(): int
    {
        return (int) Auth::id();
    }
}
