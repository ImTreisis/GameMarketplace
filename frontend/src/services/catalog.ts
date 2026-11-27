import type { MarketplaceProduct, NavigationItem } from '../types/homepage'

export type CatalogResponse = {
  data: MarketplaceProduct[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export type CatalogFilterOptions = {
  categories: NavigationItem[]
  platforms: NavigationItem[]
  regions: Array<{ name: string; code: string }>
}

async function getJson<T>(url: string): Promise<T> {
  const response = await fetch(url, { headers: { Accept: 'application/json' } })

  if (!response.ok) {
    throw new Error(`The catalogue could not load (HTTP ${response.status}).`)
  }

  return response.json() as Promise<T>
}

export function fetchCatalog(params: URLSearchParams): Promise<CatalogResponse> {
  const query = params.toString()
  const isSearch = Boolean(params.get('q')?.trim())
  const endpoint = isSearch ? '/api/search' : '/api/products'

  return getJson<CatalogResponse>(`${endpoint}${query ? `?${query}` : ''}`)
}

export function fetchCatalogFilters(): Promise<CatalogFilterOptions> {
  return getJson<CatalogFilterOptions>('/api/catalog-filters')
}
