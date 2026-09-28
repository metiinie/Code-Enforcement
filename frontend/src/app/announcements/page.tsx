'use client';

import React, { useState, useEffect, useCallback, useRef } from 'react';
import Link from 'next/link';
import { portalApi, type AnnouncementItem, Badge, Button } from '@icams/shared';
import { AnnouncementCardSkeleton } from '@/components/skeletons';
import { useLanguage } from '@/context/LanguageContext';

export default function AnnouncementsPage() {
  const { locale, t } = useLanguage();
  const [announcements, setAnnouncements] = useState<AnnouncementItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [searchQuery, setSearchQuery] = useState('');
  const isMountedRef = useRef(true);

  const loadAnnouncements = useCallback(async (force = false) => {
    setIsLoading(true);
    setError(null);

    try {
      const res = await portalApi.getAnnouncements(force);
      let rawList: any[] = [];
      if (res?.data && Array.isArray(res.data)) {
        rawList = res.data;
      } else if (res?.data && typeof res.data === 'object' && Array.isArray((res.data as any).data)) {
        rawList = (res.data as any).data;
      } else if (Array.isArray(res)) {
        rawList = res;
      }

      const normalized: AnnouncementItem[] = rawList.map((item: any) => {
        const title = locale === 'en'
          ? (item.title_en || item.title || item.title_am || 'Announcement')
          : (item.title_am || item.title || item.title_en || 'ማስታወቂያ');
        const body = locale === 'en'
          ? (item.content_en || item.body || item.content_am || '')
          : (item.content_am || item.body || item.content_en || '');

        return {
          id: Number(item.id),
          title,
          body,
          title_am: item.title_am,
          title_en: item.title_en,
          content_am: item.content_am,
          content_en: item.content_en,
          is_urgent: Boolean(item.is_urgent),
          is_active: item.is_active !== undefined ? Boolean(item.is_active) : true,
          category: item.category || (item.is_urgent ? t('አስቸኳይ', 'Urgent') : t('መግለጫ', 'Official Notice')),
          publish_date: item.publish_date,
          created_at: item.created_at || new Date().toISOString(),
        };
      });

      if (isMountedRef.current) {
        setAnnouncements(normalized);
      }
    } catch (err: any) {
      console.error('Failed to load announcements', err);
      if (isMountedRef.current) {
        setError(
          err?.message ||
            t(
              'የማስታወቂያ መረጃዎችን ማግኘት አልተቻለም። እባክዎ ጥቂት ቆይተው እንደገና ይሞክሩ።',
              'Unable to fetch announcements. Please try again shortly.',
              'Odeeffannoo beeksisaa argachuun hin danda\'amne.',
              'ሓበሬታ ምልክታታት ምርካብ ኣይተኻእለን።'
            )
        );
      }
    } finally {
      if (isMountedRef.current) {
        setIsLoading(false);
      }
    }
  }, [locale, t]);

  useEffect(() => {
    isMountedRef.current = true;
    loadAnnouncements();

    return () => {
      isMountedRef.current = false;
    };
  }, [loadAnnouncements]);

  const filtered = announcements.filter(
    (a) =>
      (a.title || '').toLowerCase().includes(searchQuery.toLowerCase()) ||
      (a.body || '').toLowerCase().includes(searchQuery.toLowerCase())
  );

  return (
    <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left">
      <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-neutral-200 pb-6 mb-10">
        <div>
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold mb-2">
            {t('ይፋዊ መግለጫዎችና ማሳሰቢያዎች', 'Official Notices & Directives', 'Beeksisaafi Akeekkachiisa Seera Qabeessa', 'ወግዓዊ መግለጺታትን መጠንቀቕታታትን')}
          </div>
          <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
            {t('ህዝባዊ ማስታወቂያዎች', 'Public Announcements', 'Beeksisa Uummataa', 'ህዝባዊ ምልክታታት')}
          </h1>
          <p className="text-sm text-neutral-600 mt-1">
            {t(
              'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን ይፋዊ መግለጫዎች፣ መመሪያዎችና ወቅታዊ ህዝባዊ ማሳሰቢያዎች።',
              'Official public notices, regulatory updates, and directives from the Law Enforcement Authority.',
              'Beeksisa uummataa, qajeelfamootafi odeeffannoo yeroo Abbaa Taayitaa Dambii Magaalaa Finfinnee.',
              'ወግዓዊ መግለጺታት፣ መምርሒታትን ህዝባዊ ምልክታታትን ባለስልጣን ምክባር ደንቢ ከተማ ኣዲስ ኣበባ።'
            )}
          </p>
        </div>

        <div className="w-full sm:w-72">
          <input
            type="text"
            placeholder={t('ማስታወቂያዎችን ይፈልጉ...', 'Search announcements...', 'Beeksisa barbaadaa...', 'ምልክታታት ድለዩ...')}
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            className="w-full rounded-xl border border-neutral-300 py-2 px-3 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-primary-700"
          />
        </div>
      </div>

      {isLoading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {[1, 2, 3, 4].map((i) => (
            <AnnouncementCardSkeleton key={i} />
          ))}
        </div>
      ) : error ? (
        <div className="p-8 text-center rounded-2xl border border-red-200 bg-red-50 text-red-800 space-y-4">
          <div className="w-12 h-12 rounded-full bg-red-100 text-red-600 mx-auto flex items-center justify-center">
            <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
          </div>
          <p className="text-sm font-medium">{error}</p>
          <Button onClick={() => loadAnnouncements(true)} size="sm">
            {t('እንደገና ይሞክሩ', 'Retry', 'Irra deebi\'aa yaalaa', 'ደጊምኩም ፈትኑ')}
          </Button>
        </div>
      ) : filtered.length === 0 ? (
        <div className="py-16 text-center text-sm text-neutral-500 bg-white rounded-2xl border border-neutral-200 p-8 space-y-2">
          <p className="font-semibold text-neutral-700">
            {t('ምንም የተገኘ ማስታወቂያ የለም።', 'No announcements found.', 'Beeksisni tokkollee hin argamne.', 'ዋላ ሓደ ምልክታ ኣይተረኽበን።')}
          </p>
          <p className="text-xs text-neutral-400">
            {searchQuery
              ? t('የፍለጋ ቃሉን ቀይረው እንደገና ይሞክሩ።', 'Try adjusting your search query.', 'Jechoota barbaacha jijjiiraa yaalaa.', 'ቃላት ምድላይ ቀዪርኩም ፈትኑ።')
              : t('በቅርብ ጊዜ የወጡ ህዝባዊ ማስታወቂያዎች እዚህ ይለጠፋሉ።', 'Published notices will appear here.', 'Beeksisoonni haaraan asitti maxxanfamu.', 'ሓደሽቲ ምልክታታት ኣብዚ ይልጠፉ።')}
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {filtered.map((item) => (
            <article
              key={item.id}
              className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-7 shadow-xs hover:border-primary-400 hover:shadow-md transition-all flex flex-col justify-between"
            >
              <div className="space-y-3">
                <div className="flex items-center justify-between text-xs">
                  <Badge variant={item.is_urgent ? 'critical' : 'in_progress'} size="sm">
                    {item.is_urgent ? t('አስቸኳይ', 'Urgent') : (item.category || t('መግለጫ', 'Press Release'))}
                  </Badge>
                  <time className="text-neutral-400 font-mono">
                    {new Date(item.created_at).toLocaleDateString()}
                  </time>
                </div>

                <h3 className="text-lg font-bold text-neutral-900 font-ethiopic leading-snug hover:text-primary-800 transition-colors">
                  <Link href={`/announcements/${item.id}`}>{item.title}</Link>
                </h3>

                <p className="text-xs text-neutral-600 line-clamp-3 leading-relaxed">
                  {item.body}
                </p>
              </div>

              <div className="pt-6 border-t border-neutral-100 mt-6 flex items-center justify-between">
                <span className="text-[11px] text-neutral-400">
                  {t('የአዲስ አበባ ከተማ አስተዳደር', 'Addis Ababa City Administration')}
                </span>
                <Link
                  href={`/announcements/${item.id}`}
                  className="text-xs font-semibold text-primary-800 hover:text-primary-950 inline-flex items-center gap-1"
                >
                  <span>{t('ሙሉውን ያንብቡ', 'Read Full Notice', 'Guutuu Dubbisaa', 'ምሉእ ኣንብቡ')}</span>
                  <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                  </svg>
                </Link>
              </div>
            </article>
          ))}
        </div>
      )}
    </div>
  );
}
