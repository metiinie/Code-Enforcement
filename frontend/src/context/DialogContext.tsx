'use client';

import React, { createContext, useContext, useState, useCallback, useEffect, useRef } from 'react';
import { useLanguage } from './LanguageContext';

export type DialogType = 'error' | 'warning' | 'info' | 'success' | 'danger';

export interface DialogOptions {
  title?: string;
  message: string;
  type?: DialogType;
  confirmText?: string;
  cancelText?: string;
  onConfirm?: () => void;
  onCancel?: () => void;
}

export interface DialogContextType {
  alert: (options: DialogOptions | string) => Promise<void>;
  confirm: (options: DialogOptions | string) => Promise<boolean>;
}

interface ActiveDialogState extends DialogOptions {
  id: string;
  isConfirm: boolean;
  resolve: (value: boolean) => void;
}

const DialogContext = createContext<DialogContextType | undefined>(undefined);

export const DialogProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { locale, t } = useLanguage();
  const [activeDialog, setActiveDialog] = useState<ActiveDialogState | null>(null);
  const confirmButtonRef = useRef<HTMLButtonElement>(null);

  // Focus action button when dialog opens
  useEffect(() => {
    if (activeDialog) {
      document.body.style.overflow = 'hidden';
      const timer = setTimeout(() => confirmButtonRef.current?.focus(), 50);
      return () => {
        clearTimeout(timer);
        document.body.style.overflow = '';
      };
    }
  }, [activeDialog]);

  // Handle escape key
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape' && activeDialog) {
        handleDismiss(false);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [activeDialog]);

  const handleDismiss = useCallback(
    (confirmed: boolean) => {
      if (!activeDialog) return;
      const { resolve } = activeDialog;
      setActiveDialog(null);
      resolve(confirmed);
    },
    [activeDialog]
  );

  const alert = useCallback(
    (options: DialogOptions | string): Promise<void> => {
      return new Promise<void>((resolve) => {
        const opts: DialogOptions = typeof options === 'string' ? { message: options } : options;
        setActiveDialog({
          ...opts,
          id: crypto.randomUUID(),
          isConfirm: false,
          type: opts.type || 'error',
          resolve: () => resolve(),
        });
      });
    },
    []
  );

  const confirm = useCallback(
    (options: DialogOptions | string): Promise<boolean> => {
      return new Promise<boolean>((resolve) => {
        const opts: DialogOptions = typeof options === 'string' ? { message: options } : options;
        setActiveDialog({
          ...opts,
          id: crypto.randomUUID(),
          isConfirm: true,
          type: opts.type || 'danger',
          resolve,
        });
      });
    },
    []
  );

  // Default labels based on active language and dialog type
  const getDefaultTitle = (type: DialogType, isConfirm: boolean): string => {
    if (isConfirm) {
      if (type === 'danger') {
        return t('የመሰረዝ ማረጋገጫ', 'Delete Confirmation', 'Mirkaneessa Balleessuu', 'ናይ ምስራዝ መረጋገጺ');
      }
      return t('ማረጋገጫ', 'Confirmation', 'Mirkaneessa', 'መረጋገጺ');
    }
    switch (type) {
      case 'error':
      case 'danger':
        return t('ስህተት ተከስቷል', 'Error', 'Dogoggora', 'ጌጋ ተፈጢሩ');
      case 'warning':
        return t('ማስጠንቀቂያ', 'Warning', 'Akeekkachiisa', 'መጠንቀቕታ');
      case 'success':
        return t('ተሳክቷል', 'Success', 'Milkaa\'eera', 'ተዓዊቱ');
      case 'info':
      default:
        return t('መረጃ', 'Notice', 'Odeeffannoo', 'ሓበሬታ');
    }
  };

  const getDefaultConfirmText = (type: DialogType, isConfirm: boolean): string => {
    if (isConfirm) {
      if (type === 'danger') {
        return t('አዎ፣ ሰርዝ', 'Yes, Delete', 'Eeyyee, Balleessi', 'እወ፣ ሰርዝ');
      }
      return t('አረጋግጥ', 'Confirm', 'Mirkaneessi', 'ኣረጋግጽ');
    }
    return t('እሺ', 'OK', 'Tole', 'ሕራይ');
  };

  const getDefaultCancelText = (): string => {
    return t('ተመለስ', 'Cancel', 'Dhiisi', 'ተመለስ');
  };

  // Styling maps matching the reference image design
  const getThemeStyles = (type: DialogType) => {
    switch (type) {
      case 'error':
      case 'danger':
        return {
          topBar: 'bg-red-500',
          iconWrapper: 'border-2 border-red-200 bg-red-50/70 text-red-500 ring-4 ring-red-50',
          buttonBg: 'bg-red-600 hover:bg-red-700 active:bg-red-800 text-white shadow-red-600/25',
          icon: (
            <svg className="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          ),
        };
      case 'warning':
        return {
          topBar: 'bg-amber-500',
          iconWrapper: 'border-2 border-amber-200 bg-amber-50/70 text-amber-500 ring-4 ring-amber-50',
          buttonBg: 'bg-amber-600 hover:bg-amber-700 active:bg-amber-800 text-white shadow-amber-600/25',
          icon: (
            <svg className="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
              />
            </svg>
          ),
        };
      case 'success':
        return {
          topBar: 'bg-emerald-500',
          iconWrapper: 'border-2 border-emerald-200 bg-emerald-50/70 text-emerald-500 ring-4 ring-emerald-50',
          buttonBg: 'bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white shadow-emerald-600/25',
          icon: (
            <svg className="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          ),
        };
      case 'info':
      default:
        return {
          topBar: 'bg-blue-600',
          iconWrapper: 'border-2 border-blue-200 bg-blue-50/70 text-blue-600 ring-4 ring-blue-50',
          buttonBg: 'bg-primary-800 hover:bg-primary-900 active:bg-primary-950 text-white shadow-primary-800/25',
          icon: (
            <svg className="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
          ),
        };
    }
  };

  const theme = activeDialog ? getThemeStyles(activeDialog.type || 'error') : null;
  const isEthiopic = locale === 'am' || locale === 'ti';

  return (
    <DialogContext.Provider value={{ alert, confirm }}>
      {children}

      {/* Modern Pop-Out Dialog Modal matching user image */}
      {activeDialog && theme && (
        <div
          className="fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-6 overflow-y-auto animate-in fade-in duration-200"
          role="dialog"
          aria-modal="true"
        >
          {/* Backdrop Blur */}
          <div
            className="fixed inset-0 bg-neutral-950/45 backdrop-blur-sm transition-opacity"
            onClick={() => handleDismiss(false)}
            aria-hidden="true"
          />

          {/* Modal Card */}
          <div className="relative w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden border border-neutral-100 z-10 transition-all animate-in zoom-in-95 duration-200">
            {/* Top Accent Curved Color Bar */}
            <div className={`h-1.5 w-full ${theme.topBar}`} />

            <div className="p-6 sm:p-8 space-y-6">
              {/* Header with Icon and Text */}
              <div className="flex items-start gap-4">
                {/* Status Badge Icon */}
                <div
                  className={`w-12 h-12 rounded-full flex items-center justify-center shrink-0 shadow-xs ${theme.iconWrapper}`}
                >
                  {theme.icon}
                </div>

                {/* Title & Body Message */}
                <div className="flex-1 min-w-0 pt-0.5 text-left">
                  <h3
                    className={`text-lg sm:text-xl font-bold text-neutral-900 leading-snug tracking-tight ${
                      isEthiopic ? 'font-ethiopic' : 'font-sans'
                    }`}
                  >
                    {activeDialog.title || getDefaultTitle(activeDialog.type || 'error', activeDialog.isConfirm)}
                  </h3>
                  <p
                    className={`mt-2 text-sm text-neutral-600 leading-relaxed ${
                      isEthiopic ? 'font-ethiopic' : 'font-sans'
                    }`}
                  >
                    {activeDialog.message}
                  </p>
                </div>
              </div>

              {/* Action Buttons (Pill-Shaped) */}
              <div className="pt-2">
                {activeDialog.isConfirm ? (
                  /* Confirmation Mode: Cancel & Confirm buttons */
                  <div className="flex items-center gap-3">
                    <button
                      type="button"
                      onClick={() => handleDismiss(false)}
                      className={`flex-1 py-3 px-5 rounded-full font-semibold text-neutral-700 bg-neutral-100 hover:bg-neutral-200 active:scale-98 transition text-sm text-center cursor-pointer ${
                        isEthiopic ? 'font-ethiopic' : 'font-sans'
                      }`}
                    >
                      {activeDialog.cancelText || getDefaultCancelText()}
                    </button>
                    <button
                      ref={confirmButtonRef}
                      type="button"
                      onClick={() => handleDismiss(true)}
                      className={`flex-1 py-3 px-5 rounded-full font-semibold shadow-md active:scale-98 transition text-sm text-center cursor-pointer ${
                        theme.buttonBg
                      } ${isEthiopic ? 'font-ethiopic' : 'font-sans'}`}
                    >
                      {activeDialog.confirmText ||
                        getDefaultConfirmText(activeDialog.type || 'danger', true)}
                    </button>
                  </div>
                ) : (
                  /* Alert Mode: Single prominent rounded pill action button */
                  <button
                    ref={confirmButtonRef}
                    type="button"
                    onClick={() => handleDismiss(true)}
                    className={`w-full py-3.5 px-6 rounded-full font-bold shadow-md hover:shadow-lg active:scale-98 transition text-base tracking-wide text-center cursor-pointer ${
                      theme.buttonBg
                    } ${isEthiopic ? 'font-ethiopic' : 'font-sans'}`}
                  >
                    {activeDialog.confirmText ||
                      getDefaultConfirmText(activeDialog.type || 'error', false)}
                  </button>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </DialogContext.Provider>
  );
};

export const useDialog = (): DialogContextType => {
  const context = useContext(DialogContext);
  if (!context) {
    // Graceful fallback for non-browser or test runner environments
    return {
      alert: async (opts) => {
        const msg = typeof opts === 'string' ? opts : opts.message;
        if (typeof window !== 'undefined') window.alert(msg);
      },
      confirm: async (opts) => {
        const msg = typeof opts === 'string' ? opts : opts.message;
        if (typeof window !== 'undefined') return window.confirm(msg);
        return true;
      },
    };
  }
  return context;
};
