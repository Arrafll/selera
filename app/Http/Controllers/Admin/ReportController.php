<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index()
    {
        return Inertia::render('Admin/Report');
    }

    /** KPIs, trend, top menus and peak hours for the period. */
    public function summary(Request $request)
    {
        [$start, $end] = $this->range($request);

        return response()->json($this->reports->summary($start, $end));
    }

    /** Paginated, searchable transaction table. */
    public function transactions(Request $request)
    {
        [$start, $end] = $this->range($request);

        $request->validate(['search' => 'nullable|string|max:100']);

        $paginator = $this->reports->completedOrders($start, $end)
            ->with(['table:id,name', 'items.menu:id,name'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = $request->string('search')->toString();
                $q->where(function ($q) use ($term) {
                    $q->where('customer_name', 'like', "%{$term}%")
                        ->orWhere('customer_phone', 'like', "%{$term}%");
                    if (ctype_digit($term)) {
                        $q->orWhere('id', (int) $term);
                    }
                });
            })
            ->orderByDesc('created_at')
            ->paginate(10);

        return response()->json([
            'data'         => $paginator->getCollection()->map(fn (Order $o) => $this->row($o))->values(),
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'total'        => $paginator->total(),
        ]);
    }

    /** Full (unpaginated) data used to build the Excel export. */
    public function data(Request $request)
    {
        [$start, $end] = $this->range($request);

        $orders = $this->reports->completedOrders($start, $end)
            ->with(['table:id,name', 'items.menu:id,name,price'])
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'orders'        => $orders->map(fn (Order $o) => $this->row($o))->values(),
            'total_revenue' => (float) $orders->sum('total_price'),
            'total_orders'  => $orders->count(),
            'start_date'    => $start->format('d/m/Y'),
            'end_date'      => $end->format('d/m/Y'),
        ]);
    }

    private function range(Request $request): array
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ]);

        return ReportService::parseRange($request->input('start_date'), $request->input('end_date'));
    }

    private function row(Order $order): array
    {
        $itemsSummary = $order->items
            ->map(fn ($item) => ($item->menu?->name ?? 'Menu dihapus') . ' x' . $item->quantity)
            ->implode(', ');

        return [
            'id'              => $order->id,
            'customer_name'   => $order->customer_name,
            'customer_phone'  => $order->customer_phone ?? '-',
            'table'           => $order->table?->name ?? '-',
            'items'           => $itemsSummary ?: '-',
            'voucher_code'    => $order->voucher_code ?? '-',
            'discount_amount' => (float) $order->discount_amount,
            'total_price'     => (float) $order->total_price,
            'status'          => $order->status,
            'created_at'      => $order->created_at->format('d/m/Y H:i'),
        ];
    }
}
