-- 003_seed_taxonomies.sql — study levels, fields, universities, services (PLAN 1.1, 1.4, 6.10).
-- Only names, slugs, websites and brochure text. No fees, rankings, intakes or invented facts.
-- University intros are generic and marked [DUMMY] in card_excerpt for the client to replace.

INSERT IGNORE INTO programme_levels (slug, name, short_text, icon, sort_order) VALUES
('foundation', 'Foundation',      'A pathway towards higher education.',        'school',          1),
('diploma',    'Diploma',         'Develop practical academic foundations.',    'file-badge',      2),
('bachelors',  'Bachelor''s',     'Choose your major and future direction.',    'graduation-cap',  3),
('masters',    'Master''s',       'Deepen your knowledge and specialisation.',  'book-open',       4),
('mba',        'MBA',             'Explore management and leadership study.',   'briefcase',       5),
('phd',        'PhD / Doctoral',  'Plan a research-focused next step.',         'library',         6);

INSERT IGNORE INTO study_fields (slug, name, subtitle, icon, sort_order) VALUES
('business-management',   'Business & Management',   'Business, marketing and entrepreneurship', 'briefcase',  1),
('computing-technology',  'Computing & Technology',  'IT, software and digital disciplines',     'cpu',        2),
('engineering-science',   'Engineering & Science',   'Technical and scientific pathways',        'zap',        3),
('creative-media',        'Creative & Media',        'Design, media and communication',          'palette',    4),
('hospitality-service',   'Hospitality & Service',   'Tourism, hospitality and related study',   'sofa',       5),
('postgraduate-research', 'Postgraduate Research',   'Specialised master''s and PhD directions', 'library',    6);

INSERT IGNORE INTO universities (slug, name, short_name, official_url, card_excerpt, sort_order) VALUES
('taylors-university',                    'Taylor''s University',                        'TU',      'https://university.taylors.edu.my/', '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 1),
('sunway-university',                     'Sunway University',                           'SU',      'https://sunwayuniversity.edu.my/',   '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 2),
('monash-university-malaysia',            'Monash University Malaysia',                  'MUM',     'https://www.monash.edu.my/',         '[DUMMY] A university campus in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 3),
('ucsi-university',                       'UCSI University',                             'UCSI',    'https://www.ucsiuniversity.edu.my/', '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 4),
('asia-pacific-university-apu',           'Asia Pacific University (APU)',               'APU',     'https://www.apu.edu.my/',            '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 5),
('management-and-science-university-msu', 'Management and Science University (MSU)',     'MSU',     'https://www.msu.edu.my/',            '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 6),
('inti-international-university',         'INTI International University',               'INTI',    'https://newinti.edu.my/',            '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 7),
('multimedia-university-mmu',             'Multimedia University (MMU)',                 'MMU',     'https://www.mmu.edu.my/',            '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 8),
('segi-university',                       'SEGi University',                             'SEGi',    'https://university.segi.edu.my/',    '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 9),
('heriot-watt-university-malaysia',       'Heriot-Watt University Malaysia',             'HWUM',    'https://www.hw.ac.uk/malaysia',      '[DUMMY] A university campus in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 10),
('university-of-cyberjaya',               'University of Cyberjaya',                     'UoC',     'https://cyberjaya.edu.my/',          '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 11),
('city-university-malaysia',              'City University Malaysia',                    'CUM',     'https://city.edu.my/',               '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 12),
('universiti-tun-abdul-razak-unirazak',   'Universiti Tun Abdul Razak (UNIRAZAK)',       'UNIRAZAK','https://unirazak.edu.my/',           '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 13),
('lincoln-university-college',            'Lincoln University College',                  'LUC',     'https://www.lincoln.edu.my/',        '[DUMMY] A private university college in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 14),
('mila-university',                       'MILA University',                             'MILA',    'https://mila.edu.my/',               '[DUMMY] A private university in Malaysia. Ask us on WhatsApp about programmes, entry requirements and intakes.', 15);

INSERT IGNORE INTO services (slug, title, group_key, summary, icon, sort_order) VALUES
('free-counselling',            'Free Counselling & Shortlisting',  'before',  'Talk to a counsellor and get a shortlist of universities and programmes that fit your results, goals and budget.', 'message-circle', 1),
('admission-support',           'Admission Support',                'before',  'Guidance on documents and applications until you receive your offer letter.', 'file-check', 2),
('visa-guidance',               'Visa Guidance',                    'journey', 'Help preparing your Student Pass application and the Malaysian High Commission step in Dhaka.', 'stamp', 3),
('pre-departure-briefing',      'Pre-departure Briefing',           'journey', 'What to pack, travel documents, arrival rules and your first-week plan.', 'luggage', 4),
('airport-pickup',              'Airport Pick-up & Arrival',        'journey', 'Arrival coordination and pick-up guidance when you land in Malaysia.', 'plane-landing', 5),
('accommodation-help',          'Accommodation Help',               'after',   'Search, shortlist and move-in coordination for a place near your campus.', 'house', 6),
('after-arrival-support',       'After-Arrival Support',            'after',   'Practical help with SIM cards, groceries, transport and settling in.', 'heart-handshake', 7),
('university-issue-support',    'University Issue Support',         'extra',   'Support when questions come up with your university after you enrol.', 'building-2', 8),
('papers-documentation',        'Papers & Documentation',           'extra',   'Help keeping your study and visa paperwork organised and up to date.', 'files', 9),
('switching-country',           'Switching Country',                'extra',   'Guidance if a better opportunity in another country fits your plans.', 'globe', 10);
