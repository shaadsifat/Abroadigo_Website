-- University intakes (user request 2026-12-08): months only where a reliable source was found (the university's own
-- site, or months most sources agree on). Others stay blank and the page shows "Ask us for the next intake".
UPDATE universities SET intake_note = NULL;
UPDATE universities SET intakes = NULL WHERE slug NOT IN ('monash-university-malaysia');
UPDATE universities SET intakes = JSON_ARRAY(JSON_OBJECT('month','2','note','Most undergraduate programmes'), JSON_OBJECT('month','4','note','Most undergraduate programmes'), JSON_OBJECT('month','9','note','Most undergraduate programmes')) WHERE slug = 'taylors-university';
UPDATE universities SET intakes = JSON_ARRAY(JSON_OBJECT('month','1','note',''), JSON_OBJECT('month','4','note',''), JSON_OBJECT('month','8','note','')) WHERE slug = 'sunway-university';
UPDATE universities SET intakes = JSON_ARRAY(JSON_OBJECT('month','1','note',''), JSON_OBJECT('month','5','note',''), JSON_OBJECT('month','9','note','')) WHERE slug = 'ucsi-university';
UPDATE universities SET intakes = JSON_ARRAY(JSON_OBJECT('month','3','note',''), JSON_OBJECT('month','10','note','')) WHERE slug = 'multimedia-university-mmu';
UPDATE universities SET intakes = JSON_ARRAY(JSON_OBJECT('month','1','note',''), JSON_OBJECT('month','5','note','Some programmes'), JSON_OBJECT('month','9','note','')) WHERE slug = 'heriot-watt-university-malaysia';
-- Taylor's highlight said "several intakes"; keep it factual with the months now listed.
UPDATE universities SET highlights = JSON_REPLACE(highlights, '$[3]', 'Main intakes in February, April and September') WHERE slug = 'taylors-university';
UPDATE universities SET overview = REPLACE(overview, 'Programmes run on several intakes a year, which makes it easier to plan your start date.', 'Most undergraduate programmes start in February, April or September, which makes it easier to plan your start date.') WHERE slug = 'taylors-university';
