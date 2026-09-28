import React, { useState } from 'react';
import { useFieldAuth } from '../context/FieldAuthContext';
import { useLanguage } from '@/context/LanguageContext';
import { X, Lock, User, ShieldCheck, AlertCircle } from 'lucide-react';

interface LoginModalProps {
  onClose: () => void;
}

export const LoginModal: React.FC<LoginModalProps> = ({ onClose }) => {
  const { login } = useFieldAuth();
  const { t } = useLanguage();

  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setLoading(true);

    try {
      await login(username, password);
      onClose();
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : t('መግባት አልተሳካም', 'Login failed', 'Seensaan hin milkoofne');
      setError(msg);
    } finally {
      setLoading(false);
    }
  };

  const handleQuickDemo = (roleUsername: string) => {
    setUsername(roleUsername);
    setPassword('123456');
  };

  return (
    <div className="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
      <div className="bg-slate-900 border border-slate-700 w-full max-w-md rounded-2xl shadow-2xl p-6 relative">
        <button
          type="button"
          onClick={onClose}
          className="absolute top-4 right-4 text-slate-400 hover:text-white p-1 rounded-lg"
        >
          <X className="w-5 h-5" />
        </button>

        <div className="text-center mb-6">
          <div className="w-12 h-12 rounded-2xl bg-emerald-600/30 border border-emerald-500/40 text-emerald-400 mx-auto flex items-center justify-center mb-3">
            <ShieldCheck className="w-6 h-6" />
          </div>
          <h3 className="text-lg font-bold text-white">
            {t('የመስክ ኦፊሰር መግቢያ', 'Field Officer Login', 'Seensa Oofisara Dirree')}
          </h3>
          <p className="text-xs text-slate-400 mt-1">
            {t(
              'የመስክ ኦፊሰር ማረጋገጫና ቶከን ማግኛ',
              'Field Officer Authentication & Token Provisioning',
              'Mirkaneessa Oofisara Dirree fi Kenniinsa Tookanii'
            )}
          </p>
        </div>

        {error && (
          <div className="mb-4 p-3 bg-red-950/70 border border-red-800/60 rounded-xl text-red-300 text-xs flex items-center gap-2">
            <AlertCircle className="w-4 h-4 shrink-0 text-red-400" />
            <span>{error}</span>
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1">
              {t('ኢሜይል ወይም የተጠቃሚ ስም', 'Email or Username', 'Imeeyilii ykn Maqaa Fayyadamaa')}
            </label>
            <div className="relative">
              <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
              <input
                type="text"
                required
                value={username}
                onChange={(e) => setUsername(e.target.value)}
                placeholder="officer.paramilitary@aalea.gov.et"
                className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl pl-10 pr-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1">
              {t('የይለፍ ቃል', 'Password', 'Jecha Darbii')}
            </label>
            <div className="relative">
              <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
              <input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
                className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl pl-10 pr-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={loading}
            className="w-full py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-sm shadow-lg shadow-emerald-950 transition disabled:opacity-50"
          >
            {loading
              ? t('በማረጋገጥ ላይ...', 'Authenticating...', 'Mirkaneessaa jira...')
              : t('ግባ', 'Login', 'Seeni')}
          </button>
        </form>

        {/* Quick Demo Fillers */}
        <div className="mt-6 pt-4 border-t border-slate-800 text-center">
          <p className="text-[11px] text-slate-400 font-semibold mb-2">
            {t('ለሙከራ መለያዎች:', 'Demo Credentials:', 'Mallattoolee Yaalii:')}
          </p>
          <div className="flex flex-wrap items-center justify-center gap-2">
            <button
              type="button"
              onClick={() => handleQuickDemo('admin@gmail.com')}
              className="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-750 text-slate-300 border border-slate-700 text-[11px] font-medium"
            >
              {t('አድሚን', 'Admin', 'Bulchaa')} (admin@gmail.com)
            </button>
            <button
              type="button"
              onClick={() => handleQuickDemo('field.officer@gmail.com')}
              className="px-2.5 py-1 rounded-lg bg-emerald-950/60 hover:bg-emerald-900/80 text-emerald-300 border border-emerald-700/60 text-[11px] font-medium"
            >
              {t('የመስክ ኦፊሰር', 'Field Officer', 'Oofisara Dirree')} (field.officer@gmail.com)
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};
