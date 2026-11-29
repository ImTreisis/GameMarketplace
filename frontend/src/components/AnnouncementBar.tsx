type AnnouncementBarProps = {
  message: string | null
}

function AnnouncementBar({ message }: AnnouncementBarProps) {
  if (!message) return null

  return (
    <div className="announcement-bar">
      <span>{message}</span>
      <a href="/#section-best-sellers">Explore offers <span aria-hidden="true">→</span></a>
    </div>
  )
}

export default AnnouncementBar
