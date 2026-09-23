'use client';

import React, { useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useLanguage } from '@/context/LanguageContext';

export default function HomePage() {
  const router = useRouter();
  const { t } = useLanguage();
  const [trackQuery, setTrackQuery] = useState('');

  const handleTrackSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (trackQuery.trim()) {
      router.push(`/track?q=${encodeURIComponent(trackQuery.trim())}`);
    }
  };

  const violationCategories = [
    {
      title: t('ህገ-ወጥ ግንባታ', 'Illegal Construction', 'Ijaarsa Seeraan Alaa', 'ዘይሕጋዊ ህንጻ'),
      desc: t(
        'ያለ ፈቃድ የሚካሄዱ የመኖሪያ ወይም የንግድ ቤት ግንባታዎች',
        'Unpermitted residential or commercial building works',
        'Ijaarsa manneen jireenyaafi daldalaa eeyyama malee gaggeeffamu',
        'ብዘይ ፍቓድ ዝህነጹ ናይ መንበሪ ወይ ናይ ንግዲ ህንጻታት'
      ),
      icon: (
        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
        </svg>
      ),
    },
    {
      title: t('የመሬት ወረራ', 'Land Encroachment', 'Qubannaafi Dhaqqabiinsa Lafa Seeraan Alaa', 'ወረራ መሬት'),
      desc: t(
        'የመንግስት ወይም የጋራ ይዞታ መሬቶችን ያለ አግባብ መያዝና ማጠር',
        'Unlawful occupation or fencing of public or communal land',
        'Lafa mootummaa ykn waliinii seeraan ala qabachuufi daangeffachuu',
        'ናይ መንግስቲ ወይ ናይ ሓባር ይዞታ መሬት ብዘይ ኣግባብ ምሓዝን ምዕጻውን'
      ),
      icon: (
        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
      ),
    },
    {
      title: t('ህገ-ወጥ ቆሻሻ ማስወገድ', 'Illegal Waste Disposal', 'Gataansa Kosii Seeraan Alaa', 'ዘይሕጋዊ ምድርባይ ጐሓፍ'),
      desc: t(
        'ደረቅና ፍሳሽ ቆሻሻን ባልተፈቀደ ቦታ መጣል ወይም መድፋት',
        'Dumping solid or liquid refuse in non-designated spots',
        'Kosii gogaafi dhangala\'aa iddoo hin eeyyamamnetti gatuu ykn dhangalaasuu',
        'ደረቕን ፈሳስን ጐሓፍ ኣብ ዘይተፈቐደ ቦታ ምድርባይ ወይ ምጥፋእ'
      ),
      icon: (
        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
        </svg>
      ),
    },
    {
      title: t('የመንገድ ደህንነት እና እገዳ', 'Road Obstruction', 'Daandii Cufuu fi Nageenya Daandii', 'ዕንቅፋት መንገድን ድሕነትን'),
      desc: t(
        'የእግረኛና የተሽከርካሪ መንገዶችን በዕቃዎችና በእንቅስቃሴ መዝጋት',
        'Blocking public pedestrian and vehicle right-of-ways with goods or structures',
        'Daandii miilaafi konkolaataa meeshaadhaan cufuu',
        'ናይ ኣጋር ከምኡ\'ውን ናይ ተሽከርካሪ መንገድታት ብኣቕሑ ምዕጻው'
      ),
      icon: (
        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
      ),
    },
    {
      title: t('ህገ-ወጥ ንግድ እና ዝውውር', 'Illegal Trade', 'Daldala Seeraan Alaa', 'ዘይሕጋዊ ንግድን ዝውውርን'),
      desc: t(
        'ያለ ፈቃድ በሚካሄዱ የንግድ ስራዎችና ያልተፈቀደ የእንስሳት ዕርድ',
        'Unlicensed trade operations and unauthorized animal slaughter',
        'Hojii daldalaafi qalaama beeyladaa eeyyama malee gaggeeffamu',
        'ብዘይ ፍቓድ ዝካየድ ናይ ንግዲ ስራሕን ዘይተፈቐደ ናይ እንስሳት ሕሩድን'
      ),
      icon: (
        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        </svg>
      ),
    },
    {
      title: t('የህዝብ ሰላም ማወክ እና ጫጫታ', 'Noise & Public Disturbance', 'Jeeqama Sagaleefi Nageenya Hawaasaa', 'ምውካዕ ሰላም ህዝብን ጫውጫውታን'),
      desc: t(
        'ከሚፈቀደው ድምፅ በላይ ማሰማትና የማህበረሰብ ፀጥታን ማወክ',
        'Excessive decibel sound levels and community peace disturbance',
        'Sagalee olkaasuun nagaa hawaasaa jeequu',
        'ካብ ዝፍቀድ ንላዕሊ ድምጺ ምስማዕን ጸጥታ ማሕበረሰብ ምውካዕን'
      ),
      icon: (
        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
        </svg>
      ),
    },
  ];

  return (
    <div className="space-y-16">
      {/* Hero Section */}
      <section className="relative overflow-hidden bg-gradient-to-b from-primary-950 via-primary-900 to-primary-800 text-white pt-16 pb-24 px-4 sm:px-6 lg:px-8">
        <div className="absolute inset-0 opacity-10 bg-[radial-gradient(#e8b84b_1px,transparent_1px)] [background-size:24px_24px] pointer-events-none" />
        <div className="absolute top-1/4 -right-24 w-96 h-96 rounded-full bg-accent-500/10 blur-3xl pointer-events-none" />
        <div className="absolute bottom-0 -left-24 w-96 h-96 rounded-full bg-primary-600/20 blur-3xl pointer-events-none" />

        <div className="relative max-w-5xl mx-auto text-center space-y-6">
          <div className="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-accent-300 text-xs font-semibold tracking-wide shadow-lg">
            <img src="/logo.svg" alt="Addis Ababa Emblem" className="w-5 h-5 object-contain bg-white rounded-full p-0.5" />
            <span>
              {t(
                'የአዲስ አበባ ከተማ አስተዳደር ህጋዊ ፖርታል',
                'Official Addis Ababa City Administration Portal',
                'Poortaalii Seera Qabeessa Bulchiinsa Magaalaa Finfinnee',
                'ወግዓዊ ፖርታል ምምህዳር ከተማ አዲስ አበባ'
              )}
            </span>
          </div>

          <h1 className="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight font-ethiopic text-white">
            {t(
              'የከተማችንን ህግና ስርዓት በጋራ እናስከብር',
              'Enforcing Public Order and Compliance Together',
              'Seeraafi Dambii Magaalaa Keenyaa Waliin Haa Kabajnu',
              'ሕግን ስርዓትን ከተማና ብሓባር ንከብር'
            )}
          </h1>

          <p className="text-base sm:text-lg text-neutral-300 max-w-3xl mx-auto leading-relaxed">
            {t(
              'ህገ-ወጥ የመሬት ወረራ፣ ግንባታ፣ ያልተፈቀደ ቆሻሻ መጣል እና ሌሎች የደንብ ጥሰቶችን በቀላሉ ይጠቁሙ፤ አቤቱታዎን በቅጽበት በማስገባት የክትትል ሂደቱን በቀጥታ ይከታተሉ።',
              'Easily report illegal land encroachment, unauthorized construction, improper waste dumping, and other code violations. Track investigation updates in real time.',
              'Qubannaafi ijaarsa seeraan alaa, kosii seeraan alaa gatuufi dambii darbaa kamiyyuu salphaatti eeraa; adeemsa qorannoo dhimma keessanii hordofaa.',
              'ዘይሕጋዊ ወረራ መሬት፣ ዘይተፈቐደ ህንጻ፣ ጐሓፍ ምድርባይን ካልኦት ናይ ደንቢ ጥሕሰታትን ብቀልሉ ናይ ሓበሬታ መወፈዪ ጓእኑ። ከይዲ ጙርዓን ብቅጽበት ተከታተሉ።'
            )}
          </p>

          {/* Quick Tracking Search Form */}
          <div className="pt-4 max-w-xl mx-auto">
            <form
              action="/track"
              method="GET"
              onSubmit={handleTrackSubmit}
              className="flex items-center gap-2 bg-white/10 backdrop-blur-md p-2 rounded-2xl border border-white/20 shadow-2xl"
            >
              <div className="pl-3 text-neutral-300">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
              </div>
              <input
                type="text"
                name="q"
                value={trackQuery}
                onChange={(e) => setTrackQuery(e.target.value)}
                placeholder={t(
                  'የቲከት ቁጥር ወይም የጥቆማ ኮድ (ምሳሌ፥ CMP-2026...)',
                  'Ticket number or secret tip code (e.g. CMP-2026...)',
                  'Lakk. tikkeettii ykn koodii eeruu (fakkeenyaaf: CMP-2026...)',
                  'ቁጽሪ ቲከት ወይ ምስጢራዊ ኮድ ሓበሬታ (ንኣብነት፦ CMP-2026...)'
                )}
                required
                className="w-full bg-transparent text-white placeholder-neutral-300 text-sm focus:outline-none px-2 py-1.5 font-sans"
              />
              <button
                type="submit"
                className="bg-accent-500 hover:bg-accent-400 text-primary-950 font-bold px-5 py-2.5 rounded-xl text-sm transition-all shadow-md flex-shrink-0 cursor-pointer"
              >
                {t('ይከታተሉ', 'Track', 'Hordofaa', 'ተከታተሉ')}
              </button>
            </form>
            <p className="text-[11px] text-neutral-400 mt-2">
              {t(
                'ምሳሌ፥ CMP-20260916-123456 ወይም የሚስጥር ቶከን',
                'Example: CMP-20260916-123456 or secret token',
                'Fakkeenya: CMP-20260916-123456 ykn koodii iccitii',
                'ንኣብነት፦ CMP-20260916-123456 ወይ ምስጢራዊ ቶከን'
              )}
            </p>
          </div>
        </div>
      </section>

      {/* Primary Action Cards (Single Language Only - No Subtitle Overlay) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-16 relative z-10">
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 text-left">
          {/* Card 1: Submit Complaint */}
          <div className="bg-white rounded-2xl p-7 shadow-xl border border-neutral-200/80 flex flex-col justify-between hover:-translate-y-1 transition-all group">
            <div className="space-y-4">
              <div className="w-12 h-12 rounded-xl bg-primary-100 text-primary-800 flex items-center justify-center p-2.5 group-hover:scale-105 transition-transform">
                <svg className="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
              </div>
              <h3 className="text-xl font-bold text-neutral-900 font-ethiopic">
                {t('አቤቱታ ማቅረቢያ', 'File Formal Complaint', 'Koomii Dhiyeessuu', 'ጥርዓን ማቅረቢያ')}
              </h3>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'በቀጥታ በደረሰብዎት የደንብ ጥሰት ወይም ቅሬታ ላይ ማስረጃዎችን በማያያዝ ህጋዊ የክርክር አቤቱታ ያስገቡ። የቲከት ቁጥር ወዲያውኑ ይሰጥዎታል።',
                  'Submit a formal grievance or code violation dispute with attached photo evidence. A ticket number will be issued immediately.',
                  'Ragaa suuraa waliin qabsiisuun koomii ykn dambii darbaa dhiyeessaa. Lakk. tikkeettii battalumatti ni kennama.',
                  'ብቀጥታ ዝበጻሕኩም ናይ ደንቢ ጥሕሰት ወይ ቅሬታ መርትዖታት ኣታይዝኩም ውግዓዊ ጥርዓን ኣእትው። ቁጽሪ ቲከት ብቅጽበት ይውሃበኩም።'
                )}
              </p>
            </div>

            <div className="pt-6">
              <Link
                href="/complaints/new"
                className="w-full inline-flex items-center justify-center gap-2 bg-primary-800 hover:bg-primary-900 text-white font-semibold text-sm py-2.5 px-4 rounded-xl transition-colors shadow-xs"
              >
                <span>{t('አቤቱታ ያስገቡ', 'Submit Complaint', 'Koomii Dhiyeessi', 'ጥርዓን ኣእትው')}</span>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
              </Link>
            </div>
          </div>

          {/* Card 2: Anonymous Tip */}
          <div className="bg-white rounded-2xl p-7 shadow-xl border border-neutral-200/80 flex flex-col justify-between hover:-translate-y-1 transition-all group border-t-4 border-t-accent-500">
            <div className="space-y-4">
              <div className="w-12 h-12 rounded-xl bg-accent-100 text-accent-800 flex items-center justify-center p-2.5 group-hover:scale-105 transition-transform">
                <svg className="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
              </div>
              <h3 className="text-xl font-bold text-neutral-900 font-ethiopic">
                {t('ሚስጥራዊ ጥቆማ', 'Anonymous Tip', 'Eeruu Iccitii', 'ምስጢራዊ ሓበሬታ')}
              </h3>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'ስምዎን እና ማንነትዎን ሳይገልጹ በማህበረሰብዎ ውስጥ የታዩ ህገ-ወጥ ድርጊቶችን ይጠቁሙ። ሚስጥራዊ የክትትል ኮድ ብቻ ይሰጥዎታል።',
                  'Report municipal violations in your community without disclosing your identity. Only a confidential tracking token is issued.',
                  'Eenyummaa keessan utuu hin ibsin gochoota seeraan alaa eeraa. Koodii iccitii qofatu kennama.',
                  'ስምኩምን መንነትኩምን ከይገልጹኩም ኣብ ማህበረሰብኩም ዝተረእዩ ዘይሕጋዊ ተግባራት ሓበሬታ ሃቡ። ምስጢራዊ ናይ ምክትታል ኮድ ጥራይ ይውሃበኩምድ።'
                )}
              </p>
            </div>

            <div className="pt-6">
              <Link
                href="/tips/new"
                className="w-full inline-flex items-center justify-center gap-2 bg-accent-500 hover:bg-accent-600 text-primary-950 font-bold text-sm py-2.5 px-4 rounded-xl transition-colors shadow-xs"
              >
                <span>{t('ጥቆማ ይስጡ', 'Submit Tip', 'Eeruu Kenni', 'ሓበሬታ ሃቡ')}</span>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
              </Link>
            </div>
          </div>

          {/* Card 3: Track Status */}
          <div className="bg-white rounded-2xl p-7 shadow-xl border border-neutral-200/80 flex flex-col justify-between hover:-translate-y-1 transition-all group">
            <div className="space-y-4">
              <div className="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center p-2.5 group-hover:scale-105 transition-transform">
                <svg className="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
              </div>
              <h3 className="text-xl font-bold text-neutral-900 font-ethiopic">
                {t('የጉዳዩ ሁኔታ መከታተያ', 'Case Status Tracker', 'Hordoffii Dhimmaa', 'ናይ ጉዳይ ኩነታት መከታተሊ')}
              </h3>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'ቀደም ሲል ያስገቡትን አቤቱታ ወይም ጥቆማ አሁን የደረሰበትን ደረጃ፣ የተመደበለትን ክፍል እና የተወሰደውን እርምጃ ይመልከቱ።',
                  'Check real-time investigation stages, assigned enforcement units, and verified resolutions for your case.',
                  'Sadarkaa dhimmi keessan irra jiru, ogeessa ramadameefi tarkaanfii fudhatame hordofaa.',
                  'ኣቀዲምኩም ዝአእተውኩምዎ ጥርዓን ወይ ሓበሬታ ህዢ ዝበጽሖ ደረጃ፣ ዝተመደበሉ ክፍሊን ዝተወሰደ ስጅትን ርአዩ።'
                )}
              </p>
            </div>

            <div className="pt-6">
              <Link
                href="/track"
                className="w-full inline-flex items-center justify-center gap-2 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 font-semibold text-sm py-2.5 px-4 rounded-xl transition-colors border border-neutral-200 shadow-xs"
              >
                <span>{t('ሁኔታውን ይመልከቱ', 'View Status', 'Sadarkaa Ilaali', 'ኩነታት ርአዩ')}</span>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* Metrics Bar (Single Language Only - No Secondary Overlay) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="bg-primary-900 text-white rounded-2xl p-8 shadow-md grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
          <div>
            <div className="text-3xl font-extrabold text-accent-400 font-mono">11</div>
            <div className="text-xs text-neutral-300 mt-1 font-ethiopic">
              {t('ክፍለ ከተሞች', 'Active Sub-Cities', 'Kutaalee Magaalaa', 'ክፍለ ከተማታት')}
            </div>
          </div>
          <div>
            <div className="text-3xl font-extrabold text-accent-400 font-mono">120+</div>
            <div className="text-xs text-neutral-300 mt-1 font-ethiopic">
              {t('ወረዳዎች', 'Covered Woredas', 'Wordaalee', 'ወረዳታት')}
            </div>
          </div>
          <div>
            <div className="text-3xl font-extrabold text-accent-400 font-mono">24/7</div>
            <div className="text-xs text-neutral-300 mt-1 font-ethiopic">
              {t('የጥቆማ መቀበያ', 'Intake Active', 'Eeruu Fudhatamaa', 'ናይ ሓበሬታ መቀበሊ')}
            </div>
          </div>
          <div>
            <div className="text-3xl font-extrabold text-accent-400 font-mono">100%</div>
            <div className="text-xs text-neutral-300 mt-1 font-ethiopic">
              {t('ሚስጥራዊነት', 'Strict Anonymity', 'Iccitii Eegame', 'ምስጢራዊነት')}
            </div>
          </div>
        </div>
      </section>

      {/* Violation Categories Section (Single Language Only - No Secondary Overlay) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 text-left">
        <div className="text-center max-w-3xl mx-auto space-y-2 mb-12">
          <h2 className="text-2xl sm:text-3xl font-extrabold text-primary-950 font-ethiopic">
            {t('የደንብ ጥሰት ዘርፎችና ዓይነቶች', 'Code Violation Categories', 'Gosa Dambii Darbiitiifi Dameewwan', 'ዓይነታትን ደማያትን ናይ ደንቢ ጥሕሰት')}
          </h2>
          <p className="text-sm text-neutral-600">
            {t(
              'በአዲስ አበባ ደንብ ማስከበር ባለስልጣን ቁጥጥር የሚደረግባቸው ዋና ዋና የህግ ጥሰቶች',
              'Common municipal code violations regulated by the Addis Ababa Law Enforcement Authority',
              'Dameewwan dambii darbaa hordoffiin irratti taasifamu',
              'ባለስልጣን ምክባር ደንቢ ከተማ አዲስ አበባ ቁጽጥጽር ዝግበሮም ቈኑናት ናይ ሕግ ጥሕሰታት'
            )}
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {violationCategories.map((cat, idx) => (
            <div
              key={idx}
              className="bg-white rounded-xl p-6 border border-neutral-200/80 shadow-xs hover:border-primary-400 transition-colors flex gap-4"
            >
              <div className="w-12 h-12 rounded-xl bg-primary-50 text-primary-800 flex items-center justify-center flex-shrink-0">
                {cat.icon}
              </div>
              <div className="space-y-1">
                <h4 className="text-base font-bold text-neutral-900 font-ethiopic">{cat.title}</h4>
                <p className="text-xs text-neutral-500 leading-relaxed pt-1">{cat.desc}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* 4-Step Process Section (Single Language Only - No Secondary Overlay) */}
      <section className="bg-neutral-100/70 border-y border-neutral-200 py-16 px-4 sm:px-6 lg:px-8 text-left">
        <div className="max-w-7xl mx-auto">
          <div className="text-center max-w-3xl mx-auto space-y-2 mb-12">
            <h2 className="text-2xl sm:text-3xl font-extrabold text-primary-950 font-ethiopic">
              {t('የአቤቱታና የጥቆማ አፈታት ሂደት', 'Investigation & Enforcement Process', 'Adeemsa Furmaata Koomiifi Eeruu', 'ከይዲ ናይ ጥርዓንን ሓበሬታን ምፍታሕ')}
            </h2>
            <p className="text-sm text-neutral-600">
              {t(
                'የቀረቡ አቤቱታዎች የሚስተናገዱበትና እርምጃ የሚወሰድበት ቅደም ተከተል',
                'How your reported cases are processed, dispatched, and enforced',
                'Akkaataa dhimmoonni dhiyaatan qoratamuufi tarkaanfiin fudhatamu',
                'ዝቀረቡ ጥርዓናት ዝስተናገዱሉን ስጅት ዝውሰድሉ አሰራርኣ'
              )}
            </p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div className="bg-white p-6 rounded-xl border border-neutral-200 shadow-xs space-y-3">
              <span className="w-8 h-8 rounded-full bg-primary-800 text-white font-bold text-sm flex items-center justify-center font-mono">
                1
              </span>
              <h4 className="font-bold text-sm text-neutral-900 font-ethiopic">
                {t('ሪፖርት ማስገባት', 'Submit Report', 'Gabaasa Dhiyeessuu', 'ጥርዓን ማእታው')}
              </h4>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'በፖርታሉ አማካኝነት አቤቱታዎን ወይም ሚስጥራዊ ጥቆማዎን በማስረጃ ፎቶዎች አስደግፈው ያቀርባሉ።',
                  'Submit your complaint or confidential tip accompanied by photo evidence.',
                  'Ragaa suuraadhaan deeggaruun koomii ykn eeruu keessan dhiyeessaa.',
                  'ብፖርታል ኣመካኝነት ጥርዓንኩም ወይ ምስጢራዊ ሓበሬታኩም ብመርትዖ ስእሊታት ደጊፍኩም ኣቀርቡ።'
                )}
              </p>
            </div>

            <div className="bg-white p-6 rounded-xl border border-neutral-200 shadow-xs space-y-3">
              <span className="w-8 h-8 rounded-full bg-primary-800 text-white font-bold text-sm flex items-center justify-center font-mono">
                2
              </span>
              <h4 className="font-bold text-sm text-neutral-900 font-ethiopic">
                {t('ግምገማ እና ምደባ', 'Assessment & Dispatch', 'Gamaaggamuufi Ramaduu', 'ግምገማን ምምዳብን')}
              </h4>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'ጥቆማው ለሚመለከተው ክፍለ ከተማና ወረዳ አስተባባሪ በሲስተም ወዲያውኑ ይመደባል።',
                  'The case is promptly reviewed and dispatched to the relevant sub-city and woreda unit.',
                  'Qorannoodhaaf kutaa magaalaafi aanaatti hatattamaan ramadama.',
                  'ሓበሬታ ናብ ዝምልከቶ ክፍለ ከተማን ወረዳ አወሃሃዲ ብሲስተም ብቅጽበት ይምደብ።'
                )}
              </p>
            </div>

            <div className="bg-white p-6 rounded-xl border border-neutral-200 shadow-xs space-y-3">
              <span className="w-8 h-8 rounded-full bg-primary-800 text-white font-bold text-sm flex items-center justify-center font-mono">
                3
              </span>
              <h4 className="font-bold text-sm text-neutral-900 font-ethiopic">
                {t('የመስክ ቁጥጥር', 'Field Inspection', 'Hordoffii Dirree', 'ናይ ባይታ ቁጽጵጽር')}
              </h4>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'የደንብ አስከባሪ ባለሙያዎች ቦታው ድረስ በመሄድ ማጣራት እና ህጋዊ የማስከበር እርምጃ ይወስዳሉ።',
                  'Field enforcement officers conduct on-site inspections and enforce municipal law.',
                  'Ogeessonni dambii iddootti argamuun tarkaanfii seeraa fudhatu.',
                  'ናይ ደንቢ አክበርቲ ባለሙያታት ኣብቲ ቦታ ብምካድ ምጽራይን ሕጋዊ ናይ ማክበር ስጅትን ይወስዱ።'
                )}
              </p>
            </div>

            <div className="bg-white p-6 rounded-xl border border-neutral-200 shadow-xs space-y-3">
              <span className="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold text-sm flex items-center justify-center font-mono">
                4
              </span>
              <h4 className="font-bold text-sm text-neutral-900 font-ethiopic">
                {t('ውሳኔ እና ማሳወቂያ', 'Resolution & Notification', 'Murtii fi Beeksisuu', 'ውሳኔን ማስፈልጠኛን')}
              </h4>
              <p className="text-xs text-neutral-600 leading-relaxed">
                {t(
                  'የተወሰደው እርምጃ በሲስተሙ ይመዘገባል፤ አቤቱታ አቅራቢው በኤስኤምኤስ እና በፖርታሉ ያረጋግጣል።',
                  'The resolution is logged in the system, and the reporting citizen is notified via SMS.',
                  'Tarkaanfiin fudhatame ni galmaa\'a; namni gabaase SMS dhaan beeksifama.',
                  'ዝተወሰደ ስጅት ኣብ ሲስተም ይመዝገብ፤ ጥርዓን ኣቅራቢ ብSMS ከምኑ\'ውን ብፖርታልን ይሕበር።'
                )}
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* Emergency Call to Action (Single Language Only - No Secondary Overlay) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12">
        <div className="bg-gradient-to-r from-primary-950 via-primary-900 to-primary-950 rounded-2xl p-8 sm:p-12 text-white flex flex-col md:flex-row items-center justify-between gap-8 text-left border border-primary-800 shadow-xl">
          <div className="space-y-3 max-w-2xl">
            <h3 className="text-2xl sm:text-3xl font-extrabold font-ethiopic text-white">
              {t('አስቸኳይ የደንብ ጥሰት አጋጥሞዎታል?', 'Facing an Urgent Code Violation?', 'Dambii darbaan hatattamaa isin mudateeraa?', 'ሕጹጽ ናይ ደንቢ ጥሕሰት አጋጢሙኩም?')}
            </h3>
            <p className="text-sm text-neutral-300 leading-relaxed">
              {t(
                'የህዝብ ደህንነትን፣ የትራፊክ እንቅስቃሴን ወይም የመንግስት ይዞታን አደጋ ላይ የሚጥል ክስተት ሲያጋጥም ወዲያውኑ በነጻ ጥሪ መስመር ያሳውቁን።',
                'Promptly report incidents threatening public safety, traffic movement, or municipal property through our hotline.',
                'Dhimmoota nageenya hawaasaa ykn qabeenya mootummaa miidhan hatattamaan sarara bilbilaan nu beeksisaa.',
                'ድሕነት ህዝቢ፣ ናይ ትራፊክ ምንቅስቃሰ ወይ ናይ መንግስቲ ይዞታ ኣብ ሓደጋ ዝእትው ክስተት እንተአጋጠመ ብንጻ ናይ ጥሪ መስመር ህበሩና።'
              )}
            </p>
          </div>

          <div className="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <a
              href="tel:991"
              className="inline-flex items-center justify-center gap-2 bg-red-600 hover:bg-red-700 text-white font-bold px-6 py-3.5 rounded-xl text-base shadow-lg transition-all"
            >
              <svg className="w-5 h-5 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
              </svg>
              <span>{t('991 ይደውሉ', 'Call 991', '991 Bilbilaa', '991 ደውሉ')}</span>
            </a>

            <Link
              href="/tips/new"
              className="inline-flex items-center justify-center gap-2 bg-accent-500 hover:bg-accent-400 text-primary-950 font-bold px-6 py-3.5 rounded-xl text-base shadow-lg transition-all"
            >
              <span>{t('ሚስጥራዊ ጥቆማ ይስጡ', 'Submit Anonymous Tip', 'Eeruu Iccitii Kenni', 'ምስጢራዊ ሓበሬታ ሃቡ')}</span>
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
}
