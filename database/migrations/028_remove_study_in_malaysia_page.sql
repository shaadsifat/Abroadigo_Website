-- User request 2026-12-08: no separate /study-in-malaysia page. Its address (and the older ones that pointed to it)
-- go to the home page "Why Malaysia" section. Backup on the dev PC: storage/backups/before-removing-study-in-malaysia-2026-12-08.sql
SET @home = (SELECT id FROM pages WHERE template = 'home' ORDER BY id LIMIT 1);
UPDATE page_sections SET anchor = 'why-malaysia' WHERE page_id = @home AND section_type = 'why_malaysia';
-- The home "Learn more about studying in Malaysia" link pointed at the removed page.
UPDATE page_sections SET data = JSON_SET(data, '$.button', JSON_OBJECT('label', '', 'style', 'link',
    'link', JSON_OBJECT('type', 'none', 'url', '', 'page', NULL, 'path', '', 'text', '', 'new_tab', FALSE)))
  WHERE section_type = 'why_malaysia' AND JSON_EXTRACT(data, '$.button.link.page') = (SELECT id FROM (SELECT id FROM pages WHERE slug = 'study-in-malaysia') p);
UPDATE redirects SET to_url = '/#why-malaysia' WHERE to_url = '/study-in-malaysia';
INSERT INTO redirects (from_path, to_url, code, is_active)
SELECT '/study-in-malaysia', '/#why-malaysia', 301, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM redirects WHERE from_path = '/study-in-malaysia');
DELETE FROM page_sections WHERE page_id = (SELECT id FROM (SELECT id FROM pages WHERE slug = 'study-in-malaysia') p);
DELETE FROM pages WHERE slug = 'study-in-malaysia';
