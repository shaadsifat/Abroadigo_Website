<?php

declare(strict_types=1);

/**
 * Image slots (PLAN 12.3). Every image field in the admin names one slot.
 *   ratio      [w, h] or null (free)            min / rec   [w, h] minimum and recommended source size
 *   widths     generated widths (never upscaled) sizes      the <img sizes> attribute
 *   mobile     optional art-directed crop for < 768 px: [ratio, widths, min]
 *   kind       photo | logo (logo: keeps alpha, also PNG) | social (JPG only)
 *   tip        shown in the info box under the field
 *   people     true when the slot usually shows people → face-safe guide is stressed
 */
return [
    'logo_header' => ['label' => 'Site logo', 'ratio' => null, 'min' => [600, 140], 'rec' => [1200, 285], 'widths' => [160, 240, 320, 480],
        'sizes' => '(max-width:767px) 150px, 190px', 'kind' => 'logo', 'tip' => 'PNG with a transparent background works best.'],
    'logo_white' => ['label' => 'Footer logo (white)', 'ratio' => null, 'min' => [600, 140], 'rec' => [1200, 285], 'widths' => [160, 240, 320, 480],
        'sizes' => '200px', 'kind' => 'logo', 'tip' => 'White logo on a transparent background.'],
    'hero_slide' => ['label' => 'Home slider (desktop)', 'ratio' => [8, 3], 'min' => [1600, 600], 'rec' => [1920, 720], 'widths' => [640, 960, 1280, 1600, 1920, 2560],
        'sizes' => '100vw', 'kind' => 'photo', 'people' => true,
        'mobile' => ['ratio' => [4, 5], 'widths' => [360, 540, 720, 1080], 'min' => [720, 900]],
        'tip' => 'Keep faces in the middle third — phones show a separate 4:5 crop.'],
    'hero_slide_mobile' => ['label' => 'Home slider (mobile)', 'ratio' => [4, 5], 'min' => [720, 900], 'rec' => [1080, 1350], 'widths' => [360, 540, 720, 1080],
        'sizes' => '100vw', 'kind' => 'photo', 'people' => true,
        'tip' => 'Text inside a wide desktop banner becomes tiny on phones — upload a mobile version.'],
    'popup_1x1' => ['label' => 'Popup image', 'ratio' => [1, 1], 'min' => [600, 600], 'rec' => [1080, 1080], 'widths' => [320, 480, 640, 1080],
        'sizes' => 'min(88vw, 480px)', 'kind' => 'photo'],
    'category_banner' => ['label' => 'Blog category banner', 'ratio' => [16, 5], 'min' => [1600, 500], 'rec' => [1920, 600], 'widths' => [640, 1024, 1600, 1920],
        'sizes' => '100vw', 'kind' => 'photo', 'tip' => 'Wide strips are for scenery only — no people (faces would be cut).'],
    'page_banner' => ['label' => 'Page banner', 'ratio' => [16, 5], 'min' => [1600, 500], 'rec' => [1920, 600], 'widths' => [640, 1024, 1600, 1920],
        'sizes' => '100vw', 'kind' => 'photo', 'tip' => 'Wide strips are for scenery only — no people (faces would be cut).'],
    'page_hero' => ['label' => 'Page hero image', 'ratio' => [4, 3], 'min' => [1200, 900], 'rec' => [1600, 1200], 'widths' => [480, 768, 1200, 1600],
        'sizes' => '(max-width:1023px) 100vw, 40vw', 'kind' => 'photo', 'people' => true],
    'uni_cover' => ['label' => 'University cover', 'ratio' => [21, 9], 'min' => [2100, 900], 'rec' => [2940, 1260], 'widths' => [640, 1024, 1440, 1920, 2560],
        'sizes' => '100vw', 'kind' => 'photo', 'people' => true,
        'mobile' => ['ratio' => [4, 3], 'widths' => [480, 768, 1080], 'min' => [1080, 810]],
        'tip' => 'Campus building photos work best. Phones show a separate 4:3 crop.'],
    'uni_card' => ['label' => 'University card', 'ratio' => [16, 9], 'min' => [800, 450], 'rec' => [1200, 675], 'widths' => [400, 640, 800, 1200],
        'sizes' => '(max-width:767px) 100vw, (max-width:1279px) 50vw, 400px', 'kind' => 'photo'],
    'uni_logo' => ['label' => 'University logo', 'ratio' => [1, 1], 'min' => [300, 300], 'rec' => [600, 600], 'widths' => [64, 128, 256],
        'sizes' => '64px', 'kind' => 'logo', 'tip' => 'Transparent PNG recommended.'],
    'gallery_4x3' => ['label' => 'Gallery photo', 'ratio' => [4, 3], 'min' => [1200, 900], 'rec' => [1600, 1200], 'widths' => [400, 800, 1200, 1600],
        'sizes' => '(max-width:767px) 50vw, 25vw', 'kind' => 'photo', 'people' => true],
    'card_16x9' => ['label' => 'Card / cover image', 'ratio' => [16, 9], 'min' => [1200, 675], 'rec' => [1600, 900], 'widths' => [400, 640, 960, 1600],
        'sizes' => '(max-width:767px) 100vw, (max-width:1279px) 50vw, 400px', 'kind' => 'photo', 'people' => true],
    'field_tile_4x5' => ['label' => 'Field of study page photo', 'ratio' => [4, 5], 'min' => [800, 1000], 'rec' => [1200, 1500], 'widths' => [360, 600, 900, 1200],
        'sizes' => '(max-width:767px) 50vw, 33vw', 'kind' => 'photo', 'people' => true, 'tip' => 'Shown on the field page next to the title. Keep every head inside the frame.'],
    'field_card' => ['label' => 'Field of study home photo', 'ratio' => [4, 3], 'min' => [800, 600], 'rec' => [1200, 900], 'widths' => [320, 480, 640, 800],
        'sizes' => '(max-width:599px) 92vw, (max-width:1023px) 45vw, 380px', 'kind' => 'photo', 'people' => true,
        'tip' => 'Real students in this field. Shown at the top of the home page card; a small icon sits on the lower left corner, so keep faces centre and every head inside the frame.'],
    'review_card' => ['label' => 'Student review card', 'ratio' => [9, 8], 'min' => [720, 640], 'rec' => [1080, 960], 'widths' => [360, 540, 720, 1080],
        'sizes' => '(max-width:639px) 84vw, (max-width:1023px) 46vw, 370px', 'kind' => 'photo',
        'tip' => 'A screenshot or designed card of a real review of Abroadigo (e.g. from Google). Keep all of its text inside the frame.'],
    'level_card' => ['label' => 'Study level card photo', 'ratio' => [4, 3], 'min' => [800, 600], 'rec' => [1200, 900], 'widths' => [320, 480, 640, 800],
        'sizes' => '(max-width:599px) 92vw, (max-width:1023px) 45vw, 300px', 'kind' => 'photo', 'people' => true,
        'tip' => 'Students who fit this level. Sits on the right of the home card and fades into it on the left, so keep people centre or right and every head inside the frame.'],
    'why_photo' => ['label' => 'Why Malaysia: student photo', 'ratio' => [4, 3], 'min' => [800, 600], 'rec' => [1200, 900], 'widths' => [320, 480, 640, 960],
        'sizes' => '(max-width:767px) 40vw, 220px', 'kind' => 'photo', 'people' => true, 'tip' => 'A student in Malaysia. Sits on the top corner of the map card. Keep the whole head inside the frame.'],
    'intro_main' => ['label' => 'Home intro: main photo', 'ratio' => [4, 3], 'min' => [1200, 900], 'rec' => [1600, 1200], 'widths' => [480, 720, 960, 1200, 1600],
        'sizes' => '(max-width:1023px) 92vw, 560px', 'kind' => 'photo', 'people' => true, 'tip' => 'Students should be the focus. Keep every head fully inside the frame.'],
    'intro_small' => ['label' => 'Home intro: small photo', 'ratio' => [6, 5], 'min' => [720, 600], 'rec' => [960, 800], 'widths' => [320, 480, 720, 960],
        'sizes' => '(max-width:1023px) 45vw, 260px', 'kind' => 'photo', 'people' => true, 'tip' => 'Sits over the bottom-left corner of the main photo. Pick a close, friendly shot.'],
    'section_side_4x5' => ['label' => 'Section side image', 'ratio' => [4, 5], 'min' => [900, 1125], 'rec' => [1200, 1500], 'widths' => [480, 720, 960, 1200],
        'sizes' => '(max-width:1023px) 100vw, 40vw', 'kind' => 'photo', 'people' => true],
    'mosaic_1x1' => ['label' => 'Mosaic (square)', 'ratio' => [1, 1], 'min' => [800, 800], 'rec' => [1200, 1200], 'widths' => [400, 800, 1200],
        'sizes' => '(max-width:767px) 50vw, 25vw', 'kind' => 'photo', 'people' => true],
    'mosaic_3x4' => ['label' => 'Mosaic (portrait)', 'ratio' => [3, 4], 'min' => [800, 1067], 'rec' => [1200, 1600], 'widths' => [400, 800, 1200],
        'sizes' => '(max-width:767px) 50vw, 25vw', 'kind' => 'photo', 'people' => true],
    'team_1x1' => ['label' => 'Team photo', 'ratio' => [1, 1], 'min' => [600, 600], 'rec' => [800, 800], 'widths' => [160, 320, 640],
        'sizes' => '160px', 'kind' => 'photo', 'people' => true, 'tip' => 'Head and shoulders with space above the head.'],
    'author_1x1' => ['label' => 'Author photo', 'ratio' => [1, 1], 'min' => [300, 300], 'rec' => [400, 400], 'widths' => [64, 128],
        'sizes' => '48px', 'kind' => 'photo', 'people' => true],
    'og_image' => ['label' => 'Social share image', 'ratio' => [1200, 630], 'min' => [1200, 630], 'rec' => [1200, 630], 'widths' => [1200],
        'sizes' => '', 'kind' => 'social', 'tip' => 'Shown when a link is shared on Facebook or WhatsApp. Output is JPG (social networks need it).'],
    'inline_post' => ['label' => 'Image in article', 'ratio' => null, 'min' => [800, 1], 'rec' => [1600, 1], 'widths' => [480, 800, 1200, 1600],
        'sizes' => '(max-width:767px) 100vw, 720px', 'kind' => 'photo'],
];
