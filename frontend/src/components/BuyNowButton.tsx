import { useState } from 'react'
import { ApiRequestError } from '../services/api'
import { addCartItem } from '../services/cart'

type BuyNowButtonProps = {
  offerId: number
  className: string
}

function BuyNowButton({ offerId, className }: BuyNowButtonProps) {
  const [isLoading, setIsLoading] = useState(false)
  const [errorMessage, setErrorMessage] = useState('')

  async function buyNow(): Promise<void> {
    setIsLoading(true)
    setErrorMessage('')

    try {
      await addCartItem(offerId)
      window.location.assign('/checkout')
    } catch (error) {
      if (error instanceof ApiRequestError && error.status === 401) {
        const returnPath = `/checkout?add_offer=${offerId}`
        window.location.assign(`/login?redirect=${encodeURIComponent(returnPath)}`)
        return
      }

      setErrorMessage(error instanceof Error ? error.message : 'Could not start checkout for this offer.')
      setIsLoading(false)
    }
  }

  return (
    <div className="buy-now-control">
      <button className={className} disabled={isLoading} onClick={buyNow} type="button">{isLoading ? 'LOADING…' : 'BUY'}</button>
      <span className="buy-now-error" aria-live="polite" role="status">{errorMessage}</span>
    </div>
  )
}

export default BuyNowButton
