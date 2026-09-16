import { defaultApiClient, type ApiClient } from './client.js';
import type {
  ApiResponse,
  FieldSyncRecord,
} from '../types/index.js';

export interface FieldMasterData {
  campaigns: Array<{
    id: number;
    campaign_code: string;
    name_am: string;
    name_en: string;
    category: string;
    status: string;
  }>;
  sub_cities: Array<{
    id: number;
    name_am: string;
    name_en: string;
    woredas: Array<{ id: number; name_am: string; name_en: string }>;
  }>;
  violation_types: string[];
}

export interface FieldSyncResult {
  synced_count: number;
  results: Array<{
    local_uuid: string;
    status: 'synced' | 'failed';
    server_id?: number;
    error?: string;
  }>;
}

/**
 * Field Officer Paramilitary API Endpoints (/api/v1/field/*)
 */
export class FieldApi {
  constructor(private readonly client: ApiClient = defaultApiClient) {}

  /**
   * Set authentication bearer token for field officer sessions
   */
  setToken(token: string | null): void {
    this.client.setAuthToken(token);
  }

  /**
   * Download master reference taxonomy for offline Dexie / IndexedDB caching
   */
  async getMasterData(): Promise<ApiResponse<FieldMasterData>> {
    return this.client.get<ApiResponse<FieldMasterData>>('/field/master-data');
  }

  /**
   * Batch upload offline awareness records and volunteer tips
   */
  async batchSync(records: FieldSyncRecord[]): Promise<ApiResponse<FieldSyncResult>> {
    return this.client.post<ApiResponse<FieldSyncResult>>('/field/sync', { records });
  }

  /**
   * Retrieve list of recent engagements recorded by the authenticated field officer
   */
  async getMyEngagements(): Promise<ApiResponse<Array<Record<string, unknown>>>> {
    return this.client.get<ApiResponse<Array<Record<string, unknown>>>>('/field/my-engagements');
  }
}

export const fieldApi = new FieldApi();
