import React from 'react';
import Link from 'next/link';

export const Footer: React.FC = () => {
  const subCities = [
    { nameEn: 'Bole', nameAm: 'ቦሌ' },
    { nameEn: 'Yeka', nameAm: 'የካ' },
    { nameEn: 'Kirkos', nameAm: 'ቂርቆስ' },
    { nameEn: 'Arada', nameAm: 'አራዳ' },
    { nameEn: 'Addis Ketema', nameAm: 'አዲስ ከተማ' },
    { nameEn: 'Lideta', nameAm: 'ልደታ' },
    { nameEn: 'Nifas Silk Lafto', nameAm: 'ንፋስ ስልክ ላፍቶ' },
    { nameEn: 'Kolfe Keranio', nameAm: 'ኮልፌ ቀራኒዮ' },
    { nameEn: 'Gulele', nameAm: 'ጉለሌ' },
    { nameEn: 'Akaky Kaliti', nameAm: 'አቃቂ ቃሊቲ' },
    { nameEn: 'Lemi Kura', nameAm: 'ለሚ ኩራ' },
  ];

  return (
    <footer className="bg-primary-950 text-neutral-300 border-t border-primary-900 mt-20">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 text-left">
          {/* Column 1: Authority Info */}
          <div className="space-y-4">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-lg bg-primary-800 flex items-center justify-center text-accent-400 p-2 border border-primary-700">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" className="w-full h-full">
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="2"
                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                  />
                </svg>
              </div>
              <div>
                <h4 className="font-bold text-white text-sm font-ethiopic leading-tight">
                  የአዲስ አበባ ደንብ ማስከበር ባለስልጣን
                </h4>
                <p className="text-xs text-neutral-400">Addis Ababa City Law Enforcement</p>
              </div>
            </div>

            <p className="text-xs text-neutral-400 leading-relaxed">
              ህግና ስርዓትን በማስከበር ጽዱ፣ ውብ፣ ሰላማዊና ለኑሮ ምቹ የሆነች አዲስ አበባን በጋራ እንገንባ።
              Committed to promoting civil compliance, public order, and a livable capital for all citizens.
            </p>

            <div className="pt-2 text-xs space-y-1 text-neutral-300">
              <p>📍 ፒያሳ፣ ማዘጋጃ ቤት አጠገብ፣ አዲስ አበባ</p>
              <p>📍 Piazza, Next to City Hall, Addis Ababa</p>
              <p>
                📞 ስልክ: <span className="text-white font-mono">011-126-4444</span> / <span className="text-accent-400 font-bold font-mono">991</span>
              </p>
            </div>
          </div>

          {/* Column 2: Quick Links */}
          <div>
            <h5 className="text-white font-semibold text-sm mb-4 border-l-2 border-accent-500 pl-2">
              አገልግሎቶች / Citizen Services
            </h5>
            <ul className="space-y-2.5 text-xs">
              <li>
                <Link href="/complaints/new" className="hover:text-accent-400 transition-colors">
                  አቤቱታ ማቅረቢያ / File a Formal Complaint
                </Link>
              </li>
              <li>
                <Link href="/tips/new" className="hover:text-accent-400 transition-colors">
                  ሚስጥራዊ ጥቆማ መስጫ / Submit Anonymous Tip
                </Link>
              </li>
              <li>
                <Link href="/track" className="hover:text-accent-400 transition-colors">
                  የጉዳዩ ሂደት መከታተያ / Case Status Tracking
                </Link>
              </li>
              <li>
                <Link href="/announcements" className="hover:text-accent-400 transition-colors">
                  ህዝባዊ ማስታወቂያዎች / Official Announcements
                </Link>
              </li>
              <li>
                <Link href="/faqs" className="hover:text-accent-400 transition-colors">
                  የተደጋጋሚ ጥያቄዎች መልስ / FAQs & Guidelines
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 3: Sub-Cities */}
          <div>
            <h5 className="text-white font-semibold text-sm mb-4 border-l-2 border-accent-500 pl-2">
              ክፍለ ከተሞች / Sub-Cities (11)
            </h5>
            <div className="grid grid-cols-2 gap-x-2 gap-y-1.5 text-xs text-neutral-400">
              {subCities.map((sc) => (
                <span key={sc.nameEn} className="hover:text-neutral-200">
                  {sc.nameAm} ({sc.nameEn})
                </span>
              ))}
            </div>
          </div>

          {/* Column 4: Emergency & Hotline */}
          <div>
            <h5 className="text-white font-semibold text-sm mb-4 border-l-2 border-accent-500 pl-2">
              አስቸኳይ ጥሪ / Emergency Contacts
            </h5>
            <div className="bg-primary-900/60 rounded-xl p-4 border border-primary-800 space-y-3 text-xs">
              <div>
                <span className="text-[11px] text-neutral-400 block font-ethiopic">የአደጋና አፋጣኝ ጥሪ መስመር</span>
                <a href="tel:991" className="text-xl font-bold text-accent-400 font-mono hover:underline">
                  991
                </a>
              </div>
              <hr className="border-primary-800" />
              <div>
                <span className="text-[11px] text-neutral-400 block font-ethiopic">የደንብ ጥሰት ቀጥታ ስልክ</span>
                <a href="tel:0111264444" className="text-base font-semibold text-white font-mono hover:underline">
                  011-126-4444
                </a>
              </div>
              <p className="text-[11px] text-neutral-400 pt-1">
                ህገ-ወጥ የመሬት ወረራ፣ ግንባታ፣ ወይም የደረቅ ቆሻሻ ድርጊት ሲያጋጥም ወዲያውኑ ይጠቁሙ።
              </p>
            </div>
          </div>
        </div>

        {/* Bottom Bar */}
        <div className="mt-12 pt-6 border-t border-primary-900/80 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-neutral-400">
          <div>
            © {new Date().getFullYear()} የአዲስ አበባ ደንብ ማስከበር ባለስልጣን (Addis Ababa Law Enforcement Authority). All Rights Reserved.
          </div>
          <div className="flex items-center gap-4 text-[11px]">
            <span>ICAMS / ዴንብ v1.0</span>
            <span>•</span>
            <Link href="/contact" className="hover:text-neutral-200">
              ያግኙን / Contact Support
            </Link>
          </div>
        </div>
      </div>
    </footer>
  );
};
