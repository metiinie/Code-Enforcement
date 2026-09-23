'use client';

import React, { createContext, useContext, useState, useEffect } from 'react';

export type SupportedLocale = 'am' | 'en' | 'om' | 'ti';

export interface LanguageOption {
  code: SupportedLocale;
  name: string;
  nativeName: string;
  badge: string;
}

export const SUPPORTED_LANGUAGES: LanguageOption[] = [
  { code: 'am', name: 'Amharic', nativeName: 'አማርኛ', badge: 'አማ' },
  { code: 'en', name: 'English', nativeName: 'English', badge: 'EN' },
  { code: 'om', name: 'Afaan Oromo', nativeName: 'Afaan Oromoo', badge: 'ORO' },
  { code: 'ti', name: 'Tigrinya', nativeName: 'ትግርኛ', badge: 'ትግ' },
];

interface LanguageContextType {
  locale: SupportedLocale;
  setLocale: (locale: SupportedLocale) => void;
  t: (amText: string, enText?: string, omText?: string, tiText?: string) => string;
  currentLanguage: LanguageOption;
  languages: LanguageOption[];
}

const LanguageContext = createContext<LanguageContextType | undefined>(undefined);

const STORAGE_KEY = 'icams_portal_lang';

export const LanguageProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [locale, setLocaleState] = useState<SupportedLocale>('am');

  useEffect(() => {
    try {
      const saved = localStorage.getItem(STORAGE_KEY) as SupportedLocale | null;
      if (saved && (saved === 'am' || saved === 'en' || saved === 'om' || saved === 'ti')) {
        setLocaleState(saved);
        document.documentElement.lang = saved;
      }
    } catch {
      // Storage access may be restricted in sandboxed iframes
    }
  }, []);

  const setLocale = (newLocale: SupportedLocale) => {
    setLocaleState(newLocale);
    try {
      localStorage.setItem(STORAGE_KEY, newLocale);
      document.documentElement.lang = newLocale;
    } catch {
      // Ignore storage errors
    }
  };

  const t = (amText: string, enText?: string, omText?: string, tiText?: string): string => {
    if (locale === 'en' && enText) {
      return enText;
    }
    if (locale === 'om' && omText) {
      return omText;
    }
    if (locale === 'ti' && tiText) {
      return tiText;
    }
    // Fallback: Amharic (default) -> English -> Oromo -> Tigrinya -> ''
    return amText || enText || omText || tiText || '';
  };

  const currentLanguage =
    SUPPORTED_LANGUAGES.find((lang) => lang.code === locale) || SUPPORTED_LANGUAGES[0];

  return (
    <LanguageContext.Provider
      value={{
        locale,
        setLocale,
        t,
        currentLanguage,
        languages: SUPPORTED_LANGUAGES,
      }}
    >
      {children}
    </LanguageContext.Provider>
  );
};

export const useLanguage = (): LanguageContextType => {
  const context = useContext(LanguageContext);
  if (!context) {
    throw new Error('useLanguage must be used within a LanguageProvider');
  }
  return context;
};
