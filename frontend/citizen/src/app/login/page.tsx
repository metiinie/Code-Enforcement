'use client';

import React, { useState, Suspense } from 'react';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useAuth } from '@/context/AuthContext';
import { Button, Input, Alert, ApiError } from '@icams/shared';

function LoginContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const redirectPath = searchParams.get('redirect') || '/profile';

  const { login } = useAuth();
  const [loginInput, setLoginInput] = useState('');
  const [password, setPassword] = useState('');
  const [remember, setRemember] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsLoading(true);
    setErrorMessage(null);

    try {
      const loggedInUser = await login({
        login: loginInput.trim(),
        password: password,
        remember: remember,
      });

      const roles = loggedInUser?.roles || [];
      if (roles.includes('field_officer') || roles.includes('enforcement_officer')) {
        router.push('/field');
      } else if (
        roles.includes('super_admin') ||
        roles.includes('admin') ||
        roles.includes('call_center_agent') ||
        roles.includes('call_center_manager') ||
        roles.includes('woreda_coordinator') ||
        roles.includes('supervisor')
      ) {
        window.location.href = 'http://localhost:8000/admin';
      } else {
        router.push(redirectPath);
      }
    } catch (err) {
      if (err instanceof ApiError) {
        setErrorMessage(
          err.getFieldError('login') ||
            err.message ||
            'የመግቢያ መረጃው የተሳሳተ ነው (Invalid email/username or password).'
        );
      } else {
        setErrorMessage('መግባት አልተቻለም። እባክዎ ግንኙነትዎን ያረጋግጡ። (Login failed)');
      }
    } finally {
      setIsLoading(false);
    }
  };

  const fillDemoAccount = (email: string) => {
    setLoginInput(email);
    setPassword('123456');
  };

  return (
    <div className="min-h-[80vh] flex items-center justify-center px-4 sm:px-6 lg:px-8 py-12">
      <div className="w-full max-w-md space-y-8 text-left">
        <div className="text-center space-y-3">
          <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-primary-800 to-primary-950 flex items-center justify-center text-accent-400 mx-auto shadow-md p-3 border border-primary-700/60">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" className="w-full h-full">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="2"
                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
              />
            </svg>
          </div>

          <h1 className="text-2xl sm:text-3xl font-extrabold text-primary-950 font-ethiopic">
            ወደ ሲስተሙ መግቢያ
          </h1>
          <p className="text-xs text-neutral-500">
            Official Law Enforcement Management Portal Authentication
          </p>
        </div>

        {errorMessage && (
          <Alert type="error" title="የመግቢያ ስህተት / Authentication Failed" onDismiss={() => setErrorMessage(null)}>
            {errorMessage}
          </Alert>
        )}

        <div className="bg-white rounded-2xl border border-neutral-200 p-8 shadow-sm space-y-6">
          <form onSubmit={handleSubmit} className="space-y-5">
            <Input
              label="ኢሜይል ወይም የተጠቃሚ ስም / Email or Username"
              isRequired
              value={loginInput}
              onChange={(e) => setLoginInput(e.target.value)}
              placeholder="e.g. officer@aalea.gov.et or username"
              autoComplete="username"
              leftIcon={
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
              }
            />

            <div>
              <div className="relative">
                <Input
                  label="የይለፍ ቃል / Password"
                  type={showPassword ? 'text' : 'password'}
                  isRequired
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="••••••••"
                  autoComplete="current-password"
                  leftIcon={
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                  }
                  rightIcon={
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="text-neutral-400 hover:text-neutral-600 focus:outline-none cursor-pointer"
                      aria-label="Toggle password visibility"
                    >
                      {showPassword ? (
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                      ) : (
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                      )}
                    </button>
                  }
                />
              </div>
            </div>

            <div className="flex items-center justify-between text-xs">
              <label className="flex items-center gap-2 cursor-pointer select-none text-neutral-600">
                <input
                  type="checkbox"
                  checked={remember}
                  onChange={(e) => setRemember(e.target.checked)}
                  className="w-4 h-4 text-primary-800 rounded border-neutral-300 focus:ring-primary-600"
                />
                <span>አስታውሰኝ / Remember me</span>
              </label>

              <Link href="/contact" className="text-primary-800 hover:underline">
                የይለፍ ቃል ረሱ?
              </Link>
            </div>

            <Button type="submit" size="lg" isLoading={isLoading} className="w-full">
              ይግቡ / Sign In
            </Button>
          </form>

          {/* Quick Demo Credentials */}
          <div className="pt-4 border-t border-neutral-100">
            <p className="text-[11px] font-bold text-neutral-500 uppercase tracking-wider mb-2">
              ፈጣን መሞከሪያ መለያዎች / Quick Demo Accounts (Pass: 123456)
            </p>
            <div className="flex flex-wrap gap-1.5">
              <button
                type="button"
                onClick={() => fillDemoAccount('field_officer@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-medium border border-emerald-200 cursor-pointer transition"
              >
                👮 Field Officer (→ /field)
              </button>
              <button
                type="button"
                onClick={() => fillDemoAccount('enforcement_officer@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-teal-50 text-teal-800 hover:bg-teal-100 font-medium border border-teal-200 cursor-pointer transition"
              >
                🛡️ Enforcement (→ /field)
              </button>
              <button
                type="button"
                onClick={() => fillDemoAccount('admin@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-blue-50 text-blue-800 hover:bg-blue-100 font-medium border border-blue-200 cursor-pointer transition"
              >
                🏢 Admin (→ /admin)
              </button>
              <button
                type="button"
                onClick={() => fillDemoAccount('super_admin@gmail.com')}
                className="text-[11px] px-2.5 py-1 rounded-md bg-purple-50 text-purple-800 hover:bg-purple-100 font-medium border border-purple-200 cursor-pointer transition"
              >
                ⚡ Super Admin (→ /admin)
              </button>
            </div>
          </div>

          <div className="pt-2 border-t border-neutral-100 text-center space-y-3">
            <p className="text-xs text-neutral-500">
              ሚስጥራዊ ጥቆማ ለመስጠት መለያ መፍጠር ወይም መግባት አያስፈልግዎትም።
            </p>
            <Link
              href="/tips/new"
              className="inline-block text-xs font-bold text-accent-700 hover:text-accent-800 hover:underline"
            >
              ያለ መለያ ጥቆማ ይስጡ (Anonymous Reporting) →
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}

export default function LoginPage() {
  return (
    <Suspense fallback={<div className="py-24 text-center text-sm text-neutral-500">Loading authentication screen...</div>}>
      <LoginContent />
    </Suspense>
  );
}
