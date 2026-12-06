-- 005_seed_media_settings.sql — default social share image (media id), PLAN 12.3 og_image.
INSERT IGNORE INTO settings (`group`, `key`, `value`, `type`) VALUES
('seo', 'og_default_image', '', 'media');
