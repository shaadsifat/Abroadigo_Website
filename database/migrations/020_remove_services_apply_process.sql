-- User request 2026-12-08: no Services section of the site (the help is covered by the Apply Process);
-- "Our Process" becomes "Apply Process" = page header + the picture story + the consultation form.
-- A data backup was taken before this ran (storage/backups/before-removing-services-2026-12-08.sql on the dev PC).

-- Old service URLs keep working: 301 to the Apply Process page.
INSERT INTO redirects (from_path, to_url, code, is_active)
SELECT '/services', '/process', 301, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM redirects WHERE from_path = '/services');
INSERT INTO redirects (from_path, to_url, code, is_active)
SELECT CONCAT('/services/', s.slug), '/process', 301, 1 FROM services s
WHERE NOT EXISTS (SELECT 1 FROM redirects r WHERE r.from_path = CONCAT('/services/', s.slug));

DELETE FROM seo_meta WHERE id IN (SELECT seo_id FROM (SELECT seo_id FROM services WHERE seo_id IS NOT NULL) x);
DELETE FROM revisions WHERE entity_type = 'service';
DELETE FROM media_usage WHERE entity_type = 'service';
DELETE FROM faqs WHERE scope_type = 'service';
DELETE FROM page_sections WHERE page_id = (SELECT id FROM (SELECT id FROM pages WHERE slug = 'services') p);
DELETE FROM pages WHERE slug = 'services';
-- Link-card sections whose cards all point at service pages.
DELETE FROM page_sections WHERE section_type = 'extra_support' AND data LIKE '%/services/%';
DROP TABLE IF EXISTS services;

-- Apply Process page.
SET @pid = (SELECT id FROM pages WHERE slug = 'process');
UPDATE pages SET title = 'Apply Process' WHERE id = @pid;
UPDATE page_sections SET data = JSON_SET(data,
    '$.title', 'Apply Process',
    '$.eyebrow', 'How to apply',
    '$.lead', 'Eleven clear steps from your first WhatsApp message to studying in Malaysia. Scroll through the story, then send us your details.')
  WHERE page_id = @pid AND section_type = 'page_header';
UPDATE page_sections SET is_visible = 0 WHERE page_id = @pid AND section_type NOT IN ('page_header');
INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, data)
SELECT @pid, 'process_preview', 1, 1, 'white', JSON_SET(JSON_REMOVE(data, '$.button'), '$.eyebrow', 'Your study journey')
FROM page_sections WHERE page_id = 1 AND section_type = 'process_preview' LIMIT 1;
INSERT INTO page_sections (page_id, section_type, sort_order, is_visible, background, data)
SELECT @pid, 'contact_form', 2, 1, 'soft', JSON_SET(data, '$.eyebrow', 'Free consultation')
FROM page_sections WHERE page_id = 1 AND section_type = 'contact_form' LIMIT 1;
UPDATE page_sections SET sort_order = sort_order + 10 WHERE page_id = @pid AND is_visible = 0;
