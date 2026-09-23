import type { ApiValidationErrorPayload } from '../types/index';

/**
 * Standardized API Error for ICAMS / Denb
 * Maps HTTP status codes, error messages, and Laravel validation error dictionaries.
 */
export class ApiError extends Error {
  public readonly status: number;
  public readonly errors: Record<string, string[]>;
  public readonly data: unknown;

  constructor(
    message: string,
    status: number = 500,
    errors: Record<string, string[]> = {},
    data: unknown = null
  ) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
    this.data = data;

    // Restore prototype chain
    Object.setPrototypeOf(this, ApiError.prototype);
  }

  /**
   * Check if this error is a 422 Unprocessable Entity (form validation error)
   */
  get isValidationError(): boolean {
    return this.status === 422;
  }

  /**
   * Check if this error is a 401 Unauthorized or 419 CSRF Token Expired
   */
  get isAuthError(): boolean {
    return this.status === 401 || this.status === 419;
  }

  /**
   * Check if this error is a 403 Forbidden
   */
  get isForbidden(): boolean {
    return this.status === 403;
  }

  /**
   * Check if this error is a 404 Not Found
   */
  get isNotFound(): boolean {
    return this.status === 404;
  }

  /**
   * Check if this error represents network unreachable / offline state
   */
  get isNetworkError(): boolean {
    return this.status === 0;
  }

  /**
   * Check if a specific form field has a validation error
   */
  hasFieldError(field: string): boolean {
    return Boolean(this.errors[field] && this.errors[field]!.length > 0);
  }

  /**
   * Get the first validation message for a given field
   */
  getFieldError(field: string): string | undefined {
    const messages = this.errors[field];
    return messages && messages.length > 0 ? messages[0] : undefined;
  }

  /**
   * Factory method to convert Axios or fetch responses into an ApiError
   */
  static fromResponse(status: number, data: unknown): ApiError {
    let message = 'An unexpected server error occurred. Please try again.';
    let errors: Record<string, string[]> = {};

    if (data && typeof data === 'object') {
      const payload = data as Partial<ApiValidationErrorPayload> & { error?: string };

      if (payload.message) {
        message = payload.message;
      } else if (payload.error) {
        message = payload.error;
      }

      if (payload.errors && typeof payload.errors === 'object') {
        errors = payload.errors;
      }
    }

    if (status === 401) {
      message = 'Your session has expired. Please log in again.';
    } else if (status === 403) {
      message = 'You do not have permission to perform this action.';
    } else if (status === 404) {
      message = 'The requested resource was not found.';
    } else if (status === 419) {
      message = 'Your session CSRF token expired. Please refresh the page.';
    }

    return new ApiError(message, status, errors, data);
  }

  /**
   * Return a single-language user-friendly error message based on active locale ('am' | 'en' | 'om' | 'ti')
   */
  getLocalizedMessage(locale: 'am' | 'en' | 'om' | 'ti' | string = 'am'): string {
    const loc = locale === 'en' || locale === 'om' || locale === 'ti' ? locale : 'am';

    if (this.status === 0) {
      if (loc === 'en') return 'Unable to connect to the ICAMS server. Please check your network connection.';
      if (loc === 'om') return 'Sarvara ICAMS qunnamsiisuun hin danda\'amne. Maaloo intarneetii keessan mirkaneeffadhaa.';
      if (loc === 'ti') return 'ናብ ሰርቨር ICAMS ርክብ ምፍጣር ኣይተኻእለን። በጃኹም ናይ ኢንተርኔት ርክብኩም የረጋግጹ።';
      return 'የአገልጋዩን (ICAMS) ግንኙነት ማግኘት አልተቻለም። እባክዎ የኔትወርክ ግንኙነትዎን ያረጋግጡ።';
    }

    if (this.status === 401) {
      if (loc === 'en') return 'Your session has expired. Please log in again.';
      if (loc === 'om') return 'Yeroon seensaa keessanii dhumateera. Maaloo irra deebi\'aa seenaa.';
      if (loc === 'ti') return 'ናይ ምጽናሕ ግዜኹም ኣብቂዑ እዩ። በጃኹም ዳግማይ ይእተዉ።';
      return 'የቆይታ ጊዜዎ አብቅቷል። እባክዎ እንደገና ይግቡ።';
    }

    if (this.status === 403) {
      if (loc === 'en') return 'You do not have permission to perform this action.';
      if (loc === 'om') return 'Tarkaanfii kana raawwachuuf heyyama hin qabdan.';
      if (loc === 'ti') return 'ነዚ ተግባር ንምፍጻም ፍቓድ የብልኩምን።';
      return 'ይህን ተግባር ለማከናወን የሚያስችል ፈቃድ የለዎትም።';
    }

    if (this.status === 404) {
      if (loc === 'en') return 'The requested resource was not found.';
      if (loc === 'om') return 'Qabeenyi gaafatame hin argamne.';
      if (loc === 'ti') return 'ዝተሓተተ ሓበሬታ ኣይተረኽበን።';
      return 'የተጠየቀው መረጃ አልተገኘም።';
    }

    if (this.status === 419) {
      if (loc === 'en') return 'Your session security token has expired. Please refresh the page.';
      if (loc === 'om') return 'Mallattoon nageenyaa seensaa dhumateera. Maaloo fuula haaromsaa.';
      if (loc === 'ti') return 'ናይ ክፍለ-ግዜ ጸጥታ መረጋገጺ ኣብቂዑ እዩ። በጃኹም ገጹ የሐድሱ።';
      return 'የክፍለ-ጊዜው የደህንነት ማረጋገጫ አብቅቷል። እባክዎ ገጹን ያድሱ።';
    }

    if (this.status === 422) {
      const loginErr = this.getFieldError('login');
      if (loginErr || this.message.toLowerCase().includes('credential')) {
        if (loc === 'en') return 'Invalid login credentials (email/username or password).';
        if (loc === 'om') return 'Odeeffannoon seensaa sirrii miti (Imeelii/maqaa fayyadamaa ykn jecha icciitii).';
        if (loc === 'ti') return 'ናይ መእተዊ መረዳእታ ጌጋ እዩ (ኢሜይል/ተጠቃሚ ስም ወይድማ መሕለፊ ቃል)።';
        return 'የመግቢያ መረጃው የተሳሳተ ነው (ኢሜይል/የተጠቃሚ ስም ወይም የይለፍ ቃል)።';
      }
    }

    if (this.status >= 500) {
      if (loc === 'en') return 'An unexpected server error occurred. Please try again.';
      if (loc === 'om') return 'Dogoggorri sarvaraa tasaa uumameera. Maaloo irra deebi\'aa yaalaa.';
      if (loc === 'ti') return 'ዘይተጸበየ ናይ ሰርቨር ጌጋ ተፈጢሩ። በጃኹም ቁሩብ ጸኒሕኩም ዳግማይ ፈትኑ።';
      return 'ያልተጠበቀ የሰርቨር ስህተት ተከስቷል። እባክዎ ጥቂት ቆይተው እንደገና ይሞክሩ።';
    }

    return this.message;
  }
}
