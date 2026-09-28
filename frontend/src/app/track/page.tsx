'use client';

import React, { useState, useEffect, Suspense } from 'react';
import { useSearchParams } from 'next/navigation';
import { portalApi, type ComplaintStatusDetail, type TipStatusDetail, ApiError } from '@icams/shared';
import { Button, Input, Alert, Badge } from '@icams/shared';
import { CaseTimeline } from '@/components/CaseTimeline';
import { useLanguage } from '@/context/LanguageContext';

function TrackContent() {
  const { locale, t } = useLanguage();
  const searchParams = useSearchParams();
  const initialQuery = searchParams.get('q') || '';

  const [activeTab, setActiveTab] = useState<'complaint' | 'tip'>('complaint');
  const [queryInput, setQueryInput] = useState(initialQuery);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const [complaintData, setComplaintData] = useState<ComplaintStatusDetail | null>(null);
  const [tipData, setTipData] = useState<TipStatusDetail | null>(null);
  const [isLiveActive, setIsLiveActive] = useState(false);
  const [lastLiveCheck, setLastLiveCheck] = useState<string | null>(null);
  const [liveBanner, setLiveBanner] = useState<string | null>(null);

  // Real-time background polling for complaint live status
  useEffect(() => {
    if (!complaintData || !complaintData.ticket_number) {
      setIsLiveActive(false);
      return;
    }

    setIsLiveActive(true);
    const ticketNumber = complaintData.ticket_number;
    const interval = setInterval(async () => {
      try {
        const checkSince = complaintData.updated_at || complaintData.created_at || new Date().toISOString();
        const liveRes = await portalApi.getLiveComplaintStatus(ticketNumber, checkSince);
        setLastLiveCheck(new Date().toLocaleTimeString());

        if (liveRes.success && !liveRes.not_modified && liveRes.data) {
          const newData = liveRes.data;
          if (newData.status !== complaintData.status) {
            setLiveBanner(
              t(
                `የአቤቱታው ሁኔታ ወደ "${newData.status}" ተቀይሯል`,
                `Status updated in real-time to "${newData.status}"`,
                `Haalli dhimmaa gara "${newData.status}"tti jijjiirameera`,
                `ኩነታት ናብ "${newData.status}" ተቐይሩ`
              )
            );
            setComplaintData((prev) => prev ? {
              ...prev,
              status: newData.status as any,
              resolved_at: newData.resolved_at ?? prev.resolved_at,
              updated_at: newData.updated_at ?? prev.updated_at,
            } : null);
          }
        }
      } catch {
        // Silently preserve current state on transient network hiccup
      }
    }, 8000);

    return () => clearInterval(interval);
  }, [complaintData?.ticket_number, complaintData?.status, complaintData?.updated_at, t]);

  // Auto-detect and trigger search if query string is present
  useEffect(() => {
    if (initialQuery.trim()) {
      const q = initialQuery.trim();
      const isTipPattern = q.toUpperCase().startsWith('TIP-') || (q.length >= 24 && !q.toUpperCase().startsWith('CMP-'));
      const detectedTab = isTipPattern ? 'tip' : 'complaint';
      setActiveTab(detectedTab);
      setQueryInput(q);
      handleSearch(q, detectedTab);
    }
  }, [initialQuery]);

  const handleSearch = async (overrideQuery?: string, overrideTab?: 'complaint' | 'tip') => {
    const q = (overrideQuery ?? queryInput).trim();
    if (!q) {
      setErrorMessage(
        t(
          'እባክዎ የሚፈለገውን የቲኬት ቁጥር ወይም የጥቆማ ኮድ ያስገቡ።',
          'Please enter a ticket number or tracking code.',
          'Maaloo lakk. tikkeettii ykn koodii hordoffii galchaa.',
          'በጃኹም ዝድለ ቁጽሪ ቲከት ወይ ናይ ሓበሬታ ኮድ ኣእትዉ።'
        )
      );
      return;
    }

    // Auto-detect tab from input pattern if not explicitly forced
    let targetTab = overrideTab ?? activeTab;
    if (!overrideTab) {
      if (q.toUpperCase().startsWith('TIP-') || (q.length >= 24 && !q.toUpperCase().startsWith('CMP-'))) {
        targetTab = 'tip';
        setActiveTab('tip');
      } else if (q.toUpperCase().startsWith('CMP-')) {
        targetTab = 'complaint';
        setActiveTab('complaint');
      }
    }

    setIsLoading(true);
    setErrorMessage(null);
    setComplaintData(null);
    setTipData(null);
    setLiveBanner(null);

    try {
      if (targetTab === 'complaint') {
        const res = await portalApi.getComplaintStatus(q);
        if (res.data) {
          setComplaintData(res.data);
        }
      } else {
        const res = await portalApi.getTipStatus(q);
        if (res.data) {
          setTipData(res.data);
        }
      }
    } catch (err) {
      if (err instanceof ApiError) {
        if (err.isNotFound) {
          setErrorMessage(
            targetTab === 'complaint'
              ? t(
                  `የቲኬት ቁጥር "${q}" አልተገኘም። እባክዎ ቁጥሩን በትክክል መጻፉን ያረጋግጡ።`,
                  `Ticket number "${q}" not found. Please verify the reference code.`,
                  `Lakk. tikkeettii "${q}" hin argamne. Maaloo lakkofsa mirkaneeffadhaa.`,
                  `ቁጽሪ ቲከት "${q}" ኣይተረኽበን። በጃኹም ቁጽሪ ብትኽክል ምዃኑ ኣረጋግጹ።`
                )
              : t(
                  `የጥቆማ መለያ ወይም ቶከን "${q}" አልተገኘም ወይም ጊዜው አልፏል።`,
                  `Tip token or reference "${q}" not found or expired.`,
                  `Koodiin eeruu "${q}" hin argamne ykn yeroon isaa darbeera.`,
                  `ናይ ሓበሬታ ቶከን ወይ መለያ "${q}" ኣይተረኽበን ወይ ግዜኡ ሓሊፉ።`
                )
          );
        } else {
          setErrorMessage(err.getLocalizedMessage(locale));
        }
      } else {
        const errorMsg = err instanceof Error ? err.message : String(err);
        setErrorMessage(
          errorMsg ||
          t(
            'ግንኙነት አልተሳካም። እባክዎ ኢንተርኔትዎን አረጋግጠው እንደገና ይሞክሩ።',
            'Connection failed. Please check network and try again.',
            'Quunnamtiin hin milkoofne. Maaloo irra deebi\'aa yaalaa.',
            'ርክብ ኣይተዓወተን። በጃኹም ኢንተርኔትኩም ኣረጋግጹ ዳግማይ ፈትኑ።'
          )
        );
      }
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left">
      <div className="text-center space-y-3 mb-10">
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          {t('የጉዳዩ ሁኔታ መከታተያ', 'Case Status Tracker', 'Hordoffii Dhimmaa', 'ናይ ጉዳይ ኩነታት መከታተሊ')}
        </h1>
        <p className="text-sm text-neutral-600 max-w-xl mx-auto">
          {t(
            'ቀደም ሲል ያስገቡትን ይፋዊ አቤቱታ ወይም ሚስጥራዊ ጥቆማ አሁን የደረሰበትን ደረጃ በቀጥታ ይከታተሉ።',
            'Track real-time investigation and enforcement updates for your official complaint or confidential tip.',
            'Sadarkaa dhimmi koomii ykn eeruu keessan irra jiru battalumatti hordofaa.',
            'ኣቀዲምኩም ዝኣእተውኩምዎ ወግዓዊ ጥርዓን ወይ ምስጢራዊ ሓበሬታ ህዢ ዝበጽሖ ደረጃ ብቀጥታ ተከታተሉ።'
          )}
        </p>
      </div>

      {/* Tabs Switcher (Single Language Only - No Slashes) */}
      <div className="flex border-b border-neutral-200 mb-8">
        <button
          type="button"
          onClick={() => {
            setActiveTab('complaint');
            setErrorMessage(null);
          }}
          className={`flex-1 py-3 text-sm font-semibold border-b-2 text-center transition-all cursor-pointer ${
            activeTab === 'complaint'
              ? 'border-primary-800 text-primary-900 bg-primary-50/50'
              : 'border-transparent text-neutral-500 hover:text-neutral-700'
          }`}
        >
          <span>{t('አቤቱታ መከታተያ', 'Official Complaint', 'Koomii Hordofuu', 'ጥርዓን መከታተሊ')}</span>
        </button>

        <button
          type="button"
          onClick={() => {
            setActiveTab('tip');
            setErrorMessage(null);
          }}
          className={`flex-1 py-3 text-sm font-semibold border-b-2 text-center transition-all cursor-pointer ${
            activeTab === 'tip'
              ? 'border-accent-500 text-accent-700 bg-accent-50/40'
              : 'border-transparent text-neutral-500 hover:text-neutral-700'
          }`}
        >
          <span>{t('ሚስጥራዊ ጥቆማ መከታተያ', 'Anonymous Tip', 'Eeruu Iccitii Hordofuu', 'ምስጢራዊ ሓበሬታ መከታተሊ')}</span>
        </button>
      </div>

      {/* Search Input Box */}
      <div className="bg-white p-6 rounded-2xl border border-neutral-200 shadow-sm mb-8">
        <form
          onSubmit={(e) => {
            e.preventDefault();
            handleSearch();
          }}
          className="flex flex-col sm:flex-row gap-3"
        >
          <div className="flex-1">
            <Input
              value={queryInput}
              onChange={(e) => setQueryInput(e.target.value)}
              placeholder={
                activeTab === 'complaint'
                  ? t('የቲኬት ቁጥር ያስገቡ (ምሳሌ፥ CMP-2026...)', 'Enter ticket number (e.g. CMP-2026...)', 'Lakk. tikkeettii galchaa (fakkeenyaaf: CMP-2026...)', 'ቁጽሪ ቲከት ኣእትዉ (ንኣብነት፦ CMP-2026...)')
                  : t('ሚስጥራዊ የጥቆማ ኮድ ያስገቡ (ምሳሌ፥ TIP-TOKEN...)', 'Enter secret tip token (e.g. TIP-TOKEN...)', 'Koodii iccitii eeruu galchaa (fakkeenyaaf: TIP-TOKEN...)', 'ምስጢራዊ ናይ ሓበሬታ ኮድ ኣእትዉ (ንኣብነት፦ TIP-TOKEN...)')
              }
              leftIcon={
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
              }
            />
          </div>
          <Button type="submit" isLoading={isLoading} className="sm:w-36">
            {t('ፈልግ', 'Search', 'Barbaadi', 'ድለዩ')}
          </Button>
        </form>
      </div>

      {/* Error Alert */}
      {errorMessage && (
        <div className="mb-8">
          <Alert type="error" title={t('ስህተት', 'Lookup Failed', 'Dogoggora', 'ጌጋ')} onDismiss={() => setErrorMessage(null)}>
            {errorMessage}
          </Alert>
        </div>
      )}

      {/* Complaint Result Detail */}
      {complaintData && (
        <div className="space-y-6 animate-in fade-in duration-300">
          {liveBanner && (
            <Alert type="success" title={t('የቀጥታ ዝመና', 'Real-time Update', 'Haaroomsa Battalaa', 'ናይ ቅጽበት ምህዳስ')} onDismiss={() => setLiveBanner(null)}>
              {liveBanner}
            </Alert>
          )}

          <div className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-8 shadow-sm">
            <div className="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-neutral-100">
              <div>
                <span className="text-xs font-semibold text-neutral-400 uppercase tracking-wider">
                  {t('የቲኬት መለያ ቁጥር', 'Ticket Reference Number', 'Lakk. Eenyummaa Tikkeettii', 'ቁጽሪ መለያ ቲከት')}
                </span>
                <h2 className="text-2xl font-extrabold text-primary-900 font-mono mt-0.5">
                  {complaintData.ticket_number}
                </h2>
              </div>
              <div className="flex items-center gap-3">
                {isLiveActive && (
                  <div className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-medium text-emerald-800">
                    <span className="relative flex h-2 w-2">
                      <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                      <span className="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span>{t('ቀጥታ ክትትል', 'Live', 'Kallattiin', 'ብቀጥታ')}</span>
                    {lastLiveCheck && <span className="text-emerald-600/70 text-[10px] hidden sm:inline">({lastLiveCheck})</span>}
                  </div>
                )}
                <Badge variant={complaintData.priority === 'critical' ? 'critical' : 'medium'} size="md">
                  {complaintData.priority?.toUpperCase()}
                </Badge>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 py-6 border-b border-neutral-100 text-xs">
              <div>
                <span className="text-neutral-400 block mb-1">
                  {t('የጥሰት አይነት', 'Violation Type', 'Gosa Dambii Darbiiti', 'ዓይነት ጥሕሰት')}
                </span>
                <span className="font-semibold text-neutral-800 text-sm">{complaintData.complaint_type}</span>
              </div>
              <div>
                <span className="text-neutral-400 block mb-1">
                  {t('የክስተት ቀን', 'Incident Date', 'Guyyaa Mudannoo', 'መዓልቲ ክስተት')}
                </span>
                <span className="font-semibold text-neutral-800 text-sm font-mono">
                  {complaintData.incident_date}
                </span>
              </div>
              <div>
                <span className="text-neutral-400 block mb-1">
                  {t('ቦታ', 'Location', 'Iddoo', 'ቦታ')}
                </span>
                <span className="font-semibold text-neutral-800 text-sm">
                  {complaintData.incident_location}
                </span>
              </div>
              <div>
                <span className="text-neutral-400 block mb-1">
                  {t('የተመዘገበበት ቀን', 'Registration Date', 'Guyyaa Galmee', 'መዓልቲ ምዝገባ')}
                </span>
                <span className="font-semibold text-neutral-800 text-sm font-mono">
                  {complaintData.created_at ? new Date(complaintData.created_at).toLocaleDateString() : 'N/A'}
                </span>
              </div>
            </div>

            {/* Subject and Description */}
            <div className="pt-6 space-y-2">
              <h3 className="font-bold text-neutral-900 text-base">{complaintData.subject}</h3>
              {complaintData.resolution && (
                <div className="p-4 rounded-xl bg-emerald-50 border border-emerald-200 mt-4 text-xs space-y-1">
                  <span className="font-bold text-emerald-900 flex items-center gap-1.5">
                    <svg className="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                      <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                    </svg>
                    {t('የተወሰደ የመጨረሻ እርምጃ', 'Official Resolution', 'Tarkaanfii Xumuraa', 'ዝተወሰደ ናይ መወዳእታ ስጅት')}
                  </span>
                  <p className="text-emerald-800 leading-relaxed">{complaintData.resolution}</p>
                </div>
              )}
            </div>
          </div>

          {/* Interactive Progression Timeline */}
          <CaseTimeline
            status={complaintData.status || 'pending'}
            createdDate={complaintData.created_at || new Date().toISOString()}
            resolvedDate={complaintData.resolved_at}
            publicUpdates={complaintData.public_updates}
          />
        </div>
      )}

      {/* Tip Result Detail */}
      {tipData && (
        <div className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-8 shadow-sm space-y-6 animate-in fade-in duration-300">
          <div className="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-neutral-100">
            <div>
              <span className="text-xs font-semibold text-neutral-400 uppercase tracking-wider">
                {t('ሚስጥራዊ የጥቆማ መለያ', 'Anonymous Tip Reference', 'Lakk. Eenyummaa Eeruu Iccitii', 'ምስጢራዊ ናይ ሓበሬታ መለያ')}
              </span>
              <h2 className="text-2xl font-extrabold text-accent-700 font-mono mt-0.5">
                {tipData.tip_number}
              </h2>
            </div>
            <Badge variant="pending" size="md">
              {tipData.status?.toUpperCase()}
            </Badge>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-6 py-4 border-b border-neutral-100 text-xs">
            <div>
              <span className="text-neutral-400 block mb-1">
                {t('የጥሰት ዘርፍ', 'Category', 'Gosa', 'ደማይ')}
              </span>
              <span className="font-semibold text-neutral-800 text-sm">{tipData.tip_type}</span>
            </div>
            <div>
              <span className="text-neutral-400 block mb-1">
                {t('የተጠቆመበት ቦታ', 'Reported Location', 'Iddoo Eerame', 'ዝተሓበረሉ ቦታ')}
              </span>
              <span className="font-semibold text-neutral-800 text-sm">{tipData.location}</span>
            </div>
            <div>
              <span className="text-neutral-400 block mb-1">
                {t('የጥቆማው ቀን', 'Submission Date', 'Guyyaa Eeruu', 'መዓልቲ ሓበሬታ')}
              </span>
              <span className="font-semibold text-neutral-800 text-sm font-mono">
                {tipData.created_at ? new Date(tipData.created_at).toLocaleDateString() : 'N/A'}
              </span>
            </div>
          </div>

          <div className="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs space-y-1.5 text-amber-900">
            <span className="font-bold flex items-center gap-1.5 text-amber-950">
              <svg className="w-4 h-4 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                <path fillRule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clipRule="evenodd" />
              </svg>
              {t('የሚስጥራዊነት ዋስትና', 'Strict Anonymity Assured', 'Iccitiin Guutumaatti Eegamaadha', 'ምስጢራዊነት ዝተሓለወ')}
            </span>
            <p className="leading-relaxed">
              {t(
                'ይህ ጥቆማ 100% ማንነት ሳይገለጽ የቀረበ ነው። የደንብ አስከባሪ ቡድኑ መረጃውን በመገምገም እንደ አግባብነቱ የመስክ እርምጃ ይወስዳል።',
                'This tip was submitted 100% anonymously. The code enforcement unit is reviewing the information for field action.',
                'Eeruun kun eenyummaa malee kan kennameedha. Ogeessonni dambii hordofanii tarkaanfii ni fudhatu.',
                'እዙ ሓበሬታ 100% መንነት ከይተገልፀ ዝቀረበ እዩ። ናይ ደንቢ ኣክበርቲ ጓንታ ህዢ መረዳእታ ብምግምጋም ናይ ባይታ ስጅት ይወስድ።'
              )}
            </p>
          </div>
        </div>
      )}
    </div>
  );
}

export default function TrackPage() {
  return (
    <Suspense fallback={<div className="py-20 text-center text-sm text-neutral-500">Loading tracking portal...</div>}>
      <TrackContent />
    </Suspense>
  );
}
