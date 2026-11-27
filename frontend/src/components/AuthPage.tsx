import { useState, type FormEvent } from 'react'
import { login, register } from '../services/auth'

type AuthPageProps = { mode: 'login' | 'register' }

function redirectAfterAuth(): void {
  const requested = new URLSearchParams(window.location.search).get('redirect')
  window.location.assign(requested?.startsWith('/') && !requested.startsWith('//') ? requested : '/account')
}

function AuthPage({ mode }: AuthPageProps) {
  const isRegister = mode === 'register'
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [error, setError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setError('')
    setIsSubmitting(true)

    try {
      if (isRegister) await register(name, email, password, confirmation)
      else await login(email, password)
      redirectAfterAuth()
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : 'Please try again.')
      setIsSubmitting(false)
    }
  }

  return (
    <main className="account-page">
      <section className="account-card" aria-labelledby="auth-heading">
        <a className="account-brand" href="/" aria-label="PixelVault home"><span className="brand-mark">P</span> PIXEL<span>VAULT</span></a>
        <p className="section-kicker">YOUR PIXELVAULT ACCOUNT</p>
        <h1 id="auth-heading">{isRegister ? 'Create your account' : 'Welcome back'}</h1>
        <p className="account-intro">{isRegister ? 'Join PixelVault to keep your game purchases together.' : 'Sign in to view your account and purchases.'}</p>
        <form className="account-form" onSubmit={submit}>
          {isRegister && <label>Full name<input autoComplete="name" maxLength={100} onChange={(event) => setName(event.target.value)} required value={name} /></label>}
          <label>Email address<input autoComplete="email" onChange={(event) => setEmail(event.target.value)} required type="email" value={email} /></label>
          <label>Password<input autoComplete={isRegister ? 'new-password' : 'current-password'} minLength={8} onChange={(event) => setPassword(event.target.value)} required type="password" value={password} /></label>
          {isRegister && <label>Confirm password<input autoComplete="new-password" minLength={8} onChange={(event) => setConfirmation(event.target.value)} required type="password" value={confirmation} /></label>}
          {error && <p className="form-error" role="alert">{error}</p>}
          <button className="account-submit" disabled={isSubmitting} type="submit">{isSubmitting ? 'Please wait…' : isRegister ? 'Create account' : 'Sign in'}</button>
        </form>
        <p className="account-switch">{isRegister ? 'Already have an account?' : 'New to PixelVault?'} <a href={isRegister ? '/login' : '/register'}>{isRegister ? 'Sign in' : 'Create an account'}</a></p>
        <a className="account-back" href="/">← Back to the marketplace</a>
      </section>
    </main>
  )
}

export default AuthPage
