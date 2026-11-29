import { useCallback, useEffect, useState } from 'react'
import SiteFooter from './SiteFooter'
import SiteHeader from './SiteHeader'
import { ApiRequestError } from '../services/api'
import { fetchCart, removeCartItem, updateCartItem } from '../services/cart'
import { fetchHomepage } from '../services/homepage'
import type { CartData, CartItem } from '../types/cart'
import type { HomepageData } from '../types/homepage'

function formatPrice(amount: string, currency: string): string {
  return new Intl.NumberFormat('en-GB', { style: 'currency', currency }).format(Number(amount))
}

function CartPage() {
  const [homepage, setHomepage] = useState<HomepageData | null>(null)
  const [cart, setCart] = useState<CartData | null>(null)
  const [error, setError] = useState('')
  const [busyItemId, setBusyItemId] = useState<number | null>(null)
  const [retry, setRetry] = useState(0)

  const reloadCart = useCallback(async () => {
    const nextCart = await fetchCart()
    setCart(nextCart)
  }, [])

  useEffect(() => {
    let current = true

    Promise.all([fetchHomepage(), fetchCart()])
      .then(([home, nextCart]) => {
        if (current) {
          setHomepage(home)
          setCart(nextCart)
        }
      })
      .catch((requestError: unknown) => {
        if (requestError instanceof ApiRequestError && requestError.status === 401) {
          window.location.replace(`/login?redirect=${encodeURIComponent('/cart')}`)
          return
        }
        if (current) setError(requestError instanceof Error ? requestError.message : 'Your cart could not be loaded.')
      })

    return () => { current = false }
  }, [retry])

  async function changeItem(item: CartItem, action: 'remove' | 'decrease' | 'increase'): Promise<void> {
    setBusyItemId(item.id)
    setError('')

    try {
      if (action === 'remove' || (action === 'decrease' && item.quantity === 1)) {
        await removeCartItem(item.id)
        await reloadCart()
      } else {
        const quantity = action === 'increase' ? item.quantity + 1 : item.quantity - 1
        await updateCartItem(item.id, quantity)
        await reloadCart()
      }
    } catch (requestError) {
      if (requestError instanceof ApiRequestError && requestError.status === 401) {
        window.location.replace(`/login?redirect=${encodeURIComponent('/cart')}`)
        return
      }
      setError(requestError instanceof Error ? requestError.message : 'The cart could not be updated.')
    } finally {
      setBusyItemId(null)
    }
  }

  if (error && (!homepage || !cart)) {
    return (
      <main className="state-page"><div className="state-card">
        <p className="section-kicker">YOUR SHOPPING CART</p>
        <h1>We couldn’t load your cart.</h1>
        <p>{error}</p>
        <button className="retry-button" onClick={() => { setError(''); setRetry((value) => value + 1) }} type="button">Try again</button>
      </div></main>
    )
  }

  if (!homepage || !cart) {
    return <main className="state-page"><div className="state-card loading-card" role="status" aria-live="polite"><p className="section-kicker">YOUR SHOPPING CART</p><h1>Loading your cart…</h1><div className="loading-track"><span /></div></div></main>
  }

  const itemsByCurrency = Object.entries(cart.meta.totals)
  const unavailableCount = cart.data.filter((item) => !item.is_available).length

  return (
    <div className="store-shell">
      <SiteHeader announcement={homepage.announcement} categories={homepage.navigation.categories} platforms={homepage.navigation.platforms} />
      <main className="cart-content">
        <a className="back-to-store" href="/store">← Continue shopping</a>
        <div className="cart-title-row">
          <div><p className="section-kicker">YOUR PIXELVAULT CART</p><h1>Shopping cart</h1></div>
          <span>{cart.meta.item_count} {cart.meta.item_count === 1 ? 'item' : 'items'}</span>
        </div>

        {error && <p className="form-error cart-error" role="alert">{error}</p>}

        {cart.data.length === 0 ? (
          <section className="cart-empty"><span aria-hidden="true">▣</span><h2>Your cart is empty</h2><p>Choose a game and seller offer to get started.</p><a className="cart-continue" href="/store">Browse games</a></section>
        ) : (
          <div className="cart-layout">
            <section aria-label="Cart items" className="cart-items">
              {cart.data.map((item) => (
                <article className={`cart-item${item.is_available ? '' : ' cart-item-unavailable'}`} key={item.id}>
                  <a className="cart-item-art" href={`/products/${encodeURIComponent(item.product.slug)}`}>
                    {item.product.image_url ? <img alt={`${item.product.name} cover`} src={item.product.image_url} /> : <span>{item.product.name}</span>}
                  </a>
                  <div className="cart-item-details">
                    <h2><a href={`/products/${encodeURIComponent(item.product.slug)}`}>{item.product.name}</a></h2>
                    <p>Sold by {item.seller.name}</p>
                    <p>{item.region.name} · Digital delivery</p>
                    {!item.is_available && <p className="cart-stock-warning" role="status">Only {item.available_quantity} currently available. Reduce quantity or remove this item.</p>}
                    <button className="cart-remove" disabled={busyItemId === item.id} onClick={() => changeItem(item, 'remove')} type="button">Remove</button>
                  </div>
                  <div className="cart-item-quantity">
                    <span>Quantity</span>
                    <div className="quantity-stepper">
                      <button aria-label={`Decrease quantity of ${item.product.name}`} disabled={busyItemId === item.id || item.quantity < 1} onClick={() => changeItem(item, 'decrease')} type="button">−</button>
                      <output>{item.quantity}</output>
                      <button aria-label={`Increase quantity of ${item.product.name}`} disabled={busyItemId === item.id || !item.is_available || item.quantity >= item.available_quantity || item.quantity >= 99} onClick={() => changeItem(item, 'increase')} type="button">+</button>
                    </div>
                  </div>
                  <strong className="cart-item-total">{formatPrice(item.line_total, item.currency)}</strong>
                </article>
              ))}
            </section>

            <aside className="cart-summary">
              <p className="section-kicker">ORDER SUMMARY</p>
              <h2>Cart total</h2>
              {itemsByCurrency.length > 0 ? itemsByCurrency.map(([currency, total]) => (
                <div className="cart-total-line" key={currency}><span>{itemsByCurrency.length > 1 ? `Subtotal (${currency})` : 'Subtotal'}</span><strong>{formatPrice(total, currency)}</strong></div>
              )) : <p className="cart-zero-total">Your subtotal is £0.00</p>}
              <p className="cart-delivery-note">Digital delivery · No delivery fee</p>
              {unavailableCount > 0 && <p className="cart-stock-warning">Resolve unavailable items before checkout.</p>}
              {unavailableCount > 0
                ? <button className="cart-checkout" disabled title="Resolve stock warnings before checkout." type="button">Proceed to checkout</button>
                : <a className="cart-checkout" href="/checkout">Proceed to checkout</a>}
              <a className="cart-continue" href="/store">Continue shopping</a>
            </aside>
          </div>
        )}
      </main>
      <SiteFooter />
    </div>
  )
}

export default CartPage
