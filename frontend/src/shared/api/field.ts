import { defaultApiClient, type ApiClient } from './client';
import type {
  ApiResponse,
  FieldSyncRecord,
} from '../types/index';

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

export interface AssignedComplaint {
  id: number;
  ticket_number: string;
  complaint_type: string;
  description: string;
  incident_location: string;
  incident_date?: string;
  priority: string;
  status: string;
  complainant_name: string;
  complainant_phone?: string | null;
  assigned_at?: string;
  attachments?: string[];
  confiscated_items?: string | null;
  confiscated_value?: number;
}

export interface ComplaintActionPayload {
  local_uuid?: string;
  client_operation_id?: string;
  action_type: 'warning' | 'fine' | 'confiscation' | 'no_violation' | 'investigating';
  investigation_notes: string;
  fine_amount?: number;
  resolution_status?: 'in_progress' | 'resolved';
}

export interface ConfiscationPayload {
  local_uuid?: string;
  client_operation_id?: string;
  description: string;
  quantity: number;
  unit: string;
  is_perishable: boolean;
  seizure_receipt_number: string;
  estimated_value: number;
  violation_record_id?: number;
  complaint_id?: number;
  notes?: string;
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
  async getMasterData(since?: string): Promise<ApiResponse<FieldMasterData>> {
    const query = since ? `?since=${encodeURIComponent(since)}` : '';
    return this.client.get<ApiResponse<FieldMasterData>>(`/field/master-data${query}`);
  }

  /**
   * Batch upload offline awareness records and volunteer tips
   */
  async batchSync(records: FieldSyncRecord[]): Promise<ApiResponse<FieldSyncResult>> {
    return this.client.post<ApiResponse<FieldSyncResult>>('/field/sync', { records });
  }

  /**
   * Upload an offline evidence photo attachment to server storage
   */
  async uploadAttachment(formData: FormData): Promise<ApiResponse<{ url?: string; file_path?: string }>> {
    return this.client.post<ApiResponse<{ url?: string; file_path?: string }>>('/field/attachments', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
  }

  /**
   * Retrieve list of recent engagements recorded by the authenticated field officer
   */
  async getMyEngagements(): Promise<ApiResponse<Array<Record<string, unknown>>>> {
    return this.client.get<ApiResponse<Array<Record<string, unknown>>>>('/field/my-engagements');
  }

  /**
   * Retrieve active complaints assigned to the authenticated field officer
   */
  async getAssignedComplaints(): Promise<ApiResponse<AssignedComplaint[]>> {
    return this.client.get<ApiResponse<AssignedComplaint[]>>('/field/complaints');
  }

  /**
   * Record on-site enforcement action on an assigned complaint
   */
  async recordComplaintAction(
    id: number,
    payload: ComplaintActionPayload
  ): Promise<ApiResponse<{ id: number; ticket_number: string; status: string; resolved_at?: string }>> {
    return this.client.post<ApiResponse<{ id: number; ticket_number: string; status: string; resolved_at?: string }>>(
      `/field/complaints/${id}/action`,
      payload
    );
  }

  /**
   * Register on-site confiscated asset during enforcement
   */
  async recordConfiscation(
    payload: ConfiscationPayload
  ): Promise<ApiResponse<{ id: number; seizure_receipt_number: string; description: string; estimated_value: number }>> {
    return this.client.post<ApiResponse<{ id: number; seizure_receipt_number: string; description: string; estimated_value: number }>>(
      '/field/confiscations',
      payload
    );
  }
}

export const fieldApi = new FieldApi();
