'use client';

import { useMemo } from 'react';
import { useAuth } from '@/context/AuthContext';

/**
 * Standardized Administrative & Field Role Groups
 */
export const OFFICER_ROLES = ['field_officer', 'enforcement_officer', 'officer'] as const;

export const ADMIN_PANEL_ROLES = [
  'super_admin',
  'admin',
  'supervisor',
  'woreda_coordinator',
  'call_center_agent',
  'call_center_manager',
] as const;

/**
 * Canonical Authorization & Permission Hook
 *
 * Centralizes role and permission checks across the frontend,
 * eliminating repeated hardcoded role arrays in components.
 */
export function useAuthPermissions() {
  const { user, isAuthenticated, isLoading } = useAuth();

  const userRoles = useMemo<string[]>(() => {
    return user?.roles || [];
  }, [user?.roles]);

  const hasRole = (role: string): boolean => {
    return userRoles.includes(role);
  };

  const hasAnyRole = (roles: readonly string[] | string[]): boolean => {
    return roles.some((r) => userRoles.includes(r));
  };

  const can = (permission: string): boolean => {
    // Check direct permissions array if present on user model
    const userPermissions: string[] = (user as any)?.permissions || [];
    if (userPermissions.includes(permission)) {
      return true;
    }
    // Super admins have universal capabilities
    if (userRoles.includes('super_admin')) {
      return true;
    }
    return false;
  };

  const isOfficer = useMemo(() => {
    return hasAnyRole(OFFICER_ROLES);
  }, [userRoles]);

  const isAdmin = useMemo(() => {
    return hasAnyRole(ADMIN_PANEL_ROLES);
  }, [userRoles]);

  return {
    user,
    isAuthenticated,
    isLoading,
    roles: userRoles,
    hasRole,
    hasAnyRole,
    can,
    isOfficer,
    isAdmin,
  };
}
