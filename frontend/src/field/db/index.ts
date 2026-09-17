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
  server_version?: number;
  conflict_state?: 'none' | 'conflict' | 'resolved';
  last_modified_at?: string;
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
  server_version?: number;
  conflict_state?: 'none' | 'conflict' | 'resolved';
  last_modified_at?: string;
  created_at: string;
  synced_at?: string;
}

export interface OfflineAttachment {
  local_uuid: string;
  entity_type: 'awareness_engagement' | 'volunteer_tip' | 'confiscated_asset' | 'violation_record' | 'complaint';
  entity_uuid: string;
  blob_data: string; // base64 Data URL for preview and transmission
  mime_type: string;
  file_name: string;
  file_size: number;
  caption?: string;
  sync_status: 'pending' | 'syncing' | 'synced' | 'failed';
  sync_error?: string;
  server_url?: string;
  blob_evicted?: boolean;
  created_at: string;
  synced_at?: string;
}

export interface OfflineSyncLog {
  id?: number;
  timestamp: string;
  action: 'master_data' | 'sync_push' | 'attachments';
  status: 'success' | 'warning' | 'error';
  records_count: number;
  details: string;
}

export interface OfflineAssignedCase {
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
  local_action_taken?: 'warning' | 'fine' | 'confiscation' | 'no_violation' | 'investigating';
  local_notes?: string;
  sync_status?: 'synced' | 'pending';
}

export interface OfflineConfiscation {
  local_uuid: string;
  complaint_id?: number;
  description: string;
  quantity: number;
  unit: string;
  is_perishable: boolean;
  seizure_receipt_number: string;
  estimated_value: number;
  notes?: string;
  status: 'seized' | 'handed_over' | 'disposed';
  sync_status: 'draft' | 'pending' | 'synced' | 'failed';
  created_at: string;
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
 * ICAMSOfflineDB — Dexie IndexedDB instance for field operations & offline sync
 */
export class ICAMSOfflineDB extends Dexie {
  campaigns!: EntityTable<OfflineCampaign, 'id'>;
  sub_cities!: EntityTable<OfflineSubCity, 'id'>;
  woredas!: EntityTable<OfflineWoreda, 'id'>;
  violation_types!: EntityTable<OfflineViolationType, 'key'>;
  engagements!: EntityTable<OfflineEngagement, 'local_uuid'>;
  tips!: EntityTable<OfflineVolunteerTip, 'local_uuid'>;
  attachments!: EntityTable<OfflineAttachment, 'local_uuid'>;
  sync_logs!: EntityTable<OfflineSyncLog, 'id'>;
  officer_session!: EntityTable<OfficerSession, 'id'>;
  assigned_complaints!: EntityTable<OfflineAssignedCase, 'id'>;
  confiscations!: EntityTable<OfflineConfiscation, 'local_uuid'>;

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

    this.version(2).stores({
      campaigns: 'id, category, sub_city_id, woreda_id',
      sub_cities: 'id, name_am',
      woredas: 'id, sub_city_id, name_am',
      violation_types: 'key, label',
      engagements: 'local_uuid, campaign_id, engagement_type, sub_city_id, woreda_id, sync_status, conflict_state, created_at',
      tips: 'local_uuid, violation_type, sub_city_id, woreda_id, sync_status, conflict_state, created_at',
      attachments: 'local_uuid, entity_type, entity_uuid, sync_status, created_at',
      sync_logs: '++id, timestamp, action, status',
      officer_session: 'id',
    });

    this.version(3).stores({
      campaigns: 'id, category, sub_city_id, woreda_id',
      sub_cities: 'id, name_am',
      woredas: 'id, sub_city_id, name_am',
      violation_types: 'key, label',
      engagements: 'local_uuid, campaign_id, engagement_type, sub_city_id, woreda_id, sync_status, conflict_state, created_at',
      tips: 'local_uuid, violation_type, sub_city_id, woreda_id, sync_status, conflict_state, created_at',
      attachments: 'local_uuid, entity_type, entity_uuid, sync_status, created_at',
      sync_logs: '++id, timestamp, action, status',
      officer_session: 'id',
      assigned_complaints: 'id, ticket_number, priority, status, incident_location, assigned_at',
      confiscations: 'local_uuid, complaint_id, seizure_receipt_number, is_perishable, status, sync_status, created_at',
    });
  }
}

export const db = new ICAMSOfflineDB();

export async function getPendingCounts() {
  const [engagements, tips, attachments] = await Promise.all([
    db.engagements.where('sync_status').equals('pending').count(),
    db.tips.where('sync_status').equals('pending').count(),
    db.attachments.where('sync_status').equals('pending').count(),
  ]);

  return {
    engagements,
    tips,
    attachments,
    total: engagements + tips + attachments,
  };
}

export async function clearOfficerCache() {
  await db.transaction('rw', [db.engagements, db.tips, db.attachments, db.officer_session], async () => {
    await db.officer_session.clear();
  });
}

/**
 * Storage Eviction: Purges heavy base64 blobs of synced attachments older than retention period
 * to prevent browser storage quota saturation and protect sensitive evidence offline.
 */
export async function purgeEvictedAttachments(retentionDays = 7): Promise<number> {
  const cutoff = new Date(Date.now() - retentionDays * 86400 * 1000).toISOString();
  const oldSynced = await db.attachments
    .where('sync_status')
    .equals('synced')
    .filter((att) => (att.synced_at || att.created_at) < cutoff)
    .primaryKeys();

  if (oldSynced.length > 0) {
    await db.attachments.bulkDelete(oldSynced);
  }
  return oldSynced.length;
}

/**
 * Log Maintenance: Purges sync logs older than retention period
 */
export async function purgeOldSyncLogs(retentionDays = 14): Promise<number> {
  const cutoff = new Date(Date.now() - retentionDays * 86400 * 1000).toISOString();
  const oldLogs = await db.sync_logs
    .filter((log) => log.timestamp < cutoff)
    .primaryKeys();

  if (oldLogs.length > 0) {
    await db.sync_logs.bulkDelete(oldLogs);
  }
  return oldLogs.length;
}

export async function getStorageMetrics() {
  const [engagements, tips, attachments, logs, confiscations] = await Promise.all([
    db.engagements.count(),
    db.tips.count(),
    db.attachments.count(),
    db.sync_logs.count(),
    db.confiscations.count(),
  ]);

  const pendingAttachments = await db.attachments.where('sync_status').equals('pending').count();
  const syncedAttachments = await db.attachments.where('sync_status').equals('synced').count();

  return {
    engagements,
    tips,
    attachments,
    pendingAttachments,
    syncedAttachments,
    logs,
    confiscations,
  };
}
