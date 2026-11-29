import { apiRequest } from './api'
import type { OrderHistory, OrderReceipt } from '../types/order'

export function fetchOrders(page: string): Promise<OrderHistory> {
  const params = new URLSearchParams({ page })
  return apiRequest<OrderHistory>(`/api/orders?${params}`)
}

export async function fetchOrder(orderPathSegment: string): Promise<OrderReceipt> {
  const response = await apiRequest<{ data: OrderReceipt }>(`/api/orders/${orderPathSegment}`)
  return response.data
}
