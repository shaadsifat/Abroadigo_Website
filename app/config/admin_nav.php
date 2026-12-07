<?php

declare(strict_types=1);

/**
 * Admin sidebar (PLAN 10.2). 'path' is relative to the admin root.
 * 'phase' marks screens that are built in a later phase (PLAN 23) — they
 * open a friendly "coming soon" screen until then.
 * 'roles' limits who sees the item (and the route enforces it too).
 */
$all = ['super_admin', 'editor', 'counsellor'];
$content = ['super_admin', 'editor'];
$super = ['super_admin'];

return [
    [
        'title' => null,
        'items' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'path' => '', 'roles' => $all],
            ['key' => 'leads', 'label' => 'Leads', 'icon' => 'inbox', 'path' => 'leads', 'roles' => $all,
                'help' => 'Every consultation request from the website, with status, notes and a one-tap WhatsApp reply.'],
        ],
    ],
    [
        'title' => 'Content',
        'items' => [
            ['key' => 'pages', 'label' => 'Pages', 'icon' => 'files', 'path' => 'pages', 'roles' => $content,
                'help' => 'Edit every page with the section builder: add, reorder, hide and duplicate sections.'],
            ['key' => 'slider', 'label' => 'Home Slider', 'icon' => 'image', 'path' => 'slider', 'roles' => $content,
                'help' => 'The full-width image slider at the top of the home page.'],
            ['key' => 'popups', 'label' => 'Popups', 'icon' => 'sparkle', 'path' => 'popups', 'roles' => $content,
                'help' => 'A square image popup with one link — for intakes, events and offers.'],
            ['key' => 'universities', 'label' => 'Universities', 'icon' => 'building-2', 'path' => 'universities', 'roles' => $content,
                'help' => 'All 15 universities, each with its own landing page.'],
            ['key' => 'levels', 'label' => 'Study Levels', 'icon' => 'layers', 'path' => 'study-levels', 'roles' => $content,
                'help' => 'Foundation, Diploma, Bachelor\'s, Master\'s, MBA and PhD pages.'],
            ['key' => 'fields', 'label' => 'Fields of Study', 'icon' => 'compass', 'path' => 'fields-of-study', 'roles' => $content,
                'help' => 'The six fields of study and their pages.'],
            ['key' => 'process', 'label' => 'Process Steps', 'icon' => 'list-ordered', 'path' => 'process', 'roles' => $content,
                'help' => 'The 11 steps of the Apply Process story, from WhatsApp hello to studying in Malaysia.'],
            ['key' => 'notices', 'label' => 'Notices', 'icon' => 'megaphone', 'path' => 'notices', 'roles' => $content,
                'help' => 'Short official announcements: intakes, deadlines, office closures.'],
            ['key' => 'blog', 'label' => 'Blog', 'icon' => 'newspaper', 'path' => 'blog/posts', 'roles' => $content,
                'help' => 'Guides and articles with categories, tags and authors.'],
        ],
    ],
    [
        'title' => 'Site',
        'items' => [
            ['key' => 'media', 'label' => 'Media Library', 'icon' => 'image', 'path' => 'media', 'roles' => $content,
                'help' => 'Upload any image format; the site serves AVIF and WebP in responsive sizes.'],
            ['key' => 'settings', 'label' => 'Settings', 'icon' => 'settings', 'path' => 'settings', 'roles' => $super],
            ['key' => 'seo', 'label' => 'SEO Tools', 'icon' => 'search-check', 'path' => 'seo', 'roles' => $content,
                'help' => 'Redirects, 404 log, sitemap status and robots.txt.'],
        ],
    ],
    [
        'title' => 'System',
        'items' => [
            ['key' => 'activity', 'label' => 'Activity Log', 'icon' => 'activity', 'path' => 'activity', 'roles' => $super],
            ['key' => 'system', 'label' => 'System Health', 'icon' => 'heart-pulse', 'path' => 'system', 'roles' => $super],
        ],
    ],
];
