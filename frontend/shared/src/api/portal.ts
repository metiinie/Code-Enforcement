import { defaultApiClient, type ApiClient } from './client.js';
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
} from '../types/index.js';

/**
 * Citizen Portal API Endpoints (/api/v1/portal/*)
 */
export class PortalApi {
  constructor(private readonly client: ApiClient = defaultApiClient) {}

  /**
   * Fetch portal taxonomy, sub-cities, woredas, and brand settings
   */
  async getMetadata(): Promise<ApiResponse<PortalMetadata>> {
    return this.client.get<ApiResponse<PortalMetadata>>('/portal/meta');
  }

  /**
   * Submit an official citizen complaint with optional evidence attachments
   */
  async submitComplaint(
    data: ComplaintSubmissionRequest,
    attachments?: (File | Blob)[]
  ): Promise<ComplaintSubmissionResponse> {
    await this.client.ensureCsrfCookie();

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
    await this.client.ensureCsrfCookie();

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
   * List public announcements
   */
  async getAnnouncements(): Promise<ApiResponse<Array<{ id: number; title: string; body: string; created_at: string }>>> {
    return this.client.get('/portal/announcements');
  }

  /**
   * Retrieve a single announcement
   */
  async getAnnouncement(id: number): Promise<ApiResponse<{ id: number; title: string; body: string; created_at: string }>> {
    return this.client.get(`/portal/announcements/${id}`);
  }

  /**
   * Retrieve bilingual FAQ list
   */
  async getFaqs(): Promise<ApiResponse<Array<{ id: number; question: string; answer: string; category?: string }>>> {
    return this.client.get('/portal/faqs');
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
