-- Study level pages (user request 2026-12-08): 8 "how we help" points, 4 outcomes and popular subjects per level,
-- plus clearer intro texts. General guidance only; no university is named. Durations/entry requirements stay [DUMMY].
ALTER TABLE programme_levels
  ADD COLUMN help_points JSON NULL AFTER entry_requirements,
  ADD COLUMN outcomes JSON NULL AFTER help_points,
  ADD COLUMN subjects TEXT NULL AFTER outcomes;

UPDATE programme_levels SET
  who_for = 'For students who have finished SSC, O Levels or an equivalent and want practical, job-ready skills, or a first step towards a related bachelor''s degree.',
  body = '<p>A diploma focuses on applied skills in one field, such as business, IT, engineering, hospitality or design. Classes are hands-on and many programmes include practical training.</p><p>In Malaysia, many universities let diploma graduates continue into a related bachelor''s degree, sometimes with credit for subjects already passed. We help you choose a diploma that keeps that door open.</p>',
  help_points = JSON_ARRAY(
    JSON_OBJECT('icon','compass','title','Pick the right field','text','We match your SSC or O Level results and interests to a suitable diploma.'),
    JSON_OBJECT('icon','graduation-cap','title','Shortlist universities','text','Compare diploma options in Malaysia that fit your goals and budget.'),
    JSON_OBJECT('icon','route','title','Plan your degree route','text','Choose a diploma that can lead into a related bachelor''s later.'),
    JSON_OBJECT('icon','file-check','title','Application made simple','text','We prepare and check your documents before they are submitted.'),
    JSON_OBJECT('icon','stamp','title','Student Pass support','text','Step-by-step help with your visa and the High Commission visit.'),
    JSON_OBJECT('icon','plane-landing','title','Airport pickup','text','Someone meets you when you land and takes you to your new home.'),
    JSON_OBJECT('icon','house','title','A place to stay','text','Help finding accommodation close to your campus.'),
    JSON_OBJECT('icon','heart-handshake','title','Support while you study','text','Questions about classes, documents or daily life? Just message us.')),
  outcomes = JSON_ARRAY(
    JSON_OBJECT('icon','briefcase','title','Start working sooner','text','Build job-ready skills you can use straight after you graduate.'),
    JSON_OBJECT('icon','graduation-cap','title','Move up to a degree','text','Continue into a related bachelor''s, sometimes with credit transfer.'),
    JSON_OBJECT('icon','compass','title','Try a field first','text','Explore business, IT or hospitality before a full degree.'),
    JSON_OBJECT('icon','globe','title','Study abroad, close to home','text','Learn in English in a welcoming, multicultural country.')),
  subjects = 'Business Studies\nAccounting\nInformation Technology\nComputer Science\nMechanical Engineering\nElectrical & Electronic Engineering\nHospitality Management\nCulinary Arts\nGraphic Design\nMass Communication'
WHERE slug = 'diploma';

UPDATE programme_levels SET
  who_for = 'For students who have finished HSC, A Levels, a foundation programme or a diploma and are ready to choose a major.',
  body = '<p>A bachelor''s degree is your first full university degree. You build deep knowledge in your major, work on real projects and often complete an internship before you graduate.</p><p>Universities in Malaysia teach in English and offer a wide range of majors, from business and computing to engineering, design and hospitality. Some degrees are run together with partner universities abroad. We explain every option so you can compare them clearly.</p>',
  help_points = JSON_ARRAY(
    JSON_OBJECT('icon','compass','title','Choose your major','text','We match your results and interests to a major that suits you.'),
    JSON_OBJECT('icon','graduation-cap','title','Universities that fit','text','A shortlist of universities in Malaysia for your major and budget.'),
    JSON_OBJECT('icon','layers','title','Partner degree options','text','We explain degrees offered with partner universities abroad.'),
    JSON_OBJECT('icon','file-check','title','Application to offer letter','text','We guide your application until your offer letter arrives.'),
    JSON_OBJECT('icon','stamp','title','Student Pass support','text','Step-by-step help with your visa and the High Commission visit.'),
    JSON_OBJECT('icon','plane-landing','title','Airport pickup','text','Someone meets you when you land and takes you to your new home.'),
    JSON_OBJECT('icon','house','title','Accommodation help','text','Find, shortlist and move into a place near your campus.'),
    JSON_OBJECT('icon','heart-handshake','title','Support until you graduate','text','University issues, documents or questions, we are a message away.')),
  outcomes = JSON_ARRAY(
    JSON_OBJECT('icon','briefcase','title','Start your career','text','Graduate with a recognised degree and practical experience.'),
    JSON_OBJECT('icon','sparkles','title','Specialise your way','text','Pick electives and a final project in the area you enjoy most.'),
    JSON_OBJECT('icon','book-open','title','Go on to a master''s','text','A bachelor''s opens the door to postgraduate study.'),
    JSON_OBJECT('icon','globe','title','Global outlook','text','Study in English with classmates from around the world.')),
  subjects = 'Business Administration\nAccounting & Finance\nMarketing\nComputer Science\nSoftware Engineering\nData Science\nMechanical Engineering\nCivil Engineering\nArchitecture\nPsychology\nHospitality & Tourism Management\nGraphic & Multimedia Design\nMass Communication\nBiotechnology'
WHERE slug = 'bachelors';

UPDATE programme_levels SET
  who_for = 'For graduates who want to specialise, change direction or move up in their career.',
  body = '<p>A master''s degree takes your knowledge further in one area. You can study by coursework (taught modules), by research (a thesis with a supervisor) or a mix of both.</p><p>We help you choose the right mode and subject, and prepare an application that shows your strengths clearly.</p>',
  help_points = JSON_ARRAY(
    JSON_OBJECT('icon','compass','title','Pick your specialisation','text','We help you choose a subject that builds on your degree and goals.'),
    JSON_OBJECT('icon','book-open','title','Coursework or research','text','We explain each study mode so you choose the one that suits you.'),
    JSON_OBJECT('icon','graduation-cap','title','Universities that fit','text','A shortlist of master''s options in Malaysia for your profile.'),
    JSON_OBJECT('icon','file-text','title','A strong application','text','Help with your CV, statement of purpose and documents.'),
    JSON_OBJECT('icon','stamp','title','Student Pass support','text','Step-by-step help with your visa and the High Commission visit.'),
    JSON_OBJECT('icon','plane-landing','title','Airport pickup','text','Someone meets you when you land and takes you to your new home.'),
    JSON_OBJECT('icon','house','title','Accommodation help','text','Find, shortlist and move into a place near your campus.'),
    JSON_OBJECT('icon','heart-handshake','title','Support while you study','text','University issues, documents or questions, we are a message away.')),
  outcomes = JSON_ARRAY(
    JSON_OBJECT('icon','award','title','Move up in your career','text','Add advanced knowledge that supports promotion and leadership roles.'),
    JSON_OBJECT('icon','route','title','Change direction','text','Use a master''s to move into a new field, such as business or data.'),
    JSON_OBJECT('icon','sparkles','title','Expert knowledge','text','Go deeper into one area through advanced modules or research.'),
    JSON_OBJECT('icon','library','title','Prepare for a PhD','text','A research master''s builds the skills you need for doctoral study.')),
  subjects = 'MBA\nFinance\nMarketing\nProject Management\nInformation Technology\nData Science\nCyber Security\nEngineering\nEducation\nPsychology\nHospitality Management\nCommunication'
WHERE slug = 'masters';

UPDATE programme_levels SET
  who_for = 'For master''s graduates who want to carry out original research with an expert supervisor.',
  body = '<p>A PhD is a research degree. You plan and carry out an original study, share what you find and write it up as a thesis.</p><p>We guide you on choosing a research area, approaching supervisors and preparing your application. Your research and proposal must always remain your own work.</p>',
  help_points = JSON_ARRAY(
    JSON_OBJECT('icon','compass','title','Find your research area','text','We help you match your interests to universities active in that area.'),
    JSON_OBJECT('icon','users','title','Approach supervisors','text','Guidance on finding a suitable supervisor and making contact.'),
    JSON_OBJECT('icon','file-text','title','Proposal guidance','text','Advice on structure and what reviewers look for. The ideas stay yours.'),
    JSON_OBJECT('icon','graduation-cap','title','Universities that fit','text','A shortlist of doctoral options in Malaysia for your field.'),
    JSON_OBJECT('icon','file-check','title','Application documents','text','CV, references, transcripts and English proof, checked and organised.'),
    JSON_OBJECT('icon','stamp','title','Student Pass support','text','Step-by-step help with your visa and the High Commission visit.'),
    JSON_OBJECT('icon','plane-landing','title','Arrival and housing','text','Airport pickup and help finding a place to stay.'),
    JSON_OBJECT('icon','heart-handshake','title','Support during your research','text','Questions about documents or life in Malaysia, we are a message away.')),
  outcomes = JSON_ARRAY(
    JSON_OBJECT('icon','school','title','Academic career','text','A PhD is the usual route into university teaching and research.'),
    JSON_OBJECT('icon','microscope','title','Research and expert roles','text','Work in research, policy or specialist roles in industry.'),
    JSON_OBJECT('icon','newspaper','title','Share your findings','text','Publish your work and present it at conferences.'),
    JSON_OBJECT('icon','trophy','title','Lead in your field','text','Become a recognised expert in a specific topic.')),
  subjects = 'Business & Management\nComputer Science & IT\nEngineering\nEducation\nSocial Sciences\nLife Sciences'
WHERE slug = 'phd';
