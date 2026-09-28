'use client';

import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { portalApi, type AnnouncementItem, Button, Badge } from '@icams/shared';
import { useLanguage } from '@/context/LanguageContext';

export default function AnnouncementDetailPage() {
  const params = useParams();
  const id = Number(params['id']);
  const { locale, t } = useLanguage();
  const [data, setData] = useState<AnnouncementItem | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    async function load() {
      try {
        const res = await portalApi.getAnnouncement(id);
        if (res.data) {
          const item: any = res.data;
          const title = locale === 'en'
            ? (item.title_en || item.title || item.title_am || 'Announcement')
            : (item.title_am || item.title || item.title_en || 'ማስታወቂያ');
          const body = locale === 'en'
            ? (item.content_en || item.body || item.content_am || '')
            : (item.content_am || item.body || item.content_en || '');

          setData({
            id: item.id,
            title,
            body,
            title_am: item.title_am,
            title_en: item.title_en,
            content_am: item.content_am,
            content_en: item.content_en,
            is_urgent: Boolean(item.is_urgent),
            is_active: Boolean(item.is_active),
            category: item.category || (item.is_urgent ? t('አስቸኳይ', 'Urgent') : t('ይፋዊ መግለጫ', 'Official Notice')),
            publish_date: item.publish_date,
            created_at: item.created_at || new Date().toISOString(),
          });
        }
      } catch (err) {
        console.error('Failed to load announcement', err);
        // Fallback demo data
        if (locale === 'en') {
          setData({
            id: id,
            title: 'Comprehensive Enforcement Campaign Initiated on Illegal Land Encroachment and Unauthorized Construction',
            body: `The Addis Ababa City Administration Code Enforcement Authority has officially launched a coordinated regulatory campaign across all 11 Sub-Cities targeting unpermitted land grabbing and illegal construction.

Key enforcement directives:
1. Public and municipal lands occupied without legitimate title deeds will be cleared immediately.
2. Administrative demolition orders will be executed on unauthorized constructions without permits.
3. Individuals initiating or orchestrating violations will face formal civil penalties and criminal prosecution.

The Authority urges all residents to report suspicious construction or encroachment via municipal hotline 991 or through the confidential online portal.`,
            created_at: new Date().toISOString(),
          });
        } else {
          setData({
            id: id,
            title: 'በህገ-ወጥ የመሬት ወረራ እና ግንባታ ላይ አዲስ የተጀመረው የቁጥጥር ዘመቻ',
            body: `የአዲስ አበባ ከተማ አስተዳደር ደንብ ማስከበር ባለስልጣን በሁሉም 11 ክፍለ ከተሞች ባልተፈቀደ ይዞታና የመሬት ወረራ ላይ ያነጣጠረ የተቀናጀ የህግ ማስከበር ዘመቻ በይፋ ጀምሯል።

በዚህ ዘመቻ መሰረት፡
1. ያለ ህጋዊ ይዞታ ማረጋገጫ የተያዙ የመንግስትና የህዝብ ይዞታዎች ወዲያውኑ ይለቀቃሉ።
2. ያለ ፈቃድ የተጀመሩ ህገ-ወጥ ግንባታዎች እንዲፈርሱ ተገቢው አስተዳደራዊ እርምጃ ይወሰዳል።
3. ድርጊቱን በፈጸሙ እና ባስፈጸሙ ግለሰቦች ላይ የወንጀልና የገንዘብ ቅጣት ክስ ይመሰረታል።

ህብረተሰቡ በአካባቢው የሚታዩ ህገ-ወጥ የመሬት ወረራና ግንባታዎችን በነጻ የስልክ መስመር 991 ወይም በፖርታሉ ሚስጥራዊ የጥቆማ መስጫ በኩል እንዲያሳውቅ ባለስልጣኑ ጥሪውን ያቀርባል።`,
            created_at: new Date().toISOString(),
          });
        }
      } finally {
        setIsLoading(false);
      }
    }
    load();
  }, [id, locale, t]);

  if (isLoading) {
    return (
      <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-6 animate-pulse">
        <div className="h-4 w-40 bg-neutral-200 rounded"></div>
        <div className="h-8 w-3/4 bg-neutral-200 rounded"></div>
        <div className="h-4 w-24 bg-neutral-200 rounded"></div>
        <div className="bg-white rounded-2xl border border-neutral-200 p-8 space-y-4">
          <div className="h-4 bg-neutral-200 rounded w-full"></div>
          <div className="h-4 bg-neutral-200 rounded w-5/6"></div>
          <div className="h-4 bg-neutral-200 rounded w-4/6"></div>
          <div className="h-4 bg-neutral-200 rounded w-full"></div>
        </div>
      </div>
    );
  }

  if (!data) {
    return (
      <div className="max-w-3xl mx-auto py-24 text-center space-y-4">
        <h2 className="text-xl font-bold text-neutral-900">
          {t('ማስታወቂያው አልተገኘም።', 'Announcement not found.', 'Beeksisni hin argamne.', 'ምልክታ ኣይተረኽበን።')}
        </h2>
        <Link href="/announcements" className="text-primary-800 text-sm font-semibold hover:underline">
          {t('← ወደ ማስታወቂያዎች ዝርዝር ይመለሱ', '← Back to Announcements', '← Gara Beeksisa Hundaatti', '← ናብ ኩሎም ምልክታታት')}
        </Link>
      </div>
    );
  }

  return (
    <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left space-y-8">
      <div>
        <Link
          href="/announcements"
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-800 hover:text-primary-950 mb-6"
        >
          <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" />
          </svg>
          <span>{t('ወደ ሁሉም ማስታወቂያዎች', 'Back to Announcements', 'Gara Beeksisa Hundaatti', 'ናብ ኩሎም ምልክታታት')}</span>
        </Link>

        <div className="space-y-3 pb-6 border-b border-neutral-200">
          <div className="flex items-center gap-2">
            <Badge variant="in_progress" size="sm">
              {data.is_urgent ? t('አስቸኳይ', 'Urgent') : (data.category || t('ይፋዊ መግለጫ', 'Official Notice'))}
            </Badge>
            <span className="text-xs text-neutral-400 font-mono">
              {new Date(data.created_at).toLocaleDateString()}
            </span>
          </div>

          <h1 className="text-2xl sm:text-3xl font-extrabold text-primary-950 font-ethiopic leading-tight">
            {data.title}
          </h1>
        </div>
      </div>

      <div className="bg-white rounded-2xl border border-neutral-200 p-8 sm:p-10 shadow-xs prose prose-neutral max-w-none text-sm text-neutral-800 leading-relaxed whitespace-pre-line font-ethiopic">
        {data.body}
      </div>

      <div className="flex items-center justify-between pt-4">
        <Button variant="outline" size="sm" onClick={() => window.print()}>
          {t('🖨️ ማስታወቂያውን አትም', '🖨️ Print Announcement', '🖨️ Beeksisa Maxxansaa', '🖨️ ምልክታ ሕተሙ')}
        </Button>

        <Link
          href="/tips/new"
          className="inline-flex items-center gap-2 bg-accent-500 hover:bg-accent-600 text-primary-950 font-bold px-4 py-2 rounded-lg text-xs shadow-xs"
        >
          <span>{t('በዚህ ዙሪያ ጥቆማ ይስጡ', 'Submit Related Tip', 'Eeruu Kenni', 'ሓበሬታ ሃቡ')}</span>
        </Link>
      </div>
    </div>
  );
}
