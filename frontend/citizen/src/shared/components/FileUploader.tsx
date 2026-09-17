import React, { useRef, useState } from 'react';
import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export interface FileUploaderProps {
  label?: string;
  labelAm?: string;
  helperText?: string;
  error?: string;
  accept?: string;
  multiple?: boolean;
  maxFiles?: number;
  maxSizeMb?: number;
  files?: File[];
  onChange?: (files: File[]) => void;
  className?: string;
}

export const FileUploader: React.FC<FileUploaderProps> = ({
  label = 'Upload Evidence Photos / Documents',
  labelAm = 'የማስረጃ ፎቶዎች ወይም ሰነዶች ይጫኑ',
  helperText = 'Supported formats: JPG, PNG, PDF (up to 10MB each)',
  error: controlledError,
  accept = 'image/*,application/pdf',
  multiple = true,
  maxFiles = 5,
  maxSizeMb = 10,
  files = [],
  onChange,
  className,
}) => {
  const inputRef = useRef<HTMLInputElement>(null);
  const [isDragOver, setIsDragOver] = useState(false);
  const [internalError, setInternalError] = useState<string | null>(null);

  const error = controlledError || internalError;

  const handleFiles = (incomingList: FileList | null) => {
    if (!incomingList || incomingList.length === 0) return;
    setInternalError(null);

    const newFiles = Array.from(incomingList);
    const maxSizeBytes = maxSizeMb * 1024 * 1024;

    // Validate size
    const oversized = newFiles.find((f) => f.size > maxSizeBytes);
    if (oversized) {
      setInternalError(`File "${oversized.name}" exceeds the maximum ${maxSizeMb}MB limit.`);
      return;
    }

    // Validate count
    const combined = multiple ? [...files, ...newFiles] : newFiles;
    if (combined.length > maxFiles) {
      setInternalError(`You can upload a maximum of ${maxFiles} files.`);
      return;
    }

    onChange?.(combined);
  };

  const removeFile = (index: number) => {
    const updated = files.filter((_, i) => i !== index);
    onChange?.(updated);
  };

  const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`;
  };

  return (
    <div className={twMerge('w-full text-left', className)}>
      {(label || labelAm) && (
        <label className="block text-sm font-medium text-neutral-700 mb-1.5">
          {label}
          {labelAm && <span className="ml-1 text-xs text-neutral-500 font-ethiopic">({labelAm})</span>}
        </label>
      )}

      {/* Drop Zone */}
      <div
        onDragOver={(e) => {
          e.preventDefault();
          setIsDragOver(true);
        }}
        onDragLeave={() => setIsDragOver(false)}
        onDrop={(e) => {
          e.preventDefault();
          setIsDragOver(false);
          handleFiles(e.dataTransfer.files);
        }}
        onClick={() => inputRef.current?.click()}
        className={clsx(
          'relative border-2 border-dashed rounded-xl p-6 text-center cursor-pointer transition-colors',
          isDragOver
            ? 'border-primary-600 bg-primary-50/50'
            : error
            ? 'border-red-300 bg-red-50/20 hover:border-red-400'
            : 'border-neutral-300 bg-neutral-50/50 hover:border-neutral-400 hover:bg-neutral-100/40'
        )}
      >
        <input
          ref={inputRef}
          type="file"
          accept={accept}
          multiple={multiple}
          onChange={(e) => handleFiles(e.target.files)}
          className="hidden"
        />

        <div className="flex flex-col items-center justify-center gap-2">
          <div className="w-10 h-10 rounded-full bg-primary-100 text-primary-800 flex items-center justify-center">
            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="2"
                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
              />
            </svg>
          </div>

          <div className="text-sm text-neutral-700">
            <span className="font-semibold text-primary-800 hover:underline">Click to browse</span> or drag and drop
          </div>
          {helperText && <p className="text-xs text-neutral-500">{helperText}</p>}
        </div>
      </div>

      {/* Error Message */}
      {error && (
        <p className="mt-1.5 text-xs text-red-600 flex items-center gap-1 font-medium">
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

      {/* Selected Files List */}
      {files.length > 0 && (
        <ul className="mt-3 space-y-2">
          {files.map((file, index) => (
            <li
              key={`${file.name}-${index}`}
              className="flex items-center justify-between p-2.5 bg-white border border-neutral-200 rounded-lg text-xs"
            >
              <div className="flex items-center gap-2.5 truncate">
                <span className="p-1 rounded bg-neutral-100 text-neutral-600 font-mono uppercase">
                  {file.name.split('.').pop() || 'file'}
                </span>
                <span className="truncate font-medium text-neutral-800">{file.name}</span>
                <span className="text-neutral-400">({formatFileSize(file.size)})</span>
              </div>

              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  removeFile(index);
                }}
                className="p-1 text-neutral-400 hover:text-red-600 rounded transition-colors"
                aria-label={`Remove file ${file.name}`}
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
};
