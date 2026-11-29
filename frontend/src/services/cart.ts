import { apiRequest } from './api'
import type { CartData } from '../types/cart'

export function fetchCart(): Promise<CartData> {
  return apiRequest<CartData>('/api/cart')
}

export function addCartItem(sellerOfferId: number, quantity = 1): Promise<CartData> {
  return apiRequest<CartData>('/api/cart/items', {
    method: 'POST',
    body: { seller_offer_id: sellerOfferId, quantity },
  })
}

export function updateCartItem(itemId: number, quantity: number): Promise<CartData> {
  return apiRequest<CartData>(`/api/cart/items/${itemId}`, {
    method: 'PATCH',
    body: { quantity },
  })
}

export function removeCartItem(itemId: number): Promise<CartData> {
  return apiRequest<CartData>(`/api/cart/items/${itemId}`, { method: 'DELETE' })
}
