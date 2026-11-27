export type AccountUser = {
  id: number
  name: string
  email: string
}

type AuthResponse = { user: AccountUser }

function csrfToken(): string {
  const token = document.cookie
    .split('; ')
    .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    ?.slice('XSRF-TOKEN='.length)

  return token ? decodeURIComponent(token) : ''
}

async function request<T>(path: string, body?: Record<string, string>): Promise<T> {
  const response = await fetch(path, {
    method: body ? 'POST' : 'GET',
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      ...(body ? { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': csrfToken() } : {}),
    },
    ...(body ? { body: JSON.stringify(body) } : {}),
  })

  if (!response.ok) {
    const payload = await response.json().catch(() => ({})) as {
      message?: string
      errors?: Record<string, string[]>
    }
    const firstError = Object.values(payload.errors ?? {})[0]?.[0]
    throw new Error(firstError ?? payload.message ?? 'The request could not be completed.')
  }

  return response.json() as Promise<T>
}

async function startSession(path: '/api/login' | '/api/register', values: Record<string, string>): Promise<AccountUser> {
  await fetch('/sanctum/csrf-cookie', { credentials: 'include', headers: { Accept: 'application/json' } })
  const result = await request<AuthResponse>(path, values)
  return result.user
}

export const login = (email: string, password: string) => startSession('/api/login', { email, password })

export const register = (name: string, email: string, password: string, passwordConfirmation: string) =>
  startSession('/api/register', { name, email, password, password_confirmation: passwordConfirmation })

export async function currentUser(): Promise<AccountUser> {
  const result = await request<AuthResponse>('/api/user')
  return result.user
}

export async function logout(): Promise<void> {
  await request<{ message: string }>('/api/logout', {})
}
