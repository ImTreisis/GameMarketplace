function SiteFooter() {
  return (
    <footer className="site-footer">
      <a className="brand footer-brand" href="/" aria-label="PixelVault home">
        <span className="brand-mark" aria-hidden="true">P</span>
        <span className="brand-word">PIXEL<span>VAULT</span></span>
      </a>
      <p>Digital games, gift cards, and memberships for your next adventure.</p>
      <div className="footer-bottom">
        <span>© {new Date().getFullYear()} PixelVault Marketplace · Learning project</span>
        <span>Demo listings and sample digital keys</span>
      </div>
    </footer>
  )
}

export default SiteFooter
