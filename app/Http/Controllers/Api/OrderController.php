<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // Customer: place a new order
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $order = DB::transaction(function () use ($request) {
            $total = 0;
            $lineItems = [];

            foreach ($request->items as $line) {
                $menuItem = MenuItem::findOrFail($line['menu_item_id']);
                $lineTotal = $menuItem->price * $line['quantity'];
                $total += $lineTotal;

                $lineItems[] = [
                    'menu_item_id' => $menuItem->id,
                    'item_name' => $menuItem->name,
                    'price' => $menuItem->price,
                    'quantity' => $line['quantity'],
                ];
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'total' => $total,
                'status' => 'pending',
                'notes' => $request->notes,
            ]);

            foreach ($lineItems as $item) {
                $order->items()->create($item);
            }

            return $order;
        });

        return response()->json($order->load('items'), 201);
    }

    // Customer: my order history
    public function myOrders(Request $request)
    {
        $orders = Order::with('items')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    // Admin: all orders
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $orders = Order::with(['items', 'user'])->orderBy('created_at', 'desc')->get();
        return response()->json($orders);
    }

    // Admin: update order status
    public function updateStatus(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'status' => 'required|in:pending,preparing,delivered,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);
        return response()->json($order);
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user() || !$request->user()->is_admin) {
            abort(403, 'Admins only');
        }
    }
}