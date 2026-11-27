import { useEffect, useState } from 'react'
import SiteFooter from './SiteFooter'
import { currentUser, logout, type AccountUser } from '../services/auth'

function AccountPage() {
  const [user, setUser] = useState<AccountUser | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    currentUser()
      .then(setUser)
      .catch(() => window.location.replace(`/login?redirect=${encodeURIComponent('/account')}`))
  }, [])

  async function signOut() {
    setError('')
    try {
      await logout()
      window.location.assign('/')
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : 'Could not sign out.')
    }
  }

  return (
    <div className="store-shell">
      <header className="account-topbar"><a className="brand" href="/" aria-label="PixelVault home"><span className="brand-mark">P</span><span className="brand-word">PIXEL<span>VAULT</span></span></a><a href="/">Back to marketplace</a></header>
      <main className="account-content">
        <p className="section-kicker">YOUR PIXELVAULT ACCOUNT</p>
        <h1>Account overview</h1>
        {user ? <section className="account-profile"><span className="profile-avatar" aria-hidden="true">{user.name.slice(0, 1).toUpperCase()}</span><div><h2>{user.name}</h2><p>{user.email}</p></div></section> : <p role="status">Loading your account…</p>}
        {error && <p className="form-error" role="alert">{error}</p>}
        {user && <button className="account-signout" onClick={signOut} type="button">Sign out</button>}
        <p className="account-note">Your orders and saved games will appear here as those features are added.</p>
      </main>
      <SiteFooter />
    </div>
  )
}

export default AccountPage
