<?php

declare(strict_types=1);

/**
 * Settings screens (PLAN 10.12). Each group = one tab in Admin → Settings.
 * Field: key, label, type (text|textarea|email|url|number|bool|select|password),
 * rule (field_rules.php id for the (i) tooltip + counter), help, options.
 * More groups (tracking, appearance, forms…) are added in later phases.
 */
return [
    'general' => [
        'label' => 'General', 'icon' => 'globe',
        'intro' => 'Your site name, tagline and the main web address.',
        'fields' => [
            ['key' => 'site_name', 'label' => 'Site name', 'type' => 'text', 'rule' => 'site_name'],
            ['key' => 'tagline', 'label' => 'Tagline', 'type' => 'text', 'rule' => 'hero_title',
             'help' => 'From the brochure. Used in the default share image and schema.'],
            ['key' => 'subline', 'label' => 'Subline', 'type' => 'textarea', 'rule' => 'hero_lead'],
            ['key' => 'base_url', 'label' => 'Base URL', 'type' => 'url',
             'help' => 'The live address with https:// and no trailing slash. Used for canonical links and sitemaps.'],
            ['key' => 'timezone', 'label' => 'Timezone', 'type' => 'select', 'options' => ['Asia/Dhaka' => 'Asia/Dhaka (Bangladesh)', 'Asia/Kuala_Lumpur' => 'Asia/Kuala_Lumpur (Malaysia)']],
            ['key' => 'date_format', 'label' => 'Date format', 'type' => 'select', 'options' => ['j M Y' => '7 Dec 2026', 'd/m/Y' => '07/12/2026', 'F j, Y' => 'December 7, 2026']],
        ],
    ],
    'contact' => [
        'label' => 'Contact & WhatsApp', 'icon' => 'message-circle',
        'intro' => 'WhatsApp is the only contact channel. The number is shown everywhere but always opens WhatsApp — never a phone call.',
        'fields' => [
            ['key' => 'whatsapp_display', 'label' => 'WhatsApp number (as shown)', 'type' => 'text', 'rule' => 'short_text',
             'help' => 'How visitors see it, e.g. +880 1345-992211.'],
            ['key' => 'whatsapp_e164', 'label' => 'WhatsApp number (international digits)', 'type' => 'text', 'rule' => 'short_text',
             'help' => 'Digits only with country code, no + or spaces. Used in wa.me links. Example: 8801345992211.', 'pattern' => '^[0-9]{8,15}$'],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email'],
            ['key' => 'address', 'label' => 'Office address', 'type' => 'textarea', 'rule' => 'address'],
            ['key' => 'address_short', 'label' => 'Short address (top bar)', 'type' => 'text', 'rule' => 'short_text'],
            ['key' => 'maps_url', 'label' => 'Google Maps link', 'type' => 'url',
             'help' => 'Open your office in Google Maps → Share → Copy link.'],
            ['key' => 'hours', 'label' => 'Office hours', 'type' => 'text', 'rule' => 'short_text'],
            ['key' => 'hours_short', 'label' => 'Office hours (short)', 'type' => 'text', 'rule' => 'short_text'],
        ],
    ],
    'whatsapp' => [
        'label' => 'WhatsApp messages', 'icon' => 'message-square-text',
        'intro' => 'The text that is pre-filled when a visitor taps a WhatsApp button. Words in {braces} are filled in automatically.',
        'fields' => [
            ['key' => 'msg_generic', 'label' => 'General message', 'type' => 'textarea', 'rule' => 'wa_message'],
            ['key' => 'msg_university', 'label' => 'University pages', 'type' => 'textarea', 'rule' => 'wa_message', 'help' => 'Use {university} for the university name.'],
            ['key' => 'msg_service', 'label' => 'Service pages', 'type' => 'textarea', 'rule' => 'wa_message', 'help' => 'Use {service} for the service name.'],
            ['key' => 'msg_level', 'label' => 'Study level pages', 'type' => 'textarea', 'rule' => 'wa_message', 'help' => 'Use {level} for the study level.'],
            ['key' => 'msg_notice', 'label' => 'Notices', 'type' => 'textarea', 'rule' => 'wa_message', 'help' => 'Use {notice} for the notice title.'],
        ],
    ],
    'social' => [
        'label' => 'Social', 'icon' => 'link',
        'intro' => 'Your social media profiles. They show as icons in the footer, the top bar and on the Contact page, in the order below.',
        'fields' => [
            ['key' => 'links', 'label' => 'Social links', 'type' => 'links', 'max' => 8, 'add_label' => 'Add social link',
             'choices' => ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'x' => 'X (Twitter)', 'whatsapp' => 'WhatsApp'],
             'help' => 'Paste the full profile link (https://…). Use # as a placeholder until the profile is ready. Move rows up or down to change the order; remove a row to hide that icon.'],
        ],
    ],
    'seo' => [
        'label' => 'SEO defaults', 'icon' => 'search-check',
        'intro' => 'Fallbacks used when a page has no SEO fields of its own.',
        'fields' => [
            ['key' => 'og_default_image', 'label' => 'Default share image', 'type' => 'image', 'slot' => 'og_image',
             'help' => 'Shown when a page without its own image is shared on Facebook, WhatsApp or LinkedIn.'],
            ['key' => 'title_pattern', 'label' => 'Title pattern', 'type' => 'text', 'rule' => 'short_text',
             'help' => '{page} is replaced by the page title. Keep the full title under 60 characters.'],
            ['key' => 'default_description', 'label' => 'Default meta description', 'type' => 'textarea', 'rule' => 'meta_description'],
            ['key' => 'gsc_verification', 'label' => 'Google Search Console code', 'type' => 'text',
             'help' => 'Only the content="…" value of the HTML tag verification.'],
            ['key' => 'bing_verification', 'label' => 'Bing Webmaster code', 'type' => 'text'],
        ],
    ],
    'email' => [
        'label' => 'Email / SMTP', 'icon' => 'mail',
        'intro' => 'Used to email new leads and password reset links. Without SMTP, emails are saved to the log file.',
        'fields' => [
            ['key' => 'smtp_host', 'label' => 'SMTP host', 'type' => 'text'],
            ['key' => 'smtp_port', 'label' => 'SMTP port', 'type' => 'number'],
            ['key' => 'smtp_encryption', 'label' => 'Encryption', 'type' => 'select', 'options' => ['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None']],
            ['key' => 'smtp_user', 'label' => 'Username', 'type' => 'text'],
            ['key' => 'smtp_pass', 'label' => 'Password', 'type' => 'password', 'help' => 'Leave empty to keep the saved password.'],
            ['key' => 'from_name', 'label' => 'From name', 'type' => 'text', 'rule' => 'short_text'],
            ['key' => 'from_email', 'label' => 'From email', 'type' => 'email'],
            ['key' => 'lead_recipients', 'label' => 'Send new leads to', 'type' => 'text', 'help' => 'One or more emails, separated by commas.'],
        ],
    ],
    'layout' => [
        'label' => 'Header & footer', 'icon' => 'layout-grid',
        'intro' => 'The announcement strip above the header, the call-to-action band before the footer, and the footer texts. Shown on every page.',
        'fields' => [
            ['key' => 'announce_enabled', 'label' => 'Show announcement strip', 'type' => 'bool',
             'help' => 'A thin red-tinted line above the header. Visitors can close it; it stays hidden for them for 7 days.'],
            ['key' => 'announce_text', 'label' => 'Announcement text', 'type' => 'text', 'rule' => 'announcement'],
            ['key' => 'announce_link_label', 'label' => 'Announcement link label', 'type' => 'text', 'rule' => 'button_label',
             'help' => 'Leave empty for no link. If the link is WhatsApp, use “Chat on WhatsApp”.'],
            ['key' => 'announce_link_url', 'label' => 'Announcement link', 'type' => 'text',
             'help' => 'A page on this site such as /notices, or “whatsapp” to open WhatsApp with the default message.'],
            ['key' => 'cta_eyebrow', 'label' => 'CTA band — small label', 'type' => 'text', 'rule' => 'eyebrow'],
            ['key' => 'cta_title', 'label' => 'CTA band — title', 'type' => 'text', 'rule' => 'section_title'],
            ['key' => 'cta_text', 'label' => 'CTA band — text', 'type' => 'textarea', 'rule' => 'section_intro'],
            ['key' => 'footer_about', 'label' => 'Footer about text', 'type' => 'textarea', 'rule' => 'footer_about'],
            ['key' => 'copyright', 'label' => 'Footer copyright text', 'type' => 'text', 'rule' => 'short_text',
             'help' => 'Bottom left of the footer. {year} becomes the current year.'],
            ['key' => 'legal_links', 'label' => 'Footer bottom links', 'type' => 'links', 'max' => 6, 'add_label' => 'Add link',
             'help' => 'Bottom right of the footer, e.g. Privacy Policy and Terms of Use. Use /privacy-policy style addresses for pages on this site.'],
        ],
    ],
    'popups' => [
        'label' => 'Popups', 'icon' => 'sparkle',
        'intro' => 'Pages where a popup never appears, whatever its own rules say. Manage the popups themselves under Popups.',
        'fields' => [
            ['key' => 'excluded', 'label' => 'Never show popups on', 'type' => 'textarea',
             'help' => 'One page address per line, e.g. /contact. Sub-pages are included (/blog also covers /blog/any-post). The 404 page never shows popups.'],
        ],
    ],
    'maintenance' => [
        'label' => 'Maintenance', 'icon' => 'triangle-alert',
        'intro' => 'Temporarily close the public site. Signed-in admins still see everything.',
        'fields' => [
            ['key' => 'enabled', 'label' => 'Maintenance mode', 'type' => 'bool', 'help' => 'Visitors see the maintenance message with status 503.'],
            ['key' => 'message', 'label' => 'Message', 'type' => 'textarea', 'rule' => 'long_text'],
        ],
    ],
];
