import React from 'react';
import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export type BadgeVariant =
  | 'pending'
  | 'in_progress'
  | 'resolved'
  | 'rejected'
  | 'escalated'
  | 'low'
  | 'medium'
  | 'high'
  | 'critical'
  | 'neutral';

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement> {
  variant?: BadgeVariant;
  size?: 'sm' | 'md';
  showDot?: boolean;
}

export const Badge: React.FC<BadgeProps> = ({
  className,
  variant = 'neutral',
  size = 'md',
  showDot = true,
  children,
  ...props
}) => {
  const sizeClasses = {
    sm: 'px-2 py-0.5 text-xs gap-1',
    md: 'px-2.5 py-1 text-xs gap-1.5',
  };

  const variantClasses: Record<BadgeVariant, { container: string; dot: string }> = {
    pending: {
      container: 'bg-amber-50 text-amber-800 border-amber-200',
      dot: 'bg-amber-500',
    },
    in_progress: {
      container: 'bg-sky-50 text-sky-800 border-sky-200',
      dot: 'bg-sky-500',
    },
    resolved: {
      container: 'bg-emerald-50 text-emerald-800 border-emerald-200',
      dot: 'bg-emerald-500',
    },
    rejected: {
      container: 'bg-rose-50 text-rose-800 border-rose-200',
      dot: 'bg-rose-500',
    },
    escalated: {
      container: 'bg-purple-50 text-purple-800 border-purple-200',
      dot: 'bg-purple-500',
    },
    low: {
      container: 'bg-slate-50 text-slate-700 border-slate-200',
      dot: 'bg-slate-400',
    },
    medium: {
      container: 'bg-blue-50 text-blue-800 border-blue-200',
      dot: 'bg-blue-500',
    },
    high: {
      container: 'bg-orange-50 text-orange-800 border-orange-200',
      dot: 'bg-orange-500',
    },
    critical: {
      container: 'bg-red-50 text-red-800 border-red-200',
      dot: 'bg-red-500 animate-pulse',
    },
    neutral: {
      container: 'bg-neutral-100 text-neutral-800 border-neutral-200',
      dot: 'bg-neutral-400',
    },
  };

  const config = variantClasses[variant] ?? variantClasses.neutral;

  return (
    <span
      className={twMerge(
        clsx(
          'inline-flex items-center font-medium rounded-full border select-none',
          sizeClasses[size],
          config.container,
          className
        )
      )}
      {...props}
    >
      {showDot && (
        <span
          className={clsx('w-1.5 h-1.5 rounded-full flex-shrink-0', config.dot)}
          aria-hidden="true"
        />
      )}
      <span>{children}</span>
    </span>
  );
};
