import { useEffect, useState } from 'react'
import SiteFooter from './SiteFooter'
import SiteHeader from './SiteHeader'
import { fetchHomepage } from '../services/homepage'
import { fetchProductPage } from '../services/products'
import type { HomepageData } from '../types/homepage'
import type { ProductDetail, SellerOffer } from '../types/product'
import AddToCartButton from './AddToCartButton'

type ProductPageProps = {
  slug: string
}

function formatPrice(amount: string, currency: string): string {
  return new Intl.NumberFormat('en-GB', { style: 'currency', currency }).format(Number(amount))
}

function ProductPage({ slug }: ProductPageProps) {
  const [homepage, setHomepage] = useState<HomepageData | null>(null)
  const [product, setProduct] = useState<ProductDetail | null>(null)
  const [offers, setOffers] = useState<SellerOffer[]>([])
  const [selectedOfferId, setSelectedOfferId] = useState<number | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [retry, setRetry] = useState(0)

  useEffect(() => {
    let isCurrentRequest = true

    Promise.all([fetchHomepage(), fetchProductPage(slug)])
      .then(([home, productPage]) => {
        if (isCurrentRequest) {
          setHomepage(home)
          setProduct(productPage.product)
          setOffers(productPage.offers)
          setSelectedOfferId(productPage.offers[0]?.id ?? null)
        }
      })
      .catch((requestError: unknown) => {
        if (isCurrentRequest) {
          setError(requestError instanceof Error ? requestError.message : 'The product page could not load.')
        }
      })

    return () => {
      isCurrentRequest = false
    }
  }, [slug, retry])

  if (error) {
    return (
      <main className="state-page">
        <div className="state-card">
          <p className="section-kicker">PIXELVAULT PRODUCT PAGE</p>
          <h1>We couldn’t load this product.</h1>
          <p>{error}</p>
          <button className="retry-button" onClick={() => { setError(null); setRetry((value) => value + 1) }} type="button">Try again</button>
          <p><a href="/store">Return to the store</a></p>
        </div>
      </main>
    )
  }

  if (!homepage || !product) {
    return (
      <main className="state-page">
        <div className="state-card loading-card" role="status" aria-live="polite">
          <p className="section-kicker">PIXELVAULT PRODUCT PAGE</p>
          <h1>Loading product details…</h1>
          <div className="loading-track"><span /></div>
          <p>Loading product information and available seller offers.</p>
        </div>
      </main>
    )
  }

  const selectedOffer = offers.find((offer) => offer.id === selectedOfferId) ?? offers[0] ?? null

  return (
    <div className="store-shell">
      <SiteHeader
        announcement={homepage.announcement}
        categories={homepage.navigation.categories}
        platforms={homepage.navigation.platforms}
      />
      <main className="product-detail-content">
        <a className="back-to-store" href="/store">← Back to the store</a>
        <div className="product-detail-layout">
          <div className="product-detail-artwork">
            {product.image_url
              ? <img src={product.image_url} alt={`${product.name} cover`} />
              : <div className="cover-fallback">{product.name}</div>}
          </div>
          <section aria-labelledby="product-title" className="product-summary">
            <p className="section-kicker">{product.category.name}{product.is_preorder ? ' · PRE-ORDER' : ''}</p>
            <h1 id="product-title">{product.name}</h1>
            {product.rating && <p className="detail-rating"><span aria-hidden="true">★</span> {product.rating} <small>({product.rating_count.toLocaleString()} ratings)</small></p>}
            <p className="product-description">{product.description}</p>
            <dl className="product-facts">
              <div><dt>Platforms</dt><dd>{product.platforms.length ? product.platforms.map((platform) => platform.name).join(' · ') : product.category.name}</dd></div>
              {product.release_date && <div><dt>Release date</dt><dd>{new Intl.DateTimeFormat('en-GB', { dateStyle: 'long', timeZone: 'UTC' }).format(new Date(`${product.release_date}T00:00:00Z`))}</dd></div>}
              <div><dt>Delivery</dt><dd>Digital delivery</dd></div>
            </dl>
          </section>
        </div>

        <section aria-labelledby="offer-heading" className="offer-section">
          <div className="offer-heading-row">
            <div>
              <p className="section-kicker">LIVE MARKETPLACE LISTINGS</p>
              <h2 id="offer-heading">Choose a seller offer</h2>
            </div>
            <span>{offers.length} available {offers.length === 1 ? 'offer' : 'offers'}</span>
          </div>

          {offers.length > 0 ? (
            <div className="offer-layout">
              <fieldset className="offer-list">
                <legend className="visually-hidden">Available seller offers</legend>
                {offers.map((offer) => (
                  <label className={`offer-option${selectedOffer?.id === offer.id ? ' is-selected' : ''}`} key={offer.id}>
                    <input
                      checked={selectedOffer?.id === offer.id}
                      name="seller-offer"
                      onChange={() => setSelectedOfferId(offer.id)}
                      type="radio"
                      value={offer.id}
                    />
                    <span className="offer-option-copy">
                      <strong>{offer.seller.name}</strong>
                      <small>{offer.region.name} · {offer.available_keys} available</small>
                    </span>
                    <span className="offer-option-price">
                      <strong>{formatPrice(offer.price, offer.currency)}</strong>
                      {offer.discount_percent > 0 && <small>{offer.discount_percent}% off</small>}
                    </span>
                  </label>
                ))}
              </fieldset>

              <aside aria-live="polite" className="selected-offer-card">
                {selectedOffer ? (
                  <>
                    <p className="section-kicker">YOUR SELECTED OFFER</p>
                    <h3>{selectedOffer.seller.name}</h3>
                    <p>{selectedOffer.region.name} · Digital delivery</p>
                    <strong className="selected-offer-price">{formatPrice(selectedOffer.price, selectedOffer.currency)}</strong>
                    <span className="stock-line"><span className="stock-dot" /> {selectedOffer.available_keys} keys available</span>
                    <AddToCartButton className="selected-offer-add" offerId={selectedOffer.id} disabled={selectedOffer.available_keys < 1} />
                  </>
                ) : (
                  <>
                    <p className="section-kicker">OFFER AVAILABILITY</p>
                    <h3>No offers available right now</h3>
                    <p>Please check back later for new listings.</p>
                  </>
                )}
              </aside>
            </div>
          ) : (
            <p className="catalog-empty">There are no in-stock offers for this product right now.</p>
          )}
        </section>
      </main>
      <SiteFooter />
    </div>
  )
}

export default ProductPage
