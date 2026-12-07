-- House rule: no long dashes in site text. Replace em/en dashes in settings and blog posts with a plain hyphen.
UPDATE settings SET value = REPLACE(REPLACE(REPLACE(REPLACE(value, ' — ', ' - '), '—', '-'), ' – ', ' - '), '–', '-')
  WHERE value LIKE '%—%' OR value LIKE '%–%';
UPDATE posts SET
  title = REPLACE(REPLACE(REPLACE(REPLACE(title, ' — ', ' - '), '—', '-'), ' – ', ' - '), '–', '-'),
  excerpt = REPLACE(REPLACE(REPLACE(REPLACE(excerpt, ' — ', ' - '), '—', '-'), ' – ', ' - '), '–', '-'),
  body = REPLACE(REPLACE(REPLACE(REPLACE(body, ' — ', ' - '), '—', '-'), ' – ', ' - '), '–', '-');
