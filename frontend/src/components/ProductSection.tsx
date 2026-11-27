import type { MarketplaceProduct } from '../types/homepage'
import ProductCard from './ProductCard'

type ProductSectionProps = {
  id: string
  title: string
  products: MarketplaceProduct[]
}

function ProductSection({ id, title, products }: ProductSectionProps) {
  return (
    <section className="product-section" id={id} aria-labelledby={`${id}-title`}>
      <div className="section-heading">
        <div>
          <p className="section-kicker">THE PIXELVAULT EDIT</p>
          <h2 id={`${id}-title`}>{title}</h2>
        </div>
        {products.length > 0 && <span className="section-count">{products.length} picks</span>}
      </div>
      {products.length > 0 ? (
        <div className="product-grid">
          {products.map((product) => <ProductCard key={product.id} product={product} />)}
        </div>
      ) : (
        <p className="empty-section">There are no available items in this section yet.</p>
      )}
    </section>
  )
}

export default ProductSection
