'use client';

import React from 'react';
import Link from 'next/link';
import { useLanguage } from '@/context/LanguageContext';

export const Footer: React.FC = () => {
  const { locale, t } = useLanguage();

  const subCities = [
    { nameAm: 'ቦሌ', nameEn: 'Bole', nameOm: 'Boolee', nameTi: 'ቦሌ' },
    { nameAm: 'የካ', nameEn: 'Yeka', nameOm: 'Yakkawwa', nameTi: 'የካ' },
    { nameAm: 'ቂርቆስ', nameEn: 'Kirkos', nameOm: 'Qirqoos', nameTi: 'ቂርቆስ' },
    { nameAm: 'አራዳ', nameEn: 'Arada', nameOm: 'Aradaa', nameTi: 'ኣራዳ' },
    { nameAm: 'አዲስ ከተማ', nameEn: 'Addis Ketema', nameOm: 'Magaalaa Haaraa', nameTi: 'ሓዳስ ከተማ' },
    { nameAm: 'ልደታ', nameEn: 'Lideta', nameOm: 'Lidataa', nameTi: 'ልደታ' },
    { nameAm: 'ንፋስ ስልክ ላፍቶ', nameEn: 'Nifas Silk Lafto', nameOm: 'Nifas Silk Laaftoo', nameTi: 'ንፋስ ስልክ ላፍቶ' },
    { nameAm: 'ኮልፌ ቀራኒዮ', nameEn: 'Kolfe Keranio', nameOm: 'Kolfee Qaraaniyoo', nameTi: 'ኮልፌ ቀራንዮ' },
    { nameAm: 'ጉለሌ', nameEn: 'Gulele', nameOm: 'Gullallee', nameTi: 'ጉለሌ' },
    { nameAm: 'አቃቂ ቃሊቲ', nameEn: 'Akaky Kaliti', nameOm: 'Aqaaqii Qaallittii', nameTi: 'ኣቃቂ ቃሊቲ' },
    { nameAm: 'ለሚ ኩራ', nameEn: 'Lemi Kura', nameOm: 'Lammii Kuuraa', nameTi: 'ለሚ ኩራ' },
  ];

  const getSubCityName = (sc: (typeof subCities)[0]) => {
    if (locale === 'en') return sc.nameEn;
    if (locale === 'om') return sc.nameOm;
    if (locale === 'ti') return sc.nameTi || sc.nameAm;
    return sc.nameAm;
  };

  return (
    <footer className="bg-primary-950 text-neutral-300 border-t border-primary-900 mt-20">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 text-left">
          {/* Column 1: Authority Info (Single Language Only - No Overlay) */}
          <div className="space-y-4">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-lg bg-white flex items-center justify-center p-0.5 border border-primary-700/50 flex-shrink-0 shadow-sm">
                <img
                  src="/logo.svg"
                  alt="Addis Ababa City Administration Code Enforcement Authority"
                  className="w-full h-full object-contain"
                />
              </div>
              <div>
                <h4 className="font-bold text-white text-sm font-ethiopic leading-tight">
                  {t(
                    'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን',
                    'Addis Ababa City Law Enforcement Authority',
                    'Abbaa Taayitaa Dambii Magaalaa Finfinnee',
                    'ባለስልጣን ምኽባር ደንቢ ከተማ ኣዲስ ኣበባ'
                  )}
                </h4>
              </div>
            </div>

            <p className="text-xs text-neutral-400 leading-relaxed">
              {t(
                'ህግና ስርዓትን በማስከበር ጽዱ፣ ውብ፣ ሰላማዊና ለኑሮ ምቹ የሆነች አዲስ አበባን በጋራ እንገንባ።',
                'Committed to promoting civil compliance, public order, and a livable capital for all citizens.',
                'Dambii kabachiisuun Finfinnee qulqulluu, bareedduu fi jireenyaaf mijattuu taate waliin haa ijaarru.',
                'ሕግን ስርዓትን ብምኽባር ጽርይቲ፣ ምልእቲ፣ ሰላማዊትን ንመነባብሮ ምችውቲ ዝኾነት ኣዲስ ኣበባ ብሓባር ንህነጽ።'
              )}
            </p>

            <div className="pt-2 text-xs space-y-1 text-neutral-300">
              <p>
                {t(
                  '📍 ፒያሳ፣ ማዘጋጃ ቤት አጠገብ፣ አዲስ አበባ',
                  '📍 Piazza, Next to City Hall, Addis Ababa',
                  '📍 Piyaasaa, Galma Magaalaa Cinaa, Finfinnee',
                  '📍 ፒያሳ፣ ጥቓ ማዘጋጃ ቤት፣ ኣዲስ ኣበባ'
                )}
              </p>
              <p>
                📞 {t('ስልክ:', 'Phone:', 'Bilbila:', 'ስልኪ:')}{' '}
                <span className="text-white font-mono">011-126-4444</span> /{' '}
                <span className="text-accent-400 font-bold font-mono">991</span>
              </p>
            </div>
          </div>

          {/* Column 2: Quick Links (Single Language Only - No Overlay) */}
          <div>
            <h5 className="text-white font-semibold text-sm mb-4 border-l-2 border-accent-500 pl-2">
              {t('አገልግሎቶች', 'Citizen Services', 'Tajaajiloota', 'ኣገልግሎታት')}
            </h5>
            <ul className="space-y-2.5 text-xs">
              <li>
                <Link href="/complaints/new" className="hover:text-accent-400 transition-colors">
                  {t('አቤቱታ ማቅረቢያ', 'File Formal Complaint', 'Koomii Dhiyeessi', 'ናይ ጥርዓን መእተዊ')}
                </Link>
              </li>
              <li>
                <Link href="/tips/new" className="hover:text-accent-400 transition-colors">
                  {t('ሚስጥራዊ ጥቆማ መስጫ', 'Submit Anonymous Tip', 'Eeruu Iccitii Kenni', 'ምስጢራዊ ናይ ሓበሬታ መወፈዪ')}
                </Link>
              </li>
              <li>
                <Link href="/track" className="hover:text-accent-400 transition-colors">
                  {t('የጉዳዩ ሂደት መከታተያ', 'Case Status Tracking', 'Hordoffii Dhimmaa', 'ከይዲ ኩነታት መከታተሊ')}
                </Link>
              </li>
              <li>
                <Link href="/announcements" className="hover:text-accent-400 transition-colors">
                  {t('ህዝባዊ ማስታወቂያዎች', 'Official Announcements', 'Beeksisa Ummataa', 'ህዝባዊ መልእኽትታት')}
                </Link>
              </li>
              <li>
                <Link href="/faqs" className="hover:text-accent-400 transition-colors">
                  {t('የተደጋጋሚ ጥያቄዎች መልስ', 'FAQs & Guidelines', 'Gaaffilee fi Deebii', 'ተደጋጋሚ ሕቶታትን መልስታትን')}
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 3: Sub-Cities (Single Language Only - No Overlay) */}
          <div>
            <h5 className="text-white font-semibold text-sm mb-4 border-l-2 border-accent-500 pl-2">
              {t('ክፍለ ከተሞች (11)', 'Sub-Cities (11)', 'Kutaalee Magaalaa (11)', 'ክፍለ ከተማታት (11)')}
            </h5>
            <div className="grid grid-cols-2 gap-x-2 gap-y-1.5 text-xs text-neutral-400">
              {subCities.map((sc) => (
                <span key={sc.nameEn} className="hover:text-neutral-200">
                  {getSubCityName(sc)}
                </span>
              ))}
            </div>
          </div>

          {/* Column 4: Emergency & Hotline (Single Language Only - No Overlay) */}
          <div>
            <h5 className="text-white font-semibold text-sm mb-4 border-l-2 border-accent-500 pl-2">
              {t('አስቸኳይ ጥሪዎች', 'Emergency Contacts', 'Sararoota Hatattamaa', 'ህጹጽ ጻውዒታት')}
            </h5>
            <div className="bg-primary-900/60 rounded-xl p-4 border border-primary-800 space-y-3 text-xs">
              <div>
                <span className="text-[11px] text-neutral-400 block font-ethiopic">
                  {t('የአደጋና አፋጣኝ ጥሪ መስመር', 'Emergency Hotline', 'Sarara Yeroo Balaa', 'ናይ ሓደጋን ህጹጽን መስመር')}
                </span>
                <a href="tel:991" className="text-xl font-bold text-accent-400 font-mono hover:underline">
                  991
                </a>
              </div>
              <hr className="border-primary-800" />
              <div>
                <span className="text-[11px] text-neutral-400 block font-ethiopic">
                  {t('የደንብ ጥሰት ቀጥታ ስልክ', 'Direct Code Hotline', 'Sarara Kallattii Dambii', 'ቀጥታ ስልኪ ጥሕሰት ደንቢ')}
                </span>
                <a href="tel:0111264444" className="text-base font-semibold text-white font-mono hover:underline">
                  011-126-4444
                </a>
              </div>
              <p className="text-[11px] text-neutral-400 pt-1">
                {t(
                  'ህገ-ወጥ የመሬት ወረራ፣ ግንባታ፣ ወይም የደረቅ ቆሻሻ ድርጊት ሲያጋጥም ወዲያውኑ ይጠቁሙ።',
                  'Promptly report unlawful land grabs, unpermitted construction, or illegal dumping.',
                  'Qubannaafi ijaarsa seeraan alaa, kosii gatuu yoo argitan hatattamaan eeraa.',
                  'ዘይሕጋዊ ወረራ መሬት፣ ህንጻ ወይድማ ምድርባይ ደረቕ ጐሓፍ እንተጋጢሙ ብቕልጡፍ ሓበሬታ ሃቡ።'
                )}
              </p>
            </div>
          </div>
        </div>

        {/* Bottom Bar */}
        <div className="mt-12 pt-6 border-t border-primary-900/80 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-neutral-400">
          <div>
            © {new Date().getFullYear()}{' '}
            {t(
              'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን። መብቱ በህግ የተጠበቀ ነው።',
              'Addis Ababa City Law Enforcement Authority. All Rights Reserved.',
              'Abbaa Taayitaa Dambii Magaalaa Finfinnee. Mirgi Seeraan Eegamaadha.',
              'ባለስልጣን ምኽባር ደንቢ ከተማ ኣዲስ ኣበባ። መሰሉ ብሕጊ ዝተሓለወ እዩ።'
            )}
          </div>
          <div className="flex items-center gap-4 text-[11px]">
            <span>{t('ICAMS ዴንብ v1.0', 'ICAMS v1.0', 'ICAMS v1.0', 'ICAMS v1.0')}</span>
            <span>•</span>
            <Link href="/contact" className="hover:text-neutral-200">
              {t('ያግኙን', 'Contact Support', 'Nu Quunnamaa', 'ርኸቡና')}
            </Link>
          </div>
        </div>
      </div>
    </footer>
  );
};
