import { defaultApiClient, type ApiClient } from './client';
import type { ApiResponse } from '../types/index';

export interface SubCityCluster {
  sub_city_id: number;
  name_am: string;
  name_en: string;
  latitude: number;
  longitude: number;
  intensity: number;
  awareness_sessions: number;
  citizens_reached: number;
  volunteer_tips: number;
  confiscated_value: number;
}

export interface HeatmapData {
  city: string;
  center: { lat: number; lng: number };
  clusters: SubCityCluster[];
  generated_at: string;
}

export interface SubCityCorrelation {
  sub_city_id: number;
  name_am: string;
  name_en: string;
  awareness_sessions: number;
  citizens_educated: number;
  tips_received: number;
  actions_enforced: number;
  compliance_rate_pct: number;
  deterrence_score: number;
}

export interface CorrelationData {
  summary: {
    total_awareness_sessions: number;
    total_citizens_educated: number;
    total_enforcement_actions: number;
    overall_compliance_rate: number;
  };
  sub_cities: SubCityCorrelation[];
  analyzed_at: string;
}

export interface ExecutiveSummaryData {
  total_complaints: number;
  resolved_complaints: number;
  resolution_rate_pct: number;
  community_awareness_events: number;
  citizens_reached: number;
  verified_volunteer_tips: number;
  confiscated_assets_count: number;
  confiscated_assets_value: number;
  currency: string;
  updated_at: string;
}

/**
 * Municipal GIS Heatmap & Correlation Analytics API (/api/v1/analytics/*)
 */
export class AnalyticsApi {
  constructor(private readonly client: ApiClient = defaultApiClient) {}

  /**
   * Fetch GIS heatmap clusters for Addis Ababa sub-cities (cached 2m)
   */
  async getMunicipalHeatmap(forceRefresh = false): Promise<ApiResponse<HeatmapData>> {
    if (forceRefresh) this.client.clearCache('/analytics/heatmap');
    return this.client.getCached<ApiResponse<HeatmapData>>('/analytics/heatmap', 120000);
  }

  /**
   * Fetch statistical correlation metrics between education and enforcement (cached 2m)
   */
  async getImpactCorrelation(forceRefresh = false): Promise<ApiResponse<CorrelationData>> {
    if (forceRefresh) this.client.clearCache('/analytics/correlation');
    return this.client.getCached<ApiResponse<CorrelationData>>('/analytics/correlation', 120000);
  }

  /**
   * Fetch executive summary and public transparency KPIs (cached 2m)
   */
  async getExecutiveSummary(forceRefresh = false): Promise<ApiResponse<ExecutiveSummaryData>> {
    if (forceRefresh) this.client.clearCache('/analytics/summary');
    return this.client.getCached<ApiResponse<ExecutiveSummaryData>>('/analytics/summary', 120000);
  }
}

export const analyticsApi = new AnalyticsApi();
