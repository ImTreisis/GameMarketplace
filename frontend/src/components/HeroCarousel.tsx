import { useState } from 'react'
import type { HomepageBanner } from '../types/homepage'

type HeroCarouselProps = {
  banners: HomepageBanner[]
}

function HeroCarousel({ banners }: HeroCarouselProps) {
  const [activeIndex, setActiveIndex] = useState(0)

  if (banners.length === 0) return null

  const activeBanner = banners[activeIndex % banners.length]
  const move = (direction: number) => {
    setActiveIndex((current) => (current + direction + banners.length) % banners.length)
  }

  return (
    <section className="hero-wrap" aria-label="Featured promotions">
      <div className="hero-carousel">
        <img className="hero-image" src={activeBanner.image_url} alt="" />
        <div className="hero-shade" />
        <div className="hero-copy" key={activeBanner.id}>
          <p className="eyebrow">FEATURED THIS WEEK</p>
          <h1>{activeBanner.headline}</h1>
          {activeBanner.subheading && <p>{activeBanner.subheading}</p>}
          <a className="hero-cta" href={activeBanner.target_url ?? '#section-best-sellers'}>
            Explore the collection <span aria-hidden="true">→</span>
          </a>
        </div>
        <div className="hero-controls">
          <span className="hero-counter">{String((activeIndex % banners.length) + 1).padStart(2, '0')} / {String(banners.length).padStart(2, '0')}</span>
          <button aria-label="Previous promotion" onClick={() => move(-1)} type="button">‹</button>
          <button aria-label="Next promotion" onClick={() => move(1)} type="button">›</button>
        </div>
      </div>
    </section>
  )
}

export default HeroCarousel
