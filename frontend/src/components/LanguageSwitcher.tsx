'use client';

import React, { useState, useRef, useEffect } from 'react';
import { useLanguage, type SupportedLocale } from '@/context/LanguageContext';

export const LanguageSwitcher: React.FC<{ variant?: 'header' | 'mobile' | 'compact' }> = ({
  variant = 'header',
}) => {
  const { locale, setLocale, languages, currentLanguage, t } = useLanguage();
  const [isOpen, setIsOpen] = useState(false);
  const dropdownRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  if (variant === 'mobile') {
    return (
      <div className="flex items-center gap-1 p-1 bg-neutral-100 rounded-xl border border-neutral-200 overflow-x-auto">
        {languages.map((lang) => (
          <button
            key={lang.code}
            type="button"
            onClick={() => setLocale(lang.code)}
            className={`flex-1 py-1 px-1.5 text-[11px] sm:text-xs font-semibold rounded-lg transition-all text-center whitespace-nowrap ${
              locale === lang.code
                ? 'bg-white text-primary-950 shadow-xs border border-neutral-200'
                : 'text-neutral-600 hover:text-neutral-900'
            }`}
          >
            <span className="block">{lang.nativeName}</span>
          </button>
        ))}
      </div>
    );
  }

  return (
    <div className="relative inline-block text-left" ref={dropdownRef}>
      <button
        type="button"
        id="language-switcher-button"
        onClick={() => setIsOpen(!isOpen)}
        className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-neutral-200 bg-white/90 hover:bg-neutral-50 text-neutral-700 text-xs font-semibold shadow-2xs hover:shadow-xs transition-all focus:outline-none focus:ring-2 focus:ring-primary-500"
        aria-expanded={isOpen}
        aria-haspopup="true"
        title={t('ቋንቋ ይቀይሩ', 'Change Language', 'Afaan Jijjiiri', 'ቋንቋ ይቐይሩ')}
      >
        {/* Globe icon */}
        <svg
          className="w-3.5 h-3.5 text-neutral-500"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            strokeLinecap="round"
            strokeLinejoin="round"
            strokeWidth="2"
            d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"
          />
        </svg>
        <span className="font-bold text-primary-900">{currentLanguage.badge}</span>
        <span className="text-neutral-500 text-[11px] hidden sm:inline">
          {currentLanguage.nativeName}
        </span>
        <svg
          className={`w-3 h-3 text-neutral-400 transition-transform duration-150 ${
            isOpen ? 'rotate-180' : ''
          }`}
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" />
        </svg>
      </button>

      {isOpen && (
        <div
          className="absolute right-0 mt-1.5 w-44 rounded-xl bg-white shadow-xl ring-1 ring-black/5 border border-neutral-100 z-50 p-1.5 animate-in fade-in zoom-in-95 duration-100"
          role="menu"
          aria-orientation="vertical"
        >
          <div className="px-2.5 py-1 text-[10px] font-bold text-neutral-400 uppercase tracking-wider">
            {t('ቋንቋ ይምረጡ', 'Select Language', 'Afaan Filadhaa', 'ቋንቋ ምረጹ')}
          </div>
          {languages.map((lang) => (
            <button
              key={lang.code}
              type="button"
              onClick={() => {
                setLocale(lang.code);
                setIsOpen(false);
              }}
              className={`w-full flex items-center justify-between px-2.5 py-2 text-xs font-medium rounded-lg transition-colors text-left ${
                locale === lang.code
                  ? 'bg-primary-50 text-primary-950 font-semibold'
                  : 'text-neutral-700 hover:bg-neutral-50 hover:text-neutral-900'
              }`}
              role="menuitem"
            >
              <div className="flex items-center gap-2">
                <span className="w-6 h-5 flex items-center justify-center bg-neutral-100 text-neutral-700 text-[10px] font-bold rounded">
                  {lang.badge}
                </span>
                <span>{lang.nativeName}</span>
              </div>
              {locale === lang.code && (
                <svg
                  className="w-4 h-4 text-primary-700"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="2.5"
                    d="M5 13l4 4L19 7"
                  />
                </svg>
              )}
            </button>
          ))}
        </div>
      )}
    </div>
  );
};
