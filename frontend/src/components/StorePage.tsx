import { useEffect, useState } from 'react'
import ProductCard from './ProductCard'
import SiteFooter from './SiteFooter'
import SiteHeader from './SiteHeader'
import { fetchCatalog, fetchCatalogFilters } from '../services/catalog'
import { fetchHomepage } from '../services/homepage'
import type { CatalogFilterOptions, CatalogResponse } from '../services/catalog'
import type { HomepageData } from '../types/homepage'

function pageUrl(page: number): string {
  const params = new URLSearchParams(window.location.search)
  params.set('page', String(page))

  return `/store?${params.toString()}`
}

function StorePage() {
  const search = window.location.search
  const params = new URLSearchParams(search)
  const [homepage, setHomepage] = useState<HomepageData | null>(null)
  const [catalog, setCatalog] = useState<CatalogResponse | null>(null)
  const [filterOptions, setFilterOptions] = useState<CatalogFilterOptions | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [retry, setRetry] = useState(0)

  useEffect(() => {
    let isCurrentRequest = true

    Promise.all([fetchHomepage(), fetchCatalog(params), fetchCatalogFilters()])
      .then(([home, products, options]) => {
        if (isCurrentRequest) {
          setHomepage(home)
          setCatalog(products)
          setFilterOptions(options)
        }
      })
      .catch((requestError: unknown) => {
        if (isCurrentRequest) {
          setError(requestError instanceof Error ? requestError.message : 'The catalogue could not load.')
        }
      })

    return () => {
      isCurrentRequest = false
    }
  }, [search, retry])

  if (error) {
    return (
      <main className="state-page">
        <div className="state-card">
          <p className="section-kicker">PIXELVAULT CATALOGUE</p>
          <h1>We couldn’t load these results.</h1>
          <p>{error}</p>
          <button className="retry-button" onClick={() => { setError(null); setRetry((value) => value + 1) }} type="button">
            Try again
          </button>
        </div>
      </main>
    )
  }

  if (!homepage || !catalog || !filterOptions) {
    return (
      <main className="state-page">
        <div className="state-card loading-card" role="status" aria-live="polite">
          <p className="section-kicker">PIXELVAULT CATALOGUE</p>
          <h1>Finding your next game…</h1>
          <div className="loading-track"><span /></div>
          <p>Applying your search and filters to the full marketplace catalogue.</p>
        </div>
      </main>
    )
  }

  const hasSearch = Boolean(params.get('q')?.trim())
  const title = hasSearch ? `Search results for “${params.get('q')}”` : 'Browse all products'
  const { current_page: currentPage, last_page: lastPage, total } = catalog.meta

  return (
    <div className="store-shell">
      <SiteHeader
        announcement={homepage.announcement}
        categories={homepage.navigation.categories}
        platforms={homepage.navigation.platforms}
      />
      <main className="catalog-content">
        <div className="catalog-title-row">
          <div>
            <p className="section-kicker">THE PIXELVAULT STORE</p>
            <h1>{title}</h1>
          </div>
          <span>{total} {total === 1 ? 'result' : 'results'}</span>
        </div>

        <form action="/store" className="catalog-filters" method="GET">
          {params.get('q') && <input name="q" type="hidden" value={params.get('q') ?? ''} />}
          <input name="per_page" type="hidden" value={params.get('per_page') ?? '12'} />
          <label>
            Category
            <select defaultValue={params.get('category') ?? ''} name="category">
              <option value="">All categories</option>
              {filterOptions.categories.map((category) => <option key={category.slug} value={category.slug}>{category.name}</option>)}
            </select>
          </label>
          <label>
            Platform
            <select defaultValue={params.get('platform') ?? ''} name="platform">
              <option value="">All platforms</option>
              {filterOptions.platforms.map((platform) => <option key={platform.slug} value={platform.slug}>{platform.name}</option>)}
            </select>
          </label>
          <label>
            Region
            <select defaultValue={params.get('region') ?? ''} name="region">
              <option value="">All regions</option>
              {filterOptions.regions.map((region) => <option key={region.code} value={region.code}>{region.name}</option>)}
            </select>
          </label>
          <label>
            Min price
            <input defaultValue={params.get('min_price') ?? ''} min="0" name="min_price" placeholder="£0" step="0.01" type="number" />
          </label>
          <label>
            Max price
            <input defaultValue={params.get('max_price') ?? ''} min="0" name="max_price" placeholder="Any" step="0.01" type="number" />
          </label>
          <label>
            Sort by
            <select defaultValue={params.get('sort') ?? (hasSearch ? 'relevance' : 'popular')} name="sort">
              {hasSearch && <option value="relevance">Most relevant</option>}
              <option value="popular">Most popular</option>
              <option value="newest">Newest</option>
              <option value="price_asc">Price: low to high</option>
              <option value="price_desc">Price: high to low</option>
            </select>
          </label>
          <button className="filter-submit" type="submit">Apply filters</button>
          <a className="filter-reset" href="/store">Clear all</a>
        </form>

        {catalog.data.length > 0 ? (
          <div className="product-grid catalog-grid">
            {catalog.data.map((product) => <ProductCard key={product.id} product={product} />)}
          </div>
        ) : (
          <div className="catalog-empty">
            <h2>{hasSearch ? 'No matching products' : 'No products match these filters'}</h2>
            <p>{hasSearch ? 'Try a shorter title or check the spelling. You can also clear the filters and browse the full store.' : 'Change one or more filters to see available products.'}</p>
            <a href="/store">Browse all products</a>
          </div>
        )}

        {lastPage > 1 && (
          <nav aria-label="Product pages" className="pagination">
            {currentPage > 1 && <a href={pageUrl(currentPage - 1)}>← Previous</a>}
            <span>Page {currentPage} of {lastPage}</span>
            {currentPage < lastPage && <a href={pageUrl(currentPage + 1)}>Next →</a>}
          </nav>
        )}
      </main>
      <SiteFooter />
    </div>
  )
}

export default StorePage
