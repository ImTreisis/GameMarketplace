import type { OrderReceipt as Receipt } from '../types/order'

export function formatOrderPrice(amount: string, currency: string): string {
  return new Intl.NumberFormat('en-GB', { style: 'currency', currency }).format(Number(amount))
}

export function OrderDate({ placedAt }: { placedAt: string | null }) {
  if (!placedAt) return <span>Date unavailable</span>

  const date = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(new Date(placedAt))
  return <time dateTime={placedAt}>{date}</time>
}

export default function OrderReceipt({ order }: { order: Receipt }) {
  return (
    <article className="receipt-order">
      <div className="receipt-order-heading">
        <div>
          <strong>{order.order_number}</strong>
          <span className="receipt-order-status">{order.status} · <OrderDate placedAt={order.placed_at} /></span>
        </div>
        <strong>{formatOrderPrice(order.total_amount, order.currency)}</strong>
      </div>
      {order.items.map((item) => (
        <div className="receipt-item" key={item.id}>
          <div>
            <strong>{item.product_name}</strong>
            <span>{item.quantity} × {formatOrderPrice(item.unit_price, order.currency)} · Sold by {item.seller_name}</span>
          </div>
          {item.digital_keys.length ? (
            <div className="delivered-keys">
              <span>{item.digital_keys.length === 1 ? 'Digital key' : 'Digital keys'}</span>
              {item.digital_keys.map((key) => <code key={key}>{key}</code>)}
            </div>
          ) : <span>No keys delivered for this item.</span>}
        </div>
      ))}
    </article>
  )
}
