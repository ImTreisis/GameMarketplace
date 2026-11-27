import { useEffect, useState } from 'react'

type ApiHealth = {
  status: string
  application: string
  database: string
}

type ConnectionState =
  | { status: 'loading' }
  | { status: 'connected'; data: ApiHealth }
  | { status: 'error'; message: string }

function App() {
  const [connection, setConnection] = useState<ConnectionState>({ status: 'loading' })

  useEffect(() => {
    async function checkApi() {
      try {
        const response = await fetch('/api/health', {
          headers: { Accept: 'application/json' },
        })

        if (!response.ok) {
          throw new Error(`The API returned HTTP ${response.status}.`)
        }

        const data: ApiHealth = await response.json()
        setConnection({ status: 'connected', data })
      } catch (error) {
        setConnection({
          status: 'error',
          message: error instanceof Error ? error.message : 'The API could not be reached.',
        })
      }
    }

    void checkApi()
  }, [])

  return (
    <main className="page-shell">
      <header className="topline">
        <a className="brand" href="/" aria-label="PixelVault home">
          <span className="brand-mark">P</span>
          <span>PIXEL<span className="brand-accent">VAULT</span></span>
        </a>
        <span className="topline-note">DIGITAL GAMES · GREAT VALUE</span>
      </header>

      <section className="welcome-card" aria-labelledby="welcome-title">
        <p className="eyebrow">MILESTONE 1 · PROJECT SETUP</p>
        <h1 id="welcome-title">Your marketplace is taking shape.</h1>
        <p className="intro">
          This React page is checking the Laravel API. Laravel also checks PostgreSQL before it reports healthy.
        </p>

        <div className={`connection-panel connection-${connection.status}`} role="status" aria-live="polite">
          <span className="status-dot" aria-hidden="true" />
          {connection.status === 'loading' && <span>Checking the API and database…</span>}
          {connection.status === 'connected' && (
            <span>
              {connection.data.application} API and PostgreSQL connected
            </span>
          )}
          {connection.status === 'error' && (
            <span>Connection failed: {connection.message} Start Laravel and the local database, then refresh.</span>
          )}
        </div>

        <p className="next-step">Next: build the marketplace data model and seed its first products.</p>
      </section>

      <footer className="footer-note">A learning project built with React, Laravel, and PostgreSQL.</footer>
    </main>
  )
}

export default App
