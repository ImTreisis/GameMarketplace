type OrderHeader = {
  order_number: string
  status: string
  total_amount: string
  currency: string
  placed_at: string | null
}

export type OrderSummary = OrderHeader & { item_count: number }

export type OrderHistory = {
  data: OrderSummary[]
  meta: { current_page: number; last_page: number; total: number }
}

export type OrderReceipt = OrderHeader & {
  items: Array<{
    id: number
    product_name: string
    seller_name: string
    unit_price: string
    quantity: number
    digital_keys: string[]
  }>
}

export type CheckoutResponse = {
  data: OrderReceipt[]
  message: string
}
