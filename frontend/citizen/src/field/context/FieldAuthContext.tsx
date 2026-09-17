import { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import { db, type OfficerSession } from '../db';
import { downloadMasterData, syncPendingRecords, type SyncStats } from '../db/sync';

interface FieldAuthContextType {
  session: OfficerSession | null;
  isLoading: boolean;
  isOnline: boolean;
  isSyncing: boolean;
  pendingCount: number;
  lastSyncResult: SyncStats | null;
  login: (login: string, password: string) => Promise<boolean>;
  logout: () => Promise<void>;
  triggerSync: () => Promise<SyncStats>;
  refreshMasterData: () => Promise<boolean>;
}

const FieldAuthContext = createContext<FieldAuthContextType | undefined>(undefined);

export function FieldAuthProvider({ children }: { children: ReactNode }) {
  const [session, setSession] = useState<OfficerSession | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isOnline, setIsOnline] = useState(typeof navigator !== 'undefined' ? navigator.onLine : true);
  const [isSyncing, setIsSyncing] = useState(false);
  const [lastSyncResult, setLastSyncResult] = useState<SyncStats | null>(null);

  // Reactive pending sync counts from IndexedDB
  const pendingEngagementsCount = useLiveQuery(
    () => db.engagements.where('sync_status').anyOf(['pending', 'failed']).count(),
    [],
    0
  );

  const pendingTipsCount = useLiveQuery(
    () => db.tips.where('sync_status').anyOf(['pending', 'failed']).count(),
    [],
    0
  );

  const pendingAttachmentsCount = useLiveQuery(
    () => db.attachments.where('sync_status').anyOf(['pending', 'failed']).count(),
    [],
    0
  );

  const pendingCount = (pendingEngagementsCount ?? 0) + (pendingTipsCount ?? 0) + (pendingAttachmentsCount ?? 0);

  // Monitor network connectivity
  useEffect(() => {
    const handleOnline = () => {
      setIsOnline(true);
      // Auto-trigger sync on reconnect if authenticated
      if (session?.token) {
        triggerSync().catch(console.error);
      }
    };

    const handleOffline = () => setIsOnline(false);

    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);

    return () => {
      window.removeEventListener('online', handleOnline);
      window.removeEventListener('offline', handleOffline);
    };
  }, [session?.token]);

  // Load existing session from IndexedDB on startup
  useEffect(() => {
    async function loadSession() {
      try {
        const existing = await db.officer_session.get('current');
        if (existing) {
          setSession(existing);
        }
      } catch (err) {
        console.error('Error loading officer session from Dexie:', err);
      } finally {
        setIsLoading(false);
      }
    }
    loadSession();
  }, []);

  const login = async (loginInput: string, passwordInput: string): Promise<boolean> => {
    setIsLoading(true);
    try {
      const response = await fetch('/api/v1/auth/login', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          login: loginInput,
          password: passwordInput,
        }),
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}));
        throw new Error(errorData.message || `Login failed with HTTP ${response.status}`);
      }

      const res = await response.json();
      if (!res.success || !res.data) {
        throw new Error(res.message || 'Invalid login response');
      }

      const { user, token } = res.data;

      const newSession: OfficerSession = {
        id: 'current',
        user_id: user.id,
        name: user.name,
        email: user.email,
        username: user.username || user.email,
        sub_city_id: user.sub_city_id,
        woreda_id: user.woreda_id,
        sub_city_name: user.sub_city?.name_am || user.sub_city?.name_en || 'Addis Ababa',
        woreda_name: user.woreda?.name_am || user.woreda?.name_en || '',
        roles: user.roles || [],
        token,
      };

      await db.officer_session.put(newSession);
      setSession(newSession);

      // Trigger immediate background master data download
      downloadMasterData(token).catch((e) => console.warn('Master data background download failed:', e));

      return true;
    } catch (err) {
      console.error('Officer login error:', err);
      throw err;
    } finally {
      setIsLoading(false);
    }
  };

  const logout = async (): Promise<void> => {
    if (session?.token) {
      try {
        await fetch('/api/v1/auth/logout', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'Authorization': `Bearer ${session.token}`,
          },
        });
      } catch (e) {
        console.warn('Backend logout notification skipped (offline):', e);
      }
    }
    await db.officer_session.delete('current');
    setSession(null);
  };

  const triggerSync = async (): Promise<SyncStats> => {
    if (!session?.token) {
      throw new Error('Cannot sync without an active officer session');
    }
    if (!isOnline) {
      throw new Error('Device is currently offline');
    }

    setIsSyncing(true);
    try {
      // 1. Sync pending drafts
      const result = await syncPendingRecords(session.token);
      setLastSyncResult(result);

      // 2. Refresh master taxonomy
      await downloadMasterData(session.token);

      return result;
    } finally {
      setIsSyncing(false);
    }
  };

  const refreshMasterData = async (): Promise<boolean> => {
    if (!session?.token) return false;
    return downloadMasterData(session.token);
  };

  return (
    <FieldAuthContext.Provider
      value={{
        session,
        isLoading,
        isOnline,
        isSyncing,
        pendingCount,
        lastSyncResult,
        login,
        logout,
        triggerSync,
        refreshMasterData,
      }}
    >
      {children}
    </FieldAuthContext.Provider>
  );
}

export function useFieldAuth() {
  const context = useContext(FieldAuthContext);
  if (!context) {
    throw new Error('useFieldAuth must be used within a FieldAuthProvider');
  }
  return context;
}
