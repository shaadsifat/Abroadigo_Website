-- About page (user request 2026-12-08): the home "about" intro first, then why us + how we work, then student reviews.
-- Facts only from content already on the site; no numbers, rankings or testimonials invented.
SET @about = (SELECT id FROM pages WHERE slug = 'about');
SET @home = (SELECT id FROM pages WHERE template = 'home' ORDER BY id LIMIT 1);
UPDATE page_sections SET is_visible = 0, sort_order = 20 WHERE page_id = @about AND section_type = 'page_header';

INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, data)
SELECT @about, 'intro', 0, 1, 'white', JSON_SET(data,
  '$.eyebrow', 'About Abroadigo Education',
  '$.title', 'We help students from Bangladesh study in Malaysia.')
FROM page_sections WHERE page_id = @home AND section_type = 'intro' LIMIT 1;

INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, data) VALUES
(@about, 'features', 1, 1, 'soft', JSON_OBJECT(
  'eyebrow', 'Why students choose us',
  'title', 'Honest guidance, one clear plan.',
  'intro', 'We focus on Malaysia and on you. Every recommendation starts from your results, your interests and your budget.',
  'columns', '3',
  'items', JSON_ARRAY(
    JSON_OBJECT('icon', 'message-circle', 'title', 'Free first consultation', 'text', 'Start on WhatsApp. A counsellor books a free session to understand your goals.'),
    JSON_OBJECT('icon', 'graduation-cap', 'title', 'Universities that fit you', 'text', 'We shortlist universities and programmes in Malaysia that match your profile. You choose.'),
    JSON_OBJECT('icon', 'file-check', 'title', 'Documents and visa, step by step', 'text', 'Application papers, Student Pass documents and the High Commission step, explained clearly.'),
    JSON_OBJECT('icon', 'plane-landing', 'title', 'Support after you land', 'text', 'Airport pickup, help finding accommodation and answers to everyday questions.'),
    JSON_OBJECT('icon', 'smartphone', 'title', 'Easy to reach', 'text', 'Most of our work happens on WhatsApp, so help is a message away.'),
    JSON_OBJECT('icon', 'map-pin', 'title', 'An office in Khulna', 'text', 'Visit us at Rupsha Plaza, K.D.A. Avenue, Khulna, to talk face to face.')
  ),
  'closing', '',
  'button', JSON_OBJECT('label', '', 'style', 'primary', 'link', JSON_OBJECT('type', 'none', 'url', '', 'page', NULL, 'path', '', 'text', '', 'new_tab', FALSE))
)),
(@about, 'image_text', 2, 1, 'white', JSON_OBJECT(
  'eyebrow', 'How we work',
  'title', 'You decide. We make sure you have the facts.',
  'body', '<p>You tell us your results, interests, budget and when you want to start. We shortlist options that fit, explain what each university asks for and guide every step of the application and Student Pass process.</p><p>Official admission and visa decisions are made by the universities and the Malaysian authorities. Our job is to help you prepare well, avoid mistakes and feel supported, from your first message to your first days on campus.</p>',
  'image', 10,
  'image_side', 'left',
  'button', JSON_OBJECT('label', 'See the Apply Process', 'style', 'secondary', 'link', JSON_OBJECT('type', 'page', 'url', '', 'page', (SELECT id FROM pages WHERE slug = 'process'), 'path', '', 'text', '', 'new_tab', FALSE))
)),
(@about, 'review_images', 3, 1, 'soft', JSON_OBJECT(
  'eyebrow', 'Student reviews',
  'title', 'Students we helped, in their own words.',
  'intro', 'Real reviews from students who planned their study in Malaysia with Abroadigo.',
  'reviews', JSON_ARRAY(), 'use_home', TRUE, 'speed', '5'
));

-- Home: reviews now always show (a "share your experience" card until reviews are added), so the blog becomes 07.
UPDATE page_sections SET data = JSON_SET(data, '$.eyebrow', '07 / Guides for students') WHERE page_id = @home AND section_type = 'blog_picks';
