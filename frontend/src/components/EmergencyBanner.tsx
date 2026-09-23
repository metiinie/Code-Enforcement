'use client';

import React from 'react';
import { useLanguage } from '@/context/LanguageContext';

export const EmergencyBanner: React.FC = () => {
  const { t } = useLanguage();

  return (
    <div className="bg-primary-950 text-white text-xs border-b border-primary-900">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap justify-between items-center gap-2">
        <div className="flex items-center gap-4 flex-wrap">
          <span className="inline-flex items-center gap-1.5 font-medium text-accent-400">
            <span className="w-2 h-2 rounded-full bg-red-500 animate-ping" />
            {t('የአደጋ እና አስቸኳይ ጥሪ:', 'Emergency Call:', 'Waamicha Yeroo Balaa:', 'ናይ ሓደጋን ህጹጽ ጻውዒትን:')}
            <a href="tel:991" className="font-bold underline text-white hover:text-accent-300 ml-1">
              991
            </a>
          </span>
          <span className="hidden md:inline text-neutral-500">|</span>
          <span className="hidden sm:inline-flex items-center gap-1 text-neutral-300">
            {t('የደንብ ጥሰት ጥቆማ ስልክ:', 'Enforcement Hotline:', 'Sarara Eeruu Dambii:', 'ናይ ጥሕሰት ደንቢ ሓበሬታ ስልኪ:')}
            <a href="tel:0111264444" className="font-semibold text-white hover:underline ml-1">
              011-126-4444
            </a>
          </span>
        </div>

        <div className="flex items-center gap-3 text-neutral-300">
          <span className="hidden lg:inline text-neutral-400">
            {t(
              'የስራ ሰዓት: ሰኞ - አርብ 2:30 - 11:30',
              'Office Hours: Mon - Fri 8:30 AM - 5:30 PM',
              "Sa'aatii Hojii: Wiixata - Jimaata 2:30 - 11:30",
              'ናይ ስራሕ ሰዓት: ሰኑይ - ዓርቢ 2:30 - 11:30'
            )}
          </span>
          <span className="inline-flex items-center gap-1 bg-primary-800/80 px-2 py-0.5 rounded text-[11px] text-accent-300 font-medium">
            <span className="w-1.5 h-1.5 rounded-full bg-emerald-400" />
            {t('24/7 የመስመር ላይ አገልግሎት', '24/7 Online Portal Active', '24/7 Tajaajila Marsariitii', '24/7 ናይ ኦንላይን ኣገልግሎት')}
          </span>
        </div>
      </div>
    </div>
  );
};
