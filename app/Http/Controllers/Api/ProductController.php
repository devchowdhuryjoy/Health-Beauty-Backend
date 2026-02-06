<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // 🔹 GET ALL PRODUCTS
    public function index(Request $request)
    {
        $products = Product::with('offer')->get()->map(function ($product) {

            $finalPrice = $product->price;

            if (
                $product->offer &&
                $product->offer->is_active &&
                now()->between(
                    $product->offer->start_date,
                    $product->offer->end_date
                )
            ) {
                if ($product->offer->type === 'percentage') {
                    $finalPrice -= ($product->price * $product->offer->value) / 100;
                } else {
                    $finalPrice -= $product->offer->value;
                }
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                // ✅ full image url
                'image' => $product->image
                    ? url('storage/' . $product->image)
                    : null,
                'original_price' => $product->price,
                'final_price' => number_format($finalPrice, 2),
                'offer' => $product->offer
            ];
        });

        return response()->json($products);
    }

    // 🔹 CREATE PRODUCT (IMAGE FIXED)
    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string',
            'price'    => 'required|numeric',
            'category' => 'required|string',
            'image'    => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // ✅ image upload
        $imagePath = $request->file('image')->store('products', 'public');

        $product = Product::create([
            'name'     => $request->name,
            'price'    => $request->price,
            'category' => $request->category,
            'image'    => $imagePath,
        ]);

        return response()->json([
            'message' => 'Product created successfully',
            'product' => $product
        ], 201);
    }
}
