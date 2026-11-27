import type { NavigationItem } from '../types/homepage'

type PlatformNavigationProps = {
  platforms: NavigationItem[]
  categories: NavigationItem[]
}

function categoryAnchor(slug: string): string {
  if (slug === 'gift-cards' || slug === 'memberships') return `#section-${slug}`
  return '#section-best-sellers'
}

function PlatformNavigation({ platforms, categories }: PlatformNavigationProps) {
  return (
    <nav className="platform-navigation" aria-label="Shop by platform or category">
      <div className="platform-list" aria-label="Available platforms">
        {platforms.map((platform) => (
          <span className="platform-link" key={platform.slug}>{platform.name}</span>
        ))}
      </div>
      <div className="category-list">
        {categories.map((category) => (
          <a href={categoryAnchor(category.slug)} key={category.slug}>
            {category.name}
          </a>
        ))}
      </div>
    </nav>
  )
}

export default PlatformNavigation
