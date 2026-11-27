import type { ProductDetail, SellerOffer } from '../types/product'

async function fetchData<T>(url: string): Promise<T> {
  const response = await fetch(url, { headers: { Accept: 'application/json' } })

  if (!response.ok) {
    if (response.status === 404) throw new Error('This product is no longer available.')
    throw new Error(`The product page could not load (HTTP ${response.status}).`)
  }

  return response.json() as Promise<T>
}

export async function fetchProductPage(slug: string): Promise<{ product: ProductDetail; offers: SellerOffer[] }> {
  const path = `/api/products/${encodeURIComponent(slug)}`
  const [productResponse, offersResponse] = await Promise.all([
    fetchData<{ data: ProductDetail }>(path),
    fetchData<{ data: SellerOffer[] }>(`${path}/offers`),
  ])

  return { product: productResponse.data, offers: offersResponse.data }
}
