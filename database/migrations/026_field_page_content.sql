-- Field of study pages (user request 2026-12-08): fuller overviews, more example subjects, a "skills you will build"
-- list and more career directions. General guidance only, no university named, no promises.
ALTER TABLE study_fields ADD COLUMN skills JSON NULL AFTER career_directions;

UPDATE study_fields SET
  body = '<p>Business and management programmes show you how organisations work, from finance and marketing to people, operations and strategy. You learn through case studies, group projects and presentations, and many programmes include an internship.</p><p>It is one of the most flexible fields you can choose. The skills carry across almost every industry, and you can specialise later in areas such as accounting, marketing or international business.</p><p>Universities in Malaysia offer business at every level, from diplomas to MBAs and doctoral research, all taught in English.</p>',
  example_subjects = JSON_ARRAY('Accounting','Finance','Banking','Marketing','Digital Marketing','International Business','Human Resource Management','Entrepreneurship','Supply Chain & Logistics','Business Analytics','Economics'),
  skills = JSON_ARRAY('Financial and numerical thinking','Communication and presentation','Teamwork and leadership','Solving real business cases','Data and digital tools for business'),
  career_directions = JSON_ARRAY('Marketing and sales','Accounting and auditing','Banking and finance','Human resources','Business operations and supply chain','Starting your own business')
WHERE slug = 'business-management';

UPDATE study_fields SET
  body = '<p>Computing and technology programmes teach you how software, data and networks work, and how to build them. You spend much of your time in labs, writing code and working on projects, often finishing with a final-year project that solves a real problem.</p><p>Technology moves fast, so programmes mix strong foundations such as programming, maths and systems with current areas like cloud computing, cyber security and artificial intelligence.</p><p>Universities in Malaysia offer computing from diploma to PhD, and many programmes include an industry internship.</p>',
  example_subjects = JSON_ARRAY('Computer Science','Software Engineering','Information Technology','Data Science','Artificial Intelligence','Cyber Security','Cloud Computing','Computer Networking','Game Development','Mobile App Development','Information Systems'),
  skills = JSON_ARRAY('Programming in several languages','Logical and analytical thinking','Building and testing software','Working with data and databases','Teamwork on technical projects'),
  career_directions = JSON_ARRAY('Software development','Web and mobile apps','Data and analytics','Cyber security','Networks and cloud','IT consulting and support')
WHERE slug = 'computing-technology';

UPDATE study_fields SET
  body = '<p>Engineering and science programmes combine maths, physics or chemistry with lab work and design to solve practical problems, from safer buildings to new materials and medicines.</p><p>Expect a strong focus on maths and science in the first year, then specialist modules, lab projects and a final-year design or research project. Ask us whether a programme is professionally accredited, as this can matter for your future career.</p><p>Good results in maths and science subjects matter most for entry. Send us your results and we will check them against each programme for you.</p>',
  example_subjects = JSON_ARRAY('Mechanical Engineering','Electrical & Electronic Engineering','Civil Engineering','Chemical Engineering','Mechatronics','Petroleum Engineering','Biomedical Engineering','Biotechnology','Food Science','Applied Chemistry','Environmental Science','Architecture'),
  skills = JSON_ARRAY('Applied maths and science','Technical design and drawing','Lab and testing methods','Project and team management','Safety and quality standards'),
  career_directions = JSON_ARRAY('Engineering design','Manufacturing and production','Construction and infrastructure','Energy and utilities','Laboratory and research','Technical consulting')
WHERE slug = 'engineering-science';

UPDATE study_fields SET
  body = '<p>Creative and media programmes help you turn ideas into designs, stories and campaigns for screens, print and brands. Much of the learning happens in studios, where you build a portfolio of real work.</p><p>You learn the creative side, such as drawing, design thinking and storytelling, together with industry software and the business side of creative work.</p><p>Some programmes ask for a portfolio when you apply. We help you understand what is needed and prepare it in time.</p>',
  example_subjects = JSON_ARRAY('Graphic Design','Multimedia Design','Animation','Film & Video Production','Mass Communication','Advertising','Public Relations','Interior Design','Fashion Design','Game Design','Photography','Digital Media'),
  skills = JSON_ARRAY('Visual design and layout','Industry creative software','Storytelling and concept development','Presenting and defending ideas','Building a professional portfolio'),
  career_directions = JSON_ARRAY('Design studios and agencies','Advertising and branding','Film, animation and content','Public relations and media','Interior and fashion design','Freelance creative work')
WHERE slug = 'creative-media';

UPDATE study_fields SET
  body = '<p>Hospitality and service programmes prepare you for hotels, tourism, events and food service, one of the most people-focused industries in the world.</p><p>Learning is very practical. Some universities have training kitchens, restaurants or hotel facilities on campus, and many programmes include an industry internship. You also study management subjects such as finance, marketing and operations.</p><p>Malaysia is a major tourism destination, which gives students plenty of real settings to learn from.</p>',
  example_subjects = JSON_ARRAY('Hospitality Management','Hotel Management','Tourism Management','Culinary Arts','Pastry Arts','Event Management','Food Service Management','Travel & Tourism','Food Science'),
  skills = JSON_ARRAY('Customer service and communication','Operations and teamwork','Food and beverage knowledge','Event planning','Managing people and budgets'),
  career_directions = JSON_ARRAY('Hotels and resorts','Travel and tourism','Events and conferences','Restaurants and food service','Airlines and cruise lines','Starting a food or travel business')
WHERE slug = 'hospitality-service';

UPDATE study_fields SET
  body = '<p>Postgraduate research is for students who want to investigate a question in depth. You can choose a master''s by research or a PhD, working with a supervisor on an original project and writing it up as a thesis.</p><p>Research degrees in Malaysia are offered across most fields, including business, computing, engineering, science, education and the social sciences.</p><p>A strong application shows a clear research interest, a solid academic record and a well-planned proposal. We guide you through each part, while your research always stays your own work.</p>',
  example_subjects = JSON_ARRAY('Master''s by Research','PhD / Doctoral Research','Doctor of Business Administration','Research Methods','Business & Management Research','Computing & IT Research','Engineering Research','Education Research','Social Sciences Research'),
  skills = JSON_ARRAY('Research design and methods','Critical reading and analysis','Academic writing','Collecting and analysing data','Presenting at conferences'),
  career_directions = JSON_ARRAY('Academic and teaching roles','Research organisations','Policy and government','Consulting','Senior expert roles in industry')
WHERE slug = 'postgraduate-research';
