-- Home "Choose your path": four levels only, with a longer card description and a card photo.
ALTER TABLE programme_levels
  ADD COLUMN card_desc TEXT NULL AFTER short_text,
  ADD COLUMN card_media_id INT UNSIGNED NULL AFTER image_media_id;

-- Foundation and MBA are hidden (not deleted); their pages redirect to the closest level.
UPDATE programme_levels SET is_visible = 0 WHERE slug IN ('foundation', 'mba');
INSERT INTO redirects (from_path, to_url, code) VALUES
  ('/study-levels/foundation', '/study-levels/diploma', 301),
  ('/study-levels/mba', '/study-levels/masters', 301)
ON DUPLICATE KEY UPDATE to_url = VALUES(to_url), is_active = 1;

UPDATE programme_levels SET name = 'PhD / Doctorate' WHERE slug = 'phd';
UPDATE programme_levels SET sort_order = 1 WHERE slug = 'diploma';
UPDATE programme_levels SET sort_order = 2 WHERE slug = 'bachelors';
UPDATE programme_levels SET sort_order = 3 WHERE slug = 'masters';
UPDATE programme_levels SET sort_order = 4 WHERE slug = 'phd';

-- Plain hyphens only (no long dashes) in visible text.
UPDATE programme_levels SET
  typical_duration = REPLACE(typical_duration, '–', '-'),
  who_for = REPLACE(REPLACE(who_for, ' — ', ', '), '–', '-');

UPDATE programme_levels SET short_text = 'A practical, career-focused first qualification.',
  card_desc = 'Learn job-ready skills after SSC or O Levels. A diploma can also lead into a related bachelor''s degree, sometimes with credit transfer.'
  WHERE slug = 'diploma';
UPDATE programme_levels SET short_text = 'Choose your major and shape your future career.',
  card_desc = 'Start a full degree after HSC, A Levels, a foundation or a diploma. Pick from business, computing, engineering, design and many more majors.'
  WHERE slug = 'bachelors';
UPDATE programme_levels SET short_text = 'Specialise deeper or change direction.',
  card_desc = 'Build on your first degree with a taught master''s through coursework, or a research master''s with a thesis. Good for moving up in your career.'
  WHERE slug = 'masters';
UPDATE programme_levels SET short_text = 'Original research with an expert supervisor.',
  card_desc = 'Carry out your own research and add new knowledge to your field. The right path if you are aiming for teaching, research or expert roles.'
  WHERE slug = 'phd';
