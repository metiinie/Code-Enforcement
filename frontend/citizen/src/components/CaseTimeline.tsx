import React from 'react';
import { Badge, type BadgeVariant } from '@icams/shared';

export interface TimelineStep {
  titleEn: string;
  titleAm: string;
  descriptionEn: string;
  descriptionAm: string;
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
  const isResolved = status === 'resolved' || status === 'closed';
  const isRejected = status === 'rejected' || status === 'dismissed';
  const isInProgress = status === 'in_progress' || status === 'under_investigation';

  const steps: TimelineStep[] = [
    {
      titleEn: 'Ticket Registered',
      titleAm: 'አቤቱታው ተመዝግቧል',
      descriptionEn: 'Case was received by the city intake center and assigned a tracking ticket.',
      descriptionAm: 'አቤቱታው በከተማው የመረጃ ቋት ተመዝግቦ የክትትል ቁጥር ተሰጥቶታል።',
      status: 'completed',
      date: createdDate,
    },
    {
      titleEn: 'Department Review & Assignment',
      titleAm: 'በግምገማ እና በክፍለ ከተማ ምደባ ላይ',
      descriptionEn: 'Jurisdiction and violation classification verified by woreda coordinator.',
      descriptionAm: 'የደንብ ጥሰቱ አይነት እና የቦታው ስልጣን በወረዳ አስተባባሪ ተረጋግጧል።',
      status: isRejected ? 'upcoming' : isInProgress || isResolved ? 'completed' : 'current',
    },
    {
      titleEn: 'Field Enforcement Action',
      titleAm: 'የመስክ የቁጥጥር እርምጃ',
      descriptionEn: 'Field officers deployed for on-site inspection and compliance enforcement.',
      descriptionAm: 'የደንብ ማስከበር ባለሙያዎች በመስክ ተገኝተው የማጣራት እና የማስከበር ስራ እያከናወኑ ነው።',
      status: isResolved ? 'completed' : isInProgress ? 'current' : 'upcoming',
    },
    {
      titleEn: isRejected ? 'Case Dismissed' : 'Resolution & Closure',
      titleAm: isRejected ? 'ውድቅ ተደርጓል' : 'እርምጃ ተጠናቆ ተዘግቷል',
      descriptionEn: isRejected
        ? 'The reported complaint does not fall under municipal code jurisdiction.'
        : 'Appropriate corrective or legal action has been executed and confirmed.',
      descriptionAm: isRejected
        ? 'የቀረበው አቤቱታ በባለስልጣኑ የደንብ ህግ ስር የማይሸፈን በመሆኑ ውድቅ ተደርጓል።'
        : 'ተገቢው የህግና የደንብ እርምጃ ተወስዶ ጉዳዩ በይፋ ተዘግቷል።',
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

  return (
    <div className="bg-white rounded-xl border border-neutral-200 p-6 shadow-xs text-left">
      <div className="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-neutral-100 mb-6">
        <div>
          <h3 className="text-base font-bold text-neutral-900">የጉዳዩ ሂደት / Case Progression</h3>
          <p className="text-xs text-neutral-500">Live operational status tracked by the municipal system</p>
        </div>

        <Badge variant={mapStatusToVariant(status)} size="md">
          {status.toUpperCase().replace('_', ' ')}
        </Badge>
      </div>

      {/* Vertical Stepper */}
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
                    {step.titleEn}
                  </h4>
                  <span className="text-xs font-ethiopic text-neutral-500 font-medium">({step.titleAm})</span>
                  {step.date && (
                    <span className="text-[11px] text-neutral-400 font-mono ml-auto">
                      {new Date(step.date).toLocaleDateString()}
                    </span>
                  )}
                </div>

                <p className="text-xs text-neutral-600 mt-1 leading-relaxed">{step.descriptionEn}</p>
                <p className="text-[11px] text-neutral-500 font-ethiopic mt-0.5">{step.descriptionAm}</p>
              </div>
            </div>
          );
        })}
      </div>

      {/* Public Updates Log (if any) */}
      {publicUpdates.length > 0 && (
        <div className="mt-8 pt-6 border-t border-neutral-100">
          <h4 className="text-xs font-bold text-neutral-800 uppercase tracking-wider mb-3">
            የቅርብ ጊዜ ማስታወሻዎች / Public Progress Notes
          </h4>
          <div className="space-y-2.5">
            {publicUpdates.map((update, idx) => (
              <div key={update.id ?? idx} className="p-3 rounded-lg bg-neutral-50 border border-neutral-200/80 text-xs">
                <div className="flex justify-between items-center mb-1">
                  <span className="font-semibold text-neutral-900">{update.title || 'Update'}</span>
                  <span className="text-[10px] text-neutral-400 font-mono">
                    {update.created_at ? new Date(update.created_at).toLocaleDateString() : ''}
                  </span>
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
