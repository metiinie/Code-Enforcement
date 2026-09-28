import { useState, useRef, ChangeEvent } from 'react';
import { Camera, Image as ImageIcon, Trash2, CheckCircle2, Loader2 } from 'lucide-react';
import { compressImage } from '../db/sync';
import { useDialog } from '@/context/DialogContext';
import { useLanguage } from '@/context/LanguageContext';

export interface CapturedPhoto {
  dataUrl: string;
  fileName: string;
  fileSize: number;
  mimeType: string;
  caption: string;
}

interface PhotoCaptureProps {
  label?: string;
  required?: boolean;
  onPhotoChange: (photo: CapturedPhoto | null) => void;
}

export const PhotoCapture: React.FC<PhotoCaptureProps> = ({
  label,
  required = false,
  onPhotoChange,
}) => {
  const { alert } = useDialog();
  const { t } = useLanguage();
  const displayLabel = label || t('የፎቶ ማስረጃ', 'Photo Evidence', 'Ragaa Suuraa');
  const [photo, setPhoto] = useState<CapturedPhoto | null>(null);
  const [compressing, setCompressing] = useState(false);
  const [caption, setCaption] = useState('');
  const fileInputRef = useRef<HTMLInputElement>(null);

  const handleFileChange = async (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    try {
      setCompressing(true);
      const compressed = await compressImage(file, 1280, 1280, 0.82);

      const captured: CapturedPhoto = {
        dataUrl: compressed.dataUrl,
        fileName: file.name.replace(/\.[^/.]+$/, '') + '.jpg',
        fileSize: compressed.size,
        mimeType: 'image/jpeg',
        caption,
      };

      setPhoto(captured);
      onPhotoChange(captured);
    } catch (err) {
      console.error('Failed to compress photo:', err);
      await alert({
        type: 'error',
        title: t('የፎቶ ስህተት', 'Photo Processing Error', 'Dogoggora Suuraa'),
        message: t(
          'ፎቶውን ማዘጋጀት አልተቻለም። እባክዎ እንደገና ይሞክሩ።',
          'Could not process image. Please try again.',
          'Suuraa qopheessuun hin danda\'amne. Maaloo irra deebi\'aa yaalaa.'
        ),
      });
    } finally {
      setCompressing(false);
      if (fileInputRef.current) {
        fileInputRef.current.value = '';
      }
    }
  };

  const handleCaptionChange = (val: string) => {
    setCaption(val);
    if (photo) {
      const updated = { ...photo, caption: val };
      setPhoto(updated);
      onPhotoChange(updated);
    }
  };

  const handleRemove = () => {
    setPhoto(null);
    setCaption('');
    onPhotoChange(null);
  };

  const formatSize = (bytes: number) => {
    if (bytes < 1024 * 1024) {
      return `${Math.round(bytes / 1024)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  };

  return (
    <div className="space-y-2">
      <div className="flex items-center justify-between">
        <label className="block text-xs font-semibold uppercase tracking-wider text-slate-700">
          {displayLabel} {required && <span className="text-red-500">*</span>}
        </label>
        {photo && (
          <span className="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700">
            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
            {formatSize(photo.fileSize)} {t('የተጨመቀ', 'compressed', 'walitti qabame')}
          </span>
        )}
      </div>

      <input
        ref={fileInputRef}
        type="file"
        accept="image/*"
        capture="environment"
        className="hidden"
        onChange={handleFileChange}
      />

      {!photo ? (
        <div className="grid grid-cols-2 gap-2">
          <button
            type="button"
            disabled={compressing}
            onClick={() => fileInputRef.current?.click()}
            className="flex flex-col items-center justify-center gap-2 py-4 px-3 border-2 border-dashed border-emerald-300 rounded-xl bg-emerald-50/50 hover:bg-emerald-50 active:scale-[0.98] transition-all text-emerald-800"
          >
            {compressing ? (
              <Loader2 className="w-6 h-6 animate-spin text-emerald-600" />
            ) : (
              <Camera className="w-6 h-6 text-emerald-700" />
            )}
            <span className="text-xs font-semibold">{t('ፎቶ አንሳ', 'Take Photo', 'Suuraa Kaasi')}</span>
          </button>

          <button
            type="button"
            disabled={compressing}
            onClick={() => fileInputRef.current?.click()}
            className="flex flex-col items-center justify-center gap-2 py-4 px-3 border-2 border-dashed border-slate-300 rounded-xl bg-slate-50 hover:bg-slate-100 active:scale-[0.98] transition-all text-slate-700"
          >
            <ImageIcon className="w-6 h-6 text-slate-600" />
            <span className="text-xs font-semibold">{t('ከጋለሪ ምረጥ', 'Choose from Gallery', 'Gaalarii irraa Filaa')}</span>
          </button>
        </div>
      ) : (
        <div className="space-y-2">
          <div className="relative rounded-xl overflow-hidden border border-slate-200 bg-slate-900 group">
            <img
              src={photo.dataUrl}
              alt="Evidence preview"
              className="w-full h-44 object-cover"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/30 flex items-between justify-between p-2 flex-col pointer-events-none">
              <div className="flex justify-end pointer-events-auto">
                <button
                  type="button"
                  onClick={handleRemove}
                  className="p-1.5 bg-red-600/90 text-white rounded-lg shadow-sm hover:bg-red-700 transition"
                  title="Remove Photo"
                >
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
              <div className="pointer-events-none text-white text-[11px] font-medium drop-shadow">
                {photo.fileName} ({formatSize(photo.fileSize)})
              </div>
            </div>
          </div>

          <input
            type="text"
            value={caption}
            onChange={(e) => handleCaptionChange(e.target.value)}
            placeholder={t('የፎቶው ማብራሪያ (አማራጭ)...', 'Photo caption (optional)...', 'Ibsa suuraa (filannoo)...')}
            className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
          />
        </div>
      )}
    </div>
  );
};
