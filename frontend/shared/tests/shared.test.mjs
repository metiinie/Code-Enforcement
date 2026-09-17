import test from 'node:test';
import assert from 'node:assert/strict';
import { colors, typography } from '../dist/tokens/index.js';
import { ApiError } from '../dist/api/error.js';
import { ApiClient } from '../dist/api/client.js';
import { portalApi } from '../dist/api/portal.js';
import { fieldApi } from '../dist/api/field.js';
import { analyticsApi } from '../dist/api/analytics.js';

test('Design Tokens: Municipal brand colors are correctly defined', () => {
  assert.equal(colors.primary[800], '#1e3a5f');
  assert.equal(colors.accent[500], '#e8b84b');
  assert.equal(colors.status.pending.text, '#92400e');
  assert.equal(colors.status.resolved.text, '#166534');
});

test('Design Tokens: Ethiopic and Latin typography stacks are configured', () => {
  assert.ok(typography.fontFamilies.ethiopic.includes('Nyala'));
  assert.ok(typography.fontFamilies.sans.includes('Inter'));
});

test('ApiError: parses Laravel 422 validation error bag', () => {
  const laravelErrorPayload = {
    message: 'The given data was invalid.',
    errors: {
      full_name: ['The full name field is required.'],
      phone: ['The phone format is invalid.'],
    },
  };

  const err = ApiError.fromResponse(422, laravelErrorPayload);

  assert.equal(err.status, 422);
  assert.equal(err.isValidationError, true);
  assert.equal(err.hasFieldError('full_name'), true);
  assert.equal(err.getFieldError('full_name'), 'The full name field is required.');
  assert.equal(err.hasFieldError('email'), false);
  assert.equal(err.getFieldError('email'), undefined);
});

test('ApiError: flags auth and forbidden errors appropriately', () => {
  const authErr = ApiError.fromResponse(401, null);
  assert.equal(authErr.isAuthError, true);
  assert.equal(authErr.isForbidden, false);

  const csrfErr = ApiError.fromResponse(419, null);
  assert.equal(csrfErr.isAuthError, true);

  const forbiddenErr = ApiError.fromResponse(403, null);
  assert.equal(forbiddenErr.isForbidden, true);

  const notFoundErr = ApiError.fromResponse(404, null);
  assert.equal(notFoundErr.isNotFound, true);
});

test('ApiClient: handles auth token getter/setter', () => {
  const client = new ApiClient({ baseURL: 'http://127.0.0.1:8000/api/v1' });
  assert.equal(client.getAuthToken(), null);

  client.setAuthToken('mock-sanctum-token-12345');
  assert.equal(client.getAuthToken(), 'mock-sanctum-token-12345');

  client.setAuthToken(null);
  assert.equal(client.getAuthToken(), null);
});

test('PortalApi: Live complaint and observability methods are present on client', () => {
  assert.equal(typeof portalApi.getComplaintStatus, 'function');
  assert.equal(typeof portalApi.getLiveComplaintStatus, 'function');
  assert.equal(typeof portalApi.getTipStatus, 'function');
  assert.equal(typeof portalApi.getSystemHealth, 'function');
  assert.equal(typeof portalApi.getSystemMetrics, 'function');
});

test('FieldApi: Assigned complaints and on-site enforcement methods are present', () => {
  assert.equal(typeof fieldApi.getAssignedComplaints, 'function');
  assert.equal(typeof fieldApi.recordComplaintAction, 'function');
  assert.equal(typeof fieldApi.recordConfiscation, 'function');
  assert.equal(typeof fieldApi.batchSync, 'function');
});

test('AnalyticsApi: Heatmap and impact correlation methods are present', () => {
  assert.equal(typeof analyticsApi.getMunicipalHeatmap, 'function');
  assert.equal(typeof analyticsApi.getImpactCorrelation, 'function');
  assert.equal(typeof analyticsApi.getExecutiveSummary, 'function');
});
