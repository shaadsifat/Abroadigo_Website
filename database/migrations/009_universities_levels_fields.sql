-- 009: Phase 6 — universities index sections, study-level / field / compare listing pages,
-- starter text for levels and fields (PLAN 6.5–6.8). Every seeded sentence is marked [DUMMY]
-- so the client reviews it; the public site hides the marker (pt() / rich()).
-- No fees, rankings, intake dates, cities or numbers are invented.

-- Universities page: better hero + the filterable grid
UPDATE page_sections SET data = '{"eyebrow": "Study in Malaysia", "title": "Universities in Malaysia", "lead": "Explore the universities we guide students to. Filter by study level and field, then ask a counsellor on WhatsApp which one fits your plan.", "image": null, "buttons": []}'
 WHERE section_type = 'page_header' AND page_id = (SELECT id FROM (SELECT id FROM pages WHERE slug = 'universities') x)
   AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.lead')) = '';
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'universities_index', 1, '{"footnote": "Information on each page is a summary for guidance. Please confirm current programmes, fees and requirements with the university or our counsellors.", "compare": true}'
  FROM pages WHERE slug = 'universities' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'universities_index');

-- Study levels index
INSERT IGNORE INTO pages (slug, template, title, status, is_system, published_at) VALUES ('study-levels', 'index', 'Study Levels', 'published', 1, NOW());
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'page_header', 0, '{"eyebrow": "Choose your path", "title": "Study levels in Malaysia", "lead": "From a foundation year to a PhD — see what each level involves, who it suits and which universities offer it.", "image": null, "buttons": []}'
  FROM pages WHERE slug = 'study-levels' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id);
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'levels', 1, '{"eyebrow": "", "title": "Pick the level that matches your plan", "intro": "Not sure where you fit? Share your last results on WhatsApp and a counsellor will explain your options.", "footnote": "Programme availability and eligibility vary by university.", "button": {"label": "Ask which level fits me", "style": "whatsapp", "link": {"type": "wa", "page": null, "path": "", "url": "", "text": "Hi Abroadigo, I would like help choosing the right study level in Malaysia.", "new_tab": true}}}'
  FROM pages WHERE slug = 'study-levels' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'levels');

-- Fields of study index
INSERT IGNORE INTO pages (slug, template, title, status, is_system, published_at) VALUES ('fields-of-study', 'index', 'Fields of Study', 'published', 1, NOW());
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'page_header', 0, '{"eyebrow": "Find your direction", "title": "Fields of study", "lead": "Start with what you love. Explore each field, example subjects and the universities that teach it.", "image": null, "buttons": []}'
  FROM pages WHERE slug = 'fields-of-study' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id);
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'fields', 1, '{"eyebrow": "", "title": "What excites you?", "intro": "", "cta_text": "Tell us your interests. We will help you shortlist relevant options.", "button": {"label": "Tell us your interests", "style": "whatsapp", "link": {"type": "wa", "page": null, "path": "", "url": "", "text": "Hi Abroadigo, I would like help choosing a field of study in Malaysia.", "new_tab": true}}}'
  FROM pages WHERE slug = 'fields-of-study' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'fields');

-- Compare page (noindex, PLAN 19.9)
INSERT INTO seo_meta (robots_index, robots_follow)
SELECT 0, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'compare');
INSERT IGNORE INTO pages (slug, template, title, status, is_system, seo_id, published_at)
SELECT 'compare', 'index', 'Compare Universities', 'published', 1, LAST_INSERT_ID(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'compare');
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'page_header', 0, '{"eyebrow": "Compare", "title": "Compare universities", "lead": "Put up to three universities side by side, then ask a counsellor about them on WhatsApp.", "image": null, "buttons": []}'
  FROM pages WHERE slug = 'compare' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id);
INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'compare', 1, '{"empty_text": "Choose up to three universities below, or tap “Add to compare” on any university card.", "footnote": "Facts come from each university page and are a summary for guidance. Fees and requirements change — confirm with us before you apply."}'
  FROM pages WHERE slug = 'compare' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'compare');

-- Study levels: starter text (general descriptions, no numbers beyond typical durations; all [DUMMY])
UPDATE programme_levels SET
  who_for = '[DUMMY] For students who have finished SSC/O Levels or HSC/A Levels and want a structured first step that leads into a bachelor’s degree.',
  typical_duration = '[DUMMY] Around 1 year',
  entry_requirements = '<p>[DUMMY] Usually a secondary school certificate with passes in relevant subjects, plus proof of English. Each university sets its own minimum grades.</p>',
  body = '<p>[DUMMY] A foundation programme prepares you for university-level study in a chosen area, such as business, science or engineering. It builds study skills, English and subject knowledge before your degree.</p>'
 WHERE slug = 'foundation' AND who_for IS NULL;
UPDATE programme_levels SET
  who_for = '[DUMMY] For students who want a practical, career-focused qualification, or a route into a related bachelor’s degree.',
  typical_duration = '[DUMMY] Around 2–3 years',
  entry_requirements = '<p>[DUMMY] Usually a secondary school certificate with passes in relevant subjects, plus proof of English. Requirements differ by programme.</p>',
  body = '<p>[DUMMY] Diplomas focus on applied skills for a specific field. Some universities allow diploma graduates to continue into a related degree.</p>'
 WHERE slug = 'diploma' AND who_for IS NULL;
UPDATE programme_levels SET
  who_for = '[DUMMY] For students who have completed HSC/A Levels, a foundation or a diploma and are ready to choose a major.',
  typical_duration = '[DUMMY] Around 3–4 years',
  entry_requirements = '<p>[DUMMY] Usually HSC/A Levels, a recognised foundation or a diploma, plus proof of English. Some programmes ask for specific subjects.</p>',
  body = '<p>[DUMMY] A bachelor’s degree is your first university degree. You choose a major, build knowledge in depth and prepare for work or further study.</p>'
 WHERE slug = 'bachelors' AND who_for IS NULL;
UPDATE programme_levels SET
  who_for = '[DUMMY] For graduates who want to specialise, change direction or strengthen their career profile.',
  typical_duration = '[DUMMY] Around 1–2 years',
  entry_requirements = '<p>[DUMMY] Usually a recognised bachelor’s degree in a related area and proof of English. Some programmes also look at work experience.</p>',
  body = '<p>[DUMMY] A master’s degree deepens your knowledge in one area, through coursework, research or a mix of both.</p>'
 WHERE slug = 'masters' AND who_for IS NULL;
UPDATE programme_levels SET
  who_for = '[DUMMY] For graduates — often with some work experience — who want to study management and leadership.',
  typical_duration = '[DUMMY] Around 1–2 years',
  entry_requirements = '<p>[DUMMY] Usually a recognised bachelor’s degree and proof of English. Many MBA programmes also ask for work experience.</p>',
  body = '<p>[DUMMY] An MBA covers the main areas of running an organisation, such as strategy, finance, marketing and people management.</p>'
 WHERE slug = 'mba' AND who_for IS NULL;
UPDATE programme_levels SET
  who_for = '[DUMMY] For master’s graduates who want to carry out original research with a supervisor.',
  typical_duration = '[DUMMY] Usually 3 years or more',
  entry_requirements = '<p>[DUMMY] Usually a relevant master’s degree, a research proposal and proof of English. Your CV and academic references also matter.</p>',
  body = '<p>[DUMMY] A PhD is a research degree. You plan and carry out an original study, then write it up as a thesis.</p>'
 WHERE slug = 'phd' AND who_for IS NULL;

-- Fields of study: example subjects and career directions (general lists, [DUMMY])
UPDATE study_fields SET
  body = '<p>[DUMMY] Business and management programmes teach how organisations work — from finance and marketing to people and strategy.</p>',
  example_subjects = '["[DUMMY] Accounting", "Finance", "Marketing", "International Business", "Human Resource Management", "Entrepreneurship"]',
  career_directions = '["[DUMMY] Marketing and sales", "Finance and accounting", "Business operations", "Starting your own business"]'
 WHERE slug = 'business-management' AND example_subjects IS NULL;
UPDATE study_fields SET
  body = '<p>[DUMMY] Computing and technology programmes cover software, data, networks and digital systems.</p>',
  example_subjects = '["[DUMMY] Computer Science", "Software Engineering", "Information Technology", "Data Science", "Cyber Security", "Artificial Intelligence"]',
  career_directions = '["[DUMMY] Software development", "Data and analytics", "IT support and networks", "Cyber security"]'
 WHERE slug = 'computing-technology' AND example_subjects IS NULL;
UPDATE study_fields SET
  body = '<p>[DUMMY] Engineering and science programmes combine maths, lab work and design to solve practical problems.</p>',
  example_subjects = '["[DUMMY] Mechanical Engineering", "Electrical and Electronic Engineering", "Civil Engineering", "Chemical Engineering", "Biotechnology", "Applied Sciences"]',
  career_directions = '["[DUMMY] Engineering and design", "Manufacturing and production", "Laboratory and research roles", "Technical consulting"]'
 WHERE slug = 'engineering-science' AND example_subjects IS NULL;
UPDATE study_fields SET
  body = '<p>[DUMMY] Creative and media programmes develop ideas, design skills and storytelling for screens, print and brands.</p>',
  example_subjects = '["[DUMMY] Graphic Design", "Media and Communication", "Film and Animation", "Interior Design", "Fashion Design", "Digital Media"]',
  career_directions = '["[DUMMY] Design studios", "Media and content", "Advertising and branding", "Freelance creative work"]'
 WHERE slug = 'creative-media' AND example_subjects IS NULL;
UPDATE study_fields SET
  body = '<p>[DUMMY] Hospitality and service programmes prepare you for hotels, tourism, events and food service.</p>',
  example_subjects = '["[DUMMY] Hospitality Management", "Tourism Management", "Culinary Arts", "Event Management"]',
  career_directions = '["[DUMMY] Hotels and resorts", "Travel and tourism", "Events", "Food and beverage"]'
 WHERE slug = 'hospitality-service' AND example_subjects IS NULL;
UPDATE study_fields SET
  body = '<p>[DUMMY] Postgraduate research is for students who want to investigate a question in depth through a master’s by research or a PhD.</p>',
  example_subjects = '["[DUMMY] Master’s by research", "PhD / Doctoral research", "Research methods"]',
  career_directions = '["[DUMMY] Academic and teaching roles", "Research organisations", "Policy and consulting"]'
 WHERE slug = 'postgraduate-research' AND example_subjects IS NULL;

-- Universities: card excerpts were seeded in 003; give each a [DUMMY] overview paragraph for the landing page.
UPDATE universities SET overview = CONCAT('<p>[DUMMY] ', name, ' is one of the universities Abroadigo guides students to in Malaysia. Ask us on WhatsApp about its programmes, entry requirements and next intake.</p>')
 WHERE overview IS NULL;
