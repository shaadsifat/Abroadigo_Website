-- Contact page (user request 2026-12-08): contact top with photos + quick ways to reach us, the free consultation
-- form (anchor #form, used by the header button), office & map, then student reviews.
SET @c = (SELECT id FROM pages WHERE slug = 'contact');
SET @home = (SELECT id FROM pages WHERE template = 'home' ORDER BY id LIMIT 1);
UPDATE pages SET title = 'Contact Us' WHERE id = @c;
UPDATE page_sections SET is_visible = 0, sort_order = 20 WHERE page_id = @c AND section_type = 'page_header';
INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, anchor, data) VALUES
(@c, 'contact_hero', 0, 1, 'white', '', JSON_OBJECT(
  'eyebrow', 'Contact us',
  'title', 'Let''s plan your study in Malaysia together.',
  'lead', 'Message us on WhatsApp, send an email or visit our office in Khulna. Tell us about your results and goals, and a counsellor will help you plan your next steps. The first consultation is free.',
  'image', 9, 'image_small', 7,
  'badge_top', 'We reply on WhatsApp', 'badge_bottom', 'Bangladesh to Malaysia'
));
INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, anchor, data)
SELECT @c, 'contact_form', 1, 1, 'soft', 'form', JSON_SET(data, '$.eyebrow', 'Free consultation')
FROM page_sections WHERE page_id = @home AND section_type = 'contact_form' LIMIT 1;
INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, anchor, data) VALUES
(@c, 'map', 2, 1, 'white', '', JSON_OBJECT(
  'eyebrow', 'Our office', 'title', 'Come and meet us in Khulna.',
  'intro', 'Prefer to talk face to face? Visit us during office hours. Message us on WhatsApp first so a counsellor is ready for you.',
  'image', NULL
)),
(@c, 'review_images', 3, 1, 'soft', '', JSON_OBJECT(
  'eyebrow', 'Student reviews', 'title', 'Students we helped, in their own words.',
  'intro', 'Real reviews from students who planned their study in Malaysia with Abroadigo.',
  'reviews', JSON_ARRAY(), 'use_home', TRUE, 'speed', '5'
));
