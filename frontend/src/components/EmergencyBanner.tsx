import React from 'react';

export const EmergencyBanner: React.FC = () => {
  return (
    <div className="bg-primary-950 text-white text-xs border-b border-primary-900">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap justify-between items-center gap-2">
        <div className="flex items-center gap-4 flex-wrap">
          <span className="inline-flex items-center gap-1.5 font-medium text-accent-400">
            <span className="w-2 h-2 rounded-full bg-red-500 animate-ping" />
            የአደጋ እና አስቸኳይ ጥሪ / Emergency:
            <a href="tel:991" className="font-bold underline text-white hover:text-accent-300">
              991
            </a>
          </span>
          <span className="hidden md:inline text-neutral-500">|</span>
          <span className="hidden sm:inline-flex items-center gap-1 text-neutral-300">
            የደንብ ጥሰት ጥቆማ ስልክ / Enforcement Hotline:
            <a href="tel:0111264444" className="font-semibold text-white hover:underline">
              011-126-4444
            </a>
          </span>
        </div>

        <div className="flex items-center gap-3 text-neutral-300">
          <span className="hidden lg:inline text-neutral-400">
            የስራ ሰዓት / Office Hours: ሰኞ - አርብ (Mon-Fri) 2:30 - 11:30
          </span>
          <span className="inline-flex items-center gap-1 bg-primary-800/80 px-2 py-0.5 rounded text-[11px] text-accent-300 font-medium">
            <span className="w-1.5 h-1.5 rounded-full bg-emerald-400" />
            24/7 የመስመር ላይ አገልግሎት / Online Portal Active
          </span>
        </div>
      </div>
    </div>
  );
};
