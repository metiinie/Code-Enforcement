import Dexie, { type EntityTable } from 'dexie';

export interface OfflineCampaign {
  id: number;
  name_am: string;
  category: string;
  sub_city_id?: number | null;
  woreda_id?: number | null;
}

export interface OfflineSubCity {
  id: number;
  name_am: string;
}

export interface OfflineWoreda {
  id: number;
  name_am: string;
  sub_city_id: number;
}

export interface OfflineViolationType {
  key: string;
  label: string;
}

export interface OfflineEngagement {
  local_uuid: string;
  campaign_id: number;
  engagement_type: 'house_to_house' | 'coffee_ceremony' | 'organization' | 'street_market' | 'other';
  sub_city_id: number;
  woreda_id: number;
  violation_type: string;
  session_datetime: string;
  headcount: number;
  org_headcount_male?: number;
  org_headcount_female?: number;
  specific_location?: string;
  notes?: string;
  photo_url?: string;
  sync_status: 'draft' | 'pending' | 'synced' | 'failed';
  sync_error?: string;
  server_id?: number;
  created_at: string;
  synced_at?: string;
}

export interface OfflineVolunteerTip {
  local_uuid: string;
  violation_type: string;
  violation_location: string;
  sub_city_id: number;
  woreda_id: number;
  violation_date: string;
  reported_date: string;
  notes?: string;
  urgency_level: 'low' | 'medium' | 'high' | 'immediate';
  photo_url?: string;
  sync_status: 'draft' | 'pending' | 'synced' | 'failed';
  sync_error?: string;
  server_id?: number;
  created_at: string;
  synced_at?: string;
}

export interface OfficerSession {
  id: string; // 'current'
  user_id: number;
  name: string;
  email: string;
  username: string;
  sub_city_id?: number | null;
  woreda_id?: number | null;
  sub_city_name?: string;
  woreda_name?: string;
  roles: string[];
  token: string;
  last_master_sync?: string;
}

/**
 * ICAMSOfflineDB — Dexie IndexedDB instance for field paramilitary operations
 */
export class ICAMSOfflineDB extends Dexie {
  campaigns!: EntityTable<OfflineCampaign, 'id'>;
  sub_cities!: EntityTable<OfflineSubCity, 'id'>;
  woredas!: EntityTable<OfflineWoreda, 'id'>;
  violation_types!: EntityTable<OfflineViolationType, 'key'>;
  engagements!: EntityTable<OfflineEngagement, 'local_uuid'>;
  tips!: EntityTable<OfflineVolunteerTip, 'local_uuid'>;
  officer_session!: EntityTable<OfficerSession, 'id'>;

  constructor() {
    super('ICAMS_Field_DB');

    this.version(1).stores({
      campaigns: 'id, category, sub_city_id, woreda_id',
      sub_cities: 'id, name_am',
      woredas: 'id, sub_city_id, name_am',
      violation_types: 'key, label',
      engagements: 'local_uuid, campaign_id, engagement_type, sub_city_id, woreda_id, sync_status, created_at',
      tips: 'local_uuid, violation_type, sub_city_id, woreda_id, sync_status, created_at',
      officer_session: 'id',
    });
  }
}

export const db = new ICAMSOfflineDB();
