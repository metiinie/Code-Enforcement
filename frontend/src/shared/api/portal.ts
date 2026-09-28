import { defaultApiClient, type ApiClient } from './client';
import type {
  ApiResponse,
  PortalMetadata,
  ComplaintSubmissionRequest,
  ComplaintSubmissionResponse,
  ComplaintStatusDetail,
  TipSubmissionRequest,
  TipSubmissionResponse,
  TipStatusDetail,
  LiveComplaintTrackingResponse,
  SystemHealthReport,
  SystemMetricsReport,
  AnnouncementItem,
} from '../types/index';

/**
 * Citizen Portal API Endpoints (/api/v1/portal/*)
 */
export class PortalApi {
  constructor(private readonly client: ApiClient = defaultApiClient) {}

  /**
   * Fetch portal taxonomy, sub-cities, woredas, and brand settings (cached 10m)
   */
  async getMetadata(forceRefresh = false): Promise<ApiResponse<PortalMetadata>> {
    if (forceRefresh) this.client.clearCache('/portal/meta');
    return this.client.getCached<ApiResponse<PortalMetadata>>('/portal/meta', 600000);
  }

  /**
   * Submit an official citizen complaint with optional evidence attachments
   */
  async submitComplaint(
    data: ComplaintSubmissionRequest,
    attachments?: (File | Blob)[]
  ): Promise<ComplaintSubmissionResponse> {
    const formData = new FormData();

    // Append text fields
    Object.entries(data).forEach(([key, value]) => {
      if (value !== undefined && value !== null) {
        if (typeof value === 'boolean') {
          formData.append(key, value ? '1' : '0');
        } else {
          formData.append(key, String(value));
        }
      }
    });

    // Append attachments
    if (attachments && attachments.length > 0) {
      attachments.forEach((file) => {
        formData.append('attachments[]', file);
      });
    }

    return this.client.postForm<ComplaintSubmissionResponse>('/portal/complaints', formData);
  }

  /**
   * Track status of an existing complaint by its ticket number
   */
  async getComplaintStatus(ticket: string): Promise<ApiResponse<ComplaintStatusDetail>> {
    const cleanTicket = encodeURIComponent(ticket.trim());
    return this.client.get<ApiResponse<ComplaintStatusDetail>>(`/portal/complaints/${cleanTicket}`);
  }

  /**
   * Check live updates for a complaint ticket with optional conditional caching (?since=)
   */
  async getLiveComplaintStatus(
    ticket: string,
    since?: string
  ): Promise<LiveComplaintTrackingResponse> {
    const cleanTicket = encodeURIComponent(ticket.trim());
    const query = since ? `?since=${encodeURIComponent(since)}` : '';
    return this.client.get<LiveComplaintTrackingResponse>(`/portal/complaints/${cleanTicket}/live${query}`);
  }

  /**
   * Submit a public or anonymous tip (ጥቆማ)
   */
  async submitTip(
    data: TipSubmissionRequest,
    evidenceFiles?: (File | Blob)[]
  ): Promise<TipSubmissionResponse> {
    const formData = new FormData();

    Object.entries(data).forEach(([key, value]) => {
      if (value !== undefined && value !== null) {
        if (typeof value === 'boolean') {
          formData.append(key, value ? '1' : '0');
        } else {
          formData.append(key, String(value));
        }
      }
    });

    if (evidenceFiles && evidenceFiles.length > 0) {
      evidenceFiles.forEach((file) => {
        formData.append('evidence_files[]', file);
      });
    }

    return this.client.postForm<TipSubmissionResponse>('/portal/tips', formData);
  }

  /**
   * Track anonymous tip progress using its secret access token
   */
  async getTipStatus(token: string): Promise<ApiResponse<TipStatusDetail>> {
    const cleanToken = encodeURIComponent(token.trim());
    return this.client.get<ApiResponse<TipStatusDetail>>(`/portal/tips/${cleanToken}`);
  }

  /**
   * List public announcements (cached 2m)
   */
  async getAnnouncements(forceRefresh = false): Promise<ApiResponse<AnnouncementItem[]>> {
    if (forceRefresh) this.client.clearCache('/portal/announcements');
    return this.client.getCached<ApiResponse<AnnouncementItem[]>>('/portal/announcements', 120000);
  }

  /**
   * Retrieve a single announcement (cached 5m)
   */
  async getAnnouncement(id: number): Promise<ApiResponse<AnnouncementItem>> {
    return this.client.getCached<ApiResponse<AnnouncementItem>>(`/portal/announcements/${id}`, 300000);
  }

  /**
   * Retrieve bilingual FAQ list (cached 10m)
   */
  async getFaqs(forceRefresh = false): Promise<ApiResponse<Array<{ id: number; question: string; answer: string; category?: string }>>> {
    if (forceRefresh) this.client.clearCache('/portal/faqs');
    return this.client.getCached('/portal/faqs', 600000);
  }

  /**
   * Check system and subsystem health status (/api/v1/health)
   */
  async getSystemHealth(): Promise<SystemHealthReport> {
    return this.client.get<SystemHealthReport>('/health');
  }

  /**
   * Inspect operational and domain performance metrics (/api/v1/metrics)
   */
  async getSystemMetrics(): Promise<ApiResponse<SystemMetricsReport>> {
    return this.client.get<ApiResponse<SystemMetricsReport>>('/metrics');
  }
}

export const portalApi = new PortalApi();
