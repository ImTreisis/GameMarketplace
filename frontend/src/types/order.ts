export type CheckoutOrder = {
  order_number: string
  status: string
  total_amount: string
  currency: string
  placed_at: string | null
  items: Array<{
    product_name: string
    seller_name: string
    unit_price: string
    quantity: number
    digital_keys: string[]
  }>
}

export type CheckoutResponse = {
  data: CheckoutOrder[]
  message: string
}
