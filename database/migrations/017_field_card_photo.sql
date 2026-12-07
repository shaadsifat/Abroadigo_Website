-- Find your direction: each field gets a home page photo (4:3) instead of the drawn animation.
ALTER TABLE study_fields ADD COLUMN card_media_id INT UNSIGNED NULL AFTER image_media_id;
