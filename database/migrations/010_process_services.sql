-- Phase 7: process page & services (PLAN 6.9, 6.10, 7, 10.6)

-- The optional step button stores its link as JSON (page / path / url / WhatsApp).
ALTER TABLE process_steps MODIFY cta_url TEXT NULL;

-- ---------------------------------------------------------------- Our process page
UPDATE page_sections s JOIN pages p ON p.id = s.page_id
   SET s.data = '{"eyebrow": "How it works", "title": "Our process", "lead": "Eleven clear steps from your first WhatsApp message to studying in Malaysia — and we stay with you after you arrive.", "image": null, "buttons": [{"button": {"label": "Start on WhatsApp", "style": "whatsapp", "link": {"type": "wa", "page": null, "path": "", "url": "", "text": "Hi Abroadigo, I would like to start my application to study in Malaysia.", "new_tab": true}}}]}'
 WHERE p.slug = 'process' AND s.section_type = 'page_header' AND JSON_UNQUOTE(JSON_EXTRACT(s.data, '$.lead')) = '';

INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'process_timeline', 1, '{"note": "Official admission and Student Pass decisions are made by universities and Malaysian authorities. We guide you through the process; approvals are not guaranteed.", "wa_label": "Chat on WhatsApp"}'
  FROM pages WHERE slug = 'process' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'process_timeline');

-- "Extra support after you arrive" and the starter checklist: copies of the home page blocks.
INSERT INTO page_sections (page_id, section_type, sort_order, background, data)
SELECT p.id, 'extra_support', 2, 'soft', JSON_SET(h.data, '$.eyebrow', 'After you arrive', '$.title', 'Extra support after you arrive')
  FROM pages p JOIN page_sections h ON h.section_type = 'extra_support' JOIN pages hp ON hp.id = h.page_id AND hp.slug = ''
 WHERE p.slug = 'process' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = p.id AND s.section_type = 'extra_support')
 LIMIT 1;

INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT p.id, 'checklist', 3, JSON_SET(h.data, '$.eyebrow', 'Before step 1', '$.title', 'What you need to start')
  FROM pages p JOIN page_sections h ON h.section_type = 'checklist' JOIN pages hp ON hp.id = h.page_id AND hp.slug = ''
 WHERE p.slug = 'process' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = p.id AND s.section_type = 'checklist')
 LIMIT 1;

INSERT INTO page_sections (page_id, section_type, sort_order, background, data)
SELECT id, 'faq', 4, 'soft', '{"eyebrow": "Questions", "title": "Questions about the process", "intro": "", "items": [
  {"q": "[DUMMY] How long does the whole process take?", "a": "[DUMMY] It depends on the university, your intake and the Student Pass processing time. Tell us your target intake on WhatsApp and we will plan the timeline with you."},
  {"q": "[DUMMY] Do I pay Abroadigo for counselling?", "a": "[DUMMY] Your first counselling session is free. Ask us on WhatsApp about any service you need after that."},
  {"q": "[DUMMY] Can you guarantee my visa?", "a": "No. Admission and Student Pass decisions are made by universities and Malaysian authorities. We help you prepare a complete, correct application."},
  {"q": "[DUMMY] Do I pay the university through Abroadigo?", "a": "[DUMMY] We explain the university’s payment instructions so you pay the right amount, the right way, directly as the university requires."}
], "button": {"label": "", "style": "primary", "link": {"type": "none", "page": null, "path": "", "url": "", "text": "", "new_tab": false}}}'
  FROM pages WHERE slug = 'process' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'faq');

-- ---------------------------------------------------------------- Services index page
UPDATE page_sections s JOIN pages p ON p.id = s.page_id
   SET s.data = '{"eyebrow": "What we do", "title": "Our services", "lead": "Free counselling to start, then help at every stage — admission, visa, travel, accommodation and life after you arrive.", "image": null, "buttons": []}'
 WHERE p.slug = 'services' AND s.section_type = 'page_header' AND JSON_UNQUOTE(JSON_EXTRACT(s.data, '$.lead')) = '';

INSERT INTO page_sections (page_id, section_type, sort_order, data)
SELECT id, 'services_grid', 1, '{"grouped": true}'
  FROM pages WHERE slug = 'services' AND NOT EXISTS (SELECT 1 FROM page_sections s WHERE s.page_id = pages.id AND s.section_type = 'services_grid');

-- ---------------------------------------------------------------- Service content (placeholders the client reviews)
UPDATE services SET
  who_for = '[DUMMY] Students in Bangladesh who want to study in Malaysia and are not yet sure which university or programme fits their results, interests and budget.',
  included = '[{"text": "[DUMMY] A free one-to-one session on WhatsApp"}, {"text": "[DUMMY] A shortlist of suitable universities and programmes"}, {"text": "[DUMMY] Entry requirements checked against your results"}, {"text": "[DUMMY] A clear plan for your target intake"}]',
  how_it_works = '[{"title": "[DUMMY] Say hello", "text": "[DUMMY] Send us your last results, preferred subject and budget on WhatsApp."}, {"title": "[DUMMY] Talk it through", "text": "[DUMMY] A counsellor explains your options and answers your questions."}, {"title": "[DUMMY] Get your shortlist", "text": "[DUMMY] We send a shortlist — you make the final choice."}]'
 WHERE slug = 'free-counselling' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students who have chosen a university and programme and need help preparing and submitting a complete application.',
  included = '[{"text": "[DUMMY] A document checklist for your chosen programme"}, {"text": "[DUMMY] Help completing the application form"}, {"text": "[DUMMY] Follow-up with the university until you receive a decision"}]',
  how_it_works = '[{"title": "[DUMMY] Gather documents", "text": "[DUMMY] We send the list and check each document with you."}, {"title": "[DUMMY] Apply", "text": "[DUMMY] We guide the application to the university."}, {"title": "[DUMMY] Offer letter", "text": "[DUMMY] When the university accepts you, we explain the offer and next steps."}]'
 WHERE slug = 'admission-support' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students with an offer letter who now need to apply for the Malaysian Student Pass and prepare for the embassy step in Dhaka.',
  included = '[{"text": "[DUMMY] Student Pass document checklist"}, {"text": "[DUMMY] Guidance through the university and EMGS process"}, {"text": "[DUMMY] Preparation for the Malaysian High Commission step"}]',
  how_it_works = '[{"title": "[DUMMY] Prepare", "text": "[DUMMY] We check your documents and photos against the requirements."}, {"title": "[DUMMY] Submit", "text": "[DUMMY] Your application goes through the university and EMGS."}, {"title": "[DUMMY] Embassy visit", "text": "[DUMMY] We prepare you for the appointment and what to expect."}]'
 WHERE slug = 'visa-guidance' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students with their visa approved who are getting ready to travel to Malaysia.',
  included = '[{"text": "[DUMMY] What to pack and which documents to carry"}, {"text": "[DUMMY] Arrival rules and what happens at the airport"}, {"text": "[DUMMY] A plan for your first week"}]',
  how_it_works = '[{"title": "[DUMMY] Briefing", "text": "[DUMMY] A short session on WhatsApp before you fly."}, {"title": "[DUMMY] Checklist", "text": "[DUMMY] We send a packing and documents checklist."}, {"title": "[DUMMY] Fly", "text": "[DUMMY] We stay in touch on your travel day."}]'
 WHERE slug = 'pre-departure-briefing' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students arriving in Malaysia who want someone to meet them at the airport and take them to their accommodation or campus.',
  included = '[{"text": "[DUMMY] Meet and greet at the airport"}, {"text": "[DUMMY] Transfer to your accommodation or campus"}, {"text": "[DUMMY] Help with your first local SIM"}]',
  how_it_works = '[{"title": "[DUMMY] Share your flight", "text": "[DUMMY] Send us your flight details on WhatsApp."}, {"title": "[DUMMY] Meet", "text": "[DUMMY] Someone meets you when you arrive."}, {"title": "[DUMMY] Drop-off", "text": "[DUMMY] We take you to your accommodation or campus."}]'
 WHERE slug = 'airport-pickup' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students who need a safe, practical place to live near their campus.',
  included = '[{"text": "[DUMMY] Options near your campus (on-campus, shared condo, room rental)"}, {"text": "[DUMMY] Help shortlisting and viewing"}, {"text": "[DUMMY] Move-in coordination"}]',
  how_it_works = '[{"title": "[DUMMY] Tell us your needs", "text": "[DUMMY] Budget, campus and the kind of place you want."}, {"title": "[DUMMY] Shortlist", "text": "[DUMMY] We help you compare options."}, {"title": "[DUMMY] Move in", "text": "[DUMMY] We help you settle into your new place."}]'
 WHERE slug = 'accommodation-help' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students in their first weeks in Malaysia who want help with everyday basics.',
  included = '[{"text": "[DUMMY] Getting around: LRT, MRT, buses and ride-hailing"}, {"text": "[DUMMY] Groceries, banking basics and a local SIM"}, {"text": "[DUMMY] Someone to ask when something is new"}]',
  how_it_works = '[{"title": "[DUMMY] Message us", "text": "[DUMMY] Ask on WhatsApp whenever you need help."}, {"title": "[DUMMY] We guide you", "text": "[DUMMY] Practical help for your situation."}]'
 WHERE slug = 'after-arrival-support' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Enrolled students who have a question or problem with their university and want guidance on what to do next.',
  included = '[{"text": "[DUMMY] Help understanding university rules and processes"}, {"text": "[DUMMY] Guidance on who to contact and what to say"}]',
  how_it_works = '[{"title": "[DUMMY] Explain the issue", "text": "[DUMMY] Tell us what happened on WhatsApp."}, {"title": "[DUMMY] Plan the next step", "text": "[DUMMY] We help you take it to the right office."}]'
 WHERE slug = 'university-issue-support' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students who need help keeping their study and Student Pass paperwork complete and up to date.',
  included = '[{"text": "[DUMMY] Reminders for renewals and deadlines"}, {"text": "[DUMMY] Help preparing documents the university asks for"}]',
  how_it_works = '[{"title": "[DUMMY] Share what you need", "text": "[DUMMY] Tell us which document or renewal is due."}, {"title": "[DUMMY] Prepare it together", "text": "[DUMMY] We check it with you before you submit."}]'
 WHERE slug = 'papers-documentation' AND included IS NULL;

UPDATE services SET
  who_for = '[DUMMY] Students and graduates looking at a better study or career opportunity in another country.',
  included = '[{"text": "[DUMMY] A conversation about your goals and options"}, {"text": "[DUMMY] Guidance on next steps for the new country"}]',
  how_it_works = '[{"title": "[DUMMY] Talk to us", "text": "[DUMMY] Share your plans on WhatsApp."}, {"title": "[DUMMY] Explore options", "text": "[DUMMY] We explain what is possible and what it takes."}]'
 WHERE slug = 'switching-country' AND included IS NULL;
