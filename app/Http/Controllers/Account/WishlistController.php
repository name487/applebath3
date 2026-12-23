<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    /**
     * Replace the customer's wishlist with the list the website sends after each change,
     * keeping only products that exist and are shown on the site.
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['present', 'array', 'max:200'],
            'ids.*' => ['string', 'max:100'],
        ]);

        $shown = Product::active()->whereIn('slug', $data['ids'])->pluck('slug')->all();
        $ids = array_values(array_unique(array_intersect($data['ids'], $shown)));

        $request->user('customer')->forceFill(['wishlist' => $ids])->save();

        return response()->json(['ids' => $ids]);
    }
}
