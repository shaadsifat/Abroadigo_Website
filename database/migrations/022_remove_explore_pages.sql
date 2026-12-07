-- User request 2026-12-08: the Study in Malaysia menu has no "Explore" group; its extra pages are removed.
-- Backup on the dev PC: storage/backups/before-removing-explore-pages-2026-12-08.sql
INSERT INTO redirects (from_path, to_url, code, is_active)
SELECT x.p, '/study-in-malaysia', 301, 1 FROM (SELECT '/life-in-malaysia' p UNION SELECT '/checklist') x
WHERE NOT EXISTS (SELECT 1 FROM redirects r WHERE r.from_path = x.p);
DELETE FROM page_sections WHERE page_id IN (SELECT id FROM (SELECT id FROM pages WHERE slug IN ('life-in-malaysia', 'checklist')) p);
DELETE FROM pages WHERE slug IN ('life-in-malaysia', 'checklist');
