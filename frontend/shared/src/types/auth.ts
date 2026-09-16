import type { SubCity, Woreda } from './index.js';

export interface User {
  id: number;
  name: string;
  email: string;
  username?: string | null;
  sub_city_id?: number | null;
  woreda_id?: number | null;
  sub_city?: SubCity | null;
  woreda?: Woreda | null;
  roles: string[];
}

export interface LoginCredentials {
  login: string;
  password: string;
  remember?: boolean;
}

export interface AuthResponse {
  user: User;
  token: string;
}
