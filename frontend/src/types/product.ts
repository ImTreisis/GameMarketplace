import type { NavigationItem } from './homepage'

export type ProductDetail = {
  id: number
  name: string
  slug: string
  description: string
  image_url: string | null
  rating: string | null
  rating_count: number
  release_date: string | null
  is_preorder: boolean
  category: NavigationItem
  platforms: NavigationItem[]
}

export type SellerOffer = {
  id: number
  seller: NavigationItem
  region: { name: string; code: string }
  price: string
  original_price: string | null
  currency: string
  discount_percent: number
  available_keys: number
}
