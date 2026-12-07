-- Blog and notices lists: 20 per page by default (user request 2026-12-08).
UPDATE page_sections SET data = JSON_SET(data, '$.per_page', '20') WHERE section_type IN ('blog_index', 'notices_index');
