'use client';

import React, { useState } from 'react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useAuth } from '@/context/AuthContext';
import { useLanguage } from '@/context/LanguageContext';
import { LanguageSwitcher } from './LanguageSwitcher';

export const Navbar: React.FC = () => {
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);
  const pathname = usePathname();
  const { user, isAuthenticated } = useAuth();
  const { locale, t } = useLanguage();

  const navLinks = [
    { href: '/', labelEn: 'Home', labelAm: 'ዋና ገጽ', labelOm: 'Fuula Duraa' },
    { href: '/complaints/new', labelEn: 'File Complaint', labelAm: 'አቤቱታ ማቅረቢያ', labelOm: 'Koomii Dhiyeessi' },
    { href: '/tips/new', labelEn: 'Anonymous Tip', labelAm: 'የጥቆማ መስጫ', labelOm: 'Eeruu Kenni' },
    { href: '/track', labelEn: 'Track Case', labelAm: 'ሁኔታ መከታተያ', labelOm: 'Hordoffii Dhimmaa' },
    { href: '/announcements', labelEn: 'Announcements', labelAm: 'ማስታወቂያዎች', labelOm: 'Beeksisa' },
    { href: '/transparency', labelEn: 'Transparency', labelAm: 'ግልጽነት', labelOm: 'Iftoomina' },
    { href: '/faqs', labelEn: 'FAQs', labelAm: 'ጥያቄዎች', labelOm: 'Gaaffilee' },
    { href: '/contact', labelEn: 'Contact', labelAm: 'አድራሻ', labelOm: 'Quunnamtii' },
  ];

  const isActive = (href: string) => {
    if (href === '/') return pathname === '/';
    return pathname.startsWith(href);
  };

  const getPrimaryLabel = (link: (typeof navLinks)[0]) => {
    if (locale === 'en') return link.labelEn;
    if (locale === 'om') return link.labelOm;
    return link.labelAm;
  };

  const getSecondaryLabel = (link: (typeof navLinks)[0]) => {
    if (locale === 'en') return link.labelAm;
    if (locale === 'om') return link.labelAm;
    return link.labelEn;
  };

  return (
    <header className="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-neutral-200/80 shadow-xs">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between h-20">
          {/* Logo and Brand Title */}
          <Link href="/" className="flex items-center gap-3.5 group text-left">
            <div className="w-12 h-12 rounded-xl bg-gradient-to-br from-primary-800 to-primary-950 flex items-center justify-center text-white shadow-md group-hover:scale-105 transition-transform p-2 border border-primary-700/50">
              {/* Official Municipal Authority Shield SVG */}
              <svg viewBox="0 0 24 24" fill="none" className="w-full h-full text-accent-400" stroke="currentColor">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="2"
                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                />
              </svg>
            </div>
            <div>
              <div className="text-base sm:text-lg font-bold text-primary-950 tracking-tight leading-tight font-ethiopic">
                {t(
                  'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን',
                  'Addis Ababa City Law Enforcement Authority',
                  'Abbaa Taayitaa Dambii Finfinnee'
                )}
              </div>
              <div className="text-xs sm:text-xs text-neutral-500 font-medium tracking-wide">
                {locale === 'am'
                  ? 'Addis Ababa City Law Enforcement Authority'
                  : 'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን'}
              </div>
            </div>
          </Link>

          {/* Desktop Navigation Links */}
          <nav className="hidden lg:flex items-center gap-1 xl:gap-2">
            {navLinks.map((link) => (
              <Link
                key={link.href}
                href={link.href}
                className={`px-3 py-2 rounded-lg text-sm font-medium transition-colors flex flex-col items-center ${
                  isActive(link.href)
                    ? 'bg-primary-50 text-primary-900 font-semibold'
                    : 'text-neutral-600 hover:text-primary-800 hover:bg-neutral-50'
                }`}
              >
                <span>{getPrimaryLabel(link)}</span>
                <span className="text-[11px] font-ethiopic text-neutral-500 font-normal leading-none mt-0.5">
                  {getSecondaryLabel(link)}
                </span>
              </Link>
            ))}
          </nav>

          {/* CTA & Actions */}
          <div className="flex items-center gap-2 sm:gap-3">
            {/* Language Switcher */}
            <LanguageSwitcher variant="header" />

            {isAuthenticated && user ? (
              <div className="flex items-center gap-2">
                {user.roles?.some((r) => r === 'field_officer' || r === 'enforcement_officer') && (
                  <Link
                    href="/field"
                    className="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-xs transition"
                  >
                    <span>{t('👮 የመስክ ስራ', '👮 Field Work', '👮 Hojii Dirree')}</span>
                  </Link>
                )}
                {user.roles?.some((r) =>
                  ['super_admin', 'admin', 'supervisor', 'woreda_coordinator', 'call_center_agent', 'call_center_manager'].includes(r)
                ) && (
                  <a
                    href="http://localhost:8000/admin"
                    className="inline-flex items-center gap-1.5 bg-purple-700 hover:bg-purple-800 text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-xs transition"
                  >
                    <span>⚡ Admin</span>
                  </a>
                )}
                <Link
                  href="/profile"
                  className="inline-flex items-center gap-2 bg-primary-50 hover:bg-primary-100 text-primary-950 text-xs font-semibold px-3.5 py-2 rounded-xl border border-primary-200 transition-colors"
                >
                  <span className="w-6 h-6 rounded-full bg-primary-800 text-accent-300 font-bold flex items-center justify-center text-[10px] font-mono">
                    {user.name.charAt(0).toUpperCase()}
                  </span>
                  <span className="hidden sm:inline truncate max-w-[120px]">{user.name}</span>
                </Link>
              </div>
            ) : (
              <Link
                href="/login"
                className="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-700 hover:text-primary-900 px-3 py-2 rounded-lg hover:bg-neutral-100 transition-colors"
              >
                <svg className="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                <span>{t('ይግቡ / Login', 'Login', 'Seeni')}</span>
              </Link>
            )}

            <Link
              href="/track"
              className="hidden sm:inline-flex items-center gap-2 bg-primary-800 hover:bg-primary-900 text-white text-sm font-medium px-4 py-2 rounded-lg shadow-sm transition-all hover:shadow hover:scale-[1.02]"
            >
              <svg className="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
              <span>{t('ጉዳይ መከታተያ', 'Track Ticket', 'Hordoffii Dhimmaa')}</span>
            </Link>

            {/* Mobile Hamburger Button */}
            <button
              type="button"
              onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
              className="lg:hidden p-2 rounded-lg text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-600"
              aria-label="Toggle navigation menu"
            >
              <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                {isMobileMenuOpen ? (
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                ) : (
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16M4 18h16" />
                )}
              </svg>
            </button>
          </div>
        </div>
      </div>

      {/* Mobile Navigation Dropdown */}
      {isMobileMenuOpen && (
        <div className="lg:hidden border-t border-neutral-200 bg-white px-4 pt-2 pb-6 space-y-2 shadow-lg animate-in slide-in-from-top-2 duration-150">
          {/* Mobile Language Selector */}
          <div className="py-2 border-b border-neutral-100">
            <div className="text-[11px] font-bold text-neutral-400 uppercase tracking-wider mb-1.5 px-1">
              ቋንቋ / Language
            </div>
            <LanguageSwitcher variant="mobile" />
          </div>

          {navLinks.map((link) => (
            <Link
              key={link.href}
              href={link.href}
              onClick={() => setIsMobileMenuOpen(false)}
              className={`flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium ${
                isActive(link.href)
                  ? 'bg-primary-50 text-primary-900 font-semibold'
                  : 'text-neutral-700 hover:bg-neutral-100'
              }`}
            >
              <span>{getPrimaryLabel(link)}</span>
              <span className="text-xs font-ethiopic text-neutral-500">{getSecondaryLabel(link)}</span>
            </Link>
          ))}

          <div className="pt-3">
            <Link
              href="/track"
              onClick={() => setIsMobileMenuOpen(false)}
              className="w-full flex items-center justify-center gap-2 bg-primary-800 text-white py-2.5 px-4 rounded-lg font-medium text-sm shadow-sm"
            >
              <svg className="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
              <span>{t('ጉዳይ መከታተያ', 'Track Ticket', 'Hordoffii Dhimmaa')}</span>
            </Link>
          </div>
        </div>
      )}
    </header>
  );
};
