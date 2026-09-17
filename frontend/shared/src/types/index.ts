import type { components, paths } from './api.js';

export type { components, paths };

// Schemas & Models
export type Schemas = components['schemas'];

// Portal Meta
export type PortalMetadata = Schemas['PortalMetadata'];
export type SubCity = NonNullable<PortalMetadata['sub_cities']>[number];
export type Woreda = NonNullable<SubCity['woredas']>[number];
export type ComplaintTypeOption = NonNullable<PortalMetadata['complaint_types']>[number];
export type TipTypeOption = NonNullable<PortalMetadata['tip_types']>[number];
export type PortalSettings = NonNullable<PortalMetadata['settings']>;

// Citizen Complaints
export type ComplaintSubmissionRequest = Schemas['ComplaintSubmissionRequest'];
export type ComplaintSubmissionResponse = Schemas['ComplaintSubmissionResponse'];
export type ComplaintStatusDetail = Schemas['ComplaintStatusDetail'];
export type ComplaintPriority = NonNullable<ComplaintSubmissionRequest['priority']>;
export type ComplaintPublicUpdate = NonNullable<ComplaintStatusDetail['public_updates']>[number];

// Citizen Tips
export type TipSubmissionRequest = Schemas['TipSubmissionRequest'];
export type TipSubmissionResponse = Schemas['TipSubmissionResponse'];
export type TipStatusDetail = Schemas['TipStatusDetail'];
export type TipUrgencyLevel = NonNullable<TipSubmissionRequest['urgency_level']>;

// Field Operations
export type FieldBatchSyncRequest = Schemas['FieldBatchSyncRequest'];
export type FieldSyncRecord = NonNullable<FieldBatchSyncRequest['records']>[number];
export type FieldRecordType = FieldSyncRecord['record_type'];

// API Response Envelope
export interface ApiResponse<T> {
  success: boolean;
  message?: string;
  data: T;
  meta?: Record<string, unknown>;
}

// Standard Laravel Validation Error Structure
export interface ApiValidationErrorPayload {
  message: string;
  errors: Record<string, string[]>;
}

// Live Complaint Tracking
export interface LiveComplaintTrackingData {
  ticket_number: string;
  status: string;
  priority: string;
  assigned_to_name?: string | null;
  resolved_at?: string | null;
  updated_at?: string | null;
}

export interface LiveComplaintTrackingResponse {
  success: boolean;
  not_modified: boolean;
  status?: string;
  updated_at?: string;
  data?: LiveComplaintTrackingData;
}

export * from './auth.js';


