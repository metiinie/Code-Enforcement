import React from 'react';

/**
 * Announcement Card Skeleton for list views and loading boundaries
 */
export function AnnouncementCardSkeleton() {
  return (
    <div className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-7 shadow-xs flex flex-col justify-between animate-pulse">
      <div className="space-y-4">
        <div className="flex items-center justify-between">
          <div className="h-5 w-20 bg-neutral-200 rounded-full" />
          <div className="h-3.5 w-24 bg-neutral-100 rounded" />
        </div>
        <div className="h-6 w-5/6 bg-neutral-200 rounded" />
        <div className="space-y-2 pt-1">
          <div className="h-3.5 w-full bg-neutral-100 rounded" />
          <div className="h-3.5 w-full bg-neutral-100 rounded" />
          <div className="h-3.5 w-2/3 bg-neutral-100 rounded" />
        </div>
      </div>
      <div className="pt-6 border-t border-neutral-100 mt-6 flex justify-end">
        <div className="h-4 w-28 bg-neutral-200 rounded" />
      </div>
    </div>
  );
}

/**
 * Profile Page Skeleton
 */
export function ProfileSkeleton() {
  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left space-y-8 animate-pulse">
      <div className="bg-white rounded-2xl border border-neutral-200 p-6 sm:p-8 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div className="flex items-center gap-5">
          <div className="w-16 h-16 rounded-2xl bg-neutral-200 flex-shrink-0" />
          <div className="space-y-2">
            <div className="h-6 w-48 bg-neutral-200 rounded" />
            <div className="h-4 w-32 bg-neutral-100 rounded" />
          </div>
        </div>
        <div className="h-9 w-28 bg-neutral-100 rounded-lg" />
      </div>
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div className="h-48 bg-white border border-neutral-200 rounded-2xl p-6 space-y-4">
          <div className="h-5 w-36 bg-neutral-200 rounded" />
          <div className="h-4 w-full bg-neutral-100 rounded" />
          <div className="h-4 w-2/3 bg-neutral-100 rounded" />
        </div>
        <div className="h-48 bg-white border border-neutral-200 rounded-2xl p-6 space-y-4">
          <div className="h-5 w-36 bg-neutral-200 rounded" />
          <div className="h-4 w-full bg-neutral-100 rounded" />
          <div className="h-4 w-2/3 bg-neutral-100 rounded" />
        </div>
      </div>
    </div>
  );
}
