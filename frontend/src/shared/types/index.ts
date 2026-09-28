import type { components, paths } from './api';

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
export type ComplaintSubmissionRequest = Schemas['ComplaintSubmissionRequest'] & {
  complaint_type_other?: string;
};
export type ComplaintSubmissionResponse = Schemas['ComplaintSubmissionResponse'];
export type ComplaintStatusDetail = Schemas['ComplaintStatusDetail'];
export type ComplaintPriority = NonNullable<ComplaintSubmissionRequest['priority']>;
export type ComplaintPublicUpdate = NonNullable<ComplaintStatusDetail['public_updates']>[number];

// Citizen Tips
export type TipSubmissionRequest = Schemas['TipSubmissionRequest'] & {
  tip_type_other?: string;
};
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

// Duplicate Submission Error Payload (409 Conflict)
export interface DuplicateErrorPayload {
  success: false;
  error_code: 'DUPLICATE_SUBMISSION';
  message: string;
  existing_ticket?: string;
  existing_tip_number?: string;
  errors?: Record<string, string[]>;
  data?: {
    reference_number?: string;
    ticket_number?: string;
    tip_number?: string;
    type?: string;
    status?: string;
    submitted_at?: string;
  };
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

// System Health & Observability
export interface SystemCheckDetail {
  status: 'ok' | 'degraded' | 'failed';
  latency_ms?: number;
  driver?: string;
  error?: string;
  [key: string]: unknown;
}

export interface SystemHealthReport {
  status: 'healthy' | 'degraded' | 'unhealthy';
  timestamp: string;
  environment: string;
  checks: {
    database: SystemCheckDetail;
    cache: SystemCheckDetail;
    storage: SystemCheckDetail;
    queue: SystemCheckDetail;
  };
  system: {
    php_version: string;
    laravel_version: string;
    memory_usage_mb: number;
    memory_peak_mb: number;
    server_timezone: string;
  };
}

export interface SystemMetricsReport {
  timestamp: string;
  complaints: {
    total: number;
    by_status?: Record<string, number>;
    by_priority?: Record<string, number>;
  };
  tips: {
    total: number;
    by_status?: Record<string, number>;
    by_urgency?: Record<string, number>;
    volunteer_tips_total?: number;
  };
  engagements: {
    total: number;
    total_headcount: number;
    by_type?: Record<string, number>;
  };
  enforcement: Record<string, unknown>;
  sms: {
    total: number;
    by_status?: Record<string, number>;
  };
  cache_tokens: Record<string, number>;
  performance: {
    memory_usage_mb: number;
    memory_peak_mb: number;
  };
}

export * from './auth';

// Announcements Contract
export interface AnnouncementItem {
  id: number;
  title: string;
  body: string;
  title_am?: string;
  title_en?: string;
  content_am?: string;
  content_en?: string;
  is_urgent?: boolean;
  is_active?: boolean;
  category?: string;
  publish_date?: string;
  created_at: string;
}

export type AnnouncementListResponse = ApiResponse<AnnouncementItem[]>;



