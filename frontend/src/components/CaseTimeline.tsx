'use client';

import React from 'react';
import { Badge, type BadgeVariant } from '@icams/shared';
import { useLanguage } from '@/context/LanguageContext';

export interface TimelineStep {
  titleEn: string;
  titleAm: string;
  titleOm: string;
  titleTi?: string;
  descriptionEn: string;
  descriptionAm: string;
  descriptionOm: string;
  descriptionTi?: string;
  status: 'completed' | 'current' | 'upcoming';
  date?: string;
}

export interface CaseTimelineProps {
  status: string;
  createdDate: string;
  resolvedDate?: string | null;
  publicUpdates?: Array<{ id?: number; title?: string; notes?: string; created_at?: string }>;
}

export const CaseTimeline: React.FC<CaseTimelineProps> = ({
  status,
  createdDate,
  resolvedDate,
  publicUpdates = [],
}) => {
  const { locale, t } = useLanguage();

  const isResolved = status === 'resolved' || status === 'closed';
  const isRejected = status === 'rejected' || status === 'dismissed';
  const isInProgress = status === 'in_progress' || status === 'under_investigation';

  const steps: TimelineStep[] = [
    {
      titleAm: 'አቤቱታው ተመዝግቧል',
      titleEn: 'Ticket Registered',
      titleOm: 'Koomiin Galmaa\'eera',
      titleTi: 'ጥርዓን ተመዝጊቡ',
      descriptionAm: 'አቤቱታው በከተማው የመረጃ ቋት ተመዝግቦ የክትትል ቁጥር ተሰጥቶታል።',
      descriptionEn: 'Case was received by the city intake center and assigned a tracking ticket.',
      descriptionOm: 'Dhimmi keessan galmaa\'ee lakk. tikkeettii hordoffii kennameeraafi.',
      descriptionTi: 'እቲ ጥርዓን ኣብ ናይ ከተማ መዝገብ ተመዝጊቡ ናይ ምክትታል ቁጽሪ ተዋሂብዎ ኣሎ።',
      status: 'completed',
      date: createdDate,
    },
    {
      titleAm: 'በግምገማ እና በክፍለ ከተማ ምደባ ላይ',
      titleEn: 'Department Review & Assignment',
      titleOm: 'Gamaaggamaafi Ramaddii Kutaa Magaalaa',
      titleTi: 'ኣብ ገምጋምን ምደባ ክፍለ ከተማን',
      descriptionAm: 'ጉዳዩ በተቆጣጣሪ ተገምግሞ ለሚመለከተው ክፍለ ከተማ እና ወረዳ የደንብ ክፍል ተመርቷል።',
      descriptionEn: 'Supervisor reviewed the case and dispatched it to the target Sub-City enforcement unit.',
      descriptionOm: 'Dhimmi keessan to\'atamaan gamaaggamamee gara kutaa magaalaafi aanaatti ergameera.',
      descriptionTi: 'ክሲ ብተቆጻጻሪ ተራእዩ ናብ ዝምልከቶ ክፍለ ከተማን ወረዳን ተመዲቡ ኣሎ።',
      status: isInProgress || isResolved || isRejected ? 'completed' : 'current',
    },
    {
      titleAm: 'የአካል ምርመራ እና የመስክ እርምጃ',
      titleEn: 'Field Inspection & Enforcement',
      titleOm: 'Sakatta\'iinsa Dirree fi Tarkaanfii',
      titleTi: 'ናይ ባይታ ምጽራይን ምርመራን',
      descriptionAm: 'የተመደቡ ኦፊሰሮች ወደ ቦታው በመሄድ ማጣራት እና ማስከበር እርምጃዎችን በማከናወን ላይ ናቸው።',
      descriptionEn: 'Enforcement officers are conducting on-site inspection, issuing notices or executing compliance.',
      descriptionOm: 'Ofisaroonni iddootti argamuun qorannoofi tarkaanfii seera kabachiisuu raawwataa jiru.',
      descriptionTi: 'ደንብ አስከባሪ ኦፊሰራት ናብቲ ቦታ ብምኻድ መጽናዕትን ምርመራን የካይዱ ኣለው።',
      status: isResolved || isRejected ? 'completed' : isInProgress ? 'current' : 'upcoming',
    },
    {
      titleAm: isRejected ? 'ውሳኔ ተሰጥቷል (ተቀባይነት አላገኘም)' : 'ውሳኔ ተሰጥቷል (የተጠናቀቀ)',
      titleEn: isRejected ? 'Case Closed (Rejected)' : 'Case Resolved',
      titleOm: isRejected ? 'Murtoon Kennameera (Kufaa Ta\'e)' : 'Dhimmi Xumurameera',
      titleTi: isRejected ? 'ውሳነ ተዋሂቡ (ተነጺጉ)' : 'ውሳነ ተዋሂቡ (ተዛዚሙ)',
      descriptionAm: isRejected
        ? 'አቤቱታው በህጋዊ የደንብ ድንጋጌዎች መሰረት ተቀባይነት አላገኘም።'
        : 'የደንብ ማስከበር እርምጃ ተጠናቆ አቤቱታው ህጋዊ እልባት አግኝቷል።',
      descriptionEn: isRejected
        ? 'Case was rejected based on municipal regulations or insufficient jurisdiction.'
        : 'Enforcement actions have concluded and the complaint has reached full resolution.',
      descriptionOm: isRejected
        ? 'Koomiin dambii seeraa irratti hundaa\'uun kufaa ta\'eera.'
        : 'Tarkaanfiin dambii kabachiisuu xumuramee furmaata argateera.',
      descriptionTi: isRejected
        ? 'እቲ ጥርዓን ብመሰረት ሕጋዊ ደንቢ ከተማ ተነጺጉ እዩ።'
        : 'ናይ ደንቢ ስጉምቲ ብምውሳድ እቲ ጉዳይ ተፈቲሑ ኣሎ።',
      status: isResolved || isRejected ? 'completed' : 'upcoming',
      date: resolvedDate || undefined,
    },
  ];

  const mapStatusToVariant = (st: string): BadgeVariant => {
    switch (st.toLowerCase()) {
      case 'resolved':
      case 'closed':
        return 'resolved';
      case 'in_progress':
      case 'under_investigation':
        return 'in_progress';
      case 'rejected':
      case 'dismissed':
        return 'rejected';
      case 'escalated':
        return 'escalated';
      default:
        return 'pending';
    }
  };

  const getStepTitle = (step: TimelineStep) => {
    if (locale === 'en') return step.titleEn;
    if (locale === 'om') return step.titleOm;
    if (locale === 'ti') return step.titleTi || step.titleAm;
    return step.titleAm;
  };

  const getStepDescription = (step: TimelineStep) => {
    if (locale === 'en') return step.descriptionEn;
    if (locale === 'om') return step.descriptionOm;
    if (locale === 'ti') return step.descriptionTi || step.descriptionAm;
    return step.descriptionAm;
  };

  return (
    <div className="bg-white rounded-xl border border-neutral-200 p-6 shadow-xs text-left">
      <div className="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-neutral-100 mb-6">
        <div>
          <h3 className="text-base font-bold text-neutral-900">
            {t('የጉዳዩ ሂደት', 'Case Progression', 'Adeemsa Dhimmaa', 'ከይዲ ጉዳይ')}
          </h3>
          <p className="text-xs text-neutral-500">
            {t(
              'በማዘጋጃ ቤት ሲስተም በቀጥታ የተመዘገበ የስራ ሂደት',
              'Live operational status tracked by the municipal system',
              'Sadarkaa dhimmi keessan irra jiru',
              'ብሲስተም ማዘጋጃ ቤት ብቐጥታ ዝተመዝገበ ከይዲ ስራሕ'
            )}
          </p>
        </div>

        <Badge variant={mapStatusToVariant(status)} size="md">
          {status.toUpperCase().replace('_', ' ')}
        </Badge>
      </div>

      {/* Vertical Stepper (Single Language Only - No Overlay) */}
      <div className="relative pl-6 sm:pl-8 space-y-8 before:absolute before:left-[11px] sm:before:left-[15px] before:top-2 before:bottom-2 before:w-0.5 before:bg-neutral-200">
        {steps.map((step, index) => {
          const isCompleted = step.status === 'completed';
          const isCurrent = step.status === 'current';

          return (
            <div key={index} className="relative group">
              {/* Dot Icon */}
              <div
                className={`absolute -left-[23px] sm:-left-[31px] top-0 w-6 h-6 sm:w-8 sm:h-8 rounded-full flex items-center justify-center border-2 transition-all ${
                  isCompleted
                    ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm'
                    : isCurrent
                    ? 'bg-primary-800 border-primary-800 text-accent-400 ring-4 ring-primary-100'
                    : 'bg-white border-neutral-300 text-neutral-400'
                }`}
              >
                {isCompleted ? (
                  <svg className="w-3 h-3 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
                  </svg>
                ) : isCurrent ? (
                  <span className="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-accent-400 animate-ping" />
                ) : (
                  <span className="w-1.5 h-1.5 rounded-full bg-neutral-300" />
                )}
              </div>

              {/* Step Content */}
              <div>
                <div className="flex flex-wrap items-baseline gap-2">
                  <h4
                    className={`text-sm font-semibold ${
                      isCompleted ? 'text-neutral-900' : isCurrent ? 'text-primary-900 font-bold' : 'text-neutral-400'
                    }`}
                  >
                    {getStepTitle(step)}
                  </h4>
                  {step.date && (
                    <span className="text-[11px] text-neutral-400 font-mono ml-auto">
                      {new Date(step.date).toLocaleDateString()}
                    </span>
                  )}
                </div>

                <p className="text-xs text-neutral-600 mt-1 leading-relaxed">{getStepDescription(step)}</p>
              </div>
            </div>
          );
        })}
      </div>

      {/* Public Updates Ledger */}
      {publicUpdates.length > 0 && (
        <div className="mt-8 pt-6 border-t border-neutral-100 space-y-3">
          <h4 className="text-xs font-bold text-neutral-800 uppercase tracking-wider">
            {t('ይፋዊ የሂደት ማስታወሻዎች', 'Official Public Notes', 'Yaadannoo Uummataa', 'ወግዓዊ ናይ ከይዲ ማስታወሻታት')}
          </h4>
          <div className="space-y-2">
            {publicUpdates.map((update, uIdx) => (
              <div key={uIdx} className="bg-neutral-50 p-3 rounded-lg border border-neutral-200/80 text-xs">
                <div className="flex items-center justify-between font-semibold text-neutral-800 mb-1">
                  <span>{update.title}</span>
                  {update.created_at && (
                    <span className="text-[10px] text-neutral-400 font-mono">
                      {new Date(update.created_at).toLocaleDateString()}
                    </span>
                  )}
                </div>
                <p className="text-neutral-600 leading-relaxed">{update.notes}</p>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
};
