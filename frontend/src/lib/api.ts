export interface ApiContextHeaders {
  tenantId?: number | null;
  companyId?: number | null;
  idempotencyKey?: string;
}

/**
 * In-memory auth token fallback for API-only dev sessions.
 * SRA.pdf Page 13: Avoid persisting long-lived bearer secrets in localStorage;
 * prefer first-party cookie-based Sanctum sessions with credentials: 'include'.
 */
let memoryToken: string | null = null;

export function setMemoryToken(token: string | null): void {
  memoryToken = token;
}

function getCsrfTokenFromCookie(): string | null {
  const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : null;
}

export class ApiError extends Error {
  status: number;
  code?: string;
  payload: Record<string, unknown>;

  constructor(message: string, status: number, payload: Record<string, unknown>) {
    super(message);
    this.status = status;
    this.code = typeof payload.error === 'string' ? payload.error : undefined;
    this.payload = payload;
  }
}

export async function apiRequest<T>(
  path: string,
  options: {
    method?: string;
    body?: unknown;
    context?: ApiContextHeaders;
  } = {},
): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  };

  if (memoryToken) {
    headers.Authorization = `Bearer ${memoryToken}`;
  }

  const csrf = getCsrfTokenFromCookie();
  if (csrf) {
    headers['X-XSRF-TOKEN'] = csrf;
  }

  if (options.context?.tenantId) {
    headers['X-Tenant-Id'] = String(options.context.tenantId);
  }
  if (options.context?.companyId) {
    headers['X-Company-Id'] = String(options.context.companyId);
  }
  if (options.context?.idempotencyKey) {
    headers['Idempotency-Key'] = options.context.idempotencyKey;
  }

  const apiBase = ((import.meta.env.VITE_API_BASE_URL as string | undefined) ?? '').replace(/\/$/, '');
  const url = path.startsWith('http') ? path : `${apiBase}${path}`;

  const res = await fetch(url, {
    method: options.method ?? 'GET',
    credentials: 'include',
    headers,
    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
  });

  const data = (await res.json().catch(() => ({}))) as Record<string, unknown>;
  if (!res.ok) {
    const msg =
      (typeof data.message === 'string' && data.message) ||
      (typeof data.error === 'string' && data.error) ||
      `Request failed with status ${res.status}`;
    throw new ApiError(msg, res.status, data);
  }

  return data as T;
}
