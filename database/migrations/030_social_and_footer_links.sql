-- Footer (user request 2026-12-08): social links as an ordered, editable list (4 placeholders with #),
-- editable copyright text and bottom links (Privacy Policy, Terms of Use). Disclaimer and Sitemap no longer in the bar.
INSERT INTO settings (`group`, `key`, `value`, `type`) VALUES
 ('social', 'links', '[{"key":"facebook","url":"#"},{"key":"instagram","url":"#"},{"key":"youtube","url":"#"},{"key":"linkedin","url":"#"}]', 'json'),
 ('layout', 'copyright', '© {year} Abroadigo Education. All rights reserved.', 'text'),
 ('layout', 'legal_links', '[{"label":"Privacy Policy","url":"/privacy-policy"},{"label":"Terms of Use","url":"/terms"}]', 'json')
ON DUPLICATE KEY UPDATE `group` = `group`;
-- The old one-box-per-platform social settings are replaced by the list above.
DELETE FROM settings WHERE `group` = 'social' AND `key` IN ('facebook', 'instagram', 'youtube', 'tiktok', 'linkedin', 'x');
DELETE FROM settings WHERE `group` = 'layout' AND `key` = 'footer_disclaimer';
