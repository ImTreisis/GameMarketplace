import type { NavigationItem } from '../types/homepage'

type PlatformNavigationProps = {
  platforms: NavigationItem[]
  categories: NavigationItem[]
}

function PlatformNavigation({ platforms, categories }: PlatformNavigationProps) {
  return (
    <nav className="platform-navigation" aria-label="Shop by platform or category">
      <div className="platform-list" aria-label="Available platforms">
        {platforms.map((platform) => (
          <a className="platform-link" href={`/store?platform=${encodeURIComponent(platform.slug)}`} key={platform.slug}>{platform.name}</a>
        ))}
      </div>
      <div className="category-list">
        {categories.map((category) => (
          <a href={`/store?category=${encodeURIComponent(category.slug)}`} key={category.slug}>
            {category.name}
          </a>
        ))}
      </div>
    </nav>
  )
}

export default PlatformNavigation
