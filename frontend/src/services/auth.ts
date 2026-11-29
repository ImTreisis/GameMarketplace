import { apiRequest } from './api'

export type AccountUser = {
  id: number
  name: string
  email: string
}

async function startSession(path: '/api/login' | '/api/register', values: Record<string, string>): Promise<AccountUser> {
  const result = await apiRequest<{ user: AccountUser }>(path, { method: 'POST', body: values })
  return result.user
}

export const login = (email: string, password: string) => startSession('/api/login', { email, password })

export const register = (name: string, email: string, password: string, passwordConfirmation: string) =>
  startSession('/api/register', { name, email, password, password_confirmation: passwordConfirmation })

export async function currentUser(): Promise<AccountUser> {
  const result = await apiRequest<{ user: AccountUser }>('/api/user')
  return result.user
}

export async function logout(): Promise<void> {
  await apiRequest<{ message: string }>('/api/logout', { method: 'POST' })
}
