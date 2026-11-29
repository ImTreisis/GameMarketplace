import { useEffect, useState } from 'react'
import HeroCarousel from './components/HeroCarousel'
import ProductSection from './components/ProductSection'
import ProductPage from './components/ProductPage'
import SiteFooter from './components/SiteFooter'
import SiteHeader from './components/SiteHeader'
import StorePage from './components/StorePage'
import { fetchHomepage } from './services/homepage'
import AccountPage from './components/AccountPage'
import AuthPage from './components/AuthPage'
import CartPage from './components/CartPage'
import CheckoutPage from './components/CheckoutPage'
import type { HomepageData, HomepageBanner, MarketplaceProduct } from './types/homepage'

function HomePage() {
  const [homepage, setHomepage] = useState<HomepageData | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [retry, setRetry] = useState(0)

  useEffect(() => {
    let isCurrentRequest = true

    fetchHomepage()
      .then((data) => {
        if (isCurrentRequest) setHomepage(data)
      })
      .catch((requestError: unknown) => {
        if (isCurrentRequest) {
          setError(requestError instanceof Error ? requestError.message : 'The marketplace could not load.')
        }
      })

    return () => {
      isCurrentRequest = false
    }
  }, [retry])

  if (error) {
    return (
      <main className="state-page">
        <div className="state-card">
          <span className="brand-mark" aria-hidden="true">P</span>
          <p className="section-kicker">PIXELVAULT MARKETPLACE</p>
          <h1>We couldn’t load the store.</h1>
          <p>{error}</p>
          <button className="retry-button" onClick={() => { setError(null); setRetry((value) => value + 1) }} type="button">
            Try again
          </button>
        </div>
      </main>
    )
  }

  if (!homepage) {
    return (
      <main className="state-page">
        <div className="state-card loading-card" role="status" aria-live="polite">
          <span className="brand-mark" aria-hidden="true">P</span>
          <p className="section-kicker">PIXELVAULT MARKETPLACE</p>
          <h1>Loading your store…</h1>
          <div className="loading-track"><span /></div>
          <p>Fetching homepage sections and offers from the marketplace API.</p>
        </div>
      </main>
    )
  }

  return (
    <div className="store-shell" id="home">
      <SiteHeader
        announcement={homepage.announcement}
        categories={homepage.navigation.categories}
        platforms={homepage.navigation.platforms}
      />
      <main className="home-content">
        {homepage.sections.map((section) => section.type === 'hero_carousel'
          ? <HeroCarousel key={section.id} banners={section.items as HomepageBanner[]} />
          : <ProductSection
              id={`section-${section.slug}`}
              key={section.id}
              products={section.items as MarketplaceProduct[]}
              title={section.title}
            />)}
      </main>
      <SiteFooter />
    </div>
  )
}

function App() {
  if (window.location.pathname === '/login') return <AuthPage mode="login" />
  if (window.location.pathname === '/register') return <AuthPage mode="register" />
  if (/^\/account\/?$/.test(window.location.pathname)) return <AccountPage />
  const receiptMatch = window.location.pathname.match(/^\/account\/orders\/([^/]+)\/?$/)
  if (receiptMatch) return <AccountPage orderNumber={receiptMatch[1]} />
  if (window.location.pathname === '/cart') return <CartPage />
  if (window.location.pathname === '/checkout') return <CheckoutPage />
  const productMatch = window.location.pathname.match(/^\/products\/([^/]+)\/?$/)

  if (productMatch) return <ProductPage key={productMatch[1]} slug={decodeURIComponent(productMatch[1])} />

  return window.location.pathname === '/store' ? <StorePage /> : <HomePage />
}

export default App
