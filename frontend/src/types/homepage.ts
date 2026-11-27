export type NavigationItem = {
  name: string
  slug: string
}

export type HomepageBanner = {
  id: number
  headline: string
  subheading: string | null
  image_url: string
  target_url: string | null
}

export type MarketplaceProduct = {
  id: number
  name: string
  slug: string
  description: string
  image_url: string | null
  rating: string | null
  rating_count: number
  category: NavigationItem
  platforms: NavigationItem[]
  offer: {
    id: number
    seller: string
    region: string
    price: string
    original_price: string | null
    currency: string
    discount_percent: number
    available_keys: number
  }
}

export type HomepageSection = {
  id: number
  slug: string
  type: string
  title: string
  items: Array<HomepageBanner | MarketplaceProduct>
}

export type HomepageData = {
  announcement: string | null
  navigation: {
    platforms: NavigationItem[]
    categories: NavigationItem[]
  }
  sections: HomepageSection[]
}
