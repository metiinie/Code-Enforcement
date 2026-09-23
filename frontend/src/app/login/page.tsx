'use client';

import React, { useState, Suspense } from 'react';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useAuth } from '@/context/AuthContext';
import { useLanguage } from '@/context/LanguageContext';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { Button, Input, Alert, ApiError } from '@icams/shared';
import { OFFICER_ROLES, ADMIN_PANEL_ROLES } from '@/hooks/useAuthPermissions';

interface FormErrorState {
  kind: 'network' | 'credentials' | 'csrf' | 'custom';
  customMessage?: string;
}

function LoginContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const redirectPath = searchParams.get('redirect') || '/profile';

  const { login } = useAuth();
  const { t, locale } = useLanguage();

  const [loginInput, setLoginInput] = useState('');
  const [password, setPassword] = useState('');
  const [remember, setRemember] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [authError, setAuthError] = useState<FormErrorState | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsLoading(true);
    setAuthError(null);

    try {
      const loggedInUser = await login({
        login: loginInput.trim(),
        password: password,
        remember: remember,
      });

      const roles = loggedInUser?.roles || [];
      const isOfficerRole = OFFICER_ROLES.some((r) => roles.includes(r));
      const isAdminRole = ADMIN_PANEL_ROLES.some((r) => roles.includes(r));

      if (isOfficerRole) {
        try {
          const { db } = await import('@/field/db');
          await db.officer_session.put({
            id: 'current',
            user_id: loggedInUser!.id,
            name: loggedInUser!.name,
            email: loggedInUser!.email,
            username: loggedInUser!.username || loggedInUser!.email,
            sub_city_id: loggedInUser!.sub_city_id,
            woreda_id: loggedInUser!.woreda_id,
            sub_city_name: loggedInUser!.sub_city?.name_am || loggedInUser!.sub_city?.name_en || 'Addis Ababa',
            woreda_name: loggedInUser!.woreda?.name_am || loggedInUser!.woreda?.name_en || '',
            roles: loggedInUser!.roles || [],
            token: (await import('@icams/shared')).authApi.getAuthToken() || '',
          });
        } catch (e) {
          console.warn('Could not sync officer session to Dexie:', e);
        }
        router.push('/field');
      } else if (isAdminRole) {
        const backendUrl = process.env.NEXT_PUBLIC_BACKEND_URL || 'http://localhost:8000';
        window.location.href = `${backendUrl}/admin`;
      } else {
        router.push(redirectPath);
      }
    } catch (err) {
      if (err instanceof ApiError) {
        if (
          err.status === 0 ||
          err.message?.toLowerCase().includes('network') ||
          err.message?.toLowerCase().includes('unable to connect')
        ) {
          setAuthError({ kind: 'network' });
        } else if (err.status === 419 || err.message?.toLowerCase().includes('csrf')) {
          setAuthError({ kind: 'csrf' });
        } else {
          const fieldError = err.getFieldError('login');
          if (
            fieldError?.toLowerCase().includes('credentials do not match') ||
            fieldError?.includes('የመግቢያ') ||
            err.status === 401 ||
            err.status === 422
          ) {
            setAuthError({ kind: 'credentials' });
          } else {
            setAuthError({
              kind: 'custom',
              customMessage: err.getLocalizedMessage(locale),
            });
          }
        }
      } else {
        setAuthError({ kind: 'network' });
      }
    } finally {
      setIsLoading(false);
    }
  };

  const fillDemoAccount = (email: string) => {
    setLoginInput(email);
    setPassword('123456');
    setAuthError(null);
  };

  // Dynamically resolve error message in current language
  const renderErrorMessage = (error: FormErrorState): string => {
    if (error.kind === 'network') {
      return t(
        'የአገልጋዩን (ICAMS) ግንኙነት ማግኘት አልተቻለም። እባክዎ የኔትወርክ ግንኙነትዎን ወይም ሰርቨሩ ክፍት መሆኑን ያረጋግጡ።',
        'Unable to connect to the ICAMS server. Please check your network connection.',
        'Sarvara ICAMS qunnamsiisuun hin danda\'amne. Maaloo intarneetii keessan mirkaneeffadhaa.',
        'ናብ ሰርቨር ICAMS ርክብ ምፍጣር ኣይተኻእለን። በጃኹም ናይ ኢንተርኔት ርክብኩም ወይድማ ሰርቨር ክፍቲ ምዃኑ የረጋግጹ።'
      );
    }
    if (error.kind === 'csrf') {
      return t(
        'የክፍለ-ጊዜው የደህንነት ማረጋገጫ አብቅቷል። እባክዎ እንደገና ይሞክሩ።',
        'Your session security token has expired. Please try again.',
        'Mallattoon nageenyaa seensaa dhumateera. Maaloo irra deebi\'aa yaalaa.',
        'ናይ ክፍለ-ግዜ ጸጥታ መረጋገጺ ኣብቂዑ እዩ። በጃኹም ዳግማይ ይፈትኑ።'
      );
    }
    if (error.kind === 'credentials') {
      return t(
        'የመግቢያ መረጃው የተሳሳተ ነው (ኢሜይል/የተጠቃሚ ስም ወይም የይለፍ ቃል)።',
        'Invalid login credentials (email/username or password).',
        'Odeeffannoon seensaa sirrii miti (Imeelii/maqaa fayyadamaa ykn jecha icciitii).',
        'ናይ መእተዊ መረዳእታ ጌጋ እዩ (ኢሜይል/ተጠቃሚ ስም ወይድማ መሕለፊ ቃል)።'
      );
    }
    return (
      error.customMessage ||
      t(
        'መግባት አልተቻለም። እባክዎ እንደገና ይሞክሩ።',
        'Login failed. Please try again.',
        'Seenuun hin danda\'amne. Maaloo irra deebi\'aa yaalaa.',
        'ምእታው ኣይተኻእለን። በጃኹም ዳግማይ ይፈትኑ።'
      )
    );
  };

  return (
    <div className="min-h-[80vh] flex items-center justify-center px-4 sm:px-6 lg:px-8 py-12">
      <div className="w-full max-w-md space-y-6 text-left">
        {/* Top Header with Portal Status & Language Switcher */}
        <div className="flex items-center justify-between px-1">
          <div className="flex items-center gap-2 text-xs font-semibold text-neutral-500">
            <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>{t('ኦፊሴላዊ የሲስተም መግቢያ', 'Official Portal Auth', 'Seensa Sirnaa', 'ወግዓዊ መእተዊ ሲስተም')}</span>
          </div>
          <LanguageSwitcher variant="header" />
        </div>

        {/* Brand Icon & Heading */}
        <div className="text-center space-y-3">
          <div className="w-16 h-16 rounded-2xl bg-white flex items-center justify-center mx-auto shadow-md p-1 border border-neutral-200">
            <img
              src="/logo.svg"
              alt="ICAMS"
              className="w-full h-full object-contain"
            />
          </div>

          <h1
            className={`text-2xl sm:text-3xl font-extrabold text-primary-950 ${
              locale === 'am' || locale === 'ti' ? 'font-ethiopic' : 'font-sans'
            }`}
          >
            {t('ወደ ሲስተሙ መግቢያ', 'Sign In to Portal', 'Gara Sirnaatti Seenaa', 'ናብ ሲስተም ምእታው')}
          </h1>
          <p className="text-xs text-neutral-500 max-w-sm mx-auto">
            {t(
              'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን የተቀናጀ ሲስተም (ICAMS)',
              'Addis Ababa Code Enforcement Authority Integrated System (ICAMS)',
              'Sirna Hoggansa Hojii Kabachiisa Seeraa Magaalaa Finfinnee (ICAMS)',
              'ውዱብ ሲስተም ባለስልጣን ምኽባር ደንቢ ከተማ ኣዲስ ኣበባ (ICAMS)'
            )}
          </p>
        </div>

        {/* Dynamic Multi-Language Error Alert */}
        {authError && (
          <Alert
            type="error"
            title={t('የመግቢያ ስህተት', 'Authentication Failed', 'Dogoggora Seensaa', 'ጌጋ መእተዊ')}
            onDismiss={() => setAuthError(null)}
          >
            {renderErrorMessage(authError)}
          </Alert>
        )}

        <div className="bg-white rounded-2xl border border-neutral-200 p-8 shadow-sm space-y-6">
          <form onSubmit={handleSubmit} className="space-y-5">
            <Input
              label={t('ኢሜይል ወይም የተጠቃሚ ስም', 'Email or Username', 'Imeelii ykn Maqaa Fayyadamaa', 'ኢሜይል ወይድማ ተጠቃሚ ስም')}
              isRequired
              value={loginInput}
              onChange={(e) => setLoginInput(e.target.value)}
              placeholder={t(
                'ለምሳሌ officer@aalea.gov.et ወይም የተጠቃሚ ስም',
                'e.g. officer@aalea.gov.et or username',
                'fakkeenyaaf officer@aalea.gov.et ykn maqaa fayyadamaa',
                'ንኣብነት officer@aalea.gov.et ወይድማ ተጠቃሚ ስም'
              )}
              autoComplete="username"
              leftIcon={
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
              }
            />

            <div>
              <div className="relative">
                <Input
                  label={t('የይለፍ ቃል', 'Password', 'Jecha Icciitii', 'መሕለፊ ቃል')}
                  type={showPassword ? 'text' : 'password'}
                  isRequired
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="••••••••"
                  autoComplete="current-password"
                  leftIcon={
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                  }
                  rightIcon={
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="text-neutral-400 hover:text-neutral-600 focus:outline-none cursor-pointer"
                      aria-label="Toggle password visibility"
                    >
                      {showPassword ? (
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                      ) : (
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                      )}
                    </button>
                  }
                />
              </div>
            </div>

            <div className="flex items-center justify-between text-xs">
              <label className="flex items-center gap-2 cursor-pointer select-none text-neutral-600">
                <input
                  type="checkbox"
                  checked={remember}
                  onChange={(e) => setRemember(e.target.checked)}
                  className="w-4 h-4 text-primary-800 rounded border-neutral-300 focus:ring-primary-600"
                />
                <span>{t('አስታውሰኝ', 'Remember me', 'Na yaadadhu', 'ዘክረኒ')}</span>
              </label>

              <Link href="/contact" className="text-primary-800 hover:underline font-medium">
                {t('የይለፍ ቃል ረሱ?', 'Forgot Password?', 'Jecha icciitii irraanfattee?', 'መሕለፊ ቃል ረሲዖም?')}
              </Link>
            </div>

            <Button type="submit" size="lg" isLoading={isLoading} className="w-full">
              {isLoading
                ? t('በማረጋገጥ ላይ...', 'Authenticating...', 'Mirkaneessaa jira...', 'የረጋግጽ ኣሎ...')
                : t('ይግቡ', 'Sign In', 'Seeni', 'ይእተዉ')}
            </Button>
          </form>

          {/* Quick Demo Credentials */}
          <div className="pt-4 border-t border-neutral-100">
            <p className="text-[11px] font-bold text-neutral-500 uppercase tracking-wider mb-2">
              {t(
                'ፈጣን መሞከሪያ መለያዎች (የይለፍ ቃል: 123456)',
                'Quick Demo Accounts (Password: 123456)',
                'Herreega Yaalii Saffisaa (Jecha icciitii: 123456)',
                'ቅሉጥ ናይ ምፍታን መለያታት (መሕለፊ ቃል: 123456)'
              )}
            </p>
            <div className="flex flex-wrap gap-1.5">
              <button
                type="button"
                onClick={() => fillDemoAccount('field.officer@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-medium border border-emerald-200 cursor-pointer transition"
              >
                👮 {t('የመስክ ኦፊሰር', 'Field Officer', 'Hojjetaa Dirree', 'ናይ ባይታ ኦፊሰር')} (→ /field)
              </button>
              <button
                type="button"
                onClick={() => fillDemoAccount('enforcement.officer@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-teal-50 text-teal-800 hover:bg-teal-100 font-medium border border-teal-200 cursor-pointer transition"
              >
                🛡️ {t('ደንብ አስከባሪ ኦፊሰር', 'Enforcement Officer', 'Hojjetaa Seera Kabachiisaa', 'ናይ ደንቢ ኣክበርቲ ኦፊሰር')} (→ /field)
              </button>
              <button
                type="button"
                onClick={() => fillDemoAccount('admin@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-blue-50 text-blue-800 hover:bg-blue-100 font-medium border border-blue-200 cursor-pointer transition"
              >
                🏢 {t('አድሚን', 'Admin', 'Bulchaa', 'ኣመሃዳሪ')} (→ /admin)
              </button>
              <button
                type="button"
                onClick={() => fillDemoAccount('superadmin@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-purple-50 text-purple-800 hover:bg-purple-100 font-medium border border-purple-200 cursor-pointer transition"
              >
                ⚡ {t('ዋና አድሚን', 'Super Admin', 'Bulchaa Olaanaa', 'ቈኑን ኣመሃዳሪ')} (→ /admin)
              </button>
            </div>
          </div>

          <div className="pt-2 border-t border-neutral-100 text-center space-y-3">
            <p className="text-xs text-neutral-500">
              {t(
                'ሚስጥራዊ ጥቆማ ለመስጠት መለያ መፍጠር ወይም መግባት አያስፈልግዎትም።',
                'You do not need to log in to report anonymous tips.',
                'Eeruu icciitii gabaasuuf herreegaan seenuun isinirraa hin eegamu.',
                'ምስጢራዊ ሓበሬታ ንምሃብ መለያ ምፍጣር ወይ ምእታው አየድልይኩምን።'
              )}
            </p>
            <Link
              href="/tips/new"
              className="inline-block text-xs font-bold text-accent-700 hover:text-accent-800 hover:underline"
            >
              {t(
                'ያለ መለያ ጥቆማ ይስጡ (ሚስጥራዊ ጥቆማ) →',
                'Submit Anonymous Tip →',
                'Herreega Malee Eeruu Kenni →',
                'ብዘይ መለያ ሓበሬታ ሃቡ (ምስጢራዊ ሓበሬታ) →'
              )}
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}

export default function LoginPage() {
  return (
    <Suspense
      fallback={
        <div className="py-24 text-center text-sm text-neutral-500">
          Loading authentication screen...
        </div>
      }
    >
      <LoginContent />
    </Suspense>
  );
}
