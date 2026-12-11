<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class CartService
{
    public function map(?int $userId = null): array
    {
        if ($userId === null) {
            $userId = Auth::id();
        }

        if ($userId === null) {
            $map = [];
            foreach ((array) session('cart', []) as $pid => $qty) {
                $pid = (int) $pid;
                $qty = (int) $qty;
                if ($pid > 0 && $qty > 0) {
                    $map[$pid] = $qty;
                }
            }
            return $map;
        }

        $cartId = Cart::where('user_id', $userId)->value('id');
        if ($cartId === null) {
            return [];
        }

        $map = [];
        foreach (CartItem::where('cart_id', $cartId)->orderBy('id')->get(['product_id', 'quantity']) as $item) {
            $map[(int) $item->product_id] = (int) $item->quantity;
        }
        return $map;
    }

    public function write(int $productId, int $qty): void
    {
        $userId = Auth::id();

        if ($qty < 1) {
            if ($userId === null) {
                $cart = (array) session('cart', []);
                unset($cart[$productId]);
                session(['cart' => $cart]);
                return;
            }
            $cartId = Cart::where('user_id', $userId)->value('id');
            if ($cartId !== null) {
                CartItem::where('cart_id', $cartId)->where('product_id', $productId)->delete();
            }
            return;
        }

        if ($userId === null) {
            $cart = (array) session('cart', []);
            $cart[$productId] = $qty;
            session(['cart' => $cart]);
            return;
        }

        $cart = Cart::firstOrCreate(['user_id' => $userId]);
        CartItem::updateOrCreate(
            ['cart_id' => $cart->id, 'product_id' => $productId],
            ['quantity' => $qty]
        );
    }

    /**
     * @return array{0: bool, 1: string}
     */
    public function setQty(int $productId, int $qty): array
    {
        $product = Product::active()->find($productId, ['id', 'name', 'stock']);
        if (!$product) {
            return [false, 'That treasure is no longer available.'];
        }
        if ($product->stock < 1) {
            return [false, $product->name . ' is sold out.'];
        }

        $max = (int) config('rockbottom.max_qty');
        $qty = max(0, min($max, $qty));
        $limited = false;
        if ($qty > $product->stock) {
            $qty = $product->stock;
            $limited = true;
        }
        $this->write($productId, $qty);
        if ($qty === 0) {
            return [true, $product->name . ' was removed from your bag.'];
        }
        return [true, $limited
            ? 'Only ' . $qty . ' of ' . $product->name . ' available — quantity adjusted.'
            : $product->name . ' is in your bag.'];
    }

    /**
     * @return array{0: bool, 1: string}
     */
    public function add(int $productId, int $qty): array
    {
        $product = Product::active()->find($productId, ['id', 'name', 'stock']);
        if (!$product) {
            return [false, 'That treasure is no longer available.'];
        }
        if ($product->stock < 1) {
            return [false, $product->name . ' is sold out.'];
        }

        $max = (int) config('rockbottom.max_qty');
        $qty = max(1, min($max, $qty));
        $map = $this->map();
        $current = (int) ($map[$productId] ?? 0);
        $target = min($product->stock, $max, $current + $qty);
        if ($target <= $current) {
            if ($current >= $max) {
                return [false, 'You can have up to ' . $max . ' of ' . $product->name . ' in one order.'];
            }
            return [false, 'Only ' . $product->stock . ' of ' . $product->name . ' ' . ($product->stock === 1 ? 'is' : 'are') . ' left in stock.'];
        }
        $this->write($productId, $target);
        return [true, $product->name . ' was added to your bag.'];
    }

    public function remove(int $productId): void
    {
        $this->write($productId, 0);
    }

    public function mergeGuestCart(int $userId): void
    {
        $guest = (array) session('cart', []);
        session()->forget('cart');
        if ($guest === []) {
            return;
        }

        $max = (int) config('rockbottom.max_qty');
        foreach ($guest as $pid => $qty) {
            $pid = (int) $pid;
            $qty = (int) $qty;
            if ($pid < 1 || $qty < 1) {
                continue;
            }
            $stock = Product::active()->whereKey($pid)->value('stock');
            if ($stock === null || (int) $stock < 1) {
                continue;
            }
            $map = $this->map($userId);
            $current = (int) ($map[$pid] ?? 0);
            $target = min((int) $stock, $max, $current + $qty);
            $this->write($pid, $target);
        }
    }

    public function rows(): array
    {
        $map = $this->map();
        if ($map === []) {
            return [];
        }

        $products = Product::active()
            ->with('category:id,name,slug')
            ->whereIn('id', array_keys($map))
            ->get()
            ->keyBy('id');

        $rows = [];
        $max = (int) config('rockbottom.max_qty');
        foreach ($map as $pid => $requested) {
            $product = $products->get($pid);
            if (!$product) {
                continue;
            }
            $qty = min((int) $requested, $product->stock, $max);
            $rows[] = [
                'id' => (int) $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => (float) $product->price,
                'stock' => (int) $product->stock,
                'image' => $product->image,
                'category' => $product->category?->name ?? 'Collectible',
                'category_slug' => $product->category?->slug,
                'requested_qty' => (int) $requested,
                'qty' => $qty,
                'line_total' => round($qty * (float) $product->price, 2),
            ];
        }
        return $rows;
    }

    public function count(): int
    {
        return array_sum(array_map(static fn (array $row): int => (int) $row['qty'], $this->rows()));
    }

    public function totals(): array
    {
        $rows = $this->rows();
        $subtotal = round(array_sum(array_column($rows, 'line_total')), 2);
        $threshold = (float) config('rockbottom.free_shipping_at');
        $shipping = ($subtotal > 0 && $subtotal < $threshold) ? (float) config('rockbottom.shipping_fee') : 0.00;

        return [
            'rows' => $rows,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => round($subtotal + $shipping, 2),
        ];
    }

    public function clear(): void
    {
        $userId = Auth::id();
        if ($userId !== null) {
            $cartId = Cart::where('user_id', $userId)->value('id');
            if ($cartId !== null) {
                CartItem::where('cart_id', $cartId)->delete();
            }
        }
        session()->forget('cart');
    }
}
