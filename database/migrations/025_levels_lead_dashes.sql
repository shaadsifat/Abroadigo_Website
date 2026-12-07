-- Study Levels page lead (user request 2026-12-08): no foundation level any more; and no long dashes in any section text.
UPDATE page_sections SET data = JSON_SET(data, '$.lead', 'From a diploma to a PhD, see what each level involves, who it suits and how we help you get there.')
  WHERE section_type = 'page_header' AND page_id = (SELECT id FROM (SELECT id FROM pages WHERE slug = 'study-levels') p);
UPDATE page_sections SET data = REPLACE(REPLACE(REPLACE(REPLACE(data, ' — ', ' - '), '—', '-'), ' – ', ' - '), '–', '-')
  WHERE data LIKE '%—%' OR data LIKE '%–%';
