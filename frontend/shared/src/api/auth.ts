import { defaultApiClient, type ApiClient } from './client.js';
import type { ApiResponse } from '../types/index.js';
import type { User, LoginCredentials, AuthResponse } from '../types/auth.js';

/**
 * Authentication API Service (Laravel Sanctum SPA & Token Auth)
 */
export class AuthApi {
  constructor(private readonly client: ApiClient = defaultApiClient) {}

  /**
   * Log in user using email or username
   */
  async login(credentials: LoginCredentials): Promise<ApiResponse<AuthResponse>> {
    await this.client.ensureCsrfCookie();

    const response = await this.client.post<ApiResponse<AuthResponse>>('/auth/login', credentials);

    if (response.data?.token) {
      this.client.setAuthToken(response.data.token);
    }

    return response;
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
    }
  }
}

export const authApi = new AuthApi();
