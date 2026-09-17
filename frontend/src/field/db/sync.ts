import { db, purgeEvictedAttachments, purgeOldSyncLogs } from './index';

export interface SyncStats {
  synced: number;
  skipped: number;
  failed: number;
  attachmentsSynced: number;
  total: number;
  lastSyncedAt?: string;
  errorMessage?: string;
}

/**
 * Compresses an image file on the client device using an off-screen canvas.
 * Reduces raw mobile photos (5-12MB) down to < 500KB WebP/JPEG for offline storage and fast upload.
 */
export async function compressImage(
  file: File,
  maxWidth = 1280,
  maxHeight = 1280,
  quality = 0.8
): Promise<{ dataUrl: string; blob: Blob; size: number }> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onerror = () => reject(new Error('Failed to read image file'));
    reader.onload = () => {
      const img = new Image();
      img.onerror = () => reject(new Error('Failed to parse image for compression'));
      img.onload = () => {
        let width = img.width;
        let height = img.height;

        if (width > maxWidth || height > maxHeight) {
          if (width > height) {
            height = Math.round((height * maxWidth) / width);
            width = maxWidth;
          } else {
            width = Math.round((width * maxHeight) / height);
            height = maxHeight;
          }
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');

        if (!ctx) {
          reject(new Error('Canvas 2D context unavailable'));
          return;
        }

        ctx.drawImage(img, 0, 0, width, height);

        // Export as JPEG
        const dataUrl = canvas.toDataURL('image/jpeg', quality);

        canvas.toBlob(
          (blob) => {
            if (!blob) {
              reject(new Error('Canvas blob generation failed'));
              return;
            }
            resolve({
              dataUrl,
              blob,
              size: blob.size,
            });
          },
          'image/jpeg',
          quality
        );
      };
      img.src = reader.result as string;
    };
    reader.readAsDataURL(file);
  });
}

/**
 * Downloads master taxonomy (campaigns, sub cities, woredas, violation types)
 * Supports delta sync via 'since' parameter and updates Dexie IndexedDB.
 */
export async function downloadMasterData(token: string): Promise<boolean> {
  try {
    const session = await db.officer_session.get('current');
    const sinceParam = session?.last_master_sync ? `?since=${encodeURIComponent(session.last_master_sync)}` : '';

    const response = await fetch(`/api/v1/field/master-data${sinceParam}`, {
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
    const nowIso = data.server_time || new Date().toISOString();

    await db.transaction('rw', [db.campaigns, db.sub_cities, db.woredas, db.violation_types, db.officer_session, db.sync_logs], async () => {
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
      if (session) {
        await db.officer_session.update('current', {
          last_master_sync: nowIso,
        });
      }

      // Record sync log
      await db.sync_logs.add({
        timestamp: nowIso,
        action: 'master_data',
        status: 'success',
        records_count: (data.campaigns?.length || 0) + (data.sub_cities?.length || 0) + (data.woredas?.length || 0),
        details: data.is_delta ? 'Delta master data synced' : 'Full master taxonomy refreshed',
      });
    });

    return true;
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : String(err);
    console.error('Failed to download master data:', err);
    await db.sync_logs.add({
      timestamp: new Date().toISOString(),
      action: 'master_data',
      status: 'error',
      records_count: 0,
      details: msg,
    });
    throw err;
  }
}

/**
 * Pushes queued offline awareness engagements, volunteer tips, and photo attachments
 * Supports configurable conflict resolution strategies.
 */
export async function syncPendingRecords(
  token: string,
  resolutionStrategy: 'last_write_wins' | 'client_wins' | 'server_wins' = 'client_wins'
): Promise<SyncStats> {
  const pendingEngagements = await db.engagements
    .where('sync_status')
    .anyOf(['pending', 'failed'])
    .toArray();

  const pendingTips = await db.tips
    .where('sync_status')
    .anyOf(['pending', 'failed'])
    .toArray();

  const pendingAttachments = await db.attachments
    .where('sync_status')
    .anyOf(['pending', 'failed'])
    .toArray();

  const pendingConfiscations = await db.confiscations
    .where('sync_status')
    .anyOf(['pending', 'failed'])
    .toArray();

  const total = pendingEngagements.length + pendingTips.length + pendingAttachments.length + pendingConfiscations.length;

  if (total === 0) {
    return {
      synced: 0,
      skipped: 0,
      failed: 0,
      attachmentsSynced: 0,
      total: 0,
      lastSyncedAt: new Date().toISOString(),
    };
  }

  // Build unified sync payload
  const syncRecords: Array<Record<string, unknown>> = [];
  const clientTimestamp = new Date().toISOString();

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
      client_updated_at: eng.last_modified_at || clientTimestamp,
      resolution_strategy: resolutionStrategy,
      is_update: !!eng.server_id,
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
      client_updated_at: tip.last_modified_at || clientTimestamp,
      resolution_strategy: resolutionStrategy,
      is_update: !!tip.server_id,
    });
  }

  for (const conf of pendingConfiscations) {
    syncRecords.push({
      record_type: 'confiscation',
      local_uuid: conf.local_uuid,
      complaint_id: conf.complaint_id,
      description: conf.description,
      quantity: conf.quantity,
      unit: conf.unit,
      is_perishable: conf.is_perishable,
      seizure_receipt_number: conf.seizure_receipt_number,
      estimated_value: conf.estimated_value,
      notes: conf.notes || '',
    });
  }

  let syncedCount = 0;
  let skippedCount = 0;
  let failedCount = 0;
  let attachmentsSynced = 0;
  const nowIso = new Date().toISOString();

  try {
    // 1. Sync Entities
    if (syncRecords.length > 0) {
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

      for (const res of json.results) {
        const uuid = res.local_uuid;
        const status = res.status; // 'synced' | 'updated' | 'skipped' | 'conflict' | 'error'

        if (status === 'synced' || status === 'updated') {
          syncedCount++;
          await updateLocalStatus(uuid, 'synced', nowIso, res.server_id, res.server_version, 'resolved');
        } else if (status === 'skipped') {
          skippedCount++;
          await updateLocalStatus(uuid, 'synced', nowIso, res.server_id, res.server_version, 'none');
        } else if (status === 'conflict') {
          failedCount++;
          await updateLocalStatus(uuid, 'failed', undefined, res.server_id, res.server_version, 'conflict', res.reason);
        } else {
          failedCount++;
          await updateLocalStatus(uuid, 'failed', undefined, undefined, undefined, 'none', res.reason || 'Server error');
        }
      }
    }

    // 2. Sync Attachments
    if (pendingAttachments.length > 0) {
      for (const att of pendingAttachments) {
        try {
          const blob = await dataUrlToBlob(att.blob_data);
          const formData = new FormData();
          formData.append('file', blob, att.file_name);
          formData.append('local_uuid', att.local_uuid);
          formData.append('entity_type', att.entity_type);
          formData.append('entity_uuid', att.entity_uuid);
          if (att.caption) {
            formData.append('caption', att.caption);
          }

          const attRes = await fetch('/api/v1/field/attachments', {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'Authorization': `Bearer ${token}`,
            },
            body: formData,
          });

          if (attRes.ok) {
            const attJson = await attRes.json().catch(() => ({}));
            const serverUrl = attJson.data?.url || attJson.data?.file_path;

            attachmentsSynced++;
            await db.attachments.update(att.local_uuid, {
              sync_status: 'synced',
              synced_at: nowIso,
              blob_data: '', // Evict raw heavy base64 data to free IndexedDB memory
              blob_evicted: true,
              server_url: serverUrl,
            });
          } else {
            const errJson = await attRes.json().catch(() => ({}));
            await db.attachments.update(att.local_uuid, {
              sync_status: 'failed',
              sync_error: errJson.error || `HTTP ${attRes.status}`,
            });
          }
        } catch (attErr: unknown) {
          const msg = attErr instanceof Error ? attErr.message : String(attErr);
          await db.attachments.update(att.local_uuid, {
            sync_status: 'failed',
            sync_error: msg,
          });
        }
      }
    }

    // Record sync log
    await db.sync_logs.add({
      timestamp: nowIso,
      action: 'sync_push',
      status: failedCount > 0 ? 'warning' : 'success',
      records_count: syncedCount + attachmentsSynced,
      details: `Pushed ${syncedCount} records, ${attachmentsSynced} attachments, ${skippedCount} skipped, ${failedCount} errors/conflicts`,
    });

    // Background maintenance: Purge expired logs and evicted attachment metadata
    purgeEvictedAttachments(7).catch(() => {});
    purgeOldSyncLogs(14).catch(() => {});

    return {
      synced: syncedCount,
      skipped: skippedCount,
      failed: failedCount,
      attachmentsSynced,
      total,
      lastSyncedAt: nowIso,
    };
  } catch (err: unknown) {
    const message = err instanceof Error ? err.message : String(err);
    console.error('Sync execution error:', err);

    await db.sync_logs.add({
      timestamp: nowIso,
      action: 'sync_push',
      status: 'error',
      records_count: 0,
      details: message,
    });

    return {
      synced: 0,
      skipped: 0,
      failed: total,
      attachmentsSynced: 0,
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
  serverVersion?: number,
  conflictState: 'none' | 'conflict' | 'resolved' = 'none',
  error?: string
): Promise<void> {
  const engagement = await db.engagements.get(uuid);
  if (engagement) {
    await db.engagements.update(uuid, {
      sync_status: status,
      synced_at: syncedAt,
      server_id: serverId ?? engagement.server_id,
      server_version: serverVersion ?? engagement.server_version,
      conflict_state: conflictState,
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
      server_version: serverVersion ?? tip.server_version,
      conflict_state: conflictState,
      sync_error: error,
    });
    return;
  }

  const confiscation = await db.confiscations.get(uuid);
  if (confiscation) {
    await db.confiscations.update(uuid, {
      sync_status: status,
    });
  }
}

async function dataUrlToBlob(dataUrl: string): Promise<Blob> {
  const res = await fetch(dataUrl);
  return await res.blob();
}
