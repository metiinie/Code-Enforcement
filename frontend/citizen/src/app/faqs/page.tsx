'use client';

import React, { useState, useEffect } from 'react';
import { portalApi } from '@icams/shared';

interface FaqItem {
  id: number;
  question: string;
  answer: string;
  category?: string;
}

export default function FaqsPage() {
  const [faqs, setFaqs] = useState<FaqItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [openId, setOpenId] = useState<number | null>(1);
  const [search, setSearch] = useState('');

  useEffect(() => {
    async function loadFaqs() {
      try {
        const res = await portalApi.getFaqs();
        if (res.data && Array.isArray(res.data)) {
          setFaqs(res.data);
        }
      } catch (err) {
        console.error('Failed to load FAQs', err);
        // Fallback comprehensive bilingual municipal FAQs
        setFaqs([
          {
            id: 1,
            question: 'በአቤቱታ (Complaint) እና በጥቆማ (Tip) መካከል ያለው ልዩነት ምንድን ነው?',
            answer:
              'አቤቱታ በቀጥታ በእርስዎ ይዞታ፣ መኖሪያ ወይም ንግድ ላይ ለደረሰ ጉዳት ህጋዊ ውሳኔ ለማግኘት በስምዎ የሚቀርብ ኦፊሴላዊ ቅሬታ ሲሆን የቲኬት ቁጥር ይሰጥዎታል። ጥቆማ ደግሞ ማንነት ሳይገለጽ በማህበረሰቡ ውስጥ የሚታዩ አጠቃላይ የደንብ ጥሰቶችን (እንደ ህገ-ወጥ ግንባታ ወይም ቆሻሻ መጣል) ለባለስልጣኑ ለማሳወቅ የሚያገለግል 100% ሚስጥራዊ ዘገባ ነው።',
            category: 'አጠቃላይ / General',
          },
          {
            id: 2,
            question: 'ጥቆማዬ በእርግጥ ማንነቴ ሳይታወቅ ሚስጥራዊ ሆኖ ይቆያል?',
            answer:
              'አዎ። የሚስጥራዊ ጥቆማ ስርዓቱ የእርስዎን ስም፣ ስልክ ቁጥር ወይም አይፒ አድራሻ በምንም አይነት መንገድ ከመዝገቡ ጋር አያያይዝም። የጥቆማውን ሂደት ለመከታተል የሚያስችልዎ የሚስጥር ቶከን ኮድ (Token) ብቻ በስክሪኑ ላይ ይሰጥዎታል።',
            category: 'ሚስጥራዊነት / Anonymity',
          },
          {
            id: 3,
            question: 'አቤቱታ ካቀረብኩ በኋላ በምን ያህል ጊዜ ውስጥ እርምጃ ይወሰዳል?',
            answer:
              'እንደ ጥሰቱ አጣዳፊነት ይወሰናል። አስቸኳይ የአደጋና የመንገድ እገዳ ጥሰቶች በ24 ሰዓታት ውስጥ የመስክ ምላሽ ያገኛሉ። መደበኛ የግንባታና የይዞታ አቤቱታዎች ደግሞ በ3 እስከ 5 የስራ ቀናት ውስጥ በክፍለ ከተማውና ወረዳው ደንብ አስከባሪዎች ተጣርተው ውሳኔ ይሰጥባቸዋል።',
            category: 'የስራ ሂደት / Process',
          },
          {
            id: 4,
            question: 'የተሰጠኝን የቲኬት ቁጥር (Ticket Number) እንዴት መከታተል እችላለሁ?',
            answer:
              'በፖርታሉ የላይኛው ክፍል የሚገኘውን "Track Case / ሁኔታ መከታተያ" በመጫን ወይም በዋናው ገጽ ላይ የቲኬት ቁጥርዎን (ለምሳሌ CMP-2026...) በማስገባት የጉዳዩን ሂደት፣ የተመደበለትን ባለሙያ እና የተወሰደውን እርምጃ ደረጃ በደረጃ ማየት ይችላሉ።',
            category: 'ክትትል / Tracking',
          },
          {
            id: 5,
            question: 'ህገ-ወጥ ቆሻሻ ሲጣል ካየሁ ምን ዓይነት ማስረጃዎችን ማያያዝ እችላለሁ?',
            answer:
              'ድርጊቱ የተፈጸመበትን ትክክለኛ ሰዓትና ቦታ የሚያሳይ ፎቶ፣ የተሽከርካሪ ታርጋ ቁጥር ወይም አጭር ቪዲዮ በፖርታሉ የማስረጃ መስቀያ በኩል ማያያዝ ይችላሉ። ማስረጃው የደንብ ማስከበር እርምጃው ፈጣን እንዲሆን ከፍተኛ እገዛ ያደርጋል።',
            category: 'ማስረጃ / Evidence',
          },
        ]);
      } finally {
        setIsLoading(false);
      }
    }
    loadFaqs();
  }, []);

  const toggle = (id: number) => {
    setOpenId(openId === id ? null : id);
  };

  const filtered = faqs.filter(
    (f) =>
      f.question.toLowerCase().includes(search.toLowerCase()) ||
      f.answer.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left">
      <div className="text-center space-y-3 mb-10">
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold">
          የተደጋጋሚ ጥያቄዎችና መልሶች
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          ተደጋግመው የሚጠየቁ ጥያቄዎች (FAQs)
        </h1>
        <p className="text-sm text-neutral-600 max-w-xl mx-auto">
          Find clear answers to common questions about filing complaints, submitting anonymous tips, and enforcement procedures.
        </p>
      </div>

      {/* Search Filter */}
      <div className="max-w-md mx-auto mb-10">
        <input
          type="text"
          placeholder="ጥያቄዎችን ይፈልጉ... (Search FAQs)"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-full rounded-xl border border-neutral-300 py-3 px-4 text-sm bg-white shadow-xs focus:outline-none focus:ring-2 focus:ring-primary-700"
        />
      </div>

      {/* Accordion List */}
      {isLoading ? (
        <div className="py-20 text-center text-sm text-neutral-500">ጥያቄዎች በመጫን ላይ ናቸው...</div>
      ) : filtered.length === 0 ? (
        <div className="py-16 text-center text-sm text-neutral-500 bg-white rounded-2xl border border-neutral-200">
          ምንም የተገኘ መልስ የለም (No FAQs found matching your query).
        </div>
      ) : (
        <div className="space-y-4">
          {filtered.map((item) => {
            const isOpen = openId === item.id;

            return (
              <div
                key={item.id}
                className="bg-white rounded-2xl border border-neutral-200/80 shadow-xs overflow-hidden transition-all"
              >
                <button
                  type="button"
                  onClick={() => toggle(item.id)}
                  className="w-full p-5 sm:p-6 text-left flex items-center justify-between gap-4 hover:bg-neutral-50/60 transition-colors cursor-pointer"
                >
                  <span className="font-bold text-neutral-900 text-sm sm:text-base font-ethiopic leading-snug">
                    {item.question}
                  </span>

                  <span
                    className={`w-6 h-6 rounded-full bg-primary-50 text-primary-800 flex items-center justify-center flex-shrink-0 transition-transform ${
                      isOpen ? 'rotate-180 bg-primary-800 text-white' : ''
                    }`}
                  >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" />
                    </svg>
                  </span>
                </button>

                {isOpen && (
                  <div className="px-5 pb-6 sm:px-6 pt-1 text-neutral-600 text-xs sm:text-sm leading-relaxed border-t border-neutral-100 font-ethiopic">
                    {item.answer}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}

      {/* Still need help CTA */}
      <div className="mt-12 p-6 rounded-2xl bg-primary-50 border border-primary-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
        <div>
          <h4 className="font-bold text-primary-950 text-sm font-ethiopic">የሚፈልጉትን መልስ አላገኙም?</h4>
          <p className="text-xs text-primary-800">የቀጥታ ስልክ መስመሮቻችንን በመደወል መረጃ ማግኘት ይችላሉ።</p>
        </div>
        <a
          href="tel:0111264444"
          className="bg-primary-800 hover:bg-primary-900 text-white font-semibold text-xs py-2.5 px-5 rounded-xl transition-colors shadow-xs"
        >
          📞 011-126-4444 ይደውሉ
        </a>
      </div>
    </div>
  );
}
