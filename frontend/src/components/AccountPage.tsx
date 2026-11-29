import { useEffect, useState } from 'react'
import OrderReceipt, { formatOrderPrice, OrderDate } from './OrderReceipt'
import SiteFooter from './SiteFooter'
import { ApiRequestError } from '../services/api'
import { currentUser, logout, type AccountUser } from '../services/auth'
import { fetchOrder, fetchOrders } from '../services/orders'
import type { OrderHistory, OrderReceipt as Receipt } from '../types/order'

type AccountData =
  | { kind: 'dashboard'; user: AccountUser; history: OrderHistory }
  | { kind: 'receipt'; order: Receipt }

function OrderHistoryList({ history }: { history: OrderHistory }) {
  const { current_page: page, last_page: lastPage, total } = history.meta

  return (
    <section className="order-history" id="order-history" aria-labelledby="order-history-heading">
      <div className="order-history-heading">
        <h2 id="order-history-heading">Order history</h2>
        <span>{total} {total === 1 ? 'order' : 'orders'}</span>
      </div>
      {history.data.length > 0 ? (
        <ul className="order-history-list">
          {history.data.map((order) => (
            <li className="order-history-row" key={order.order_number}>
              <div>
                <strong>{order.order_number}</strong>
                <p><OrderDate placedAt={order.placed_at} /> · {order.item_count} {order.item_count === 1 ? 'item' : 'items'}</p>
              </div>
              <div className="order-history-price">
                <span className={`order-status${order.status === 'paid' ? ' order-status-paid' : ''}`}>{order.status}</span>
                <strong>{formatOrderPrice(order.total_amount, order.currency)}</strong>
              </div>
              <a className="order-view" href={`/account/orders/${encodeURIComponent(order.order_number)}`} aria-label={`View order ${order.order_number}`}>View order <span aria-hidden="true">→</span></a>
            </li>
          ))}
        </ul>
      ) : (
        <div className="cart-empty">
          <h3>{total === 0 ? 'No orders yet' : 'No orders on this page'}</h3>
          {total === 0
            ? <a className="cart-continue" href="/store">Browse the store</a>
            : <a className="cart-continue" href="/account#order-history">Go to first page</a>}
        </div>
      )}
      {lastPage > 1 && page <= lastPage && (
        <nav aria-label="Order history pages" className="pagination">
          {page > 1 && <a href={`/account?page=${page - 1}#order-history`}>← Previous</a>}
          <span>Page {page} of {lastPage}</span>
          {page < lastPage && <a href={`/account?page=${page + 1}#order-history`}>Next →</a>}
        </nav>
      )}
    </section>
  )
}

function AccountPage({ orderNumber }: { orderNumber?: string }) {
  const [data, setData] = useState<AccountData | null>(null)
  const [loadError, setLoadError] = useState('')
  const [retry, setRetry] = useState(0)
  const [signOutError, setSignOutError] = useState('')
  const [isSigningOut, setIsSigningOut] = useState(false)
  const page = new URLSearchParams(window.location.search).get('page') ?? '1'

  useEffect(() => {
    let active = true

    async function loadAccount(): Promise<AccountData> {
      if (orderNumber) return { kind: 'receipt', order: await fetchOrder(orderNumber) }

      const [user, history] = await Promise.all([currentUser(), fetchOrders(page)])
      return { kind: 'dashboard', user, history }
    }

    loadAccount().then((result) => {
      if (active) setData(result)
    }).catch((error: unknown) => {
      if (!active) return
      if (error instanceof ApiRequestError && error.status === 401) {
        const { pathname, search, hash } = window.location
        window.location.replace(`/login?redirect=${encodeURIComponent(pathname + search + hash)}`)
      } else if (error instanceof ApiRequestError && error.status === 404 && orderNumber) {
        setLoadError('This order could not be found for your account.')
      } else if (error instanceof ApiRequestError && error.status === 422 && !orderNumber) {
        setLoadError('This order history page is invalid.')
      } else {
        setLoadError(orderNumber ? 'Could not load this order. Please try again.' : 'Could not load your account. Please try again.')
      }
    })

    return () => { active = false }
  }, [orderNumber, page, retry])

  async function signOut() {
    setSignOutError('')
    setIsSigningOut(true)
    try {
      await logout()
      window.location.assign('/')
    } catch {
      setSignOutError('Could not sign out. Please try again.')
      setIsSigningOut(false)
    }
  }

  return (
    <div className="store-shell">
      <header className="account-topbar">
        <a className="brand" href="/" aria-label="PixelVault home">
          <span className="brand-mark" aria-hidden="true">P</span>
          <span className="brand-word">PIXEL<span>VAULT</span></span>
        </a>
        <a href="/store">Back to marketplace</a>
      </header>
      <main className="account-content">
        {orderNumber && <a className="back-to-store" href="/account#order-history">← Order history</a>}
        <h1>{orderNumber ? 'Order details' : 'Your account'}</h1>
        {loadError ? (
          <div className="account-load-error">
            <p className="form-error" role="alert">{loadError}</p>
            <button className="retry-button" onClick={() => { setLoadError(''); setRetry((count) => count + 1) }} type="button">Try again</button>
            {!orderNumber && page !== '1' && <a className="account-text-link" href="/account">Go to first page</a>}
          </div>
        ) : !data ? (
          <p role="status">{orderNumber ? 'Loading order…' : 'Loading your account…'}</p>
        ) : data.kind === 'receipt' ? (
          <OrderReceipt order={data.order} />
        ) : (
          <>
            <section className="account-profile" aria-label="Profile">
              <span className="profile-avatar" aria-hidden="true">{data.user.name.slice(0, 1).toUpperCase()}</span>
              <div><h2>{data.user.name}</h2><p>{data.user.email}</p></div>
              <button className="account-signout" disabled={isSigningOut} onClick={signOut} type="button">{isSigningOut ? 'Signing out…' : 'Sign out'}</button>
            </section>
            {signOutError && <p className="form-error" role="alert">{signOutError}</p>}
            <OrderHistoryList history={data.history} />
          </>
        )}
      </main>
      <SiteFooter />
    </div>
  )
}

export default AccountPage
