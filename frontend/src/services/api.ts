export class ApiRequestError extends Error {
  status: number

  constructor(message: string, status: number) {
    super(message)
    this.name = 'ApiRequestError'
    this.status = status
  }
}

function xsrfToken(): string {
  const token = document.cookie
    .split('; ')
    .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    ?.slice('XSRF-TOKEN='.length)

  return token ? decodeURIComponent(token) : ''
}

async function ensureCsrfCookie(): Promise<void> {
  const response = await fetch('/sanctum/csrf-cookie', {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })

  if (!response.ok) throw new ApiRequestError('Could not start a secure session. Please try again.', response.status)
}

export async function apiRequest<T>(
  path: string,
  options: { method?: 'GET' | 'POST' | 'PATCH' | 'DELETE'; body?: Record<string, unknown> } = {},
): Promise<T> {
  const method = options.method ?? 'GET'

  if (method !== 'GET') await ensureCsrfCookie()

  const response = await fetch(path, {
    method,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...(method !== 'GET' ? { 'X-XSRF-TOKEN': xsrfToken() } : {}),
    },
    ...(options.body ? { body: JSON.stringify(options.body) } : {}),
  })

  if (!response.ok) {
    if (response.status >= 500) {
      throw new ApiRequestError('The marketplace is temporarily unavailable. Please try again.', response.status)
    }

    const payload = await response.json().catch(() => ({})) as {
      message?: string
      errors?: Record<string, string[]>
    }
    const firstError = Object.values(payload.errors ?? {})[0]?.[0]
    throw new ApiRequestError(firstError ?? payload.message ?? 'The request could not be completed.', response.status)
  }

  return response.json() as Promise<T>
}
