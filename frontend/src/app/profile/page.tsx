'use client';

import React from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/context/AuthContext';
import { useLanguage } from '@/context/LanguageContext';
import { Button, Badge } from '@icams/shared';
import { ProfileSkeleton } from '@/components/skeletons';

export default function ProfilePage() {
  const router = useRouter();
  const { user, isLoading, logout } = useAuth();
  const { locale, t } = useLanguage();

  if (isLoading) {
    return <ProfileSkeleton />;
  }

  if (!user) {
    return (
      <div className="max-w-md mx-auto px-4 py-20 text-center space-y-4">
        <div className="w-16 h-16 rounded-full bg-neutral-100 text-neutral-400 mx-auto flex items-center justify-center">
          <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
        </div>
        <h2 className="text-xl font-bold text-neutral-900 font-ethiopic">
          {t('መግባት ያስፈልጋል', 'Authentication Required', 'Seensi Barbaachisaadha', 'ምእታው የድሊ')}
        </h2>
        <p className="text-xs text-neutral-600">
          {t(
            'የተጠቃሚ መገለጫዎን ለማየት እባክዎ መጀመሪያ ወደ ሲስተሙ ይግቡ።',
            'Please sign in to view your user profile and assigned cases.',
            'Ibsa fayyadamaa keessan arguuf dura gara sirnaatti seenaa.',
            'ናይ ተጠቃሚ ፕሮፋይልኩም ንምርኣይ ቅድም ናብ ሲስተም ይእተዉ።'
          )}
        </p>
        <div className="pt-2">
          <Button onClick={() => router.push('/login?redirect=/profile')}>
            {t('ወደ መግቢያ ገጽ ሂድ', 'Go to Login', 'Gara Fuula Seensaatti', 'ናብ ገጽ መእተዊ ኺዱ')}
          </Button>
        </div>
      </div>
    );
  }

  const handleLogout = async () => {
    await logout();
    router.push('/');
  };

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left space-y-8">
      {/* Header Profile Card */}
      <div className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-8 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div className="flex items-center gap-5">
          <div className="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-800 to-primary-950 text-accent-300 font-bold text-2xl flex items-center justify-center shadow-md font-mono flex-shrink-0">
            {user.name.charAt(0).toUpperCase()}
          </div>

          <div className="space-y-1">
            <h1 className="text-2xl font-extrabold text-neutral-900 leading-tight">
              {user.name}
            </h1>
            <p className="text-xs text-neutral-500 font-mono">{user.email}</p>
            {user.username && (
              <p className="text-[11px] text-neutral-400">@{user.username}</p>
            )}
          </div>
        </div>

        <div className="flex items-center gap-3">
          <Button variant="outline" size="sm" onClick={handleLogout}>
            {t('ውጣ', 'Log Out', 'Ba\'i', 'ውጻእ')}
          </Button>
        </div>
      </div>

      {/* Account Details & Role Badges */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Roles & Permissions */}
        <div className="bg-white rounded-2xl border border-neutral-200 p-6 shadow-sm space-y-4">
          <h3 className="text-sm font-bold text-neutral-900 border-l-4 border-primary-700 pl-2">
            {t('የተሰጡ ሚናዎች', 'System Roles & Permissions', 'Gahee Hojii Sirnaa', 'ዝተወሃቡ ናይ ስራሕ ግደታት')}
          </h3>

          <div className="flex flex-wrap gap-2 pt-1">
            {user.roles && user.roles.length > 0 ? (
              user.roles.map((role, idx) => (
                <Badge key={idx} variant="in_progress" size="md">
                  {role.toUpperCase().replace('_', ' ')}
                </Badge>
              ))
            ) : (
              <Badge variant="neutral" size="md">
                CITIZEN USER
              </Badge>
            )}
          </div>

          <p className="text-xs text-neutral-500 leading-relaxed pt-2">
            {t(
              'የእርስዎ የተጠቃሚ መብት በከተማ አስተዳደሩ የደንብ ህግ ስልጣን መሰረት የተመደበ ነው።',
              'Your permissions are authorized according to municipal code enforcement jurisdiction.',
              'Mirgi fayyadamaa keessan aangoo seera dambii bulchiinsa magaalaatiin ramadame.',
              'ናይ ተጠቃሚ መሰልኩም ብመሰረት ሕጊ ደንቢ ምምሕዳር ከተማ ዝተመደበ እዩ።'
            )}
          </p>
        </div>

        {/* Assigned Jurisdiction */}
        <div className="bg-white rounded-2xl border border-neutral-200 p-6 shadow-sm space-y-4">
          <h3 className="text-sm font-bold text-neutral-900 border-l-4 border-accent-500 pl-2">
            {t('የስራ ወይም የመኖሪያ ክልል', 'Assigned Jurisdiction', 'Daangaa Hojii ykn Jireenyaa', 'ናይ ስራሕ ወይ መነባበሪ ክልል')}
          </h3>

          <div className="grid grid-cols-2 gap-4 text-xs">
            <div>
              <span className="text-neutral-400 block mb-1">
                {t('ክፍለ ከተማ', 'Sub-City', 'Kutaa Magaalaa', 'ክፍለ ከተማ')}
              </span>
              <span className="font-semibold text-neutral-800 text-sm">
                {user.sub_city
                  ? (locale === 'en' ? (user.sub_city.name_en || user.sub_city.name_am) : (user.sub_city.name_am || user.sub_city.name_en))
                  : t('መላው አዲስ አበባ', 'City-Wide (Addis Ababa)', 'Finfinnee Guutuu', 'መላእ ኣዲስ ኣበባ')}
              </span>
            </div>

            <div>
              <span className="text-neutral-400 block mb-1">
                {t('ወረዳ', 'Woreda', 'Aanaa', 'ወረዳ')}
              </span>
              <span className="font-semibold text-neutral-800 text-sm">
                {user.woreda
                  ? (locale === 'en' ? (user.woreda.name_en || user.woreda.name_am) : (user.woreda.name_am || user.woreda.name_en))
                  : t('ሁሉም ወረዳዎች', 'All Woredas', 'Aanaalee Hunda', 'ኩሎም ወረዳታት')}
              </span>
            </div>
          </div>

          <p className="text-xs text-neutral-500 pt-2">
            {t(
              'በዚህ የስልጣን ክልል ስር የሚቀርቡ አቤቱታዎች በቀጥታ ይመደቡልዎታል።',
              'Complaints filed within this jurisdiction are routed directly to your dashboard.',
              'Koomiiwwan daangaa kana keessatti dhiyaatan kallattiin isiniif ramadamu.',
              'ኣብዚ ናይ ስልጣን ክልል ዝቐርቡ ጥርዓናት ብቀጥታ ይምደቡልኩም።'
            )}
          </p>
        </div>
      </div>

      {/* Quick Action Shortcuts */}
      <div className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-8 shadow-sm space-y-4">
        <h3 className="text-sm font-bold text-neutral-900 mb-4">
          {t('ፈጣን አገልግሎቶች', 'Quick Portal Actions', 'Tajaajiloota Saffisaa', 'ቅልጡፋት ኣገልግሎታት')}
        </h3>

        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <Link
            href="/complaints/new"
            className="p-4 rounded-xl bg-neutral-50 hover:bg-primary-50 border border-neutral-200 transition-colors block text-left group"
          >
            <span className="text-xs font-bold text-primary-900 group-hover:underline block font-ethiopic">
              {t('አዲስ አቤቱታ ያቅርቡ', 'File New Complaint', 'Koomii Haaraa Dhiyeessi', 'ሓድሽ ጥርዓን ኣእትዉ')}
            </span>
            <span className="text-[11px] text-neutral-500">
              {t('ህጋዊ አቤቱታ ያስገቡ', 'Submit formal grievance', 'Koomii seera qabeessa galchaa', 'ሕጋዊ ጥርዓን ኣእትዉ')}
            </span>
          </Link>

          <Link
            href="/track"
            className="p-4 rounded-xl bg-neutral-50 hover:bg-primary-50 border border-neutral-200 transition-colors block text-left group"
          >
            <span className="text-xs font-bold text-primary-900 group-hover:underline block font-ethiopic">
              {t('ሁኔታ ይከታተሉ', 'Track Cases', 'Haala Dhimmaa Hordofaa', 'ኩነታት ተከታተሉ')}
            </span>
            <span className="text-[11px] text-neutral-500">
              {t('የቀረቡ ጉዳዮችን ደረጃ ይመርምሩ', 'Inspect pending cases', 'Sadarkaa dhimmoota jiran ilaalaa', 'ደረጃ ዝቐረቡ ጉዳያት መርምሩ')}
            </span>
          </Link>

          <Link
            href="/tips/new"
            className="p-4 rounded-xl bg-neutral-50 hover:bg-accent-50 border border-neutral-200 transition-colors block text-left group"
          >
            <span className="text-xs font-bold text-accent-800 group-hover:underline block font-ethiopic">
              {t('ሚስጥራዊ ጥቆማ ይስጡ', 'Submit Confidential Tip', 'Eeruu Iccitii Kenni', 'ምስጢራዊ ሓበሬታ ሃቡ')}
            </span>
            <span className="text-[11px] text-neutral-500">
              {t('ያለ ማንነት መግለጽ ይጠቁሙ', 'Report safely without identity', 'Eenyummaa malee gabaasaa', 'መንነትኩም ከይገለጽኩም ሓበሬታ ሃቡ')}
            </span>
          </Link>
        </div>
      </div>
    </div>
  );
}
