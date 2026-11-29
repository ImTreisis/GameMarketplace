import { apiRequest } from './api'
import type { CheckoutResponse } from '../types/order'

export function simulateCheckout(): Promise<CheckoutResponse> {
  return apiRequest<CheckoutResponse>('/api/checkout/simulate', { method: 'POST' })
}
