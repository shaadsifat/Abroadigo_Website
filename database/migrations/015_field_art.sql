-- Animated illustration per field of study (home "Find your direction").
ALTER TABLE study_fields ADD COLUMN art VARCHAR(30) NULL AFTER icon;
UPDATE study_fields SET art = CASE slug
  WHEN 'business-management' THEN 'business' WHEN 'computing-technology' THEN 'computing'
  WHEN 'engineering-science' THEN 'engineering' WHEN 'creative-media' THEN 'creative'
  WHEN 'hospitality-service' THEN 'hospitality' WHEN 'postgraduate-research' THEN 'research' ELSE 'research' END;
UPDATE page_sections SET data = REPLACE(data, 'start with what you love – and', 'start with what you love and') WHERE section_type = 'fields';
