'use client';

import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { authApi, type User, type LoginCredentials, ApiError } from '@icams/shared';

interface AuthContextType {
  user: User | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: (credentials: LoginCredentials) => Promise<User | null>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  const refreshUser = useCallback(async () => {
    const token = authApi.getAuthToken();
    if (!token) {
      setUser(null);
      setIsLoading(false);
      return;
    }

    // Hydrate from cached user snapshot immediately for instant UI render
    const cachedUser = authApi.getCachedUser();
    if (cachedUser) {
      setUser(cachedUser);
    }

    try {
      const res = await authApi.getUser();
      if (res.data?.user) {
        setUser(res.data.user);
        authApi.setCachedUser(res.data.user);
      } else {
        setUser(null);
        authApi.setCachedUser(null);
      }
    } catch {
      // 401 Unauthorized or network unauthenticated
      setUser(null);
      authApi.setCachedUser(null);
      authApi.setAuthToken(null);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    refreshUser();
  }, [refreshUser]);

  const login = async (credentials: LoginCredentials): Promise<User | null> => {
    const res = await authApi.login(credentials);
    if (res.data?.user) {
      setUser(res.data.user);
      return res.data.user;
    }
    return null;
  };

  const logout = async () => {
    try {
      await authApi.logout();
    } finally {
      setUser(null);
      try {
        const { db } = await import('@/field/db');
        await db.officer_session.delete('current');
      } catch {
        // Ignore dexie cleanup error
      }
    }
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        isLoading,
        isAuthenticated: Boolean(user),
        login,
        logout,
        refreshUser,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};
