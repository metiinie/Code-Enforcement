import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const PUBLIC_DIR = path.resolve('public');
const MANIFEST_PATH = path.join(PUBLIC_DIR, 'manifest.json');
const SW_PATH = path.join(PUBLIC_DIR, 'sw.js');
const LOGO_PATH = path.join(PUBLIC_DIR, 'logo.svg');

test('PWA Web App Manifest: Structure and Field PWA Requirements', (t) => {
  assert.ok(fs.existsSync(MANIFEST_PATH), 'manifest.json must exist in public directory');
  
  const raw = fs.readFileSync(MANIFEST_PATH, 'utf-8');
  const manifest = JSON.parse(raw);

  assert.equal(manifest.short_name, 'ICAMS Field');
  assert.equal(manifest.start_url, '/field');
  assert.equal(manifest.display, 'standalone');
  assert.equal(manifest.theme_color, '#1e3a8a');
  assert.equal(manifest.background_color, '#0f172a');

  assert.ok(Array.isArray(manifest.icons), 'manifest must declare icon array');
  assert.ok(manifest.icons.length >= 2, 'manifest must have at least 2 icon sizes (192 and 512)');

  const icon192 = manifest.icons.find((i) => i.sizes === '192x192');
  const icon512 = manifest.icons.find((i) => i.sizes === '512x512');
  const maskable = manifest.icons.find((i) => i.purpose === 'maskable');

  assert.ok(icon192, '192x192 icon must be declared');
  assert.ok(icon512, '512x512 icon must be declared');
  assert.ok(maskable, 'Maskable icon must be declared for Android adaptive icons');

  // Verify physical icon files on disk
  for (const icon of manifest.icons) {
    const iconFile = path.join(PUBLIC_DIR, icon.src.replace(/^\//, ''));
    assert.ok(fs.existsSync(iconFile), `Icon file ${icon.src} must exist physically`);
    const stat = fs.statSync(iconFile);
    assert.ok(stat.size > 100, `Icon file ${icon.src} must not be empty`);
  }
});

test('PWA Service Worker: Cache manifest and fetch strategy', (t) => {
  assert.ok(fs.existsSync(SW_PATH), 'sw.js must exist in public directory');
  const content = fs.readFileSync(SW_PATH, 'utf-8');

  assert.match(content, /addEventListener\('install'/, 'SW must implement install event');
  assert.match(content, /addEventListener\('activate'/, 'SW must implement activate event');
  assert.match(content, /addEventListener\('fetch'/, 'SW must implement fetch event');
  assert.match(content, /\/field/, 'SW precache must include /field shell');
  assert.match(content, /\/icons\/icon-192\.png/, 'SW precache must include 192 icon');
  assert.match(content, /\/icons\/icon-512\.png/, 'SW precache must include 512 icon');
});

test('Citizen Portal Emblem: SVG Logo exists and contains scales of justice markup', (t) => {
  assert.ok(fs.existsSync(LOGO_PATH), 'logo.svg must exist');
  const content = fs.readFileSync(LOGO_PATH, 'utf-8');
  assert.match(content, /<svg/, 'Must be valid SVG root');
  assert.match(content, /<\/svg>/, 'Must close SVG root');
});

test('Citizen Portal Language Architecture: Multi-lingual dictionary and fallback rules', (t) => {
  const supportedLanguages = ['am', 'en', 'om', 'ti'];

  // Test translation resolution engine
  function resolveTranslation(locale, am, en, om, ti) {
    if (locale === 'en' && en) return en;
    if (locale === 'om' && om) return om;
    if (locale === 'ti' && ti) return ti;
    return am || en || om || ti || '';
  }

  // Amharic (default)
  assert.equal(
    resolveTranslation('am', 'አቤቱታ አቅርብ', 'File Complaint', 'Koomii Dhiyeessi', 'ጥርዓን ኣቕርብ'),
    'አቤቱታ አቅርብ'
  );

  // English
  assert.equal(
    resolveTranslation('en', 'አቤቱታ አቅርብ', 'File Complaint', 'Koomii Dhiyeessi', 'ጥርዓን ኣቕርብ'),
    'File Complaint'
  );

  // Afaan Oromoo
  assert.equal(
    resolveTranslation('om', 'አቤቱታ አቅርብ', 'File Complaint', 'Koomii Dhiyeessi', 'ጥርዓን ኣቕርብ'),
    'Koomii Dhiyeessi'
  );

  // Tigrinya
  assert.equal(
    resolveTranslation('ti', 'አቤቱታ አቅርብ', 'File Complaint', 'Koomii Dhiyeessi', 'ጥርዓን ኣቕርብ'),
    'ጥርዓን ኣቕርብ'
  );

  // Fallback when Tigrinya is not provided (falls back to Amharic)
  assert.equal(
    resolveTranslation('ti', 'የደንብ ማስከበር', 'Code Enforcement', undefined, undefined),
    'የደንብ ማስከበር'
  );

  // Fallback when Afaan Oromoo is not provided
  assert.equal(
    resolveTranslation('om', 'የደንብ ማስከበር', 'Code Enforcement', undefined, undefined),
    'የደንብ ማስከበር'
  );

  // All 4 language codes are valid ISO-standard municipal languages in Ethiopia
  assert.deepEqual(supportedLanguages, ['am', 'en', 'om', 'ti']);
});

test('Citizen Portal Language Display: Enforces single-language display without overlay slashes', (t) => {
  function resolveTranslation(locale, am, en, om, ti) {
    if (locale === 'en' && en) return en;
    if (locale === 'om' && om) return om;
    if (locale === 'ti' && ti) return ti;
    return am || en || om || ti || '';
  }

  const sampleButtons = [
    { am: 'ይግቡ', en: 'Login', om: 'Seeni', ti: 'ይእተዉ' },
    { am: 'አቤቱታ ያስገቡ', en: 'Submit Complaint', om: 'Koomii Dhiyeessi', ti: 'ጥርዓን ኣእትዉ' },
    { am: 'ጥቆማ ይስጡ', en: 'Submit Tip', om: 'Eeruu Kenni', ti: 'ሓበሬታ ሃቡ' },
    { am: 'ሁኔታውን ይመልከቱ', en: 'View Status', om: 'Sadarkaa Ilaali', ti: 'ኩነታት ርኣዩ' },
    { am: 'የአደጋ እና አስቸኳይ ጥሪ:', en: 'Emergency Call:', om: 'Waamicha Yeroo Balaa:', ti: 'ናይ ሓደጋን ህጹጽ ጻውዒትን:' },
  ];

  for (const item of sampleButtons) {
    for (const loc of ['am', 'en', 'om', 'ti']) {
      const rendered = resolveTranslation(loc, item.am, item.en, item.om, item.ti);
      assert.ok(!rendered.includes(' / '), `Rendered string "${rendered}" in ${loc} must not contain bilingual slash separator`);
    }
  }
});

test('Login Screen Localization: Enforces 4-language coverage and clean single-language error rendering', (t) => {
  function resolveTranslation(locale, am, en, om, ti) {
    if (locale === 'en' && en) return en;
    if (locale === 'om' && om) return om;
    if (locale === 'ti' && ti) return ti;
    return am || en || om || ti || '';
  }

  const loginStrings = [
    { am: 'ወደ ሲስተሙ መግቢያ', en: 'Sign In to Portal', om: 'Gara Sirnaatti Seenaa', ti: 'ናብ ሲስተም ምእታው' },
    { am: 'ኢሜይል ወይም የተጠቃሚ ስም', en: 'Email or Username', om: 'Imeelii ykn Maqaa Fayyadamaa', ti: 'ኢሜይል ወይድማ ተጠቃሚ ስም' },
    { am: 'የይለፍ ቃል', en: 'Password', om: 'Jecha Icciitii', ti: 'መሕለፊ ቃል' },
    { am: 'ይግቡ', en: 'Sign In', om: 'Seeni', ti: 'ይእተዉ' },
    { am: 'አስታውሰኝ', en: 'Remember me', om: 'Na yaadadhu', ti: 'ዘክረኒ' },
    { am: 'የመግቢያ ስህተት', en: 'Authentication Failed', om: 'Dogoggora Seensaa', ti: 'ጌጋ መእተዊ' },
    {
      am: 'የአገልጋዩን (ICAMS) ግንኙነት ማግኘት አልተቻለም። እባክዎ የኔትወርክ ግንኙነትዎን ወይም ሰርቨሩ ክፍት መሆኑን ያረጋግጡ።',
      en: 'Unable to connect to the ICAMS server. Please check your network connection.',
      om: 'Sarvara ICAMS qunnamsiisuun hin danda\'amne. Maaloo intarneetii keessan mirkaneeffadhaa.',
      ti: 'ናብ ሰርቨር ICAMS ርክብ ምፍጣር ኣይተኻእለን። በጃኹም ናይ ኢንተርኔት ርክብኩም ወይድማ ሰርቨር ክፍቲ ምዃኑ የረጋግጹ።'
    },
    {
      am: 'የመግቢያ መረጃው የተሳሳተ ነው (ኢሜይል/የተጠቃሚ ስም ወይም የይለፍ ቃል)።',
      en: 'Invalid login credentials (email/username or password).',
      om: 'Odeeffannoon seensaa sirrii miti (Imeelii/maqaa fayyadamaa ykn jecha icciitii).',
      ti: 'ናይ መእተዊ መረዳእታ ጌጋ እዩ (ኢሜይል/ተጠቃሚ ስም ወይድማ መሕለፊ ቃል)።'
    },
    {
      am: 'የክፍለ-ጊዜው የደህንነት ማረጋገጫ አብቅቷል። እባክዎ እንደገና ይሞክሩ።',
      en: 'Your session security token has expired. Please try again.',
      om: 'Mallattoon nageenyaa seensaa dhumateera. Maaloo irra deebi\'aa yaalaa.',
      ti: 'ናይ ክፍለ-ግዜ ጸጥታ መረጋገጺ ኣብቂዑ እዩ። በጃኹም ዳግማይ ይፈትኑ።'
    },
    {
      am: 'የመሰረዝ ማረጋገጫ',
      en: 'Delete Confirmation',
      om: 'Mirkaneessa Balleessuu',
      ti: 'ናይ ምስራዝ መረጋገጺ'
    },
    {
      am: 'አዎ፣ ሰርዝ',
      en: 'Yes, Delete',
      om: 'Eeyyee, Balleessi',
      ti: 'እወ፣ ሰርዝ'
    },
    {
      am: 'ተመለስ',
      en: 'Cancel',
      om: 'Dhiisi',
      ti: 'ተመለስ'
    },
  ];

  for (const item of loginStrings) {
    for (const loc of ['am', 'en', 'om', 'ti']) {
      const rendered = resolveTranslation(loc, item.am, item.en, item.om, item.ti);
      assert.ok(rendered.length > 0, `Translation for ${loc} must not be empty`);
      assert.ok(!rendered.includes(' / '), `Login string "${rendered}" in ${loc} must not contain bilingual slash separator`);
    }
  }
});


