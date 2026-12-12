<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $sellerId = $request->user()->id;
        $own = fn() => Review::whereHas('product', fn($q) => $q->where('user_id', $sellerId));

        $query = $own()->with(['user:id,name', 'product:id,name']);

        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        $perRating = $own()->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');

        $reviews = $query->latest()->paginate(15);
        $reviews->getCollection()->transform(fn(Review $review) => [
            'id' => $review->id,
            'buyer' => $review->user?->name,
            'product_id' => $review->product_id,
            'product_name' => $review->product?->name,
            'order_id' => $review->order_id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'reply' => $review->reply,
            'replied_at' => $review->replied_at,
            'created_at' => $review->created_at,
        ]);

        return response()->json([
            'success' => true,
            'stats' => [
                'total' => (int) $perRating->sum(),
                'average' => (float) ($own()->avg('rating') ?? 0),
                'per_rating' => collect(range(5, 1))->mapWithKeys(fn($star) => [$star => (int) ($perRating[$star] ?? 0)]),
            ],
            'products' => $request->user()->products()->withCount('reviews')->get(['id', 'name'])
                ->map(fn($product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'reviews_count' => $product->reviews_count,
                ])->values(),
            'data' => $reviews,
        ]);
    }

    public function reply(Request $request, Review $review)
    {
        if ($review->product->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate(['reply' => 'required|string|max:500']);
        $review->update($validated + ['replied_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Balasan disimpan',
            'data' => ['id' => $review->id, 'reply' => $review->reply, 'replied_at' => $review->replied_at],
        ]);
    }
}
