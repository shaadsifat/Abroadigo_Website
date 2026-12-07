-- University location: country next to city/state; main-campus cities filled in (client to verify).
ALTER TABLE universities ADD COLUMN country VARCHAR(60) NOT NULL DEFAULT 'Malaysia' AFTER state;

UPDATE universities SET city = 'Subang Jaya',     state = 'Selangor'     WHERE slug = 'taylors-university' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Bandar Sunway',   state = 'Selangor'     WHERE slug = 'sunway-university' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Bandar Sunway',   state = 'Selangor'     WHERE slug = 'monash-university-malaysia' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Kuala Lumpur',    state = 'Kuala Lumpur' WHERE slug = 'ucsi-university' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Kuala Lumpur',    state = 'Kuala Lumpur' WHERE slug = 'asia-pacific-university-apu' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Shah Alam',       state = 'Selangor'     WHERE slug = 'management-and-science-university-msu' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Nilai',           state = 'Negeri Sembilan' WHERE slug = 'inti-international-university' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Cyberjaya',       state = 'Selangor'     WHERE slug = 'multimedia-university-mmu' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Kota Damansara',  state = 'Selangor'     WHERE slug = 'segi-university' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Putrajaya',       state = 'Putrajaya'    WHERE slug = 'heriot-watt-university-malaysia' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Cyberjaya',       state = 'Selangor'     WHERE slug = 'university-of-cyberjaya' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Petaling Jaya',   state = 'Selangor'     WHERE slug = 'city-university-malaysia' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Kuala Lumpur',    state = 'Kuala Lumpur' WHERE slug = 'universiti-tun-abdul-razak-unirazak' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Petaling Jaya',   state = 'Selangor'     WHERE slug = 'lincoln-university-college' AND (city IS NULL OR city = '');
UPDATE universities SET city = 'Nilai',           state = 'Negeri Sembilan' WHERE slug = 'mila-university' AND (city IS NULL OR city = '');
