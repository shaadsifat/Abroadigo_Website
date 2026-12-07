import fs from 'fs'; import path from 'path';
const [,, iconDir, out, brandDir] = process.argv;
const names = `layout-dashboard image-plus minus inbox file-text files building-2 graduation-cap layers compass list-ordered briefcase megaphone newspaper circle-help users quote image menu blocks settings search-check user-cog activity heart-pulse database-backup log-out bell search external-link chevron-down chevron-right chevron-left chevron-up x check circle-check circle-alert triangle-alert info plus pencil trash-2 eye eye-off lock mail key-round shield-check user panel-left-close panel-left-open circle-help message-circle map-pin clock phone globe arrow-right arrow-left arrow-up-right house plane plane-takeoff plane-landing book-open sparkles refresh-cw download upload filter ellipsis ellipsis-vertical calendar copy save rotate-ccw server hard-drive gauge cpu zap star pin badge-check stamp landmark wallet car heart-handshake file-check message-square-text building library map school luggage shopping-bag bus smartphone sofa key landmark loader-circle send facebook instagram youtube linkedin twitter play pause chevrons-up-down grip-vertical square-pen layout-grid list palette type link toggle-right share-2 printer badge-info circle-dot users-round hand-helping file-text milestone route sparkle tag list-checks file-badge receipt-text ban monitor monitor-smartphone mouse repeat timer clipboard-check wifi dumbbell utensils trophy music flask-conical laptop git-compare sliders-horizontal stethoscope trees microscope scale bed-double coffee shield car-front theater award briefcase-business hospital mountain baby church dices bike waves sun leaf banknote id-card clipboard-list scroll-text calendar-days building-columns presentation lightbulb archive rss`.split(/\s+/);
let syms = [], missing = [];
for (const n of [...new Set(names)]) {
  const f = path.join(iconDir, n + '.svg');
  if (!fs.existsSync(f)) { missing.push(n); continue; }
  const svg = fs.readFileSync(f, 'utf8');
  const inner = svg.replace(/<!--.*?-->/s, '').replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '').replace(/\s*\n\s*/g, '');
  syms.push(`<symbol id="i-${n}" viewBox="0 0 24 24">${inner}</symbol>`);
}
if (brandDir) {
  for (const n of ['whatsapp', 'facebook', 'instagram', 'youtube', 'tiktok', 'linkedin', 'x']) {
    const svg = fs.readFileSync(path.join(brandDir, n + '.svg'), 'utf8');
    const d = svg.match(/ d="([^"]+)"/)[1];
    syms.push(`<symbol id="b-${n}" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="${d}"/></symbol>`);
  }
}
fs.writeFileSync(out, `<svg xmlns="http://www.w3.org/2000/svg" style="display:none"><!-- Lucide icons (ISC) + Simple Icons brand logos (CC0) --><defs>${syms.join('')}</defs></svg>\n`);
console.log('symbols', syms.length, 'missing', missing.join(','));
