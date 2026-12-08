<?php

namespace App\Services;

use App\Models\Order;
use App\Models\CartItem;
use App\Models\Voucher;
use App\Events\NewOrderCreated;
use App\Support\CurrentRestaurant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Places the order of a table session. Everything that decides the amount
     * is read from the database here: menu prices, availability and the
     * voucher. Nothing about prices comes from the client.
     *
     * @throws ValidationException when the voucher no longer applies
     * @throws \Exception when the cart is empty or holds a menu that cannot be ordered
     */
    public function createOrder(array $validatedData, ?array $tableContext): Order
    {
        $sessionId = $tableContext['session_id'] ?? null;
        $restaurantId = app(CurrentRestaurant::class)->id();

        $order = DB::transaction(function () use ($validatedData, $tableContext, $sessionId, $restaurantId) {
            $cartItems = $sessionId
                ? CartItem::with('menu:id,name,price,is_available,restaurant_id')->where('session_id', $sessionId)->get()
                : collect();

            if ($cartItems->isEmpty()) {
                throw new \Exception('Keranjang kosong.');
            }

            // A menu deleted, made unavailable, or (defensively) of another
            // restaurant since it was added to the cart cannot be ordered.
            foreach ($cartItems as $item) {
                if (! $item->menu || ! $item->menu->is_available || (int) $item->menu->restaurant_id !== $restaurantId) {
                    throw new \Exception('Ada menu di keranjang yang sudah tidak tersedia. Hapus menu tersebut lalu pesan lagi.');
                }
            }

            $subtotal = $cartItems->sum(fn ($item) => $item->menu->price * $item->quantity);

            $discountAmount = 0;
            $voucherCode    = null;

            if (! empty($validatedData['voucher_code'])) {
                // Locked so two orders cannot both take the last use.
                $voucher = Voucher::where('restaurant_id', $restaurantId)
                    ->where('code', strtoupper($validatedData['voucher_code']))
                    ->lockForUpdate()
                    ->first();

                // Applied earlier, but it may have expired or run out since.
                if (! $voucher || ! $voucher->isValid($subtotal)) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Voucher sudah tidak berlaku untuk pesanan ini.',
                    ]);
                }

                $discountAmount = $voucher->calculateDiscount($subtotal);
                $voucherCode    = $voucher->code;
                $voucher->increment('used_count');
            }

            $total = max(0, $subtotal - $discountAmount);

            $order = Order::create([
                'table_id'         => $tableContext['id'] ?? null,
                'table_session_id' => $sessionId,
                'customer_name'    => $validatedData['customer_name'],
                'customer_phone'   => $validatedData['customer_phone'],
                'notes'            => $validatedData['notes'] ?? null,
                'voucher_code'     => $voucherCode,
                'discount_amount'  => $discountAmount,
                'total_price'      => $total,
                'status'           => 'dipesan',
            ]);

            foreach ($cartItems as $item) {
                $order->items()->create([
                    'menu_id'  => $item->menu_id,
                    'quantity' => $item->quantity,
                    'price'    => (float) $item->menu->price,
                ]);
            }

            // Clear DB cart for this session
            CartItem::where('session_id', $sessionId)->delete();

            return $order;
        });

        // Broadcast new order event to admin (after commit, so it is never for a rolled-back order)
        try {
            broadcast(new NewOrderCreated($order));
            Log::info('Order broadcast event dispatched', ['order_id' => $order->id]);
        } catch (\Exception $e) {
            Log::error('Failed to broadcast order event', ['error' => $e->getMessage()]);
        }

        return $order;
    }
}
