import type { MarketplaceProduct } from '../types/homepage'
import AddToCartButton from './AddToCartButton'

type ProductCardProps = {
  product: MarketplaceProduct
}

function ProductCard({ product }: ProductCardProps) {
  const price = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: product.offer.currency,
  }).format(Number(product.offer.price))
  const originalPrice = product.offer.original_price
    ? new Intl.NumberFormat('en-GB', {
        style: 'currency',
        currency: product.offer.currency,
      }).format(Number(product.offer.original_price))
    : null

  return (
    <article className="product-card">
      <div className="product-artwork">
        <a aria-label={`View ${product.name}`} className="product-artwork-link" href={`/products/${encodeURIComponent(product.slug)}`}>
          {product.image_url ? (
            <img src={product.image_url} alt={`${product.name} cover`} loading="lazy" />
          ) : (
            <div className="cover-fallback" aria-label={`${product.name} cover placeholder`}>{product.name}</div>
          )}
        </a>
        <span className="platform-badge">{product.platforms[0]?.name ?? product.category.name}</span>
        {product.offer.discount_percent > 0 && (
          <span className="discount-badge">-{product.offer.discount_percent}%</span>
        )}
      </div>
      <div className="product-info">
        <h3><a href={`/products/${encodeURIComponent(product.slug)}`}>{product.name}</a></h3>
        <div className="product-platforms" aria-label="Available platforms">
          {product.platforms.length > 0
            ? product.platforms.slice(0, 3).map((platform) => <span key={platform.slug}>{platform.name}</span>)
            : <span>{product.category.name}</span>}
        </div>
        <div className="seller-line">From {product.offer.seller} · {product.offer.region}</div>
        {product.rating && (
          <div className="rating-line"><span aria-hidden="true">★</span> {product.rating} <small>({product.rating_count.toLocaleString()})</small></div>
        )}
        <div className="product-price">
          <strong>{price}</strong>
          {originalPrice && product.offer.discount_percent > 0 && <del>{originalPrice}</del>}
        </div>
        <div className="stock-line"><span className="stock-dot" /> Digital delivery · In stock</div>
        <div className="product-actions">
          <AddToCartButton className="card-add-button" offerId={product.offer.id} disabled={product.offer.available_keys < 1} />
          <button className="buy-button" disabled title="Checkout arrives in a later milestone." type="button">BUY</button>
        </div>
      </div>
    </article>
  )
}

export default ProductCard
