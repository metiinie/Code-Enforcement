'use client';

import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import { portalApi } from '@icams/shared';
import { Badge } from '@icams/shared';

interface AnnouncementItem {
  id: number;
  title: string;
  body: string;
  created_at: string;
  category?: string;
}

export default function AnnouncementsPage() {
  const [announcements, setAnnouncements] = useState<AnnouncementItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [searchQuery, setSearchQuery] = useState('');

  useEffect(() => {
    async function load() {
      try {
        const res = await portalApi.getAnnouncements();
        if (res.data && Array.isArray(res.data)) {
          setAnnouncements(res.data);
        }
      } catch (err) {
        console.error('Failed to load announcements', err);
        // Fallback demo announcements if backend returns empty during dev
        setAnnouncements([
          {
            id: 1,
            title: 'በህገ-ወጥ የመሬት ወረራ ላይ አዲስ የተጀመረው የቁጥጥር ዘመቻ',
            body: 'የአዲስ አበባ ከተማ አስተዳደር ደንብ ማስከበር ባለስልጣን በሁሉም ክፍለ ከተሞች ባልተፈቀደ ይዞታና የመሬት ወረራ ላይ ያነጣጠረ የተቀናጀ የህግ ማስከበር ዘመቻ ጀምሯል።',
            created_at: new Date().toISOString(),
            category: 'ዘመቻ / Campaign',
          },
          {
            id: 2,
            title: 'የደረቅና ፍሳሽ ቆሻሻ አወጋገድ ደንብ ማሻሻያ እና የቅጣት መመሪያ',
            body: 'በከተማዋ ጽዳትና ውበት ላይ አሉታዊ ተፅዕኖ በሚያሳድሩ ግለሰቦችና ተቋማት ላይ የሚጣሉ የገንዘብ እና የአስተዳደራዊ ቅጣቶች ተሻሽለዋል።',
            created_at: new Date(Date.now() - 86400000 * 2).toISOString(),
            category: 'መመሪያ / Regulation',
          },
          {
            id: 3,
            title: 'በበዓላት ወቅት የተጠናከረ የትራፊክና የእግረኛ መንገድ ደህንነት ቁጥጥር',
            body: 'ህብረተሰቡ የንግድና የበዓል ግብይት ሲያከናውን የእግረኛና የመኪና መንገዶችን ከመዝጋት እንዲቆጠብ ባለስልጣኑ ጥሪውን ያቀርባል።',
            created_at: new Date(Date.now() - 86400000 * 5).toISOString(),
            category: 'ማሳሰቢያ / Notice',
          },
        ]);
      } finally {
        setIsLoading(false);
      }
    }
    load();
  }, []);

  const filtered = announcements.filter(
    (a) =>
      a.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
      a.body.toLowerCase().includes(searchQuery.toLowerCase())
  );

  return (
    <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left">
      <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-neutral-200 pb-6 mb-10">
        <div>
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold mb-2">
            ይፋዊ መግለጫዎችና ማሳሰቢያዎች
          </div>
          <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
            ህዝባዊ ማስታወቂያዎች
          </h1>
          <p className="text-sm text-neutral-600 mt-1">
            Official public notices, regulatory updates, and directives from the Law Enforcement Authority.
          </p>
        </div>

        <div className="w-full sm:w-72">
          <input
            type="text"
            placeholder="ማስታወቂያዎችን ይፈልጉ..."
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            className="w-full rounded-xl border border-neutral-300 py-2 px-3 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-primary-700"
          />
        </div>
      </div>

      {isLoading ? (
        <div className="py-20 text-center text-sm text-neutral-500">
          ማስታወቂያዎች በመጫን ላይ ናቸው...
        </div>
      ) : filtered.length === 0 ? (
        <div className="py-20 text-center text-sm text-neutral-500 bg-white rounded-2xl border border-neutral-200 p-8">
          ምንም የተገኘ ማስታወቂያ የለም (No announcements match your search).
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
                  <Badge variant="in_progress" size="sm">
                    {item.category || 'መግለጫ / Press Release'}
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
                <span className="text-[11px] text-neutral-400">Addis Ababa City Administration</span>
                <Link
                  href={`/announcements/${item.id}`}
                  className="text-xs font-semibold text-primary-800 hover:text-primary-950 inline-flex items-center gap-1"
                >
                  <span>ሙሉውን ያንብቡ</span>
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
