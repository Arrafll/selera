<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\CurrentRestaurant;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
    ) {}

    public function store(Request $request)
    {
        // Codes are stored upper-case.
        if (is_string($request->input('voucher_code'))) {
            $request->merge(['voucher_code' => strtoupper(trim($request->input('voucher_code')))]);
        }

        // Prices are NOT taken from the request: OrderService reads them from the
        // database, for menus of the table session's restaurant only.
        $validatedData = $request->validate([
            'customer_name'  => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'notes'          => 'nullable|string|max:500',
            'voucher_code'   => [
                'nullable', 'string', 'max:50',
                Rule::exists('vouchers', 'code')->where('restaurant_id', app(CurrentRestaurant::class)->id()),
            ],
        ], [
            'voucher_code.exists' => 'Kode voucher tidak berlaku di restoran ini.',
        ]);

        $tableContext = $request->session()->get('table');

        try {
            $order = $this->orderService->createOrder($validatedData, $tableContext);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        // Pass table context via session flash for the success page
        return redirect()
            ->route('order.success', $order->public_id)
            ->with('table_context', $tableContext);
    }

    public function success(Order $order)
    {
        $order->load('items.menu');

        // Get table context from flash or session
        $tableContext = session('table_context') ?? session('table');

        // If we have a table ID, fetch the QR token from database
        if ($tableContext && isset($tableContext['id'])) {
            $table = \App\Models\RestaurantTable::find($tableContext['id']);
            if ($table) {
                $tableContext['qr_token'] = $table->qr_token;
            }
        }

        return Inertia::render('OrderSuccess', [
            'order' => $order,
            'table' => $tableContext,
        ]);
    }
}
