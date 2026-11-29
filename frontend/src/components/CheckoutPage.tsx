import { useEffect, useState } from 'react'
import OrderReceipt from './OrderReceipt'
import SiteFooter from './SiteFooter'
import SiteHeader from './SiteHeader'
import { ApiRequestError } from '../services/api'
import { addCartItem, fetchCart } from '../services/cart'
import { simulateCheckout } from '../services/checkout'
import { fetchHomepage } from '../services/homepage'
import type { CartData } from '../types/cart'
import type { OrderReceipt as Receipt } from '../types/order'
import type { HomepageData } from '../types/homepage'

function formatPrice(amount: string, currency: string): string {
  return new Intl.NumberFormat('en-GB', { style: 'currency', currency }).format(Number(amount))
}

function CheckoutPage() {
  const [homepage, setHomepage] = useState<HomepageData | null>(null)
  const [cart, setCart] = useState<CartData | null>(null)
  const [orders, setOrders] = useState<Receipt[] | null>(null)
  const [error, setError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [retry, setRetry] = useState(0)

  useEffect(() => {
    let current = true
    const returnPath = window.location.pathname + window.location.search
    const quickOffer = new URLSearchParams(window.location.search).get('add_offer')
    const quickOfferId = Number(quickOffer)

    Promise.all([fetchHomepage(), fetchCart()])
      .then(async ([home, currentCart]) => {
        if (!current) return

        const hasQuickOffer = Number.isSafeInteger(quickOfferId) && quickOfferId > 0
        const cartWithQuickOffer = hasQuickOffer && !currentCart.data.some((item) => item.seller_offer_id === quickOfferId)
          ? await addCartItem(quickOfferId)
          : currentCart

        if (current) {
          if (quickOffer !== null) window.history.replaceState(null, '', window.location.pathname)
          setHomepage(home)
          setCart(cartWithQuickOffer)
        }
      })
      .catch((requestError: unknown) => {
        if (!current) return
        if (requestError instanceof ApiRequestError && requestError.status === 401) {
          window.location.replace(`/login?redirect=${encodeURIComponent(returnPath)}`)
          return
        }
        setError(requestError instanceof Error ? requestError.message : 'Checkout could not load.')
      })

    return () => { current = false }
  }, [retry])

  async function placeDemoOrder(): Promise<void> {
    setError('')
    setIsSubmitting(true)

    try {
      const response = await simulateCheckout()
      setOrders(response.data)
      setCart(null)
    } catch (requestError) {
      if (requestError instanceof ApiRequestError && requestError.status === 401) {
        window.location.replace(`/login?redirect=${encodeURIComponent('/checkout')}`)
        return
      }
      setError(requestError instanceof Error ? requestError.message : 'Your simulated order could not be completed.')
      if (requestError instanceof ApiRequestError && requestError.status === 422) {
        try {
          setCart(await fetchCart())
        } catch (refreshError) {
          if (refreshError instanceof ApiRequestError && refreshError.status === 401) {
            window.location.replace('/login?redirect=%2Fcheckout')
          }
        }
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  if (error && !homepage) {
    return (
      <main className="state-page">
        <div className="state-card">
          <h1>Checkout could not load</h1>
          <p role="alert">{error}</p>
          <button className="retry-button" type="button" onClick={() => { setError(''); setRetry((count) => count + 1) }}>Try again</button>
          <a className="cart-continue" href="/cart">Return to cart</a>
        </div>
      </main>
    )
  }

  if (!homepage || !cart) {
    if (orders) {
      return (
        <main className="checkout-complete">
          <section className="checkout-receipt">
            <span className="checkout-success-mark" aria-hidden="true">✓</span>
            <p className="section-kicker">ORDER COMPLETE</p>
            <h1>Your games are ready</h1>
            <p className="checkout-complete-intro">{orders.length > 1 ? 'Your simulated purchase created one order per currency.' : 'Your simulated purchase is complete.'} Digital keys are below.</p>
            {orders.map((order) => <OrderReceipt key={order.order_number} order={order} />)}
            <p className="simulated-payment-note">Demo checkout only. No real payment information was requested or collected.</p>
            <a className="cart-checkout" href="/store">Continue shopping</a>
            <a className="account-text-link" href="/account#order-history">View order history</a>
          </section>
        </main>
      )
    }

    return <main className="state-page"><div className="state-card loading-card" role="status" aria-live="polite"><p className="section-kicker">SECURE CHECKOUT</p><h1>Preparing your order…</h1><div className="loading-track"><span /></div></div></main>
  }

  if (cart.data.length === 0) {
    return (
      <div className="store-shell">
        <SiteHeader announcement={homepage.announcement} categories={homepage.navigation.categories} platforms={homepage.navigation.platforms} />
        <main className="cart-content">
          <a className="back-to-store" href="/cart">← Return to your cart</a>
          {error && <p className="form-error cart-error" role="alert">{error}</p>}
          <section className="cart-empty">
            <h1>Your cart is empty</h1>
            <p>Add a game before checkout.</p>
            <a className="cart-continue" href="/store">Browse games</a>
          </section>
        </main>
        <SiteFooter />
      </div>
    )
  }

  const unavailable = cart.data.some((item) => !item.is_available)
  const totals = Object.entries(cart.meta.totals)

  return (
    <div className="store-shell">
      <SiteHeader announcement={homepage.announcement} categories={homepage.navigation.categories} platforms={homepage.navigation.platforms} />
      <main className="checkout-content">
        <a className="back-to-store" href="/cart">← Back to cart</a>
        <p className="section-kicker">SECURE CHECKOUT</p>
        <h1>Review your order</h1>
        <p className="checkout-intro">This is a simulated purchase. It will not ask for or process real payment details.</p>
        <div className="checkout-layout">
          <section className="checkout-lines" aria-label="Order items">
            {cart.data.map((item) => (
              <article className="checkout-line" key={item.id}>
                <div><h2>{item.product.name}</h2><p>Sold by {item.seller.name} · {item.region.name}</p><p>Quantity: {item.quantity}</p></div>
                <strong>{formatPrice(item.line_total, item.currency)}</strong>
              </article>
            ))}
          </section>
          <aside className="cart-summary checkout-summary">
            <p className="section-kicker">ORDER TOTAL</p>
            {totals.map(([currency, total]) => <div className="cart-total-line" key={currency}><span>Subtotal ({currency})</span><strong>{formatPrice(total, currency)}</strong></div>)}
            {totals.length > 1 && <p className="cart-delivery-note">Each currency is placed as its own order. Totals are not converted.</p>}
            <p className="cart-delivery-note">Digital delivery · No delivery fee</p>
            {unavailable && <p className="cart-stock-warning">Some items are unavailable in the requested quantity. Update your cart before continuing.</p>}
            {error && <p className="form-error" role="alert">{error}</p>}
            <button className="cart-checkout" disabled={isSubmitting || unavailable} onClick={placeDemoOrder} type="button">{isSubmitting ? 'PROCESSING…' : 'Place simulated order'}</button>
            <p className="simulated-payment-note">No card fields. This demo marks the order as paid and delivers sample keys.</p>
          </aside>
        </div>
      </main>
      <SiteFooter />
    </div>
  )
}

export default CheckoutPage
