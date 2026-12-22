<?php
namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

final class ShoppingBag
{
    public function shopper(Session $session): string
    {
        if (! $session->has('shopper')) {
            $session->put('shopper', Str::random(40));
        }
        return $session->get('shopper');
    }

    public function items(Session $session): array
    {
        $cart = $session->get('bag', []);
        return Product::whereIn('id', array_keys($cart))->orderBy('id')->get()->map(fn ($product) => [
            'id'=>$product->id, 'name'=>$product->name, 'image'=>$product->image,
            'slug'=>$product->slug, 'price'=>$product->price, 'quantity'=>(int) $cart[$product->id],
        ])->all();
    }

    public function total(array $items): int
    {
        return array_sum(array_map(fn ($item) => $item['price']*$item['quantity'], $items));
    }

    public function change(Session $session, int $id, int $quantity, bool $increment = false): void
    {
        $bag = $session->get('bag', []);
        $quantity = min(10, $quantity + ($increment ? ($bag[$id] ?? 0) : 0));
        if ($quantity > 0) {
            $bag[$id] = $quantity;
        } else {
            unset($bag[$id]);
        }
        $session->put('bag', $bag);
        $session->put('checkout_token', Str::random(40));
    }
}
