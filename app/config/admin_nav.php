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
            ['key' => 'leads', 'label' => 'Leads', 'icon' => 'inbox', 'path' => 'soon/leads', 'roles' => $all, 'phase' => 9,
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
            ['key' => 'universities', 'label' => 'Universities', 'icon' => 'building-2', 'path' => 'soon/universities', 'roles' => $content, 'phase' => 6,
                'help' => 'All 15 universities, each with its own landing page.'],
            ['key' => 'levels', 'label' => 'Study Levels', 'icon' => 'layers', 'path' => 'soon/levels', 'roles' => $content, 'phase' => 6,
                'help' => 'Foundation, Diploma, Bachelor\'s, Master\'s, MBA and PhD pages.'],
            ['key' => 'fields', 'label' => 'Fields of Study', 'icon' => 'compass', 'path' => 'soon/fields', 'roles' => $content, 'phase' => 6,
                'help' => 'The six fields of study and their pages.'],
            ['key' => 'process', 'label' => 'Process Steps', 'icon' => 'list-ordered', 'path' => 'soon/process', 'roles' => $content, 'phase' => 7,
                'help' => 'The 11-step scroll-animated journey from WhatsApp hello to studying in Malaysia.'],
            ['key' => 'services', 'label' => 'Services', 'icon' => 'briefcase', 'path' => 'soon/services', 'roles' => $content, 'phase' => 7,
                'help' => 'Admission, visa, airport pick-up, accommodation and after-arrival services.'],
            ['key' => 'notices', 'label' => 'Notices', 'icon' => 'megaphone', 'path' => 'soon/notices', 'roles' => $content, 'phase' => 8,
                'help' => 'Short official announcements: intakes, deadlines, office closures.'],
            ['key' => 'blog', 'label' => 'Blog', 'icon' => 'newspaper', 'path' => 'soon/blog', 'roles' => $content, 'phase' => 8,
                'help' => 'Guides and articles with categories, tags and authors.'],
            ['key' => 'faqs', 'label' => 'FAQs', 'icon' => 'circle-help', 'path' => 'soon/faqs', 'roles' => $content, 'phase' => 10,
                'help' => 'Questions and answers, grouped, shown on the FAQ page and across the site.'],
            ['key' => 'team', 'label' => 'Team', 'icon' => 'users', 'path' => 'soon/team', 'roles' => $content, 'phase' => 10,
                'help' => 'Counsellor profiles for the About page.'],
            ['key' => 'testimonials', 'label' => 'Testimonials', 'icon' => 'quote', 'path' => 'soon/testimonials', 'roles' => $content, 'phase' => 10,
                'help' => 'Real student quotes — shown only with the student\'s permission.'],
        ],
    ],
    [
        'title' => 'Site',
        'items' => [
            ['key' => 'media', 'label' => 'Media Library', 'icon' => 'image', 'path' => 'media', 'roles' => $content,
                'help' => 'Upload any image format; the site serves AVIF and WebP in responsive sizes.'],
            ['key' => 'menus', 'label' => 'Menus', 'icon' => 'menu', 'path' => 'soon/menus', 'roles' => $content, 'phase' => 11,
                'help' => 'Header, mega menus, footer columns and legal links.'],
            ['key' => 'blocks', 'label' => 'Global Blocks', 'icon' => 'blocks', 'path' => 'soon/blocks', 'roles' => $content, 'phase' => 11,
                'help' => 'Top bar, announcement bar, pre-footer CTA and footer texts.'],
            ['key' => 'settings', 'label' => 'Settings', 'icon' => 'settings', 'path' => 'settings', 'roles' => $super],
            ['key' => 'seo', 'label' => 'SEO Tools', 'icon' => 'search-check', 'path' => 'soon/seo', 'roles' => $content, 'phase' => 12,
                'help' => 'Redirects, 404 log, sitemap status and robots.txt.'],
        ],
    ],
    [
        'title' => 'System',
        'items' => [
            ['key' => 'users', 'label' => 'Users & Roles', 'icon' => 'user-cog', 'path' => 'soon/users', 'roles' => $super, 'phase' => 11,
                'help' => 'Admin accounts: super admin, editor and counsellor roles.'],
            ['key' => 'activity', 'label' => 'Activity Log', 'icon' => 'activity', 'path' => 'activity', 'roles' => $super],
            ['key' => 'system', 'label' => 'System Health', 'icon' => 'heart-pulse', 'path' => 'system', 'roles' => $super],
        ],
    ],
];
