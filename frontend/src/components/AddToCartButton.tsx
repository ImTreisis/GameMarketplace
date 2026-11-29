import { useState } from 'react'
import { ApiRequestError } from '../services/api'
import { addCartItem } from '../services/cart'

type AddToCartButtonProps = {
  offerId: number
  className: string
  disabled?: boolean
}

function AddToCartButton({ offerId, className, disabled = false }: AddToCartButtonProps) {
  const [isAdding, setIsAdding] = useState(false)
  const [message, setMessage] = useState('')

  async function add(): Promise<void> {
    setIsAdding(true)
    setMessage('')

    try {
      await addCartItem(offerId)
      setMessage('Added to your cart.')
    } catch (error) {
      if (error instanceof ApiRequestError && error.status === 401) {
        const returnPath = `${window.location.pathname}${window.location.search}`
        window.location.assign(`/login?redirect=${encodeURIComponent(returnPath)}`)
        return
      }

      setMessage(error instanceof Error ? error.message : 'Could not add this offer to your cart.')
    } finally {
      setIsAdding(false)
    }
  }

  return (
    <div className="add-to-cart-control">
      <button className={className} disabled={disabled || isAdding} onClick={add} type="button">
        {isAdding ? 'ADDING…' : 'ADD TO CART'}
      </button>
      <span className="cart-action-message" aria-live="polite" role="status">{message}</span>
    </div>
  )
}

export default AddToCartButton
