-- Plain hyphens only in visible text.
UPDATE process_steps SET short_text = REPLACE(REPLACE(short_text, ' — ', ' - '), '—', '-'), long_text = REPLACE(REPLACE(long_text, ' — ', ' - '), '—', '-');
UPDATE process_steps SET short_text = REPLACE(short_text, '–', '-'), long_text = REPLACE(long_text, '–', '-');
