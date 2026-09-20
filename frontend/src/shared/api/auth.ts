import { defaultApiClient, type ApiClient } from './client';
import type { ApiResponse } from '../types/index';
import type { User, LoginCredentials, AuthResponse } from '../types/auth';

/**
 * Authentication API Service (Laravel Sanctum SPA & Token Auth)
 */
export class AuthApi {
  constructor(private readonly client: ApiClient = defaultApiClient) {}

  /**
   * Log in user using email or username
   */
  async login(credentials: LoginCredentials): Promise<ApiResponse<AuthResponse>> {
    // Proactively initialize CSRF session cookie to protect SPA session
    await this.client.ensureCsrfCookie();

    const response = await this.client.post<ApiResponse<AuthResponse>>('/auth/login', credentials);

    if (response.data?.token) {
      this.client.setAuthToken(response.data.token);
    }
    if (response.data?.user) {
      this.setCachedUser(response.data.user);
    }

    return response;
  }

  /**
   * Get active bearer token if present
   */
  getAuthToken(): string | null {
    return this.client.getAuthToken();
  }

  /**
   * Set bearer token explicitly
   */
  setAuthToken(token: string | null): void {
    this.client.setAuthToken(token);
  }

  /**
   * Get cached user snapshot from localStorage
   */
  getCachedUser(): User | null {
    if (typeof window === 'undefined') return null;
    try {
      const raw = localStorage.getItem('icams_auth_user');
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  /**
   * Store cached user snapshot in localStorage
   */
  setCachedUser(user: User | null): void {
    if (typeof window === 'undefined') return;
    try {
      if (user) {
        localStorage.setItem('icams_auth_user', JSON.stringify(user));
      } else {
        localStorage.removeItem('icams_auth_user');
      }
    } catch {
      // Ignore storage errors
    }
  }

  /**
   * Get the profile and roles of the currently authenticated user
   */
  async getUser(): Promise<ApiResponse<{ user: User }>> {
    return this.client.get<ApiResponse<{ user: User }>>('/auth/user');
  }

  /**
   * Log out the currently authenticated user
   */
  async logout(): Promise<ApiResponse<null>> {
    try {
      return await this.client.post<ApiResponse<null>>('/auth/logout');
    } finally {
      this.client.setAuthToken(null);
      this.setCachedUser(null);
    }
  }
}

export const authApi = new AuthApi();
