import type { ApiValidationErrorPayload, DuplicateErrorPayload } from '../types/index';

/**
 * Standardized API Error for ICAMS / Denb
 * Maps HTTP status codes, error messages, duplicate conflict payloads, and validation error dictionaries.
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
    super(typeof message === 'string' ? message : String(message || 'An unexpected error occurred.'));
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
   * Check if this error is a 409 Conflict (duplicate record or state collision)
   */
  get isConflict(): boolean {
    return this.status === 409;
  }

  /**
   * Check if this error is specifically a duplicate submission
   */
  get isDuplicate(): boolean {
    if (this.status === 409) return true;
    if (this.errors['duplicate'] && this.errors['duplicate'].length > 0) return true;

    if (this.data && typeof this.data === 'object') {
      const code = (this.data as any).error_code;
      if (
        code === 'DUPLICATE_SUBMISSION' ||
        code === 'DUPLICATE_COMPLAINT' ||
        code === 'DUPLICATE_TIP'
      ) {
        return true;
      }
    }

    const msg = typeof this.message === 'string' ? this.message.toLowerCase() : '';
    return (
      msg.includes('duplicate') ||
      msg.includes('ተመሳሳይ አቤቱታ') ||
      msg.includes('ተመሳሳይ ጥቆማ') ||
      msg.includes('ቀደም ሲል የቀረበ') ||
      msg.includes('ቀደም ሲል ተመዝግቧል')
    );
  }

  /**
   * Check if this error represents an unallowed/disallowed action or status transition
   */
  get isUnallowed(): boolean {
    if (this.errors['unallowed'] && this.errors['unallowed'].length > 0) return true;
    if (this.data && typeof this.data === 'object') {
      const code = (this.data as any).error_code;
      if (code === 'UNALLOWED_ACTION' || code === 'UNALLOWED_STATUS_TRANSITION' || code === 'UNALLOWED_TIP_SOURCE') {
        return true;
      }
    }
    const msg = typeof this.message === 'string' ? this.message.toLowerCase() : '';
    return msg.includes('unallowed') || msg.includes('cannot be transitioned') || msg.includes('አይቻልም');
  }

  /**
   * Extract existing reference number (ticket number or tip reference) if returned by duplicate conflict
   */
  get existingReference(): string | undefined {
    if (this.data && typeof this.data === 'object') {
      const d = this.data as any;
      const ref =
        d.existing_ticket ||
        d.existing_tip_number ||
        d.reference_number ||
        d.data?.reference_number ||
        d.data?.existing_ticket ||
        d.data?.existing_tip_number ||
        d.data?.ticket_number ||
        d.data?.tip_number;

      if (typeof ref === 'string' && ref.trim()) {
        return ref.trim();
      }
    }

    // Attempt regex extraction from message (e.g. "CMP-20260928-123456" or "TIP-20260928-123456")
    if (typeof this.message === 'string') {
      const match = this.message.match(/(CMP-\d{8}-\d{5,8}|TIP-\d{8}-\d{5,8})/i);
      if (match && match[1]) {
        return match[1].toUpperCase();
      }
    }

    return undefined;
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
   * Check if this error is a 429 Too Many Requests (Rate limit hit)
   */
  get isRateLimited(): boolean {
    return this.status === 429;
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
   * Factory method to convert Axios or fetch responses safely into an ApiError.
   * Guarantees message is a string and errors are normalized string arrays.
   */
  static fromResponse(status: number, data: unknown): ApiError {
    let message = 'An unexpected server error occurred. Please try again.';
    const errors: Record<string, string[]> = {};

    if (data && typeof data === 'object') {
      const payload = data as Record<string, unknown>;

      if (typeof payload['message'] === 'string' && payload['message'].trim()) {
        message = payload['message'].trim();
      } else if (payload['message'] && typeof payload['message'] === 'object') {
        const msgObj = payload['message'] as Record<string, unknown>;
        message =
          typeof msgObj['text'] === 'string'
            ? msgObj['text']
            : typeof msgObj['message'] === 'string'
            ? msgObj['message']
            : JSON.stringify(payload['message']);
      } else if (typeof payload['error'] === 'string' && payload['error'].trim()) {
        message = payload['error'].trim();
      } else if (payload['error'] && typeof payload['error'] === 'object') {
        const errObj = payload['error'] as Record<string, unknown>;
        message =
          typeof errObj['message'] === 'string'
            ? errObj['message']
            : typeof errObj['text'] === 'string'
            ? errObj['text']
            : JSON.stringify(payload['error']);
      }

      // Safe normalization of validation errors dictionary
      if (payload['errors'] && typeof payload['errors'] === 'object') {
        for (const [key, val] of Object.entries(payload['errors'] as Record<string, unknown>)) {
          if (Array.isArray(val)) {
            errors[key] = val.map((v) => (typeof v === 'string' ? v : JSON.stringify(v)));
          } else if (typeof val === 'string') {
            errors[key] = [val];
          } else if (val !== null && val !== undefined) {
            errors[key] = [JSON.stringify(val)];
          }
        }
      }
    }

    if (status === 409) {
      if (message === 'An unexpected server error occurred. Please try again.') {
        message =
          'ይህ መረጃ ቀደም ሲል የቀረበ ነው (ተመሳሳይ መረጃ ተመዝግቧል)። / A duplicate entry already exists. Please track your existing submission.';
      }
    } else if (status === 401) {
      message = 'Your session has expired. Please log in again.';
    } else if (status === 403) {
      message = 'You do not have permission to perform this action.';
    } else if (status === 404) {
      message = 'The requested resource was not found.';
    } else if (status === 419) {
      message = 'Your session CSRF token expired. Please refresh the page.';
    } else if (status === 429) {
      message = 'Too many requests. Please wait a moment before trying again.';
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

    // Duplicate detection (409 Conflict or duplicate validation error)
    if (this.status === 409 || this.isDuplicate) {
      if (this.errors['duplicate'] && this.errors['duplicate'].length > 0) {
        return this.errors['duplicate'][0]!;
      }
      if (this.message && !this.message.includes('unexpected server error')) {
        return this.message;
      }
      if (loc === 'en') return 'This entry has already been submitted (duplicate detected). Please track your existing ticket.';
      if (loc === 'om') return 'Galmeen kun kanaan dura galmaa\'eera (irra deebiin argameera). Maaloo tikkeettii duraanii hordofaa.';
      if (loc === 'ti') return 'እዚ መረዳእታ ቅድም ክብል ቀሪቡ እዩ (ተመሳሳሊ ተረኺቡ)። በጃኹም ናይ ቀደም ቲኬትኩም ተኸታተሉ።';
      return 'ይህ መረጃ ቀደም ሲል የቀረበ ነው (ተመሳሳይ መረጃ ተመዝግቧል)። እባክዎ ያለዎትን የቲኬት ቁጥር ይከታተሉ።';
    }

    // Rate Limiting (429 Too Many Requests)
    if (this.status === 429) {
      if (loc === 'en') return 'Too many submissions sent in a short time. Please wait a moment before trying again.';
      if (loc === 'om') return 'Yeroo gabaabaa keessatti baay\'ee ergame. Maaloo xiqqoo eegaa yaalaa.';
      if (loc === 'ti') return 'ኣዝዩ ብዙሕ ምእታው ተገይሩ። በጃኹም ቁሩብ ጸኒሕኩም ደጊምኩም ፈትኑ።';
      return 'በአጭር ጊዜ ውስጥ ብዙ ጥያቄዎች ቀርበዋል። እባክዎ ጥቂት ቆይተው እንደገና ይሞክሩ።';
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
      if (this.errors['unallowed'] && this.errors['unallowed'].length > 0) {
        return this.errors['unallowed'][0]!;
      }
      const loginErr = this.getFieldError('login');
      if (loginErr || this.message.toLowerCase().includes('credential')) {
        if (loc === 'en') return 'Invalid login credentials (email/username or password).';
        if (loc === 'om') return 'Odeeffannoon seensaa sirrii miti (Imeelii/maqaa fayyadamaa ykn jecha icciitii).';
        if (loc === 'ti') return 'ናይ መእተዊ መረዳእታ ጌጋ እዩ (ኢሜይል/ተጠቃሚ ስም ወይድማ መሕለፊ ቃል)።';
        return 'የመግቢያ መረጃው የተሳሳተ ነው (ኢሜይል/የተጠቃሚ ስም ወይም የይለፍ ቃል)።';
      }
      if (this.message && !this.message.includes('unexpected server error') && !this.message.includes('The given data was invalid.')) {
        return this.message;
      }
    }

    if (this.status >= 500) {
      if (loc === 'en') return 'An unexpected server error occurred. Please try again.';
      if (loc === 'om') return 'Dogoggorri sarvaraa tasaa uumameera. Maaloo irra deebi\'aa yaalaa.';
      if (loc === 'ti') return 'ዘይተጸበየ ናይ ሰርቨር ጌጋ ተፈጢሩ። በጃኹም ቁሩብ ጸኒሕኩም ዳግማይ ፈትኑ።';
      return 'ያልተጠበቀ የሰርቨር ስህተት ተከስቷል። እባክዎ ጥቂት ቆይተው እንደገና ይሞክሩ።';
    }

    return typeof this.message === 'string' ? this.message : String(this.message);
  }
}
