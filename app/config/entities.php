<?php

declare(strict_types=1);

/**
 * Entity editors (PLAN 10.5 universities admin; 6.5 / 6.6 levels and fields).
 * One generic editor (admin/screens/entity-edit.php + page-editor.js in entity mode)
 * reads this file. Field definitions are the same as the section builder's
 * (app/config/sections.php), plus:
 *   'checks'                multi-select pills (options)
 *   'store' => 'column'     (default) the column with the same name
 *   'store' => 'json'       repeater saved as JSON in the column with the same name
 *   'store' => 'lines'      textarea, one item per line → JSON array column
 *   'store' => 'pivot'      checks → link table ('pivot' => [table, own key, other key])
 *   'store' => 'gallery'    repeater of images → university_gallery
 *   'store' => 'programmes' repeater → university_programmes
 *   'store' => 'faqs'       repeater → faqs (scope_type = entity scope)
 *   'store' => 'tags'       comma-separated text ↔ tags + post_tags (new tags created on save)
 *   type 'datetime'         date + time picker (empty = none)
 *   type 'file'             PDF / image upload into `files` (column holds files.id)
 *   'when' => [key, value]  only shown while another field (same tab) has that value
 *   'schedule' => true      status Draft / Scheduled / Published + a publish date (posts, notices)
 * Option lists written as '@levels' / '@fields' / '@months' / '@categories' / '@authors' / '@posts' are filled at runtime.
 * Tab 'seo' (the shared SEO panel, PLAN 10.11) is always added last.
 */
$faqRepeater = ['key' => 'faqs', 'label' => 'Questions', 'type' => 'repeater', 'store' => 'faqs', 'min' => 0, 'max' => 20, 'item' => 'Question',
    'fields' => [
        ['key' => 'q', 'label' => 'Question', 'type' => 'text', 'rule' => 'faq_question'],
        ['key' => 'a', 'label' => 'Answer', 'type' => 'textarea', 'rule' => 'faq_answer', 'rows' => 4],
    ]];

return [
    'university' => [
        'table' => 'universities', 'label' => 'University', 'plural' => 'Universities', 'icon' => 'building-2',
        'admin' => 'universities', 'nav' => 'universities', 'public' => 'universities/', 'title_key' => 'name',
        'image_key' => 'cover_media_id', 'status' => 'status', 'faq_scope' => 'university', 'min_words' => 300,
        'tabs' => [
            'basic' => ['label' => 'Basic', 'icon' => 'info', 'fields' => [
                ['key' => 'name', 'label' => 'University name', 'type' => 'text', 'rule' => 'uni_name', 'required' => true, 'help' => 'The official name, e.g. “Multimedia University (MMU)”.'],
                ['key' => 'short_name', 'label' => 'Short name (monogram)', 'type' => 'text', 'rule' => 'uni_short', 'help' => 'Shown in a navy badge until the official logo is uploaded.'],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'tagline', 'label' => 'Tagline', 'type' => 'text', 'rule' => 'uni_tagline', 'help' => 'Optional line under the name on the landing page.'],
                ['key' => 'card_excerpt', 'label' => 'Card text', 'type' => 'textarea', 'rule' => 'uni_card_excerpt', 'help' => 'Shown on university cards and in search results inside the site.'],
                ['key' => 'city', 'label' => 'City', 'type' => 'text', 'rule' => 'city', 'half' => true],
                ['key' => 'state', 'label' => 'State', 'type' => 'text', 'rule' => 'city', 'half' => true],
                ['key' => 'country', 'label' => 'Country', 'type' => 'text', 'rule' => 'city', 'half' => true, 'help' => 'Shown with the city, e.g. "Subang Jaya, Malaysia".'],
                ['key' => 'institution_type', 'label' => 'Type', 'type' => 'select', 'half' => true, 'options' => ['' => 'Not set (hidden)', 'Private university' => 'Private university', 'Public university' => 'Public university', 'University college' => 'University college', 'International branch campus' => 'International branch campus']],
                ['key' => 'established_year', 'label' => 'Established', 'type' => 'text', 'rule' => 'year', 'inputmode' => 'numeric', 'half' => true, 'help' => 'Leave empty unless the university states it.'],
                ['key' => 'official_url', 'label' => 'Official website', 'type' => 'text', 'rule' => 'web_url', 'mono' => true, 'help' => 'Opens in a new tab with “nofollow”.'],
                ['key' => 'levels', 'label' => 'Study levels offered', 'type' => 'checks', 'options' => '@levels', 'store' => 'pivot', 'pivot' => ['university_levels', 'university_id', 'level_id'],
                 'help' => 'Used by the filters and the study-level pages. Tick only what you have confirmed.'],
                ['key' => 'fields', 'label' => 'Fields of study', 'type' => 'checks', 'options' => '@fields', 'store' => 'pivot', 'pivot' => ['university_fields', 'university_id', 'field_id']],
                ['key' => 'is_featured', 'label' => 'Featured on the home page', 'type' => 'toggle'],
            ]],
            'images' => ['label' => 'Images', 'icon' => 'image', 'fields' => [
                ['key' => 'logo_media_id', 'label' => 'Logo', 'type' => 'image', 'slot' => 'uni_logo', 'help' => 'Only with the university’s permission. Until then the monogram badge is shown.'],
                ['key' => 'cover_media_id', 'label' => 'Cover photo', 'type' => 'image', 'slot' => 'uni_cover', 'help' => 'The wide photo at the top of the landing page. Use your own or licensed photos — never from the university website.'],
                ['key' => 'card_media_id', 'label' => 'Card photo', 'type' => 'image', 'slot' => 'uni_card', 'help' => 'Shown on the university card and in the home page gallery ribbon. Best: your own photo of students at this campus. Leave empty to use the cover photo.'],
                ['key' => 'gallery', 'label' => 'Gallery', 'type' => 'repeater', 'store' => 'gallery', 'min' => 0, 'max' => 12, 'item' => 'Photo',
                 'fields' => [['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'slot' => 'gallery_4x3']]],
            ]],
            'life' => ['label' => 'Overview & life', 'icon' => 'book-open', 'fields' => [
                ['key' => 'overview', 'label' => 'Overview', 'type' => 'richtext', 'rule' => 'uni_overview'],
                ['key' => 'campus_life', 'label' => 'Campus life', 'type' => 'richtext', 'rule' => 'section_body'],
                ['key' => 'facilities', 'label' => 'Facilities', 'type' => 'repeater', 'store' => 'json', 'min' => 0, 'max' => 12, 'item' => 'Facility',
                 'fields' => [
                    ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon'],
                    ['key' => 'label', 'label' => 'Facility', 'type' => 'text', 'rule' => 'facility_label'],
                 ]],
                ['key' => 'accommodation_text', 'label' => 'Accommodation near campus', 'type' => 'richtext', 'rule' => 'section_body'],
                ['key' => 'accommodation_media_id', 'label' => 'Accommodation photo', 'type' => 'image', 'slot' => 'gallery_4x3'],
            ]],
            'programmes' => ['label' => 'Programmes', 'icon' => 'list-ordered', 'csv' => true, 'fields' => [
                ['key' => 'programmes', 'label' => 'Programmes', 'type' => 'repeater', 'store' => 'programmes', 'min' => 0, 'max' => 300, 'item' => 'Programme',
                 'fields' => [
                    ['key' => 'name', 'label' => 'Programme name', 'type' => 'text', 'rule' => 'programme_name'],
                    ['key' => 'level_id', 'label' => 'Level', 'type' => 'select', 'options' => '@levels_any', 'half' => true],
                    ['key' => 'field_id', 'label' => 'Field', 'type' => 'select', 'options' => '@fields_any', 'half' => true],
                    ['key' => 'duration', 'label' => 'Duration', 'type' => 'text', 'rule' => 'duration', 'half' => true],
                    ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rule' => 'item_note', 'half' => true],
                 ]],
            ]],
            'admissions' => ['label' => 'Admissions', 'icon' => 'clipboard-check', 'fields' => [
                ['key' => 'entry_requirements', 'label' => 'Entry requirements', 'type' => 'repeater', 'store' => 'json', 'min' => 0, 'max' => 7, 'item' => 'Level',
                 'fields' => [
                    ['key' => 'level', 'label' => 'For', 'type' => 'select', 'options' => '@levels_general'],
                    ['key' => 'body', 'label' => 'Requirements', 'type' => 'richtext', 'rule' => 'section_body'],
                 ]],
                ['key' => 'intakes', 'label' => 'Intakes', 'type' => 'repeater', 'store' => 'json', 'min' => 0, 'max' => 12, 'item' => 'Intake',
                 'fields' => [
                    ['key' => 'month', 'label' => 'Month', 'type' => 'select', 'options' => '@months', 'half' => true],
                    ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rule' => 'item_note', 'half' => true],
                 ]],
                ['key' => 'fee_note', 'label' => 'Fee note', 'type' => 'text', 'rule' => 'fee_note', 'help' => 'Leave empty to show “Ask us on WhatsApp for current fees”. Never type a fee you have not confirmed.'],
            ]],
            'location' => ['label' => 'Location', 'icon' => 'map-pin', 'fields' => [
                ['key' => 'address', 'label' => 'Address', 'type' => 'textarea', 'rule' => 'address'],
                ['key' => 'map_url', 'label' => 'Google Maps link', 'type' => 'text', 'rule' => 'web_url', 'mono' => true, 'help' => 'In Google Maps: Share → Copy link. Shown as a click-to-load map (no Google code loads before the click).'],
                ['key' => 'map_lat', 'label' => 'Latitude', 'type' => 'text', 'rule' => 'coordinate', 'inputmode' => 'decimal', 'half' => true],
                ['key' => 'map_lng', 'label' => 'Longitude', 'type' => 'text', 'rule' => 'coordinate', 'inputmode' => 'decimal', 'half' => true],
            ]],
            'faq' => ['label' => 'FAQ', 'icon' => 'circle-help', 'fields' => [$faqRepeater]],
        ],
    ],

    'level' => [
        'table' => 'programme_levels', 'label' => 'Study level', 'plural' => 'Study Levels', 'icon' => 'layers',
        'admin' => 'study-levels', 'nav' => 'levels', 'public' => 'study-levels/', 'title_key' => 'name',
        'image_key' => 'image_media_id', 'status' => 'visible', 'faq_scope' => 'level', 'min_words' => 250,
        'tabs' => [
            'basic' => ['label' => 'Basic', 'icon' => 'info', 'fields' => [
                ['key' => 'name', 'label' => 'Level name', 'type' => 'text', 'rule' => 'card_title', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'short_text', 'label' => 'Card text', 'type' => 'textarea', 'rule' => 'level_short', 'help' => 'One bold line on the level card (home page and the Study Levels page) and the page intro.'],
                ['key' => 'card_desc', 'label' => 'Card description', 'type' => 'textarea', 'rule' => 'level_card', 'rows' => 3, 'help' => 'The longer text under the bold line on the home page "Choose your path" card.'],
                ['key' => 'card_media_id', 'label' => 'Card photo', 'type' => 'image', 'slot' => 'level_card', 'help' => 'Shown on the right of the home page card with a soft fade. Students who fit this level.'],
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon', 'half' => true],
                ['key' => 'typical_duration', 'label' => 'Typical duration', 'type' => 'text', 'rule' => 'duration', 'half' => true, 'help' => 'A typical range. The page adds “varies by university”.'],
                ['key' => 'image_media_id', 'label' => 'Page image', 'type' => 'image', 'slot' => 'page_hero'],
            ]],
            'content' => ['label' => 'Content', 'icon' => 'book-open', 'fields' => [
                ['key' => 'who_for', 'label' => 'Who it’s for', 'type' => 'textarea', 'rule' => 'who_for', 'rows' => 4],
                ['key' => 'body', 'label' => 'About this level', 'type' => 'richtext', 'rule' => 'section_body'],
                ['key' => 'entry_requirements', 'label' => 'Typical entry requirements', 'type' => 'richtext', 'rule' => 'section_body', 'help' => 'The page always adds “Requirements vary by university and programme.”'],
            ]],
            'faq' => ['label' => 'FAQ', 'icon' => 'circle-help', 'fields' => [$faqRepeater]],
        ],
    ],

    'field' => [
        'table' => 'study_fields', 'label' => 'Field of study', 'plural' => 'Fields of Study', 'icon' => 'compass',
        'admin' => 'fields-of-study', 'nav' => 'fields', 'public' => 'fields-of-study/', 'title_key' => 'name',
        'image_key' => 'image_media_id', 'status' => 'visible', 'faq_scope' => 'field', 'min_words' => 250,
        'tabs' => [
            'basic' => ['label' => 'Basic', 'icon' => 'info', 'fields' => [
                ['key' => 'name', 'label' => 'Field name', 'type' => 'text', 'rule' => 'card_title', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text', 'rule' => 'field_subtitle'],
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon', 'half' => true],
                ['key' => 'art', 'label' => 'Home page animation', 'type' => 'select', 'half' => true, 'options' => ['business' => 'Business (chart + coin)', 'computing' => 'Computing (laptop + gears)', 'engineering' => 'Engineering (gears + atom)', 'creative' => 'Creative (easel + play)', 'hospitality' => 'Hospitality (dish + bell)', 'research' => 'Research (books + magnifier)'],
                 'help' => 'The moving picture above this field on the home page "Find your direction" section. The first two Example subjects (Content tab) show as chips under it.'],
                ['key' => 'image_media_id', 'label' => 'Page image', 'type' => 'image', 'slot' => 'field_tile_4x5', 'help' => 'Portrait photo for the field page.'],
            ]],
            'content' => ['label' => 'Content', 'icon' => 'book-open', 'fields' => [
                ['key' => 'body', 'label' => 'Overview', 'type' => 'richtext', 'rule' => 'section_body'],
                ['key' => 'example_subjects', 'label' => 'Example subjects', 'type' => 'textarea', 'rule' => 'list_lines', 'store' => 'lines', 'rows' => 6, 'help' => 'One subject per line. Shown as chips.'],
                ['key' => 'career_directions', 'label' => 'Career directions', 'type' => 'textarea', 'rule' => 'list_lines', 'store' => 'lines', 'rows' => 6, 'help' => 'One per line. Shown as a list — directions, not promises.'],
            ]],
            'faq' => ['label' => 'FAQ', 'icon' => 'circle-help', 'fields' => [$faqRepeater]],
        ],
    ],

    'service' => [
        'table' => 'services', 'label' => 'Service', 'plural' => 'Services', 'icon' => 'briefcase',
        'admin' => 'services', 'nav' => 'services', 'public' => 'services/', 'title_key' => 'title',
        'image_key' => 'image_media_id', 'status' => 'visible', 'faq_scope' => 'service', 'min_words' => 250,
        'tabs' => [
            'basic' => ['label' => 'Basic', 'icon' => 'info', 'fields' => [
                ['key' => 'title', 'label' => 'Service name', 'type' => 'text', 'rule' => 'service_title', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'rule' => 'service_summary', 'help' => 'Shown on the service card and as the page intro.'],
                ['key' => 'group_key', 'label' => 'Stage of the journey', 'type' => 'select', 'half' => true, 'default' => 'journey',
                 'options' => ['before' => 'Before you apply', 'journey' => 'Visa & travel', 'after' => 'After you arrive', 'extra' => 'Extra support'],
                 'help' => 'Services are grouped by stage on the Services page.'],
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon', 'half' => true],
                ['key' => 'image_media_id', 'label' => 'Page image', 'type' => 'image', 'slot' => 'page_hero', 'help' => 'Optional. Shown beside the title at the top of the service page.'],
                ['key' => 'whatsapp_text', 'label' => 'WhatsApp message', 'type' => 'text', 'rule' => 'wa_text', 'placeholder' => 'Hi, I need help with {service}'],
            ]],
            'content' => ['label' => 'Content', 'icon' => 'book-open', 'fields' => [
                ['key' => 'who_for', 'label' => 'Who it’s for', 'type' => 'textarea', 'rule' => 'who_for', 'rows' => 4],
                ['key' => 'included', 'label' => 'What’s included', 'type' => 'repeater', 'store' => 'json', 'min' => 0, 'max' => 12, 'item' => 'Item',
                 'fields' => [['key' => 'text', 'label' => 'Included', 'type' => 'text', 'rule' => 'list_item']]],
                ['key' => 'how_it_works', 'label' => 'How it works', 'type' => 'repeater', 'store' => 'json', 'min' => 0, 'max' => 6, 'item' => 'Step',
                 'fields' => [
                    ['key' => 'title', 'label' => 'Step title', 'type' => 'text', 'rule' => 'mini_step_title'],
                    ['key' => 'text', 'label' => 'Step text', 'type' => 'textarea', 'rule' => 'mini_step_text'],
                 ]],
                ['key' => 'body', 'label' => 'More about this service', 'type' => 'richtext', 'rule' => 'section_body', 'help' => 'Optional longer text under “How it works”.'],
            ]],
            'faq' => ['label' => 'FAQ', 'icon' => 'circle-help', 'fields' => [$faqRepeater]],
        ],
    ],

    // ---------------------------------------------------------------- Phase 8: blog, notices
    'post' => [
        'table' => 'posts', 'label' => 'Post', 'plural' => 'Posts', 'icon' => 'newspaper',
        'admin' => 'blog/posts', 'nav' => 'blog', 'public' => 'blog/', 'title_key' => 'title',
        'image_key' => 'cover_media_id', 'status' => 'status', 'schedule' => true, 'faq_scope' => 'post', 'min_words' => 600,
        'create' => ['body' => ''],
        'tabs' => [
            'basic' => ['label' => 'Write', 'icon' => 'square-pen', 'fields' => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rule' => 'post_title', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'excerpt', 'label' => 'Excerpt', 'type' => 'textarea', 'rule' => 'post_excerpt', 'rows' => 3],
                ['key' => 'body', 'label' => 'Article', 'type' => 'richtext', 'rule' => 'post_body', 'toolbar' => 'full'],
            ]],
            'details' => ['label' => 'Details', 'icon' => 'tag', 'fields' => [
                ['key' => 'category_id', 'label' => 'Category', 'type' => 'select', 'half' => true, 'options' => '@categories'],
                ['key' => 'author_id', 'label' => 'Author', 'type' => 'select', 'half' => true, 'options' => '@authors'],
                ['key' => 'tags', 'label' => 'Tags', 'type' => 'text', 'store' => 'tags', 'rule' => 'tags_text', 'placeholder' => 'e.g. Documents, Budget'],
                ['key' => 'cover_media_id', 'label' => 'Cover image', 'type' => 'image', 'slot' => 'card_16x9', 'help' => '16:9. Shown at the top of the post and on cards. Leave empty for a clean branded cover.'],
                ['key' => 'cover_caption', 'label' => 'Cover caption', 'type' => 'text', 'rule' => 'cover_caption'],
                ['key' => 'is_featured', 'label' => 'Feature at the top of the blog', 'type' => 'toggle'],
            ]],
            'faq' => ['label' => 'FAQ', 'icon' => 'circle-help', 'fields' => [$faqRepeater]],
        ],
    ],
    'notice' => [
        'table' => 'notices', 'label' => 'Notice', 'plural' => 'Notices', 'icon' => 'megaphone',
        'admin' => 'notices', 'nav' => 'notices', 'public' => 'notices/', 'title_key' => 'title',
        'image_key' => 'image_media_id', 'status' => 'status', 'schedule' => true, 'faq_scope' => null, 'min_words' => 30,
        'tabs' => [
            'basic' => ['label' => 'Notice', 'icon' => 'megaphone', 'fields' => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rule' => 'notice_title', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'type', 'label' => 'Type', 'type' => 'select', 'half' => true, 'default' => 'general',
                 'options' => ['general' => 'General', 'intake' => 'Intake', 'deadline' => 'Deadline', 'event' => 'Event', 'office' => 'Office'],
                 'help' => 'Events also appear on the Events page.'],
                ['key' => 'excerpt', 'label' => 'One-line summary', 'type' => 'textarea', 'rule' => 'notice_excerpt', 'rows' => 2],
                ['key' => 'body', 'label' => 'Text', 'type' => 'richtext', 'rule' => 'notice_body'],
                ['key' => 'event_starts_at', 'label' => 'Event starts', 'type' => 'datetime', 'half' => true, 'when' => ['type', 'event']],
                ['key' => 'event_ends_at', 'label' => 'Event ends', 'type' => 'datetime', 'half' => true, 'when' => ['type', 'event'], 'help' => 'Optional.'],
                ['key' => 'event_location', 'label' => 'Location', 'type' => 'text', 'rule' => 'event_location', 'when' => ['type', 'event']],
            ]],
            'files' => ['label' => 'Image & file', 'icon' => 'file-text', 'fields' => [
                ['key' => 'attachment_file_id', 'label' => 'Attachment', 'type' => 'file', 'help' => 'PDF or image, up to 10 MB. Visitors see the file name and size.'],
                ['key' => 'image_media_id', 'label' => 'Image', 'type' => 'image', 'slot' => 'card_16x9', 'help' => 'Optional. Shown on the notice page and when it is shared.'],
            ]],
            'display' => ['label' => 'Display', 'icon' => 'pin', 'fields' => [
                ['key' => 'is_pinned', 'label' => 'Pin to the top of the notices list', 'type' => 'toggle'],
                ['key' => 'is_important', 'label' => 'Mark as important (red label)', 'type' => 'toggle'],
                ['key' => 'show_in_bar', 'label' => 'Show in the announcement bar on every page', 'type' => 'toggle'],
                ['key' => 'expires_at', 'label' => 'Expires', 'type' => 'datetime', 'help' => 'Optional. After this time the notice moves to “Archived” and leaves the announcement bar.'],
                ['key' => 'noindex_after_expiry', 'label' => 'Hide from Google after it expires', 'type' => 'toggle', 'default' => true],
            ]],
        ],
    ],
    'post_category' => [
        'table' => 'post_categories', 'label' => 'Category', 'plural' => 'Blog categories', 'icon' => 'tag',
        'admin' => 'blog/categories', 'nav' => 'blog', 'public' => 'blog/category/', 'title_key' => 'name',
        'image_key' => 'banner_media_id', 'status' => 'visible', 'faq_scope' => 'post_category', 'min_words' => 60,
        'tabs' => [
            'basic' => ['label' => 'Basic', 'icon' => 'info', 'fields' => [
                ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rule' => 'cat_name', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'page_title', 'label' => 'Page heading (H1)', 'type' => 'text', 'rule' => 'cat_page_title'],
                ['key' => 'description', 'label' => 'Short description', 'type' => 'textarea', 'rule' => 'cat_description', 'rows' => 2],
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon', 'half' => true],
                ['key' => 'featured_post_id', 'label' => 'Featured post', 'type' => 'select', 'half' => true, 'options' => '@posts', 'help' => 'Shown large at the top. Empty = the newest post.'],
                ['key' => 'banner_media_id', 'label' => 'Banner', 'type' => 'image', 'slot' => 'category_banner', 'help' => 'Optional wide strip above the posts. Scenery only — no people.'],
                ['key' => 'intro', 'label' => 'Intro', 'type' => 'richtext', 'rule' => 'cat_intro'],
            ]],
            'more' => ['label' => 'Bottom text & FAQ', 'icon' => 'book-open', 'fields' => [
                ['key' => 'bottom_text', 'label' => 'Bottom text', 'type' => 'richtext', 'rule' => 'cat_bottom'],
                $faqRepeater,
            ]],
        ],
    ],
    'author' => [
        'table' => 'authors', 'label' => 'Author', 'plural' => 'Authors', 'icon' => 'user',
        'admin' => 'blog/authors', 'nav' => 'blog', 'public' => 'blog/author/', 'title_key' => 'name',
        'image_key' => 'photo_media_id', 'status' => 'visible', 'faq_scope' => null, 'min_words' => 0,
        'tabs' => [
            'basic' => ['label' => 'Profile', 'icon' => 'user', 'fields' => [
                ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rule' => 'author_name', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'role_title', 'label' => 'Role', 'type' => 'text', 'rule' => 'author_role'],
                ['key' => 'bio', 'label' => 'Short bio', 'type' => 'textarea', 'rule' => 'author_bio', 'rows' => 4],
                ['key' => 'photo_media_id', 'label' => 'Photo', 'type' => 'image', 'slot' => 'author_1x1', 'help' => 'Head and shoulders, square. Only with the person’s permission.'],
            ]],
        ],
    ],
    'tag' => [
        'table' => 'tags', 'label' => 'Tag', 'plural' => 'Tags', 'icon' => 'tag',
        'admin' => 'blog/tags', 'nav' => 'blog', 'public' => 'blog/tag/', 'title_key' => 'name',
        'image_key' => null, 'status' => 'visible', 'faq_scope' => null, 'min_words' => 0,
        'tabs' => [
            'basic' => ['label' => 'Tag', 'icon' => 'tag', 'fields' => [
                ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rule' => 'tag_name', 'required' => true],
                ['key' => 'slug', 'label' => 'Address', 'type' => 'slug'],
                ['key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rule' => 'cat_description', 'rows' => 2],
                ['key' => 'is_indexed', 'label' => 'Let Google index this tag page', 'type' => 'toggle', 'help' => 'Off by default: tag pages are thin lists and can compete with category pages.'],
            ]],
        ],
    ],
];
