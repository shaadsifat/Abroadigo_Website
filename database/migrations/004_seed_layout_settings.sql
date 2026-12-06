-- 004_seed_layout_settings.sql — Header & footer settings (PLAN 5.1, 5.4, 5.5).
INSERT IGNORE INTO settings (`group`, `key`, `value`, `type`) VALUES
('layout', 'announce_enabled',    '0', 'bool'),
('layout', 'announce_text',       '[DUMMY] Next intake applications are open — ask us what fits you.', 'text'),
('layout', 'announce_link_label', 'Chat on WhatsApp', 'text'),
('layout', 'announce_link_url',   'whatsapp', 'text'),
('layout', 'cta_eyebrow',         'Take the first step', 'text'),
('layout', 'cta_title',           'Ready when you are.', 'text'),
('layout', 'cta_text',            'Talk to an Abroadigo counsellor for free. We help you choose, apply and settle in Malaysia — step by step.', 'textarea'),
('layout', 'footer_about',        'Abroadigo Education helps students from Bangladesh choose, apply to and settle into universities in Malaysia — with honest, personal guidance at every step.', 'textarea'),
('layout', 'footer_disclaimer',   'Admission, fees, scholarships, visa and study arrangements depend on the institution and relevant authorities. Images are illustrative.', 'textarea');
