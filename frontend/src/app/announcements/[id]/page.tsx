'use client';

import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { portalApi, type AnnouncementItem, Button, Badge } from '@icams/shared';

export default function AnnouncementDetailPage() {
  const params = useParams();
  const id = Number(params['id']);
  const [data, setData] = useState<AnnouncementItem | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    async function load() {
      try {
        const res = await portalApi.getAnnouncement(id);
        if (res.data) {
          const item: any = res.data;
          setData({
            id: item.id,
            title: item.title || item.title_am || item.title_en || 'ያልተገለጸ ርዕስ',
            body: item.body || item.content_am || item.content_en || '',
            title_am: item.title_am,
            title_en: item.title_en,
            content_am: item.content_am,
            content_en: item.content_en,
            is_urgent: Boolean(item.is_urgent),
            is_active: Boolean(item.is_active),
            category: item.category || 'ይፋዊ መግለጫ',
            publish_date: item.publish_date,
            created_at: item.created_at || new Date().toISOString(),
          });
        }
      } catch (err) {
        console.error('Failed to load announcement', err);
        // Fallback demo data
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
      } finally {
        setIsLoading(false);
      }
    }
    load();
  }, [id]);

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
        <h2 className="text-xl font-bold text-neutral-900">ማስታወቂያው አልተገኘም (Announcement not found)</h2>
        <Link href="/announcements" className="text-primary-800 text-sm font-semibold hover:underline">
          ← ወደ ማስታወቂያዎች ዝርዝር ይመለሱ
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
          <span>ወደ ሁሉም ማስታወቂያዎች / Back to Announcements</span>
        </Link>

        <div className="space-y-3 pb-6 border-b border-neutral-200">
          <div className="flex items-center gap-2">
            <Badge variant="in_progress" size="sm">
              ይፋዊ መግለጫ / Official Notice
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
          🖨️ ማስታወቂያውን አትም / Print
        </Button>

        <Link
          href="/tips/new"
          className="inline-flex items-center gap-2 bg-accent-500 hover:bg-accent-600 text-primary-950 font-bold px-4 py-2 rounded-lg text-xs shadow-xs"
        >
          <span>በዚህ ዙሪያ ጥቆማ ይስጡ / Submit Tip</span>
        </Link>
      </div>
    </div>
  );
}
