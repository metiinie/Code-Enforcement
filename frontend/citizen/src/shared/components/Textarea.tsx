import React from 'react';
import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export interface TextareaProps extends React.TextareaHTMLAttributes<HTMLTextAreaElement> {
  label?: string;
  labelAm?: string;
  error?: string;
  helperText?: string;
  isRequired?: boolean;
  showCharCount?: boolean;
}

export const Textarea = React.forwardRef<HTMLTextAreaElement, TextareaProps>(
  (
    {
      className,
      label,
      labelAm,
      error,
      helperText,
      isRequired = false,
      showCharCount = false,
      maxLength,
      value,
      id,
      disabled,
      rows = 4,
      ...props
    },
    ref
  ) => {
    const textareaId = id || (label ? label.toLowerCase().replace(/\s+/g, '-') : undefined);
    const currentLength = typeof value === 'string' ? value.length : 0;

    return (
      <div className="w-full text-left">
        <div className="flex justify-between items-center mb-1.5">
          {(label || labelAm) && (
            <label
              htmlFor={textareaId}
              className="block text-sm font-medium text-neutral-700"
            >
              {label}
              {labelAm && <span className="ml-1 text-xs text-neutral-500 font-ethiopic">({labelAm})</span>}
              {isRequired && <span className="text-red-500 ml-1">*</span>}
            </label>
          )}

          {showCharCount && maxLength && (
            <span className="text-xs text-neutral-400">
              {currentLength} / {maxLength}
            </span>
          )}
        </div>

        <div className="relative rounded-lg shadow-sm">
          <textarea
            ref={ref}
            id={textareaId}
            rows={rows}
            maxLength={maxLength}
            value={value}
            disabled={disabled}
            className={twMerge(
              clsx(
                'block w-full rounded-lg border text-neutral-900 placeholder-neutral-400 text-sm transition-colors',
                'py-2 px-3 focus:outline-none focus:ring-2 focus:ring-offset-0',
                error
                  ? 'border-red-400 text-red-900 focus:ring-red-500 focus:border-red-500 bg-red-50/20'
                  : 'border-neutral-300 focus:ring-primary-600 focus:border-primary-600 bg-white hover:border-neutral-400',
                disabled && 'bg-neutral-100 text-neutral-500 cursor-not-allowed border-neutral-200',
                className
              )
            )}
            aria-invalid={error ? 'true' : 'false'}
            aria-describedby={error ? `${textareaId}-error` : helperText ? `${textareaId}-description` : undefined}
            {...props}
          />
        </div>

        {error && (
          <p id={`${textareaId}-error`} className="mt-1.5 text-xs text-red-600 flex items-center gap-1 font-medium">
            <svg className="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path
                fillRule="evenodd"
                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                clipRule="evenodd"
              />
            </svg>
            <span>{error}</span>
          </p>
        )}

        {!error && helperText && (
          <p id={`${textareaId}-description`} className="mt-1 text-xs text-neutral-500">
            {helperText}
          </p>
        )}
      </div>
    );
  }
);

Textarea.displayName = 'Textarea';
