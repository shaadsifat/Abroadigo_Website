-- Phase 8: blog (posts, categories, tags, authors), notices and events (PLAN 6.12, 6.13, 10.7, 10.8, 19.8, 19.9)

-- ---------------------------------------------------------------- Columns the shared entity editor needs
ALTER TABLE post_categories
  ADD COLUMN page_title VARCHAR(65) NULL AFTER name,
  ADD COLUMN intro MEDIUMTEXT NULL,
  ADD COLUMN banner_media_id INT UNSIGNED NULL,
  ADD COLUMN featured_post_id INT UNSIGNED NULL,
  ADD COLUMN bottom_text MEDIUMTEXT NULL,
  ADD COLUMN icon VARCHAR(40) NULL,
  ADD COLUMN is_visible TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN created_by INT UNSIGNED NULL, ADD COLUMN updated_by INT UNSIGNED NULL,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE authors
  ADD COLUMN role_title VARCHAR(80) NULL AFTER name,
  ADD COLUMN sort_order SMALLINT DEFAULT 0,
  ADD COLUMN is_visible TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN seo_id INT UNSIGNED NULL,
  ADD COLUMN created_by INT UNSIGNED NULL, ADD COLUMN updated_by INT UNSIGNED NULL,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE tags
  ADD COLUMN description VARCHAR(200) NULL,
  ADD COLUMN is_indexed TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN sort_order SMALLINT DEFAULT 0,
  ADD COLUMN is_visible TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN seo_id INT UNSIGNED NULL,
  ADD COLUMN created_by INT UNSIGNED NULL, ADD COLUMN updated_by INT UNSIGNED NULL,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE posts
  ADD COLUMN sort_order SMALLINT DEFAULT 0,
  ADD COLUMN cover_caption VARCHAR(160) NULL AFTER cover_media_id,
  MODIFY body MEDIUMTEXT COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE notices
  ADD COLUMN sort_order SMALLINT DEFAULT 0,
  ADD COLUMN event_ends_at DATETIME NULL AFTER event_starts_at;

ALTER TABLE faqs MODIFY scope_type ENUM('global','university','service','level','field','post','post_category') NOT NULL DEFAULT 'global';

-- ---------------------------------------------------------------- Blog categories (PLAN 6.13 seed list)
INSERT IGNORE INTO post_categories (slug, name, description, icon, sort_order) VALUES
 ('study-guides', 'Study Guides', 'Step-by-step guides to choosing, applying and starting your studies in Malaysia.', 'book-open', 1),
 ('visa-documents', 'Visa & Documents', 'Student Pass, document checklists and the embassy step, explained simply.', 'stamp', 2),
 ('life-in-malaysia', 'Life in Malaysia', 'Housing, food, transport and everyday life as a student in Malaysia.', 'house', 3),
 ('universities', 'Universities', 'How to compare Malaysian universities and pick the right one for you.', 'building-2', 4),
 ('scholarships', 'Scholarships', 'Where to look for scholarships and how to prepare a strong application.', 'award', 5),
 ('student-tips', 'Student Tips', 'Practical tips from counsellors for studying well and settling in.', 'lightbulb', 6);

UPDATE post_categories SET intro = CONCAT('<p>[DUMMY] ', description, ' Written by Abroadigo counsellors for students from Bangladesh — ask us anything on WhatsApp.</p>') WHERE intro IS NULL;

INSERT INTO authors (name, slug, role_title, bio, sort_order)
SELECT 'Abroadigo Team', 'abroadigo-team', 'Student counsellors', '[DUMMY] The Abroadigo Education counselling team in Khulna helps students from Bangladesh choose, apply and settle into universities in Malaysia.', 1
 WHERE NOT EXISTS (SELECT 1 FROM authors WHERE slug = 'abroadigo-team');

INSERT IGNORE INTO tags (slug, name) VALUES ('documents', 'Documents'), ('first-week', 'First week'), ('choosing-a-university', 'Choosing a university'), ('budget', 'Budget');

-- ---------------------------------------------------------------- Placeholder posts (the client replaces them)
INSERT INTO posts (slug, title, excerpt, body, category_id, author_id, reading_minutes, is_featured, status, published_at, sort_order)
SELECT 'how-to-choose-a-university-in-malaysia', '[DUMMY] How to choose a university in Malaysia: 7 questions to ask',
 '[DUMMY] Rankings are only one part of the picture. These questions help you compare universities on what matters for you.',
 '<p>[DUMMY] Choosing a university is a big decision. Before you compare names, write down what you want from the next few years: the subject, the kind of campus, and your budget.</p><h2>Start with your subject</h2><p>[DUMMY] Look at the programme first, not the university. Read the modules for each year and check that the course really covers what you want to study.</p><h3>Check the entry requirements</h3><p>[DUMMY] Every university sets its own requirements. Compare them with your results and ask us if you are not sure.</p><h2>Think about the city and campus</h2><p>[DUMMY] Some campuses are in the city centre, others in quieter suburbs. Think about transport, housing and the student community.</p><h2>Plan your budget honestly</h2><p>[DUMMY] Ask the university for its current fees and add accommodation, food, transport and insurance. We help you build a simple monthly budget.</p><h3>Ask about intakes</h3><p>[DUMMY] Universities have different intake months. Choose an intake that gives you time to prepare your documents.</p><h2>Talk to a counsellor</h2><p>[DUMMY] Send us your results and your shortlist on WhatsApp — we will help you compare the options side by side.</p>',
 (SELECT id FROM post_categories WHERE slug = 'universities'), (SELECT id FROM authors WHERE slug = 'abroadigo-team'), 2, 1, 'published', NOW() - INTERVAL 2 DAY, 1
 WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'how-to-choose-a-university-in-malaysia');

INSERT INTO posts (slug, title, excerpt, body, category_id, author_id, reading_minutes, status, published_at, sort_order)
SELECT 'documents-to-prepare-before-you-apply', '[DUMMY] Documents to prepare before you apply',
 '[DUMMY] A simple starter list of the documents most applications ask for — so you are ready when you find the right course.',
 '<p>[DUMMY] Most universities ask for similar documents. Preparing them early saves weeks later.</p><h2>Academic documents</h2><ul><li>[DUMMY] Certificates and transcripts</li><li>[DUMMY] English translations where needed</li></ul><h2>Identity documents</h2><p>[DUMMY] A passport valid for your whole study period is usually needed. Check the expiry date now.</p><h2>English language</h2><p>[DUMMY] Some programmes ask for an English test result. Ask us which test your chosen university accepts.</p><h2>Next steps</h2><p>[DUMMY] Send us photos of your documents on WhatsApp and we will check them with you.</p>',
 (SELECT id FROM post_categories WHERE slug = 'visa-documents'), (SELECT id FROM authors WHERE slug = 'abroadigo-team'), 2, 'published', NOW() - INTERVAL 6 DAY, 2
 WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'documents-to-prepare-before-you-apply');

INSERT INTO posts (slug, title, excerpt, body, category_id, author_id, reading_minutes, status, published_at, sort_order)
SELECT 'your-first-week-in-malaysia', '[DUMMY] Your first week in Malaysia: a simple plan',
 '[DUMMY] Landing in a new country is exciting and busy. Here is a calm plan for your first seven days.',
 '<p>[DUMMY] Your first week sets the tone for your studies. Keep it simple and do one thing at a time.</p><h2>Day 1–2: arrive and rest</h2><p>[DUMMY] Get to your accommodation, unpack and rest. Let your family know you arrived safely.</p><h2>Day 3–4: the basics</h2><p>[DUMMY] Get a local SIM card, find the nearest grocery shop and learn your route to campus.</p><h2>Day 5–7: campus</h2><p>[DUMMY] Complete registration, attend orientation and meet other students.</p>',
 (SELECT id FROM post_categories WHERE slug = 'life-in-malaysia'), (SELECT id FROM authors WHERE slug = 'abroadigo-team'), 1, 'published', NOW() - INTERVAL 12 DAY, 3
 WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'your-first-week-in-malaysia');

INSERT INTO posts (slug, title, excerpt, body, category_id, author_id, reading_minutes, status, published_at, sort_order)
SELECT 'make-a-student-budget', '[DUMMY] How to make a simple monthly student budget',
 '[DUMMY] A budget does not have to be complicated. Four lines and one rule will keep you on track.',
 '<p>[DUMMY] A simple budget helps you enjoy student life without money stress.</p><h2>List your fixed costs</h2><p>[DUMMY] Rent, phone and transport are usually the same every month.</p><h2>Plan your daily costs</h2><p>[DUMMY] Food and small expenses change week to week — set a weekly limit.</p><h2>Keep a small reserve</h2><p>[DUMMY] Put a little aside every month for surprises.</p>',
 (SELECT id FROM post_categories WHERE slug = 'student-tips'), (SELECT id FROM authors WHERE slug = 'abroadigo-team'), 1, 'published', NOW() - INTERVAL 20 DAY, 4
 WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'make-a-student-budget');

INSERT IGNORE INTO post_tags (post_id, tag_id)
SELECT p.id, t.id FROM posts p JOIN tags t ON
  (p.slug = 'how-to-choose-a-university-in-malaysia' AND t.slug IN ('choosing-a-university', 'budget'))
  OR (p.slug = 'documents-to-prepare-before-you-apply' AND t.slug = 'documents')
  OR (p.slug = 'your-first-week-in-malaysia' AND t.slug = 'first-week')
  OR (p.slug = 'make-a-student-budget' AND t.slug = 'budget');

-- ---------------------------------------------------------------- Placeholder notices
INSERT INTO notices (slug, title, type, excerpt, body, is_pinned, status, published_at, sort_order)
SELECT 'welcome-to-the-new-website', '[DUMMY] Welcome to our new website', 'general',
 '[DUMMY] Notices about intakes, deadlines and office hours will appear here.',
 '<p>[DUMMY] This is where Abroadigo Education posts short official announcements: intake openings, document deadlines, office closures and seminars.</p><p>Questions? Message us on WhatsApp.</p>',
 1, 'published', NOW() - INTERVAL 1 DAY, 1
 WHERE NOT EXISTS (SELECT 1 FROM notices WHERE slug = 'welcome-to-the-new-website');

INSERT INTO notices (slug, title, type, excerpt, body, event_starts_at, event_ends_at, event_location, status, published_at, sort_order)
SELECT 'study-in-malaysia-info-session', '[DUMMY] Free “Study in Malaysia” info session', 'event',
 '[DUMMY] Meet our counsellors and ask your questions about universities, documents and the Student Pass.',
 '<p>[DUMMY] Join a free session at our office in Khulna. Bring your questions and your results if you have them.</p>',
 DATE_FORMAT(NOW() + INTERVAL 14 DAY, '%Y-%m-%d 16:00:00'), DATE_FORMAT(NOW() + INTERVAL 14 DAY, '%Y-%m-%d 17:30:00'),
 'Rupsha Plaza (7th Floor), K.D.A. Avenue, Khulna', 'published', NOW() - INTERVAL 3 DAY, 2
 WHERE NOT EXISTS (SELECT 1 FROM notices WHERE slug = 'study-in-malaysia-info-session');

INSERT INTO notices (slug, title, type, excerpt, body, status, published_at, sort_order)
SELECT 'documents-checklist-reminder', '[DUMMY] Reminder: prepare your documents early', 'deadline',
 '[DUMMY] Start collecting certificates and passport copies before your chosen intake.',
 '<p>[DUMMY] Preparing documents takes time. Start early and send us copies on WhatsApp so we can check them with you.</p>',
 'published', NOW() - INTERVAL 9 DAY, 3
 WHERE NOT EXISTS (SELECT 1 FROM notices WHERE slug = 'documents-checklist-reminder');

INSERT INTO notices (slug, title, type, excerpt, body, status, published_at, expires_at, sort_order)
SELECT 'office-closed-holiday', '[DUMMY] Office closed for a public holiday', 'office',
 '[DUMMY] Our office was closed for a public holiday. WhatsApp messages were answered the next working day.',
 '<p>[DUMMY] Our office was closed for a public holiday.</p>',
 'published', NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 30 DAY, 4
 WHERE NOT EXISTS (SELECT 1 FROM notices WHERE slug = 'office-closed-holiday');

-- ---------------------------------------------------------------- Pages: blog, notices, events
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'blog_index', 1, '{"per_page": "9", "show_featured": true}'
  FROM pages WHERE slug = 'blog' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'blog_index');
UPDATE page_sections s JOIN pages p ON p.id = s.page_id
   SET s.data = '{"eyebrow": "Blog", "title": "Guides for studying in Malaysia", "lead": "Honest, practical guides from our counsellors — choosing a university, documents, the Student Pass and life in Malaysia.", "image": null, "buttons": []}'
 WHERE p.slug = 'blog' AND s.section_type = 'page_header' AND JSON_UNQUOTE(JSON_EXTRACT(s.data, '$.lead')) = '';

INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'notices_index', 1, '{"per_page": "15"}'
  FROM pages WHERE slug = 'notices' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'notices_index');
UPDATE page_sections s JOIN pages p ON p.id = s.page_id
   SET s.data = '{"eyebrow": "Notices", "title": "Notices & announcements", "lead": "Intake openings, deadlines, office hours and events from Abroadigo Education.", "image": null, "buttons": []}'
 WHERE p.slug = 'notices' AND s.section_type = 'page_header' AND JSON_UNQUOTE(JSON_EXTRACT(s.data, '$.lead')) = '';

INSERT INTO pages (slug, template, title, status, is_system, published_at)
SELECT 'events', 'index', 'Events & Seminars', 'published', 1, NOW() WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'events');
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'page_header', 0, '{"eyebrow": "Events", "title": "Events & seminars", "lead": "Free info sessions and seminars about studying in Malaysia. Ask us on WhatsApp to save your place.", "image": null, "buttons": []}'
  FROM pages WHERE slug = 'events' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'page_header');
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'events_list', 1, '{"show_past": true}'
  FROM pages WHERE slug = 'events' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'events_list');
