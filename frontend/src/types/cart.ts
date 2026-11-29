export type CartItem = {
  id: number
  seller_offer_id: number
  quantity: number
  available_quantity: number
  is_available: boolean
  unit_price: string
  line_total: string
  currency: string
  product: { name: string; slug: string; image_url: string | null }
  seller: { name: string; slug: string }
  region: { name: string; code: string }
}

export type CartData = {
  data: CartItem[]
  meta: {
    item_count: number
    totals: Record<string, string>
  }
}
