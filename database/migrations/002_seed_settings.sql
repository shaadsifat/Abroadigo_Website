-- 002_seed_settings.sql — default settings (PLAN 1, 10.12, 22.1).
-- INSERT IGNORE: re-running never overwrites what the client has edited.
-- Values marked [DUMMY] must be replaced before launch (PLAN 24).

INSERT IGNORE INTO settings (`group`, `key`, `value`, `type`) VALUES
-- General
('general', 'site_name',        'Abroadigo Education', 'text'),
('general', 'tagline',          'Your next chapter starts here.', 'text'),
('general', 'subline',          'Explore your study options. Plan your move. Feel supported in Malaysia – from application to your first days on campus.', 'textarea'),
('general', 'base_url',         'https://abroadigo.com', 'url'),
('general', 'language',         'en', 'text'),
('general', 'timezone',         'Asia/Dhaka', 'text'),
('general', 'date_format',      'j M Y', 'text'),

-- Contact & WhatsApp (WhatsApp is the only contact channel — PLAN 0.6)
('contact', 'whatsapp_local',   '01345992211', 'text'),
('contact', 'whatsapp_display', '+880 1345-992211', 'text'),
('contact', 'whatsapp_e164',    '8801345992211', 'text'),
('contact', 'email',            'hello@abroadigo.com', 'email'),
('contact', 'address',          'Rupsha Plaza (7th Floor), 73/3, K.D.A. Avenue, Khulna-9100, Bangladesh', 'textarea'),
('contact', 'address_short',    'Rupsha Plaza, K.D.A. Avenue, Khulna', 'text'),
('contact', 'maps_url',         'https://www.google.com/maps/search/?api=1&query=Rupsha+Plaza+KDA+Avenue+Khulna', 'url'),
('contact', 'hours',            'Saturday–Thursday, 10:00 AM – 7:00 PM', 'text'),
('contact', 'hours_short',      'Sat–Thu 10:00–19:00', 'text'),

('whatsapp', 'msg_generic',     'Hi Abroadigo, I''d like free guidance about studying in Malaysia.', 'textarea'),
('whatsapp', 'msg_university',  'Hi Abroadigo, I''m interested in {university}. Please guide me.', 'textarea'),
('whatsapp', 'msg_service',     'Hi Abroadigo, I need help with {service}.', 'textarea'),
('whatsapp', 'msg_level',       'Hi Abroadigo, I''m looking for {level} options in Malaysia.', 'textarea'),
('whatsapp', 'msg_notice',      'Hi Abroadigo, about your notice: {notice}.', 'textarea'),

-- Social (hidden until real URLs are entered — PLAN 22.1)
('social', 'facebook',  '', 'url'),
('social', 'instagram', '', 'url'),
('social', 'youtube',   '', 'url'),
('social', 'tiktok',    '', 'url'),
('social', 'linkedin',  '', 'url'),
('social', 'x',         '', 'url'),

-- SEO defaults
('seo', 'title_pattern',        '{page} | Abroadigo Education', 'text'),
('seo', 'default_description',  'Free guidance to study in Malaysia from Bangladesh — universities, admission, Student Pass and arrival support. Chat with Abroadigo on WhatsApp.', 'textarea'),
('seo', 'gsc_verification',     '', 'text'),
('seo', 'bing_verification',    '', 'text'),

-- Email / SMTP (lead notifications to the office only)
('email', 'smtp_host',       '', 'text'),
('email', 'smtp_port',       '587', 'number'),
('email', 'smtp_encryption', 'tls', 'select'),
('email', 'smtp_user',       '', 'text'),
('email', 'smtp_pass',       '', 'text'),
('email', 'from_name',       'Abroadigo Education', 'text'),
('email', 'from_email',      'no-reply@abroadigo.com', 'email'),
('email', 'lead_recipients', 'hello@abroadigo.com', 'text'),

-- Analytics (PLAN 19.5 — filled in Phase 11)
('analytics', 'gtm_id',        '', 'text'),
('analytics', 'ga4_id',        '', 'text'),
('analytics', 'meta_pixel_id', '', 'text'),

-- Appearance
('appearance', 'theme_color', '#093561', 'text'),

-- Maintenance
('maintenance', 'enabled', '0', 'bool'),
('maintenance', 'message', 'We are making a few improvements and will be back shortly. For anything urgent, message us on WhatsApp.', 'textarea'),

-- UI strings (structural labels — PLAN 0.2)
('ui_strings', 'read_more',        'Read more', 'text'),
('ui_strings', 'chat_whatsapp',    'Chat on WhatsApp', 'text'),
('ui_strings', 'free_consultation','Free Consultation', 'text'),
('ui_strings', 'not_found_title',  'This page took a different flight.', 'text'),
('ui_strings', 'not_found_text',   'The page you are looking for has moved or no longer exists. Let''s get you back on course.', 'textarea'),
('ui_strings', 'error_title',      'Something went wrong on our side.', 'text'),
('ui_strings', 'error_text',       'Please try again in a minute. If it keeps happening, message us on WhatsApp and we will help right away.', 'textarea'),

-- Disclaimers (PLAN 1.1)
('legal', 'disclaimer_admission', 'Admission, fees, scholarships, visa and study arrangements depend on the institution and relevant authorities.', 'textarea'),
('legal', 'disclaimer_decisions', 'The official admission and Student Pass decisions are made by universities and Malaysian authorities. We guide you through the process; approvals are not guaranteed.', 'textarea'),
('legal', 'disclaimer_images',    'Images are illustrative, not photographs of Abroadigo students or partner universities.', 'textarea');
