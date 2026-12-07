<?php

declare(strict_types=1);

/**
 * Section registry (PLAN 9 "Section data JSON", 10.4). The admin form, server
 * validation and the public templates all read this file, so a new section type =
 * one entry here + one view in app/Views/site/sections/{type}.php.
 *
 * Field types: text · textarea · richtext · image · icon · link · button · repeater · toggle · select
 * 'rule' → app/config/field_rules.php · 'slot' → app/config/image_slots.php
 * 'h1' marks the field that becomes the page H1 (SEO checklist) · 'thumb' = wireframe in the add gallery
 * 'phase' = the public design for this type is built in that PLAN phase (preview shows a placeholder until then).
 */
$eyebrow = ['key' => 'eyebrow', 'label' => 'Eyebrow', 'type' => 'text', 'rule' => 'eyebrow'];
$title   = ['key' => 'title', 'label' => 'Title (H2)', 'type' => 'text', 'rule' => 'section_title'];
$intro   = ['key' => 'intro', 'label' => 'Intro text', 'type' => 'textarea', 'rule' => 'section_intro'];
$foot    = ['key' => 'footnote', 'label' => 'Footnote', 'type' => 'text', 'rule' => 'footnote'];
$button  = ['key' => 'button', 'label' => 'Button', 'type' => 'button'];
$buttons = ['key' => 'buttons', 'label' => 'Buttons', 'type' => 'repeater', 'min' => 0, 'max' => 2, 'item' => 'Button',
            'fields' => [['key' => 'button', 'label' => 'Button', 'type' => 'button']]];
$head = [$eyebrow, $title, $intro];
// Blog posts for the "3 picked posts" section (published first, newest first).
$postOptions = ['' => 'Newest post (automatic)'];
try {
    foreach (\App\Core\DB::all("SELECT id, title, status FROM posts ORDER BY status = 'published' DESC, published_at DESC, id DESC LIMIT 300") as $p) {
        $postOptions[(string) $p['id']] = mb_strimwidth(trim(str_replace('[DUMMY]', '', (string) $p['title'])), 0, 70, '...') . ($p['status'] !== 'published' ? ' (not published)' : '');
    }
} catch (\Throwable) {
}

$types = [
    'slider' => [
        'label' => 'Hero image slider', 'icon' => 'image', 'thumb' => 'slider', 'admin_link' => 'slider',
        'desc' => 'The full-width banner slider. Slides, timing and links are managed in Home Slider.',
        'fields' => [],
    ],
    'page_header' => [
        'label' => 'Page hero', 'icon' => 'layout-dashboard', 'thumb' => 'header', 'h1' => 'title',
        'desc' => 'Breadcrumb, the page H1, a short lead and an optional image on the right.',
        'fields' => [
            $eyebrow,
            ['key' => 'title', 'label' => 'Page title (H1)', 'type' => 'text', 'rule' => 'page_title', 'required' => true],
            ['key' => 'lead', 'label' => 'Lead text', 'type' => 'textarea', 'rule' => 'page_lead'],
            ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'slot' => 'page_hero'],
            $buttons,
        ],
    ],
    'intro' => [
        'label' => 'Welcome intro + photos', 'icon' => 'house', 'thumb' => 'split', 'h1' => 'title',
        'desc' => 'Home page H1 with a short intro, buttons, four tick points and a student photo collage.',
        'fields' => [
            $eyebrow,
            ['key' => 'title', 'label' => 'Main title (H1)', 'type' => 'text', 'rule' => 'hero_title', 'required' => true],
            ['key' => 'lead', 'label' => 'Intro text', 'type' => 'textarea', 'rule' => 'intro_lead'],
            $buttons,
            ['key' => 'points', 'label' => 'Tick points', 'type' => 'repeater', 'min' => 0, 'max' => 4, 'item' => 'Point',
             'help' => 'Shown as a 2 × 2 grid. Four points look best.',
             'fields' => [['key' => 'text', 'label' => 'Point', 'type' => 'text', 'rule' => 'hero_trust_point']]],
            ['key' => 'image', 'label' => 'Main photo', 'type' => 'image', 'slot' => 'intro_main'],
            ['key' => 'image_small', 'label' => 'Small photo (optional)', 'type' => 'image', 'slot' => 'intro_small'],
            ['key' => 'badge_top', 'label' => 'Badge on photo (top)', 'type' => 'text', 'rule' => 'photo_badge', 'half' => true],
            ['key' => 'badge_bottom', 'label' => 'Badge on photo (bottom)', 'type' => 'text', 'rule' => 'photo_badge', 'half' => true],
        ],
    ],
    'rich_text' => [
        'label' => 'Rich text', 'icon' => 'type', 'thumb' => 'text',
        'desc' => 'Free text with sub-headings, lists, quotes, links and images.',
        'fields' => [
            ['key' => 'title', 'label' => 'Title (H2, optional)', 'type' => 'text', 'rule' => 'section_title'],
            ['key' => 'body', 'label' => 'Text', 'type' => 'richtext', 'rule' => 'section_body'],
            ['key' => 'width', 'label' => 'Width', 'type' => 'select', 'options' => ['narrow' => 'Narrow (best for reading)', 'wide' => 'Wide'], 'default' => 'narrow'],
        ],
    ],
    'image_text' => [
        'label' => 'Image + text', 'icon' => 'image', 'thumb' => 'split',
        'desc' => 'A photo on one side and text with an optional button on the other.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'body', 'label' => 'Text', 'type' => 'richtext', 'rule' => 'section_body'],
            ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'slot' => 'section_side_4x5'],
            ['key' => 'image_side', 'label' => 'Image side', 'type' => 'select', 'options' => ['left' => 'Left', 'right' => 'Right'], 'default' => 'right'],
            $button,
        ],
    ],
    'why_malaysia' => [
        'label' => 'Why Malaysia + map', 'icon' => 'map', 'thumb' => 'split',
        'desc' => 'Reasons with ticks on the left; an animated map of Malaysia with every university on the right.',
        'fields' => [
            ...$head,
            ['key' => 'points', 'label' => 'Reasons', 'type' => 'repeater', 'min' => 2, 'max' => 6, 'item' => 'Reason',
             'help' => 'Four or five reasons read best. Facts only.',
             'fields' => [
                ['key' => 'title', 'label' => 'Reason', 'type' => 'text', 'rule' => 'reason_title'],
                ['key' => 'text', 'label' => 'One-line explanation', 'type' => 'text', 'rule' => 'reason_text'],
             ]],
            $button,
            ['key' => 'images', 'label' => 'Student photos on the map', 'type' => 'repeater', 'min' => 0, 'max' => 4, 'item' => 'Photo',
             'help' => 'Up to 4. They change every few seconds with a soft fade.',
             'fields' => [['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'slot' => 'why_photo']]],
            ['key' => 'from', 'label' => 'Flight starts from', 'type' => 'text', 'rule' => 'photo_badge', 'half' => true, 'default' => 'Dhaka'],
            ['key' => 'map_note', 'label' => 'Map note', 'type' => 'text', 'rule' => 'map_note', 'half' => true,
             'help' => 'University dots come from each university\'s city (or its latitude/longitude if set). Edit them under Universities.'],
        ],
    ],
    'features' => [
        'label' => 'Feature cards', 'icon' => 'layout-grid', 'thumb' => 'cards',
        'desc' => 'Cards with an icon, a title and a line of text.',
        'fields' => [
            ...$head,
            ['key' => 'items', 'label' => 'Cards', 'type' => 'repeater', 'min' => 2, 'max' => 8, 'item' => 'Card',
             'fields' => [
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon'],
                ['key' => 'title', 'label' => 'Card title', 'type' => 'text', 'rule' => 'card_title'],
                ['key' => 'text', 'label' => 'Card text', 'type' => 'textarea', 'rule' => 'card_text'],
             ]],
            ['key' => 'columns', 'label' => 'Cards per row (desktop)', 'type' => 'select', 'options' => ['2' => '2', '3' => '3', '4' => '4'], 'default' => '4'],
            ['key' => 'closing', 'label' => 'Closing line', 'type' => 'text', 'rule' => 'footnote'],
            $button,
        ],
    ],
    'checklist' => [
        'label' => 'Checklist', 'icon' => 'list-checks', 'thumb' => 'list',
        'desc' => 'A list with check icons and an optional side box.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'items', 'label' => 'Checklist items', 'type' => 'repeater', 'min' => 2, 'max' => 12, 'item' => 'Item',
             'fields' => [['key' => 'text', 'label' => 'Item', 'type' => 'text', 'rule' => 'long_text']]],
            ['key' => 'side_title', 'label' => 'Side box title', 'type' => 'text', 'rule' => 'card_title'],
            ['key' => 'side_text', 'label' => 'Side box text', 'type' => 'textarea', 'rule' => 'section_intro'],
            $buttons,
        ],
    ],
    'faq' => [
        'label' => 'FAQ', 'icon' => 'circle-help', 'thumb' => 'faq',
        'desc' => 'Questions and answers in an accordion (with FAQ schema for Google).',
        'fields' => [
            ...$head,
            ['key' => 'items', 'label' => 'Questions', 'type' => 'repeater', 'min' => 1, 'max' => 20, 'item' => 'Question',
             'fields' => [
                ['key' => 'q', 'label' => 'Question', 'type' => 'text', 'rule' => 'faq_question'],
                ['key' => 'a', 'label' => 'Answer', 'type' => 'textarea', 'rule' => 'faq_answer'],
             ]],
            $button,
        ],
    ],
    'stats' => [
        'label' => 'Numbers', 'icon' => 'gauge', 'thumb' => 'stats',
        'desc' => 'Two to four real numbers with a label. Never invent results.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'items', 'label' => 'Numbers', 'type' => 'repeater', 'min' => 2, 'max' => 4, 'item' => 'Number',
             'fields' => [
                ['key' => 'value', 'label' => 'Number', 'type' => 'text', 'rule' => 'stat_value'],
                ['key' => 'label', 'label' => 'Label', 'type' => 'text', 'rule' => 'card_title'],
             ]],
            $foot,
        ],
    ],
    'facts' => [
        'label' => 'Key facts', 'icon' => 'badge-info', 'thumb' => 'facts',
        'desc' => 'A label–value list, e.g. Capital, Currency, Language.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'items', 'label' => 'Facts', 'type' => 'repeater', 'min' => 2, 'max' => 12, 'item' => 'Fact',
             'fields' => [
                ['key' => 'label', 'label' => 'Label', 'type' => 'text', 'rule' => 'fact_label'],
                ['key' => 'value', 'label' => 'Value', 'type' => 'text', 'rule' => 'short_text'],
             ]],
            $foot,
        ],
    ],
    'cta' => [
        'label' => 'Call-to-action band', 'icon' => 'megaphone', 'thumb' => 'cta',
        'desc' => 'A short title, one line and buttons. The global CTA band also appears above the footer.',
        'fields' => [
            ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rule' => 'cta_title', 'required' => true],
            ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'rule' => 'cta_text'],
            $buttons,
        ],
    ],
    'gallery' => [
        'label' => 'Photo gallery', 'icon' => 'image', 'thumb' => 'gallery', 'phase' => 6,
        'desc' => 'A grid of photos that open in a lightbox.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'items', 'label' => 'Photos', 'type' => 'repeater', 'min' => 2, 'max' => 12, 'item' => 'Photo',
             'fields' => [
                ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'slot' => 'gallery_4x3'],
                ['key' => 'caption', 'label' => 'Caption', 'type' => 'text', 'rule' => 'image_caption'],
             ]],
        ],
    ],
    'logos' => [
        'label' => 'University gallery ribbon', 'icon' => 'building-2', 'thumb' => 'logos',
        'desc' => 'A slow moving row of university cards: student photo, logo and name. Photos and logos come from each university (Universities > edit > Logo / Card photo).',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'speed', 'label' => 'Speed', 'type' => 'select', 'options' => ['slow' => 'Slow (recommended)', 'normal' => 'Normal'], 'default' => 'slow'],
            $button,
        ],
    ],
    'levels' => [
        'label' => 'Study levels', 'icon' => 'layers', 'thumb' => 'cards6',
        'desc' => 'The study level cards. Edit the levels themselves under Study Levels.',
        'fields' => [...$head, $foot, $button],
    ],
    'fields' => [
        'label' => 'Fields of study', 'icon' => 'compass', 'thumb' => 'tiles',
        'desc' => 'Image tiles for each field of study.',
        'fields' => [...$head, ['key' => 'cta_text', 'label' => 'Line above the button', 'type' => 'text', 'rule' => 'footnote'], $button],
    ],
    'process_preview' => [
        'label' => 'Process preview', 'icon' => 'route', 'thumb' => 'steps',
        'desc' => 'The study journey chat story. Step titles and texts come from Process Steps; the chat pictures are fixed.',
        'fields' => [...$head, $button],
    ],
    'process_timeline' => [
        'label' => 'Process timeline (full)', 'icon' => 'route', 'thumb' => 'steps',
        'desc' => 'The scroll-animated step-by-step timeline. Edit the steps under Process Steps.',
        'fields' => [
            ['key' => 'note', 'label' => 'Note under the timeline', 'type' => 'textarea', 'rule' => 'footnote', 'default' => 'Official admission and Student Pass decisions are made by universities and Malaysian authorities. We guide you through the process; approvals are not guaranteed.'],
            ['key' => 'wa_label', 'label' => 'WhatsApp button text (beside the counter)', 'type' => 'text', 'rule' => 'cta_label', 'default' => 'Chat on WhatsApp'],
        ],
    ],
    'blog_index' => [
        'label' => 'Blog posts list', 'icon' => 'newspaper', 'thumb' => 'cards',
        'desc' => 'Category chips, search, the featured post and all published posts with pages and “Load more”. Write posts under Blog.',
        'fields' => [
            ['key' => 'per_page', 'label' => 'Posts per page', 'type' => 'select', 'options' => ['10' => '10', '20' => '20', '30' => '30', '50' => '50'], 'default' => '20', 'help' => 'Newest posts first. Extra posts go on page 2, 3 and so on.'],
            ['key' => 'show_featured', 'label' => 'Show the featured post large at the top', 'type' => 'toggle', 'default' => true],
            ['key' => 'featured_post', 'label' => 'Featured post', 'type' => 'select', 'options' => $postOptions, 'default' => '', 'help' => 'The post shown large at the top of the blog. Leave on "Newest post" and the latest post takes this place automatically.'],
        ],
    ],
    'notices_index' => [
        'label' => 'Notices list', 'icon' => 'megaphone', 'thumb' => 'list',
        'desc' => 'All live notices, pinned first, with type tabs, search, pages and the Archived tab. Write notices under Notices.',
        'fields' => [
            ['key' => 'per_page', 'label' => 'Notices per page', 'type' => 'select', 'options' => ['10' => '10', '20' => '20', '30' => '30', '50' => '50'], 'default' => '20', 'help' => 'Pinned notices first, then the newest. Extra notices go on page 2, 3 and so on.'],
        ],
    ],
    'events_list' => [
        'label' => 'Events list', 'icon' => 'calendar', 'thumb' => 'list',
        'desc' => 'Upcoming events (notices of type Event) with “Remind me on WhatsApp”, then past events.',
        'fields' => [
            ['key' => 'show_past', 'label' => 'Show past events below', 'type' => 'toggle', 'default' => true],
        ],
    ],
    'universities_featured' => [
        'label' => 'Featured universities', 'icon' => 'graduation-cap', 'thumb' => 'cards',
        'desc' => 'University cards marked “featured”, in their featured order.',
        'fields' => [...$head, ['key' => 'count', 'label' => 'How many', 'type' => 'select', 'options' => ['3' => '3', '6' => '6', '9' => '9'], 'default' => '6'], $button],
    ],
    'universities_index' => [
        'label' => 'Universities with filters', 'icon' => 'building-2', 'thumb' => 'cards',
        'desc' => 'Every published university as cards, with instant search and filters by level, field and city. Edit the universities under Universities.',
        'fields' => [
            ['key' => 'footnote', 'label' => 'Disclaimer under the grid', 'type' => 'text', 'rule' => 'footnote'],
            ['key' => 'compare', 'label' => 'Show “Add to compare” on cards', 'type' => 'toggle', 'default' => true],
        ],
    ],
    'compare' => [
        'label' => 'Compare universities', 'icon' => 'git-compare', 'thumb' => 'facts',
        'desc' => 'Pick up to 3 universities and see their key facts side by side.',
        'fields' => [
            ['key' => 'empty_text', 'label' => 'Text before anything is picked', 'type' => 'textarea', 'rule' => 'section_intro'],
            ['key' => 'footnote', 'label' => 'Disclaimer', 'type' => 'text', 'rule' => 'footnote'],
        ],
    ],
    'support' => [
        'label' => 'Support grid', 'icon' => 'hand-helping', 'thumb' => 'split-list',
        'desc' => 'An image with a two-column list of support items.',
        'fields' => [
            ...$head,
            ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'slot' => 'section_side_4x5'],
            ['key' => 'items', 'label' => 'Support items', 'type' => 'repeater', 'min' => 2, 'max' => 8, 'item' => 'Item',
             'fields' => [
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon'],
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rule' => 'card_title'],
                ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'rule' => 'card_text'],
             ]],
            $foot,
        ],
    ],
    'extra_support' => [
        'label' => 'Link cards', 'icon' => 'heart-handshake', 'thumb' => 'cards4',
        'desc' => 'Cards with an icon, text and a link.',
        'fields' => [
            ...$head,
            ['key' => 'items', 'label' => 'Cards', 'type' => 'repeater', 'min' => 2, 'max' => 8, 'item' => 'Card',
             'fields' => [
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon'],
                ['key' => 'title', 'label' => 'Card title', 'type' => 'text', 'rule' => 'card_title'],
                ['key' => 'text', 'label' => 'Card text', 'type' => 'textarea', 'rule' => 'card_text'],
                ['key' => 'link', 'label' => 'Link', 'type' => 'link'],
             ]],
        ],
    ],
    'mosaic' => [
        'label' => 'Image mosaic', 'icon' => 'blocks', 'thumb' => 'mosaic',
        'desc' => 'Three or four photos in a mosaic beside a title and bullet points.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'images', 'label' => 'Photos', 'type' => 'repeater', 'min' => 3, 'max' => 4, 'item' => 'Photo',
             'fields' => [['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'slot' => 'mosaic_1x1']]],
            ['key' => 'points', 'label' => 'Bullet points', 'type' => 'repeater', 'min' => 0, 'max' => 6, 'item' => 'Point',
             'fields' => [['key' => 'text', 'label' => 'Point', 'type' => 'text', 'rule' => 'long_text']]],
            ['key' => 'closing', 'label' => 'Closing line', 'type' => 'text', 'rule' => 'footnote'],
        ],
    ],
    'latest' => [
        'label' => 'Latest notices & posts', 'icon' => 'newspaper', 'thumb' => 'latest',
        'desc' => 'The newest notices (pinned first) and blog posts.',
        'fields' => [
            $eyebrow, $title,
            ['key' => 'show_notices', 'label' => 'Show notices', 'type' => 'toggle', 'default' => true],
            ['key' => 'show_posts', 'label' => 'Show blog posts', 'type' => 'toggle', 'default' => true],
        ],
    ],
    'review_images' => [
        'label' => 'Student reviews (images)', 'icon' => 'star', 'thumb' => 'cards',
        'desc' => 'Review cards from real Abroadigo students, in a slider that moves by itself and can be dragged. Only use real reviews of Abroadigo. Until reviews are added it shows a "share your experience" card.',
        'fields' => [
            ...$head,
            ['key' => 'reviews', 'label' => 'Reviews', 'type' => 'repeater', 'min' => 0, 'max' => 12, 'item' => 'Review',
             'fields' => [
                ['key' => 'image', 'label' => 'Review image', 'type' => 'image', 'slot' => 'review_card'],
                ['key' => 'name', 'label' => 'Student name', 'type' => 'text', 'rule' => 'author_name'],
                ['key' => 'text', 'label' => 'Review text (as written in the image)', 'type' => 'textarea', 'rule' => 'review_alt', 'rows' => 4],
                ['key' => 'link', 'label' => 'Link to the original review (optional)', 'type' => 'link'],
             ]],
            ['key' => 'use_home', 'label' => 'If this list is empty, show the reviews added on the Home page', 'type' => 'toggle', 'default' => true],
            ['key' => 'speed', 'label' => 'Moves on every', 'type' => 'select', 'options' => ['4' => '4 seconds', '5' => '5 seconds', '7' => '7 seconds', '0' => 'Do not move by itself'], 'default' => '5'],
            ['key' => 'empty_title', 'label' => 'No reviews yet: card title', 'type' => 'text', 'rule' => 'card_title', 'help' => 'Shown only while there are no reviews.'],
            ['key' => 'empty_text', 'label' => 'No reviews yet: card text', 'type' => 'textarea', 'rule' => 'card_text', 'rows' => 2],
            ['key' => 'empty_button', 'label' => 'No reviews yet: button', 'type' => 'button'],
            $button,
        ],
    ],
    'blog_picks' => [
        'label' => 'Blog: 3 picked posts', 'icon' => 'newspaper', 'thumb' => 'cards',
        'desc' => 'Three blog posts you choose, as cards with their cover photos. An empty pick shows the newest post.',
        'fields' => [
            ...$head,
            ['key' => 'post_1', 'label' => 'First post', 'type' => 'select', 'options' => $postOptions, 'default' => ''],
            ['key' => 'post_2', 'label' => 'Second post', 'type' => 'select', 'options' => $postOptions, 'default' => ''],
            ['key' => 'post_3', 'label' => 'Third post', 'type' => 'select', 'options' => $postOptions, 'default' => ''],
            $button,
        ],
    ],
    'testimonials' => [
        'label' => 'Testimonials', 'icon' => 'quote', 'thumb' => 'cards',
        'desc' => 'Real student quotes. Stays hidden until at least 3 approved testimonials exist.',
        'fields' => [$eyebrow, $title],
    ],
    'team' => [
        'label' => 'Team', 'icon' => 'users', 'thumb' => 'cards4', 'phase' => 8,
        'desc' => 'Team members from Team. Hidden when there are none.',
        'fields' => $head,
    ],
    'contact_hero' => [
        'label' => 'Contact top', 'icon' => 'message-circle', 'thumb' => 'split', 'h1' => 'title',
        'desc' => 'Page title (H1), a short lead and three quick ways to reach us (WhatsApp, email, office from Settings → Contact), with a two-photo collage.',
        'fields' => [
            $eyebrow,
            ['key' => 'title', 'label' => 'Page title (H1)', 'type' => 'text', 'rule' => 'hero_title', 'required' => true],
            ['key' => 'lead', 'label' => 'Lead text', 'type' => 'textarea', 'rule' => 'intro_lead'],
            ['key' => 'image', 'label' => 'Main photo', 'type' => 'image', 'slot' => 'contact_main'],
            ['key' => 'image_small', 'label' => 'Small photo', 'type' => 'image', 'slot' => 'contact_small'],
            ['key' => 'badge_top', 'label' => 'Top badge', 'type' => 'text', 'rule' => 'photo_badge'],
            ['key' => 'badge_bottom', 'label' => 'Bottom badge', 'type' => 'text', 'rule' => 'photo_badge'],
        ],
    ],
    'map' => [
        'label' => 'Office & map', 'icon' => 'map-pin', 'thumb' => 'split',
        'desc' => 'Address, hours, WhatsApp and email (from Settings → Contact) with a Get directions button, beside a Google map that loads only when tapped.',
        'fields' => [
            ...$head,
            ['key' => 'image', 'label' => 'Office photo (optional)', 'type' => 'image', 'slot' => 'gallery_4x3', 'help' => 'A real photo of the office or building. Shown at the top of the address card.'],
        ],
    ],
    'contact_form' => [
        'label' => 'Consultation form', 'icon' => 'send', 'thumb' => 'form',
        'desc' => 'Left: title, "what happens next" steps and a WhatsApp card. Right: the full free-consultation form (leads go to Leads).',
        'fields' => [
            ...$head,
            ['key' => 'next_title', 'label' => 'Steps heading', 'type' => 'text', 'rule' => 'card_title', 'help' => 'Small heading above the steps, e.g. "What happens next".'],
            ['key' => 'steps', 'label' => 'What happens next', 'type' => 'repeater', 'min' => 0, 'max' => 4, 'item' => 'Step',
             'fields' => [
                ['key' => 'title', 'label' => 'Step title', 'type' => 'text', 'rule' => 'mini_step_title'],
                ['key' => 'text', 'label' => 'Step text', 'type' => 'textarea', 'rule' => 'mini_step_text', 'rows' => 2],
             ]],
            ['key' => 'show_wa_card', 'label' => 'Show the "chat on WhatsApp" card under the steps', 'type' => 'toggle', 'default' => true],
            ['key' => 'wa_title', 'label' => 'WhatsApp card title', 'type' => 'text', 'rule' => 'card_title'],
            ['key' => 'wa_text', 'label' => 'WhatsApp card text', 'type' => 'text', 'rule' => 'card_text', 'help' => 'The WhatsApp number from Settings is added after this text.'],
            ['key' => 'form_title', 'label' => 'Form title', 'type' => 'text', 'rule' => 'card_title'],
            ['key' => 'form_sub', 'label' => 'Form subtitle', 'type' => 'text', 'rule' => 'card_text'],
            ['key' => 'button_label', 'label' => 'Send button', 'type' => 'text', 'rule' => 'button_label'],
            ['key' => 'show_university', 'label' => 'Ask for a preferred university', 'type' => 'toggle', 'default' => true],
            ['key' => 'intakes', 'label' => '"When do you want to start?" options', 'type' => 'repeater', 'min' => 0, 'max' => 6, 'item' => 'Option',
             'help' => 'Choices in the start-time dropdown, e.g. an intake month and year. "Not sure yet" is always added. Leave empty to hide the question.',
             'fields' => [['key' => 'label', 'label' => 'Option', 'type' => 'text', 'rule' => 'intake_option']]],
            $foot,
        ],
    ],
];

$all = array_keys($types);
$content = ['page_header', 'rich_text', 'image_text', 'features', 'checklist', 'faq', 'stats', 'facts', 'cta', 'gallery'];

return [
    'types' => $types,
    // Which section types each page template may use (PLAN 10.4 "only types allowed for that template").
    'templates' => [
        'home'             => ['label' => 'Home page', 'types' => array_values(array_diff($all, ['page_header', 'map', 'universities_index', 'compare', 'process_timeline', 'blog_index', 'notices_index', 'events_list']))],
        'generic-sections' => ['label' => 'Page with sections', 'types' => array_values(array_diff($all, ['intro', 'slider', 'compare']))],
        'about'            => ['label' => 'About', 'types' => array_values(array_diff($all, ['slider']))],
        'contact'          => ['label' => 'Contact', 'types' => [...$content, 'contact_hero', 'map', 'contact_form', 'team', 'review_images']],
        'process'          => ['label' => 'Apply process', 'types' => [...$content, 'process_preview', 'process_timeline', 'extra_support', 'contact_form', 'review_images', 'blog_picks']],
        'legal'            => ['label' => 'Legal page', 'types' => ['page_header', 'rich_text']],
        'thank-you'        => ['label' => 'Thank-you page', 'types' => ['page_header', 'rich_text', 'cta']],
        'index'            => ['label' => 'Listing page', 'types' => ['page_header', 'rich_text', 'faq', 'cta', 'universities_index', 'levels', 'fields', 'compare', 'features', 'extra_support', 'blog_index', 'notices_index', 'events_list', 'latest']],
    ],
    // Recommended words of visible text per template (SEO checklist "word count").
    'min_words' => ['home' => 500, 'legal' => 400, 'thank-you' => 40, 'index' => 80, 'default' => 300],
];
