-- schema.sql — full schema (same as migrations/001_init.sql). Use scripts/install.php to install.
-- Additions: admin_remember_tokens (PLAN 10.14 "remember me"), created_by/updated_by on content tables.
-- All tables InnoDB, utf8mb4_unicode_ci.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ========== USERS & SECURITY ==========
CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','editor','counsellor') NOT NULL DEFAULT 'editor',
  avatar_media_id INT UNSIGNED NULL,
  totp_secret VARCHAR(64) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_remember_tokens (
  selector CHAR(18) PRIMARY KEY,
  validator_hash CHAR(64) NOT NULL,
  admin_id INT UNSIGNED NOT NULL,
  ua_hash CHAR(64) NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (admin_id), INDEX (expires_at),
  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150), ip VARBINARY(16) NOT NULL,
  success TINYINT(1) NOT NULL, attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, attempted_at), INDEX (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (token_hash), INDEX (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL, action VARCHAR(50) NOT NULL,
  entity_type VARCHAR(50) NULL, entity_id INT UNSIGNED NULL,
  summary VARCHAR(255) NULL, ip VARBINARY(16) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (entity_type, entity_id), INDEX (created_at), INDEX (admin_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  k VARCHAR(120) PRIMARY KEY, hits INT UNSIGNED NOT NULL, window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== SETTINGS ==========
CREATE TABLE IF NOT EXISTS settings (
  `group` VARCHAR(50) NOT NULL,
  `key` VARCHAR(80) NOT NULL,
  `value` MEDIUMTEXT NULL,
  `type` ENUM('text','textarea','richtext','number','bool','json','media','url','email','select') NOT NULL DEFAULT 'text',
  PRIMARY KEY (`group`,`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== MEDIA ==========
CREATE TABLE IF NOT EXISTS media (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  original_name VARCHAR(255) NOT NULL,
  original_path VARCHAR(255) NOT NULL,
  original_mime VARCHAR(50) NOT NULL,
  original_bytes INT UNSIGNED NOT NULL,
  width INT UNSIGNED NOT NULL, height INT UNSIGNED NOT NULL,
  hash CHAR(16) NOT NULL,
  alt_text VARCHAR(160) NULL,
  title VARCHAR(120) NULL, caption VARCHAR(255) NULL,
  credit VARCHAR(160) NULL,
  dominant_color CHAR(7) NULL,
  lqip TEXT NULL,
  folder VARCHAR(80) NULL,
  focal_x DECIMAL(4,3) DEFAULT 0.5, focal_y DECIMAL(4,3) DEFAULT 0.5,
  is_low_res TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (folder), UNIQUE KEY (hash), FULLTEXT (original_name, alt_text, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_variants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  media_id INT UNSIGNED NOT NULL,
  crop_key VARCHAR(40) NOT NULL DEFAULT 'free',
  format ENUM('avif','webp','png','jpg') NOT NULL,
  width INT UNSIGNED NOT NULL, height INT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL, bytes INT UNSIGNED NOT NULL,
  crop_box JSON NULL,
  UNIQUE KEY (media_id, crop_key, format, width),
  FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_usage (
  media_id INT UNSIGNED NOT NULL, entity_type VARCHAR(50) NOT NULL, entity_id INT UNSIGNED NOT NULL,
  field_key VARCHAR(80) NOT NULL, PRIMARY KEY (media_id, entity_type, entity_id, field_key),
  INDEX (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS files (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, original_name VARCHAR(255) NOT NULL,
  path VARCHAR(255) NOT NULL, mime VARCHAR(80) NOT NULL, bytes INT UNSIGNED NOT NULL,
  title VARCHAR(160) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== PAGES & SECTIONS ==========
CREATE TABLE IF NOT EXISTS pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  template VARCHAR(50) NOT NULL,
  title VARCHAR(120) NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  seo_id INT UNSIGNED NULL,
  hero_media_id INT UNSIGNED NULL,
  published_at DATETIME NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  page_id INT UNSIGNED NULL,
  section_type VARCHAR(50) NOT NULL,
  anchor VARCHAR(60) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  background ENUM('white','soft','navy') NOT NULL DEFAULT 'white',
  data JSON NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (page_id, sort_order),
  FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS revisions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(50) NOT NULL, entity_id INT UNSIGNED NOT NULL,
  snapshot JSON NOT NULL, admin_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (entity_type, entity_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== SEO ==========
CREATE TABLE IF NOT EXISTS seo_meta (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  meta_title VARCHAR(70) NULL,
  meta_description VARCHAR(170) NULL,
  canonical_url VARCHAR(255) NULL,
  og_title VARCHAR(95) NULL, og_description VARCHAR(200) NULL,
  og_media_id INT UNSIGNED NULL,
  robots_index TINYINT(1) NOT NULL DEFAULT 1, robots_follow TINYINT(1) NOT NULL DEFAULT 1,
  focus_keyword VARCHAR(80) NULL,
  schema_extra JSON NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redirects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_path VARCHAR(255) NOT NULL UNIQUE, to_url VARCHAR(255) NOT NULL,
  code SMALLINT NOT NULL DEFAULT 301, hits INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS not_found_log (
  path VARCHAR(255) PRIMARY KEY, hits INT UNSIGNED NOT NULL DEFAULT 1, last_seen DATETIME NOT NULL, referrer VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== MENUS ==========
CREATE TABLE IF NOT EXISTS menus (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  location VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  menu_id INT UNSIGNED NOT NULL, parent_id INT UNSIGNED NULL,
  label VARCHAR(40) NOT NULL,
  link_type ENUM('page','university','level','field','service','post','category','notice_index','blog_index','custom','whatsapp') NOT NULL,
  link_ref INT UNSIGNED NULL, custom_url VARCHAR(255) NULL,
  display ENUM('link','dropdown','mega_universities','mega_study','button') NOT NULL DEFAULT 'link',
  column_title VARCHAR(40) NULL,
  icon VARCHAR(40) NULL, description VARCHAR(80) NULL,
  open_new_tab TINYINT(1) NOT NULL DEFAULT 0,
  sort_order SMALLINT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
  INDEX (menu_id, parent_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== STUDY TAXONOMIES ==========
CREATE TABLE IF NOT EXISTS programme_levels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(40) NOT NULL,
  short_text VARCHAR(140) NULL, body MEDIUMTEXT NULL,
  who_for TEXT NULL, entry_requirements MEDIUMTEXT NULL, typical_duration VARCHAR(60) NULL,
  icon VARCHAR(40) NULL, image_media_id INT UNSIGNED NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, seo_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS study_fields (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(50) NOT NULL,
  subtitle VARCHAR(90) NULL, body MEDIUMTEXT NULL,
  example_subjects JSON NULL, career_directions JSON NULL,
  icon VARCHAR(40) NULL, image_media_id INT UNSIGNED NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, seo_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== UNIVERSITIES ==========
CREATE TABLE IF NOT EXISTS universities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL, short_name VARCHAR(20) NULL,
  city VARCHAR(60) NULL, state VARCHAR(60) NULL, address VARCHAR(255) NULL,
  map_url VARCHAR(500) NULL, map_lat DECIMAL(9,6) NULL, map_lng DECIMAL(9,6) NULL,
  official_url VARCHAR(255) NULL,
  institution_type VARCHAR(40) NULL, established_year SMALLINT NULL,
  tagline VARCHAR(120) NULL,
  card_excerpt VARCHAR(160) NULL,
  overview MEDIUMTEXT NULL,
  entry_requirements MEDIUMTEXT NULL,
  campus_life MEDIUMTEXT NULL, facilities JSON NULL,
  accommodation_text MEDIUMTEXT NULL, accommodation_media_id INT UNSIGNED NULL,
  intakes JSON NULL,
  fee_note VARCHAR(200) NULL,
  logo_media_id INT UNSIGNED NULL, cover_media_id INT UNSIGNED NULL, card_media_id INT UNSIGNED NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0, featured_order SMALLINT NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  sort_order SMALLINT NOT NULL DEFAULT 0, seo_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status, sort_order), INDEX (is_featured, featured_order),
  FULLTEXT (name, short_name, city, card_excerpt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS university_levels (university_id INT UNSIGNED, level_id INT UNSIGNED, PRIMARY KEY (university_id, level_id), INDEX (level_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS university_fields (university_id INT UNSIGNED, field_id INT UNSIGNED, PRIMARY KEY (university_id, field_id), INDEX (field_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS university_programmes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, university_id INT UNSIGNED NOT NULL,
  name VARCHAR(140) NOT NULL, level_id INT UNSIGNED NULL, field_id INT UNSIGNED NULL,
  duration VARCHAR(40) NULL, note VARCHAR(200) NULL, sort_order SMALLINT DEFAULT 0,
  FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS university_gallery (
  university_id INT UNSIGNED NOT NULL, media_id INT UNSIGNED NOT NULL, sort_order SMALLINT DEFAULT 0,
  PRIMARY KEY (university_id, media_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== PROCESS, SERVICES, FAQ, TEAM, TESTIMONIALS ==========
CREATE TABLE IF NOT EXISTS process_steps (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(40) NOT NULL, short_text VARCHAR(200) NOT NULL, long_text TEXT NULL,
  icon VARCHAR(40) NOT NULL, media_id INT UNSIGNED NULL, duration_hint VARCHAR(40) NULL,
  cta_label VARCHAR(30) NULL, cta_url VARCHAR(255) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE, title VARCHAR(60) NOT NULL,
  group_key ENUM('before','journey','after','extra') NOT NULL DEFAULT 'journey',
  summary VARCHAR(200) NOT NULL, body MEDIUMTEXT NULL,
  included JSON NULL, how_it_works JSON NULL, who_for TEXT NULL,
  icon VARCHAR(40) NULL, image_media_id INT UNSIGNED NULL, whatsapp_text VARCHAR(200) NULL,
  sort_order SMALLINT DEFAULT 0, is_visible TINYINT(1) DEFAULT 1, seo_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faq_groups (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, slug VARCHAR(80) UNIQUE, sort_order SMALLINT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, group_id INT UNSIGNED NULL,
  question VARCHAR(160) NOT NULL, answer TEXT NOT NULL,
  scope_type ENUM('global','university','service','level','field') NOT NULL DEFAULT 'global', scope_id INT UNSIGNED NULL,
  show_on_home TINYINT(1) DEFAULT 0, show_on_process TINYINT(1) DEFAULT 0, show_on_contact TINYINT(1) DEFAULT 0,
  sort_order SMALLINT DEFAULT 0, is_visible TINYINT(1) DEFAULT 1, INDEX (scope_type, scope_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, role VARCHAR(60) NOT NULL,
  bio VARCHAR(300) NULL, photo_media_id INT UNSIGNED NULL, linkedin_url VARCHAR(255) NULL,
  sort_order SMALLINT DEFAULT 0, is_visible TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_name VARCHAR(60) NOT NULL,
  programme VARCHAR(100) NULL, university_id INT UNSIGNED NULL, quote VARCHAR(400) NOT NULL,
  photo_media_id INT UNSIGNED NULL, permission_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  sort_order SMALLINT DEFAULT 0, is_visible TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== BLOG ==========
CREATE TABLE IF NOT EXISTS authors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, slug VARCHAR(80) UNIQUE,
  bio VARCHAR(300) NULL, photo_media_id INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(40) NOT NULL,
  description VARCHAR(200) NULL, sort_order SMALLINT DEFAULT 0, seo_id INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(180) NOT NULL UNIQUE, title VARCHAR(90) NOT NULL,
  excerpt VARCHAR(200) NULL, body MEDIUMTEXT NOT NULL,
  toc JSON NULL,
  category_id INT UNSIGNED NULL, author_id INT UNSIGNED NULL,
  cover_media_id INT UNSIGNED NULL,
  reading_minutes TINYINT UNSIGNED NULL,
  is_featured TINYINT(1) DEFAULT 0,
  status ENUM('draft','scheduled','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL, seo_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status, published_at), INDEX (category_id, status, published_at), FULLTEXT (title, excerpt, body)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tags (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(60) UNIQUE, name VARCHAR(40) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS post_tags (post_id INT UNSIGNED, tag_id INT UNSIGNED, PRIMARY KEY (post_id, tag_id), INDEX (tag_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== NOTICES ==========
CREATE TABLE IF NOT EXISTS notices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(180) NOT NULL UNIQUE, title VARCHAR(100) NOT NULL,
  type ENUM('general','intake','deadline','event','office') NOT NULL DEFAULT 'general',
  excerpt VARCHAR(160) NULL, body MEDIUMTEXT NULL,
  attachment_file_id INT UNSIGNED NULL, image_media_id INT UNSIGNED NULL,
  event_starts_at DATETIME NULL, event_location VARCHAR(160) NULL,
  is_pinned TINYINT(1) DEFAULT 0, is_important TINYINT(1) DEFAULT 0, show_in_bar TINYINT(1) DEFAULT 0,
  status ENUM('draft','scheduled','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL, expires_at DATETIME NULL, noindex_after_expiry TINYINT(1) DEFAULT 1,
  seo_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status, is_pinned, published_at), FULLTEXT (title, excerpt, body)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== LEADS ==========
CREATE TABLE IF NOT EXISTS leads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  form_type ENUM('full','quick') NOT NULL DEFAULT 'full',
  full_name VARCHAR(80) NOT NULL, email VARCHAR(120) NULL,
  whatsapp_e164 VARCHAR(20) NOT NULL,
  level_id INT UNSIGNED NULL, field_id INT UNSIGNED NULL, course_text VARCHAR(120) NULL,
  university_id INT UNSIGNED NULL, intake VARCHAR(30) NULL,
  message TEXT NULL,
  status ENUM('new','contacted','in_progress','applied','offer','visa','enrolled','closed','spam') NOT NULL DEFAULT 'new',
  assigned_to INT UNSIGNED NULL,
  source_url VARCHAR(255) NULL, utm JSON NULL, ip VARBINARY(16) NULL, user_agent VARCHAR(255) NULL,
  consent_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status, created_at), INDEX (whatsapp_e164), INDEX (assigned_to, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, lead_id INT UNSIGNED NOT NULL, admin_id INT UNSIGNED NULL,
  note TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
