import { db, type OfflineEngagement, type OfflineVolunteerTip } from './index';

export interface SyncStats {
  synced: number;
  skipped: number;
  failed: number;
  total: number;
  lastSyncedAt?: string;
  errorMessage?: string;
}

/**
 * Downloads master taxonomy (campaigns, sub cities, woredas, violation types)
 * from backend API and persists into local IndexedDB.
 */
export async function downloadMasterData(token: string): Promise<boolean> {
  try {
    const response = await fetch('/api/v1/field/master-data', {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
    });

    if (!response.ok) {
      throw new Error(`Master data fetch failed: ${response.status} ${response.statusText}`);
    }

    const payload = await response.json();
    if (!payload.success || !payload.data) {
      throw new Error(payload.message || 'Invalid master data response');
    }

    const data = payload.data;

    await db.transaction('rw', [db.campaigns, db.sub_cities, db.woredas, db.violation_types, db.officer_session], async () => {
      // 1. Campaigns
      if (Array.isArray(data.campaigns)) {
        await db.campaigns.clear();
        await db.campaigns.bulkPut(data.campaigns);
      }

      // 2. Sub Cities
      if (Array.isArray(data.sub_cities)) {
        await db.sub_cities.clear();
        await db.sub_cities.bulkPut(data.sub_cities);
      }

      // 3. Woredas
      if (Array.isArray(data.woredas)) {
        await db.woredas.clear();
        await db.woredas.bulkPut(data.woredas);
      }

      // 4. Violation Types
      if (Array.isArray(data.violation_types)) {
        await db.violation_types.clear();
        await db.violation_types.bulkPut(data.violation_types);
      }

      // Update session last sync timestamp
      const session = await db.officer_session.get('current');
      if (session) {
        await db.officer_session.update('current', {
          last_master_sync: new Date().toISOString(),
        });
      }
    });

    return true;
  } catch (err) {
    console.error('Failed to download master data:', err);
    throw err;
  }
}

/**
 * Pushes queued offline awareness engagements and volunteer tips to the backend
 */
export async function syncPendingRecords(token: string): Promise<SyncStats> {
  const pendingEngagements = await db.engagements
    .where('sync_status')
    .anyOf(['pending', 'failed'])
    .toArray();

  const pendingTips = await db.tips
    .where('sync_status')
    .anyOf(['pending', 'failed'])
    .toArray();

  const total = pendingEngagements.length + pendingTips.length;

  if (total === 0) {
    return { synced: 0, skipped: 0, failed: 0, total: 0, lastSyncedAt: new Date().toISOString() };
  }

  // Build unified sync payload
  const syncRecords: Array<Record<string, unknown>> = [];

  for (const eng of pendingEngagements) {
    syncRecords.push({
      record_type: 'awareness_engagement',
      local_uuid: eng.local_uuid,
      campaign_id: eng.campaign_id,
      engagement_type: eng.engagement_type,
      sub_city_id: eng.sub_city_id,
      woreda_id: eng.woreda_id,
      violation_type: eng.violation_type,
      session_datetime: eng.session_datetime,
      headcount: eng.headcount,
      org_headcount_male: eng.org_headcount_male || 0,
      org_headcount_female: eng.org_headcount_female || 0,
      notes: eng.notes || '',
      specific_location: eng.specific_location || '',
    });
  }

  for (const tip of pendingTips) {
    syncRecords.push({
      record_type: 'volunteer_tip',
      local_uuid: tip.local_uuid,
      violation_type: tip.violation_type,
      violation_location: tip.violation_location,
      sub_city_id: tip.sub_city_id,
      woreda_id: tip.woreda_id,
      violation_date: tip.violation_date,
      reported_date: tip.reported_date,
      notes: tip.notes || '',
      urgency_level: tip.urgency_level,
    });
  }

  try {
    const response = await fetch('/api/v1/field/sync', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      body: JSON.stringify({ records: syncRecords }),
    });

    if (!response.ok) {
      throw new Error(`Sync request failed with HTTP ${response.status}`);
    }

    const json = await response.json();
    if (!json.success || !Array.isArray(json.results)) {
      throw new Error(json.message || 'Invalid sync response from server');
    }

    let syncedCount = 0;
    let skippedCount = 0;
    let failedCount = 0;
    const nowIso = new Date().toISOString();

    for (const res of json.results) {
      const uuid = res.local_uuid;
      const status = res.status; // 'synced' | 'skipped' | 'error'

      if (status === 'synced') {
        syncedCount++;
        await updateLocalStatus(uuid, 'synced', nowIso, res.server_id);
      } else if (status === 'skipped') {
        skippedCount++;
        await updateLocalStatus(uuid, 'synced', nowIso);
      } else {
        failedCount++;
        await updateLocalStatus(uuid, 'failed', undefined, undefined, res.reason || 'Server error');
      }
    }

    return {
      synced: syncedCount,
      skipped: skippedCount,
      failed: failedCount,
      total,
      lastSyncedAt: nowIso,
    };
  } catch (err: unknown) {
    const message = err instanceof Error ? err.message : String(err);
    console.error('Sync execution error:', err);
    return {
      synced: 0,
      skipped: 0,
      failed: total,
      total,
      errorMessage: message,
    };
  }
}

async function updateLocalStatus(
  uuid: string,
  status: 'synced' | 'failed',
  syncedAt?: string,
  serverId?: number,
  error?: string
): Promise<void> {
  const engagement = await db.engagements.get(uuid);
  if (engagement) {
    await db.engagements.update(uuid, {
      sync_status: status,
      synced_at: syncedAt,
      server_id: serverId ?? engagement.server_id,
      sync_error: error,
    });
    return;
  }

  const tip = await db.tips.get(uuid);
  if (tip) {
    await db.tips.update(uuid, {
      sync_status: status,
      synced_at: syncedAt,
      server_id: serverId ?? tip.server_id,
      sync_error: error,
    });
  }
}
