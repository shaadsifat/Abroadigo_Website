-- Home section 05: the support grid becomes the free-consultation form (user request 2026-12-08).
UPDATE page_sections SET section_type = 'contact_form', data = JSON_OBJECT(
  'eyebrow', '05 / Free consultation',
  'title', 'Tell us about your plans.',
  'intro', 'Share a few details and a counsellor will message you on WhatsApp to plan your next steps. The first session is free.',
  'next_title', 'What happens next',
  'steps', JSON_ARRAY(
    JSON_OBJECT('title', 'We read your details', 'text', 'A counsellor looks at your study level, subject and when you want to start.'),
    JSON_OBJECT('title', 'We message you on WhatsApp', 'text', 'We ask a few quick questions and book your free session.'),
    JSON_OBJECT('title', 'You get a clear plan', 'text', 'Suitable universities, the documents you need and your next steps. You decide.')
  ),
  'show_wa_card', true,
  'wa_title', 'Prefer to chat now?',
  'wa_text', 'Message us directly on WhatsApp:',
  'form_title', 'Free consultation form',
  'form_sub', 'Takes about a minute. Fields with * are required.',
  'button_label', 'Get Free Consultation',
  'show_university', true,
  'intakes', JSON_ARRAY(
    JSON_OBJECT('label', 'As soon as possible'),
    JSON_OBJECT('label', 'Within 6 months'),
    JSON_OBJECT('label', 'Within a year')
  ),
  'footnote', 'We only use your details to help with your study plans.'
) WHERE id = 29 AND section_type = 'support';
