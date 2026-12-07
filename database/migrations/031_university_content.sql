-- University pages (user request 2026-12-08): researched facts and content for the 15 universities.
-- Sources: the universities' own sites and public references (Wikipedia, education portals), December 2026.
-- No fees, rankings or student numbers. Intake months differ by programme, so only a general note is given
-- (Monash Malaysia: February and July main intakes, from its official site). Client should confirm before launch.
ALTER TABLE universities
  ADD COLUMN highlights JSON NULL AFTER overview,
  ADD COLUMN intake_note VARCHAR(160) NULL AFTER intakes;

UPDATE universities SET intake_note = 'Several intakes a year. Months differ by programme, so ask us for the next one.';

-- 1 Taylor's University
UPDATE universities SET institution_type = 'Private university', established_year = '1969',
  tagline = 'Private university at Lakeside Campus, Subang Jaya',
  card_excerpt = 'A private university in Subang Jaya with programmes from foundation to PhD across business, computing, engineering, design, hospitality and more.',
  overview = '<p>Taylor''s began as a college in 1969 and became a full university in 2010. Its main home is the Lakeside Campus in Subang Jaya, Selangor, a purpose-built campus around a lake with study spaces, labs and student facilities in one place.</p><p>The university is organised into faculties covering business and law, computing and engineering, built environment and design, health and medical sciences, education and social sciences, and hospitality, tourism and culinary arts. Students can start with a foundation or diploma and continue up to postgraduate study.</p><p>Programmes run on several intakes a year, which makes it easier to plan your start date. We help you choose the right programme and prepare your application.</p>',
  highlights = JSON_ARRAY('Lakeside Campus in Subang Jaya, Selangor','Programmes from foundation and diploma to PhD','Wide choice of fields, from business to culinary arts','Several intakes a year for many programmes','Teaching in English with students from many countries')
WHERE slug = 'taylors-university';

-- 2 Sunway University
UPDATE universities SET institution_type = 'Private university', established_year = '2004',
  tagline = 'Private university in Sunway City, Selangor',
  card_excerpt = 'A private university in Bandar Sunway with more than 100 programmes across business, computing, engineering, hospitality, health sciences and more.',
  overview = '<p>Sunway University was set up in 2004 as Sunway University College and became a full university in 2011. It sits inside Sunway City in Bandar Sunway, Selangor, a township with shops, transport links and student housing close to campus.</p><p>The university offers more than 100 programmes across its schools, including business, computing, engineering, hospitality and tourism, medical and life sciences, arts and education. Its business school holds AACSB accreditation.</p><p>Programmes range from foundation and diploma to postgraduate degrees, with intakes at different times of the year depending on the course.</p>',
  highlights = JSON_ARRAY('Campus inside Sunway City, Bandar Sunway','More than 100 programmes across its schools','Business school with AACSB accreditation','Foundation, diploma, degree and postgraduate options','Student housing and city life close to campus')
WHERE slug = 'sunway-university';

-- 3 Monash University Malaysia
UPDATE universities SET institution_type = 'International branch campus', established_year = '1998',
  tagline = 'Malaysian campus of Monash University, Australia',
  card_excerpt = 'The Malaysian campus of Monash University, Australia, in Bandar Sunway, with degrees in business, IT, engineering, science and more.',
  overview = '<p>Monash University Malaysia opened in 1998 as the first foreign university campus in Malaysia. It is part of Monash University in Australia, so students study for a Monash degree while living in Malaysia.</p><p>The campus in Bandar Sunway, Selangor, hosts schools covering business, information technology, engineering, science, medicine and health sciences, and arts and social sciences, with foundation, undergraduate and postgraduate study, including research degrees.</p><p>The main intakes start in February and July, with October intakes for some courses. We help you check entry requirements and plan your application in time.</p>',
  highlights = JSON_ARRAY('Malaysian campus of Monash University, Australia','First foreign university campus in Malaysia (1998)','Main intakes in February and July','Foundation, bachelor''s, master''s and PhD study','Campus in Bandar Sunway, Selangor'),
  intakes = JSON_ARRAY(JSON_OBJECT('month','2','note','Main intake'), JSON_OBJECT('month','7','note','Main intake'), JSON_OBJECT('month','10','note','Some courses only')),
  intake_note = NULL
WHERE slug = 'monash-university-malaysia';

-- 4 UCSI University
UPDATE universities SET institution_type = 'Private university', established_year = '1986',
  tagline = 'Private university in Cheras, Kuala Lumpur',
  card_excerpt = 'A private university in Cheras, Kuala Lumpur, with programmes in business, engineering, computing, health sciences, hospitality, music and more.',
  overview = '<p>UCSI started in 1986 as a computer training institute and grew into a university college in 2003 and a full university in 2008. Its main campus is at UCSI Heights in Cheras, Kuala Lumpur.</p><p>The university offers more than 100 programmes across faculties such as business and management, engineering and technology, medicine and health sciences, hospitality and tourism, and arts and social sciences, including a well-known music programme.</p><p>Students can begin with a foundation or diploma and move on to degrees and postgraduate study. We help you compare programmes and prepare your documents.</p>',
  highlights = JSON_ARRAY('Main campus in Cheras, Kuala Lumpur','More than 100 academic programmes','Faculties from engineering to music and hospitality','Foundation and diploma routes into degrees','Postgraduate and research study available')
WHERE slug = 'ucsi-university';

-- 5 Asia Pacific University (APU)
UPDATE universities SET institution_type = 'Private university', established_year = '1993',
  tagline = 'Private university at Technology Park Malaysia, Kuala Lumpur',
  card_excerpt = 'A private university in Technology Park Malaysia, Kuala Lumpur, known for computing and technology, with business, engineering, design and media too.',
  overview = '<p>APU began in 1993 as the Asia Pacific Institute of Information Technology (APIIT), with a focus on computing education. It later became a university college and then a full university, and today it is based at Technology Park Malaysia in Bukit Jalil, Kuala Lumpur.</p><p>Computing and technology remain its oldest and best-known area, with options such as software engineering, cyber security, data science and artificial intelligence. The university also offers business, accounting and finance, engineering, design and media programmes.</p><p>Programmes run from foundation and diploma to master''s and doctoral study, with several intakes a year.</p>',
  highlights = JSON_ARRAY('Campus at Technology Park Malaysia, Kuala Lumpur','Strong focus on computing and technology','Business, engineering, design and media programmes','Foundation and diploma routes into degrees','Several intakes a year')
WHERE slug = 'asia-pacific-university-apu';

-- 6 Management and Science University (MSU)
UPDATE universities SET institution_type = 'Private university', established_year = '2001',
  tagline = 'Private university in Shah Alam, Selangor',
  card_excerpt = 'A private university in Shah Alam with programmes in health and life sciences, business, hospitality, IT, engineering and creative arts.',
  overview = '<p>MSU opened in 2001 as the University College of Technology and Management Malaysia and later became a full university. Its campus is in Shah Alam, Selangor.</p><p>The university is especially known for health and life sciences, and also offers business and management, hospitality, information sciences and engineering, education and creative arts programmes. Learning includes practical training, with internships in many programmes.</p><p>Students can study from foundation and diploma up to master''s and PhD level. We help you choose the right route for your results and goals.</p>',
  highlights = JSON_ARRAY('Campus in Shah Alam, Selangor','Known for health and life sciences','Business, hospitality, IT and creative programmes','Practical training and internships in many courses','Foundation to PhD study')
WHERE slug = 'management-and-science-university-msu';

-- 7 INTI International University
UPDATE universities SET institution_type = 'Private university', established_year = '1986',
  tagline = 'Private university in Nilai, Negeri Sembilan',
  card_excerpt = 'A private university in Nilai with programmes in business, computing, engineering, health and life sciences, mass communication and more.',
  overview = '<p>INTI was founded in 1986 as a college in Kuala Lumpur. Its large campus in Putra Nilai, Negeri Sembilan, opened in 1998, and the institution became INTI International University in 2010.</p><p>Faculties cover business and communications, data science and information technology, engineering and quantity surveying, and health and life sciences. Each faculty offers pre-university, diploma and degree programmes, and the university also runs postgraduate study.</p><p>Nilai is a quieter town about an hour from Kuala Lumpur, with lower living costs than the city centre.</p>',
  highlights = JSON_ARRAY('Large campus in Putra Nilai, Negeri Sembilan','Pre-university, diploma and degree routes in each faculty','Business, IT, engineering and health sciences','University status since 2010','Quieter town setting near Kuala Lumpur')
WHERE slug = 'inti-international-university';

-- 8 Multimedia University (MMU)
UPDATE universities SET institution_type = 'Private university', established_year = '1996',
  tagline = 'Private university in Cyberjaya, Selangor',
  card_excerpt = 'Malaysia''s first private university, in Cyberjaya, known for engineering, IT, creative multimedia, cinematic arts and business.',
  overview = '<p>Multimedia University was established in 1996 as the first private university in Malaysia, and its Cyberjaya campus opened in 1999. It also has a campus in Melaka.</p><p>The Cyberjaya campus is known for engineering, information technology and computer science, creative multimedia, cinematic arts, communication, and business and accounting. Its location in Cyberjaya puts it close to many technology companies.</p><p>Programmes run from foundation and diploma to master''s and PhD, so you can grow with the same university.</p>',
  highlights = JSON_ARRAY('Malaysia''s first private university (1996)','Campus in Cyberjaya, close to tech companies','Engineering, IT, creative multimedia and film','Business and accounting programmes too','Foundation to PhD study')
WHERE slug = 'multimedia-university-mmu';

-- 9 SEGi University
UPDATE universities SET institution_type = 'Private university', established_year = '1977',
  tagline = 'Private university in Kota Damansara, Selangor',
  card_excerpt = 'A private university in Kota Damansara with business, engineering, IT, creative arts, education and health sciences programmes.',
  overview = '<p>SEGi traces its roots to 1977, when it opened as Systematic College in Kuala Lumpur. The Kota Damansara campus opened in 2007 and became a full university in 2012, and the group now runs several campuses across Malaysia.</p><p>The main campus offers business, engineering and the built environment, information technology, creative arts and design, education, and health sciences such as medicine, dentistry, pharmacy and optometry.</p><p>Students can start with foundation or diploma study and progress to degrees and postgraduate programmes.</p>',
  highlights = JSON_ARRAY('Main campus in Kota Damansara, Selangor','Roots going back to 1977','Health sciences including medicine and dentistry','Business, engineering, IT and creative arts','Foundation and diploma routes into degrees')
WHERE slug = 'segi-university';

-- 10 Heriot-Watt University Malaysia
UPDATE universities SET institution_type = 'International branch campus', established_year = '2013',
  tagline = 'Malaysian campus of Heriot-Watt University, UK',
  card_excerpt = 'The Malaysian campus of Heriot-Watt University (UK) in Putrajaya, with foundation, degree and postgraduate study in engineering, business and more.',
  overview = '<p>Heriot-Watt University Malaysia is the Malaysian campus of Heriot-Watt University in Edinburgh, UK. It welcomed its first students in Putrajaya in 2013 and moved into its purpose-built lakeside campus in 2014.</p><p>Students earn a Heriot-Watt degree in areas such as engineering, business and management, actuarial science, quantity surveying, psychology and computing, at foundation, undergraduate and postgraduate level, including research degrees.</p><p>Heriot-Watt also has campuses in Scotland and Dubai, which can give students the option to study at another campus.</p>',
  highlights = JSON_ARRAY('Malaysian campus of Heriot-Watt University, UK','Purpose-built lakeside campus in Putrajaya','Engineering, business, actuarial science and more','Foundation, undergraduate and postgraduate study','Sister campuses in Scotland and Dubai')
WHERE slug = 'heriot-watt-university-malaysia';

-- 11 University of Cyberjaya
UPDATE universities SET institution_type = 'Private university', established_year = '2005',
  tagline = 'Private university in Cyberjaya, Selangor',
  card_excerpt = 'A private university in Cyberjaya focused on medicine, pharmacy, health and allied sciences, with diploma to postgraduate study.',
  overview = '<p>The University of Cyberjaya began in 2005 as the Cyberjaya University College of Medical Sciences, with programmes in medicine and pharmacy. It grew over the years and received full university status in 2019, and it now studies on a purpose-built campus in Cyberjaya.</p><p>Health is at the heart of the university: medicine, pharmacy, allied health sciences, nursing, psychology, and occupational safety and health, alongside other programmes.</p><p>It suits students who want a career in healthcare or health-related fields. We help you check the subject requirements, which can be strict for medical programmes.</p>',
  highlights = JSON_ARRAY('Purpose-built campus in Cyberjaya','Strong focus on medicine and health sciences','Pharmacy, allied health and nursing programmes','Full university status since 2019','Diploma, degree and postgraduate study')
WHERE slug = 'university-of-cyberjaya';

-- 12 City University Malaysia
UPDATE universities SET institution_type = 'Private university', established_year = '1984',
  tagline = 'Private university in Petaling Jaya, Selangor',
  card_excerpt = 'A private university in Petaling Jaya with programmes in business, IT, engineering, architecture, education and health sciences.',
  overview = '<p>City University Malaysia was founded in 1984 as Petaling Jaya Community College. It grew into a university college and received full university status in 2016. Its main campus is in Petaling Jaya, Selangor.</p><p>Programmes cover business and management, information technology, engineering and the built environment, architecture, education and liberal studies, and nursing and health sciences, with a graduate school for postgraduate study.</p><p>Students can begin with foundation or diploma programmes and progress to degrees, master''s and doctoral study.</p>',
  highlights = JSON_ARRAY('Main campus in Petaling Jaya, Selangor','Founded in 1984, university since 2016','Business, IT, engineering and architecture','Education and health sciences programmes','Graduate school for master''s and PhD study')
WHERE slug = 'city-university-malaysia';

-- 13 Universiti Tun Abdul Razak (UNIRAZAK)
UPDATE universities SET institution_type = 'Private university', established_year = '1997',
  tagline = 'Private university in central Kuala Lumpur',
  card_excerpt = 'One of Malaysia''s first private universities, in Kuala Lumpur, with a strong focus on business, accounting, banking and finance.',
  overview = '<p>Universiti Tun Abdul Razak was established in December 1997 as one of the first private universities in Malaysia. Its main campus is on Jalan Tun Razak in the centre of Kuala Lumpur.</p><p>The university is best known for business: management, accounting, banking and finance, economics and human resource management, with education and other programmes as well. Its graduate business school offers master''s and doctoral study.</p><p>The central location makes it convenient for students who want to study in the heart of the city.</p>',
  highlights = JSON_ARRAY('One of Malaysia''s first private universities (1997)','Campus in central Kuala Lumpur','Strong focus on business and finance','Graduate school of business for postgraduate study','Diploma to doctoral programmes')
WHERE slug = 'universiti-tun-abdul-razak-unirazak';

-- 14 Lincoln University College
UPDATE universities SET institution_type = 'University college', established_year = '2002',
  tagline = 'Private university college in Petaling Jaya, Selangor',
  card_excerpt = 'A private university college in Petaling Jaya with medicine, pharmacy, nursing, business, hospitality, IT and engineering programmes.',
  overview = '<p>Lincoln University College was established in 2002 as Lincoln College and became a university college in 2011. It has campuses in Petaling Jaya, Selangor, and a clinical campus in Kota Bharu.</p><p>Its faculties cover medicine and health sciences, dentistry, pharmacy, nursing, business and accounting, hospitality, computer science and multimedia, engineering, and social sciences and the arts.</p><p>Programmes run from foundation and diploma to degree and postgraduate level, and the university college is approved by the Ministry of Higher Education with programmes accredited by the Malaysian Qualifications Agency.</p>',
  highlights = JSON_ARRAY('Campuses in Petaling Jaya and Kota Bharu','Medicine, dentistry, pharmacy and nursing','Business, hospitality, IT and engineering','Foundation to postgraduate study','Programmes accredited by the MQA')
WHERE slug = 'lincoln-university-college';

-- 15 MILA University
UPDATE universities SET institution_type = 'Private university', established_year = '2011',
  tagline = 'Private university in Nilai, Negeri Sembilan',
  card_excerpt = 'A private university in Nilai, formerly Manipal International University, with business, engineering, computing, biotechnology and communication programmes.',
  overview = '<p>MILA University opened its Nilai campus in 2011 as Manipal International University. In 2023, with the approval of the Ministry of Higher Education, it was renamed MILA University under new ownership.</p><p>The university offers programmes in business and management, engineering, computing, biotechnology and communication. It is recognised by the Ministry of Higher Education and its programmes are accredited by the Malaysian Qualifications Agency.</p><p>Nilai is a calm town about an hour from Kuala Lumpur, with a lower cost of living than the city centre.</p>',
  highlights = JSON_ARRAY('Campus in Nilai, Negeri Sembilan','Formerly Manipal International University','Business, engineering, computing and biotechnology','Programmes accredited by the MQA','Calm town setting near Kuala Lumpur')
WHERE slug = 'mila-university';

-- Study levels (2 diploma, 3 bachelor's, 4 master's, 6 PhD) and fields (1 business, 2 computing, 3 engineering,
-- 4 creative, 5 hospitality, 6 postgraduate research) offered, from the same sources.
DELETE FROM university_levels;
INSERT INTO university_levels (university_id, level_id)
SELECT u.id, l.id FROM universities u JOIN programme_levels l ON l.slug IN ('diploma','bachelors','masters','phd')
WHERE u.slug NOT IN ('monash-university-malaysia','heriot-watt-university-malaysia','mila-university')
UNION ALL
SELECT u.id, l.id FROM universities u JOIN programme_levels l ON l.slug IN ('bachelors','masters','phd')
WHERE u.slug IN ('monash-university-malaysia','heriot-watt-university-malaysia')
UNION ALL
SELECT u.id, l.id FROM universities u JOIN programme_levels l ON l.slug IN ('diploma','bachelors','masters')
WHERE u.slug = 'mila-university';

DELETE FROM university_fields;
INSERT INTO university_fields (university_id, field_id)
SELECT u.id, f.id FROM universities u JOIN study_fields f ON FIND_IN_SET(f.slug, CASE u.slug
  WHEN 'taylors-university' THEN 'business-management,computing-technology,engineering-science,creative-media,hospitality-service,postgraduate-research'
  WHEN 'sunway-university' THEN 'business-management,computing-technology,engineering-science,creative-media,hospitality-service,postgraduate-research'
  WHEN 'monash-university-malaysia' THEN 'business-management,computing-technology,engineering-science,postgraduate-research'
  WHEN 'ucsi-university' THEN 'business-management,computing-technology,engineering-science,creative-media,hospitality-service,postgraduate-research'
  WHEN 'asia-pacific-university-apu' THEN 'business-management,computing-technology,engineering-science,creative-media,postgraduate-research'
  WHEN 'management-and-science-university-msu' THEN 'business-management,computing-technology,engineering-science,creative-media,hospitality-service,postgraduate-research'
  WHEN 'inti-international-university' THEN 'business-management,computing-technology,engineering-science,creative-media,postgraduate-research'
  WHEN 'multimedia-university-mmu' THEN 'business-management,computing-technology,engineering-science,creative-media,postgraduate-research'
  WHEN 'segi-university' THEN 'business-management,computing-technology,engineering-science,creative-media,postgraduate-research'
  WHEN 'heriot-watt-university-malaysia' THEN 'business-management,computing-technology,engineering-science,postgraduate-research'
  WHEN 'university-of-cyberjaya' THEN 'engineering-science,postgraduate-research'
  WHEN 'city-university-malaysia' THEN 'business-management,computing-technology,engineering-science,postgraduate-research'
  WHEN 'universiti-tun-abdul-razak-unirazak' THEN 'business-management,postgraduate-research'
  WHEN 'lincoln-university-college' THEN 'business-management,computing-technology,engineering-science,creative-media,hospitality-service,postgraduate-research'
  WHEN 'mila-university' THEN 'business-management,computing-technology,engineering-science'
  ELSE '' END) > 0;
