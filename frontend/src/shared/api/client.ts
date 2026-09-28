import axios, { type AxiosInstance, type AxiosRequestConfig, type AxiosError } from 'axios';
import { ApiError } from './error';

export interface ApiClientConfig {
  baseURL?: string;
  withCredentials?: boolean;
  timeout?: number;
  headers?: Record<string, string>;
}

/**
 * Robust, typed HTTP client configured for Laravel Sanctum and REST API v1
 */
export class ApiClient {
  private readonly http: AxiosInstance;
  private authToken: string | null = null;
  private readonly baseUrl: string;

  constructor(config: ApiClientConfig = {}) {
    this.baseUrl =
      config.baseURL ||
      process.env.NEXT_PUBLIC_API_URL ||
      (typeof window !== 'undefined' ? '/api/v1' : 'http://127.0.0.1:8000/api/v1');

    if (typeof window !== 'undefined') {
      try {
        this.authToken = localStorage.getItem('icams_auth_token');
      } catch {
        // Ignore localStorage access restriction
      }
    }

    this.http = axios.create({
      baseURL: this.baseUrl,
      timeout: config.timeout ?? 30000,
      withCredentials: config.withCredentials ?? true,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...config.headers,
      },
    });

    // Request interceptor: inject Bearer token and active language header if present
    this.http.interceptors.request.use((req) => {
      const token = this.getAuthToken();
      if (token && req.headers) {
        req.headers.Authorization = `Bearer ${token}`;
      }
      if (typeof window !== 'undefined' && req.headers) {
        try {
          const lang = localStorage.getItem('icams_portal_lang') || 'am';
          req.headers['X-Locale'] = lang;
          req.headers['Accept-Language'] = lang;
        } catch {
          // Ignore storage restrictions
        }
      }
      return req;
    });

    // Response interceptor: handle 419 CSRF expiration with retry, and normalize all errors into ApiError
    this.http.interceptors.response.use(
      (res) => res,
      async (error: AxiosError) => {
        const originalRequest = error.config as AxiosRequestConfig & { _csrfRetried?: boolean };

        // If status is 419 and we haven't retried yet, refresh CSRF cookie and retry once
        if (error.response?.status === 419 && originalRequest && !originalRequest._csrfRetried) {
          originalRequest._csrfRetried = true;
          try {
            await this.ensureCsrfCookie();
            return await this.http(originalRequest);
          } catch {
            // If retry fails, fall through to ApiError
          }
        }

        if (error.response) {
          throw ApiError.fromResponse(error.response.status, error.response.data);
        } else if (error.request) {
          throw new ApiError('Unable to connect to the ICAMS server. Please check your network connection.', 0);
        } else {
          throw new ApiError(error.message || 'An unexpected error occurred.', 500);
        }
      }
    );
  }

  /**
   * Set bearer token for field officer sessions
   */
  setAuthToken(token: string | null): void {
    this.authToken = token;
    if (typeof window !== 'undefined') {
      try {
        if (token) {
          localStorage.setItem('icams_auth_token', token);
          localStorage.setItem('auth_token', token);
        } else {
          localStorage.removeItem('icams_auth_token');
          localStorage.removeItem('auth_token');
        }
      } catch {
        // Ignore storage error
      }
    }
  }

  /**
   * Get currently active bearer token
   */
  getAuthToken(): string | null {
    if (!this.authToken && typeof window !== 'undefined') {
      try {
        this.authToken =
          localStorage.getItem('icams_auth_token') || localStorage.getItem('auth_token');
      } catch {
        // Ignore storage error
      }
    }
    return this.authToken;
  }

  /**
   * Ensure CSRF cookie is populated for browser session requests (Sanctum SPA authentication)
   */
  async ensureCsrfCookie(): Promise<void> {
    try {
      let csrfUrl = '/sanctum/csrf-cookie';
      if (this.baseUrl.startsWith('http://') || this.baseUrl.startsWith('https://')) {
        const url = new URL(this.baseUrl);
        csrfUrl = `${url.protocol}//${url.host}/sanctum/csrf-cookie`;
      }
      await axios.get(csrfUrl, {
        withCredentials: true,
      });
    } catch {
      // Best-effort CSRF handshake; ignore if already initialized
    }
  }

  private readonly memoryCache = new Map<string, { data: unknown; expiry: number }>();

  /**
   * Perform a typed GET request
   */
  async get<T>(url: string, config?: AxiosRequestConfig): Promise<T> {
    const response = await this.http.get<T>(url, config);
    return response.data;
  }

  /**
   * Perform a typed GET request with in-memory TTL caching for instant client navigation
   */
  async getCached<T>(url: string, ttlMs: number = 60000, config?: AxiosRequestConfig): Promise<T> {
    const key = url + (config?.params ? JSON.stringify(config.params) : '');
    const entry = this.memoryCache.get(key);
    const now = Date.now();

    if (entry && entry.expiry > now) {
      return entry.data as T;
    }

    const data = await this.get<T>(url, config);
    this.memoryCache.set(key, { data, expiry: now + ttlMs });
    return data;
  }

  /**
   * Invalidate in-memory cache entries matching an optional prefix/pattern
   */
  clearCache(pattern?: string): void {
    if (!pattern) {
      this.memoryCache.clear();
      return;
    }
    for (const key of this.memoryCache.keys()) {
      if (key.includes(pattern)) {
        this.memoryCache.delete(key);
      }
    }
  }

  /**
   * Perform a typed POST request
   */
  async post<T>(url: string, data?: unknown, config?: AxiosRequestConfig): Promise<T> {
    const response = await this.http.post<T>(url, data, config);
    return response.data;
  }

  /**
   * Perform a typed PUT request
   */
  async put<T>(url: string, data?: unknown, config?: AxiosRequestConfig): Promise<T> {
    const response = await this.http.put<T>(url, data, config);
    return response.data;
  }

  /**
   * Perform a typed DELETE request
   */
  async delete<T>(url: string, config?: AxiosRequestConfig): Promise<T> {
    const response = await this.http.delete<T>(url, config);
    return response.data;
  }

  /**
   * Perform a multipart/form-data POST request for file uploads
   */
  async postForm<T>(url: string, formData: FormData, config?: AxiosRequestConfig): Promise<T> {
    const headers: Record<string, any> = { ...(config?.headers as Record<string, any>) };
    // Let Axios and browser calculate multipart boundary dynamically
    delete headers['Content-Type'];

    const response = await this.http.post<T>(url, formData, {
      ...config,
      headers,
    });
    return response.data;
  }
}

// Global default singleton instance
export const defaultApiClient = new ApiClient();
