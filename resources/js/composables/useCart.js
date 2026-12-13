import { router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

/**
 * The one way the customer pages add a menu to the cart. The server answers
 * with a redirect back, so the shared `cart` prop refreshes for every listener
 * (cart drawer, "Lihat Pesanan" bar, chat widget).
 */
export function useCart() {
  /**
   * @param {number} menuId
   * @param {number} quantity
   * @param {{ onSuccess?: Function, onError?: Function, onFinish?: Function }} callbacks
   */
  function addToCart(menuId, quantity = 1, { onSuccess, onError, onFinish } = {}) {
    router.post(route('cart.add'), {
      menu_id: menuId,
      quantity,
    }, {
      preserveScroll: true,
      onSuccess,
      onError,
      onFinish,
    })
  }

  return { addToCart }
}
