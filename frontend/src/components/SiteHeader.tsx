import type { NavigationItem } from '../types/homepage'
import AnnouncementBar from './AnnouncementBar'
import PlatformNavigation from './PlatformNavigation'
import SearchBar from './SearchBar'

type SiteHeaderProps = {
  announcement: string | null
  platforms: NavigationItem[]
  categories: NavigationItem[]
}

function SiteHeader({ announcement, platforms, categories }: SiteHeaderProps) {
  return (
    <>
      <AnnouncementBar message={announcement} />
      <header className="site-header">
        <div className="header-main">
          <a className="brand" href="#home" aria-label="PixelVault home">
            <span className="brand-mark" aria-hidden="true">P</span>
            <span className="brand-word">PIXEL<span>VAULT</span></span>
          </a>
          <p className="brand-tagline">DIGITAL GAMES. GREAT VALUE.</p>
          <SearchBar />
          <div className="header-shortcuts" aria-label="Account and shopping tools">
            <a className="shortcut" href="/account" aria-label="Account"><span aria-hidden="true">♙</span><small>Account</small></a>
            <span className="shortcut"><span aria-hidden="true">♡</span><small>Wishlist</small></span>
            <a className="shortcut" href="/cart" aria-label="Shopping cart"><span aria-hidden="true">▣</span><small>Cart</small></a>
          </div>
        </div>
        <PlatformNavigation platforms={platforms} categories={categories} />
      </header>
    </>
  )
}

export default SiteHeader
