import { defaultApiClient, type ApiClient } from './client.js';
import type { ApiResponse } from '../types/index.js';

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
   * Fetch GIS heatmap clusters for Addis Ababa sub-cities
   */
  async getMunicipalHeatmap(): Promise<ApiResponse<HeatmapData>> {
    return this.client.get<ApiResponse<HeatmapData>>('/analytics/heatmap');
  }

  /**
   * Fetch statistical correlation metrics between education and enforcement
   */
  async getImpactCorrelation(): Promise<ApiResponse<CorrelationData>> {
    return this.client.get<ApiResponse<CorrelationData>>('/analytics/correlation');
  }

  /**
   * Fetch executive summary and public transparency KPIs
   */
  async getExecutiveSummary(): Promise<ApiResponse<ExecutiveSummaryData>> {
    return this.client.get<ApiResponse<ExecutiveSummaryData>>('/analytics/summary');
  }
}

export const analyticsApi = new AnalyticsApi();
