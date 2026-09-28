'use client';

import React, { useState, useEffect } from 'react';
import { portalApi } from '@icams/shared';
import { useLanguage } from '@/context/LanguageContext';

interface LocalizedFaqItem {
  id: number;
  question: string;
  answer: string;
  category?: string;
}

export default function FaqsPage() {
  const { locale, t } = useLanguage();
  const [faqs, setFaqs] = useState<LocalizedFaqItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [openId, setOpenId] = useState<number | null>(1);
  const [search, setSearch] = useState('');

  useEffect(() => {
    async function loadFaqs() {
      try {
        const res = await portalApi.getFaqs();
        if (res.data && Array.isArray(res.data) && res.data.length > 0) {
          const mapped = res.data.map((item: any, idx: number) => ({
            id: Number(item.id || idx + 1),
            question: locale === 'en' ? (item.question_en || item.question || item.question_am) : (item.question_am || item.question || item.question_en),
            answer: locale === 'en' ? (item.answer_en || item.answer || item.answer_am) : (item.answer_am || item.answer || item.answer_en),
            category: locale === 'en' ? (item.category_en || item.category || item.category_am) : (item.category_am || item.category || item.category_en),
          }));
          setFaqs(mapped);
          return;
        }
      } catch (err) {
        console.error('Failed to load FAQs from API', err);
      }

      // Default comprehensive localized FAQs
      const defaultFaqs = [
        {
          id: 1,
          questionAm: 'በአቤቱታ (Complaint) እና በጥቆማ (Tip) መካከል ያለው ልዩነት ምንድን ነው?',
          questionEn: 'What is the difference between an Official Complaint and an Anonymous Tip?',
          answerAm:
            'አቤቱታ በቀጥታ በእርስዎ ይዞታ፣ መኖሪያ ወይም ንግድ ላይ ለደረሰ ጉዳት ህጋዊ ውሳኔ ለማግኘት በስምዎ የሚቀርብ ኦፊሴላዊ ቅሬታ ሲሆን የቲኬት ቁጥር ይሰጥዎታል። ጥቆማ ደግሞ ማንነት ሳይገለጽ በማህበረሰቡ ውስጥ የሚታዩ አጠቃላይ የደንብ ጥሰቶችን (እንደ ህገ-ወጥ ግንባታ ወይም ቆሻሻ መጣል) ለባለስልጣኑ ለማሳወቅ የሚያገለግል 100% ሚስጥራዊ ዘገባ ነው።',
          answerEn:
            'A Complaint is an official legal grievance filed by an individual citizen regarding a direct violation affecting their residence, property, or business, receiving a tracking ticket. A Tip is a strictly anonymous report submitted to notify the Authority about municipal code infractions in the community without requiring personal identification.',
          categoryAm: 'አጠቃላይ',
          categoryEn: 'General',
        },
        {
          id: 2,
          questionAm: 'ጥቆማዬ በእርግጥ ማንነቴ ሳይታወቅ ሚስጥራዊ ሆኖ ይቆያል?',
          questionEn: 'Is my tip truly anonymous and kept confidential?',
          answerAm:
            'አዎ። የሚስጥራዊ ጥቆማ ስርዓቱ የእርስዎን ስም፣ ስልክ ቁጥር ወይም አይፒ አድራሻ በምንም አይነት መንገድ ከመዝገቡ ጋር አያያይዝም። የጥቆማውን ሂደት ለመከታተል የሚያስችልዎ የሚስጥር ቶከን ኮድ ብቻ ይሰጥዎታል።',
          answerEn:
            'Yes. The anonymous reporting intake system does not store or log your name, phone number, or IP address. You are given a private random tracking token that only you possess to check the progress.',
          categoryAm: 'ሚስጥራዊነት',
          categoryEn: 'Privacy & Anonymity',
        },
        {
          id: 3,
          questionAm: 'አቤቱታ ካቀረብኩ በኋላ በምን ያህል ጊዜ ውስጥ እርምጃ ይወሰዳል?',
          questionEn: 'How long does it take for enforcement officers to take action?',
          answerAm:
            'እንደ ጥሰቱ አጣዳፊነት ይወሰናል። አስቸኳይ የአደጋና የመንገድ እገዳ ጥሰቶች በ24 ሰዓታት ውስጥ የመስክ ምላሽ ያገኛሉ። መደበኛ የግንባታና የይዞታ አቤቱታዎች ደግሞ በ3 እስከ 5 የስራ ቀናት ውስጥ በክፍለ ከተማውና ወረዳው ደንብ አስከባሪዎች ተጣርተው ውሳኔ ይሰጥባቸዋል።',
          answerEn:
            'Response times depend on severity. Urgent safety hazards and road obstructions receive field dispatch within 24 hours. Standard construction and land disputes are inspected and processed within 3 to 5 business days by sub-city units.',
          categoryAm: 'የስራ ሂደት',
          categoryEn: 'Enforcement Timeline',
        },
        {
          id: 4,
          questionAm: 'የተሰጠኝን የቲኬት ቁጥር እንዴት መከታተል እችላለሁ?',
          questionEn: 'How can I track the investigation status of my ticket?',
          answerAm:
            'በፖርታሉ የላይኛው ክፍል የሚገኘውን "ሁኔታ መከታተያ" በመጫን ወይም በዋናው ገጽ ላይ የቲኬት ቁጥርዎን (ለምሳሌ CMP-2026...) በማስገባት የጉዳዩን ሂደት፣ የተመደበለትን ባለሙያ እና የተወሰደውን እርምጃ ደረጃ በደረጃ ማየት ይችላሉ።',
          answerEn:
            'Navigate to the "Track Case" tab in the top navigation or enter your reference code (e.g. CMP-2026...) on the homepage to inspect real-time inspection stages, assigned officers, and resolution status.',
          categoryAm: 'ክትትል',
          categoryEn: 'Case Tracking',
        },
        {
          id: 5,
          questionAm: 'ህገ-ወጥ ቆሻሻ ሲጣል ካየሁ ምን ዓይነት ማስረጃዎችን ማያያዝ እችላለሁ?',
          questionEn: 'What evidence can I upload when reporting illegal waste dumping?',
          answerAm:
            'ድርጊቱ የተፈጸመበትን ትክክለኛ ሰዓትና ቦታ የሚያሳይ ፎቶ፣ የተሽከርካሪ ታርጋ ቁጥር ወይም አጭር ቪዲዮ በፖርታሉ የማስረጃ መስቀያ በኩል ማያያዝ ይችላሉ። ማስረጃው የደንብ ማስከበር እርምጃው ፈጣን እንዲሆን ከፍተኛ እገዛ ያደርጋል።',
          answerEn:
            'You may attach clear photos or videos showing the illegal dumping act, location landmarks, or vehicle license plates (PNG, JPG, PDF up to 10MB). Verifiable evidence dramatically speeds up enforcement penalties.',
          categoryAm: 'ማስረጃ',
          categoryEn: 'Supporting Evidence',
        },
      ];

      setFaqs(
        defaultFaqs.map((df) => ({
          id: df.id,
          question: locale === 'en' ? df.questionEn : df.questionAm,
          answer: locale === 'en' ? df.answerEn : df.answerAm,
          category: locale === 'en' ? df.categoryEn : df.categoryAm,
        }))
      );
      setIsLoading(false);
    }

    loadFaqs();
  }, [locale]);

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
          {t('የተደጋጋሚ ጥያቄዎችና መልሶች', 'Common Questions & Answers', 'Gaaffiifi Deebii Deddeebisoo', 'ሕቶታትን መልስታትን')}
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          {t('ተደጋግመው የሚጠየቁ ጥያቄዎች', 'Frequently Asked Questions', 'Gaaffilee Yeroo Baay\'ee Gaafataman', 'ተደጋጊሞም ዝሕተቱ ሕቶታት')}
        </h1>
        <p className="text-sm text-neutral-600 max-w-xl mx-auto">
          {t(
            'ስለ ይፋዊ አቤቱታዎች፣ ሚስጥራዊ ጥቆማዎች እና የደንብ ማስከበር ስራ ሂደቶች የተሰጡ ግልጽ መልሶች።',
            'Find clear answers to common questions about filing complaints, submitting anonymous tips, and enforcement procedures.',
            'Waa\'ee dhimma koomii, eeruu iccitii fi hojii seera kabachiisuu ilaalchisee deebii ifa ta\'e argadhaa.',
            'ብዛዕባ ወግዓዊ ጥርዓናት፣ ምስጢራዊ ሓበሬታታትን ኣሰራርሓ ምክባር ደንብን ዝተወሃቡ ንጹራት መልስታት።'
          )}
        </p>
      </div>

      {/* Search Filter */}
      <div className="max-w-md mx-auto mb-10">
        <input
          type="text"
          placeholder={t('ጥያቄዎችን ይፈልጉ...', 'Search frequently asked questions...', 'Gaaffilee barbaadaa...', 'ሕቶታት ድለዩ...')}
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-full rounded-xl border border-neutral-300 py-3 px-4 text-sm bg-white shadow-xs focus:outline-none focus:ring-2 focus:ring-primary-700"
        />
      </div>

      {/* Accordion List */}
      {isLoading ? (
        <div className="py-20 text-center text-sm text-neutral-500">
          {t('ጥያቄዎች በመጫን ላይ ናቸው...', 'Loading questions...', 'Gaaffileen fe\'amaa jiru...', 'ሕቶታት ይጽዓኑ ኣለዉ...')}
        </div>
      ) : filtered.length === 0 ? (
        <div className="py-16 text-center text-sm text-neutral-500 bg-white rounded-2xl border border-neutral-200">
          {t('ምንም የተገኘ መልስ የለም።', 'No matching FAQs found.', 'Deebiin argame hin jiru.', 'ዋላ ሓደ መልሲ ኣይተረኽበን።')}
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
          <h4 className="font-bold text-primary-950 text-sm font-ethiopic">
            {t('የሚፈልጉትን መልስ አላገኙም?', 'Still have questions?', 'Deebii barbaaddan hin arganne?', 'ዝደለኹምዎ መልሲ ኣይረኸብኩምን?')}
          </h4>
          <p className="text-xs text-primary-800">
            {t(
              'የቀጥታ ስልክ መስመሮቻችንን በመደወል ፈጣን መረጃ ማግኘት ይችላሉ።',
              'Call our direct municipal inquiry line for immediate support.',
              'Bilbila sarara battalaa keenyaan odeeffannoo argachuu dandeessu.',
              'ናይ ቀጥታ ስልኪ መስመርና ብምድዋል ቅልጡፍ ሓበሬታ ክትረኽቡ ትኽእሉ ኢኹም።'
            )}
          </p>
        </div>
        <a
          href="tel:0111264444"
          className="bg-primary-800 hover:bg-primary-900 text-white font-semibold text-xs py-2.5 px-5 rounded-xl transition-colors shadow-xs"
        >
          {t('📞 011-126-4444 ይደውሉ', '📞 Call 011-126-4444', '📞 011-126-4444 Bilbilaa', '📞 011-126-4444 ደውሉ')}
        </a>
      </div>
    </div>
  );
}
