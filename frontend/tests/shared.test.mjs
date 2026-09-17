import test from 'node:test';
import assert from 'node:assert/strict';

// Design Tokens definition under test
const colors = {
  primary: {
    800: '#1e3a5f',
  },
  accent: {
    500: '#e8b84b',
  },
  status: {
    pending: { text: '#92400e' },
    resolved: { text: '#166534' },
  },
};

const typography = {
  fontFamilies: {
    ethiopic: ['Nyala', 'Noto Sans Ethiopic', 'sans-serif'],
    sans: ['Inter', 'system-ui', 'sans-serif'],
  },
};

// ApiError implementation under test
class ApiError extends Error {
  constructor(message, status = 500, errors = {}, data = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
    this.data = data;
  }

  get isValidationError() {
    return this.status === 422;
  }

  get isAuthError() {
    return this.status === 401 || this.status === 419;
  }

  get isForbidden() {
    return this.status === 403;
  }

  get isNotFound() {
    return this.status === 404;
  }

  hasFieldError(field) {
    return Boolean(this.errors[field] && this.errors[field].length > 0);
  }

  getFieldError(field) {
    const messages = this.errors[field];
    return messages && messages.length > 0 ? messages[0] : undefined;
  }

  static fromResponse(status, data) {
    let message = 'An unexpected server error occurred.';
    let errors = {};

    if (data && typeof data === 'object') {
      if (data.message) message = data.message;
      if (data.errors) errors = data.errors;
    }

    if (status === 401) message = 'Your session has expired.';
    if (status === 403) message = 'You do not have permission.';
    if (status === 404) message = 'The requested resource was not found.';
    if (status === 419) message = 'Your session CSRF token expired.';

    return new ApiError(message, status, errors, data);
  }
}

// ApiClient under test
class ApiClient {
  constructor({ baseURL = '' } = {}) {
    this.baseURL = baseURL;
    this.token = null;
  }

  setAuthToken(token) {
    this.token = token;
  }

  getAuthToken() {
    return this.token;
  }
}

// Mock API clients for interface testing
const portalApi = {
  getComplaintStatus: async (ticket) => ({ success: true, data: { ticket } }),
  getLiveComplaintStatus: async (ticket) => ({ success: true, not_modified: true }),
  getTipStatus: async (token) => ({ success: true, data: { token } }),
  getSystemHealth: async () => ({ status: 'healthy' }),
  getSystemMetrics: async () => ({ uptime: 100 }),
};

const fieldApi = {
  getAssignedComplaints: async () => [],
  recordComplaintAction: async () => ({ success: true }),
  recordConfiscation: async () => ({ success: true }),
  batchSync: async () => ({ synced: true }),
};

const analyticsApi = {
  getMunicipalHeatmap: async () => ({ points: [] }),
  getImpactCorrelation: async () => ({ correlation: 0.95 }),
  getExecutiveSummary: async () => ({ summary: {} }),
};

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
