<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $order = Order::create([
            'total' => 0,
            'status' => 'pending'
        ]);

        $total = 0;

        foreach ($request->items as $item) {
            $product = Product::findOrFail($item['product_id']);

            $price = $product->price;
            $total += $price * $item['quantity'];

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'price' => $price
            ]);
        }

        $order->update(['total' => $total]);

        return response()->json($order);
    }

    public function index(Request $request)
    {
        // 'items' is the correct relation name in Order model
        $orders = Order::with('items.product')->get();

        return response()->json($orders);
    }
}
