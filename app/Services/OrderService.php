<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(private CartService $cart)
    {
    }

    public function place(User $user, string $phone, string $address, ?string $notes): Order
    {
        return DB::transaction(function () use ($user, $phone, $address, $notes) {
            // Lock the cart row so a duplicate submit cannot read the same
            // cart twice before either request clears it.
            $cartId = Cart::where('user_id', $user->id)->lockForUpdate()->value('id');
            $map = $this->cart->map($user->id);
            if ($map === []) {
                throw new RuntimeException('Your bag is empty.');
            }
            $locked = Product::whereIn('id', array_keys($map))
                ->where('active', 1)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($locked->count() !== count($map)) {
                throw new RuntimeException('One of your treasures is no longer available. Please review your bag.');
            }

            $maxQty = (int) config('rockbottom.max_qty');
            $lines = [];
            $subtotal = 0.0;
            foreach ($map as $pid => $wanted) {
                $product = $locked->get($pid);
                $qty = min((int) $wanted, $maxQty);
                if ($qty < 1 || $product->stock < 1) {
                    throw new RuntimeException($product->name . ' is sold out. Remove it from your bag to continue.');
                }
                if ($qty > $product->stock) {
                    throw new RuntimeException('Only ' . $product->stock . ' of ' . $product->name . ' remain. Please update your bag.');
                }
                $price = (float) $product->price;
                $lineTotal = round($price * $qty, 2);
                $subtotal += $lineTotal;
                $lines[] = [
                    'id' => (int) $product->id,
                    'name' => (string) $product->name,
                    'price' => $price,
                    'qty' => $qty,
                    'total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $threshold = (float) config('rockbottom.free_shipping_at');
            $shipping = $subtotal < $threshold ? (float) config('rockbottom.shipping_fee') : 0.00;
            $total = round($subtotal + $shipping, 2);

            $order = Order::create([
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'shipping_fee' => $shipping,
                'total' => $total,
                'status' => 'Pending',
                'payment_method' => 'Cash on Delivery',
                'shipping_address' => $address,
                'contact_phone' => $phone,
                'notes' => $notes !== '' ? $notes : null,
            ]);

            foreach ($lines as $line) {
                $affected = DB::table('products')
                    ->where('id', $line['id'])
                    ->where('stock', '>=', $line['qty'])
                    ->decrement('stock', $line['qty']);
                if ($affected !== 1) {
                    throw new RuntimeException('Stock changed while you were checking out. Please review your bag.');
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['id'],
                    'product_name' => $line['name'],
                    'unit_price' => $line['price'],
                    'quantity' => $line['qty'],
                    'line_total' => $line['total'],
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'method' => 'Cash on Delivery',
                'amount' => $total,
                'status' => 'Pending',
            ]);

            $cartId = Cart::where('user_id', $user->id)->value('id');
            if ($cartId !== null) {
                CartItem::where('cart_id', $cartId)->delete();
            }
            $user->forceFill(['phone' => $phone, 'address' => $address])->save();

            session()->forget('cart');

            return $order;
        });
    }

    /**
     * @return array{0: bool, 1: string}
     */
    public function changeStatus(Order $order, string $status): array
    {
        if (!in_array($status, config('rockbottom.order_statuses'), true)) {
            return [false, 'Unknown order status.'];
        }

        $allowed = [
            'Pending' => ['Pending', 'Processing', 'Cancelled'],
            'Processing' => ['Processing', 'Shipped', 'Cancelled'],
            'Shipped' => ['Shipped', 'Delivered'],
            'Delivered' => ['Delivered'],
            'Cancelled' => ['Cancelled'],
        ];

        try {
            return DB::transaction(function () use ($order, $status, $allowed) {
                $locked = Order::lockForUpdate()->find($order->id);
                if (!$locked) {
                    return [false, 'Order not found.'];
                }
                $current = (string) $locked->status;
                if ($current === $status) {
                    return [true, 'No status change needed.'];
                }
                if (!in_array($status, $allowed[$current] ?? [], true)) {
                    return [false, 'An order marked ' . $current . ' cannot move to ' . $status . '.'];
                }

                if ($status === 'Cancelled') {
                    DB::update(
                        'UPDATE products p
                         JOIN order_items oi ON oi.product_id = p.id
                         SET p.stock = p.stock + oi.quantity
                         WHERE oi.order_id = ?',
                        [$locked->id]
                    );
                    $locked->payments()->update(['status' => 'Cancelled']);
                }
                if ($status === 'Delivered') {
                    $locked->payments()->update(['status' => 'Paid']);
                }

                $locked->status = $status;
                $locked->save();

                return [true, 'Order ' . rb_order_no($locked->id) . ' is now ' . $status . '.'];
            });
        } catch (\Throwable $e) {
            report($e);
            return [false, 'The order status could not be updated. Please try again.'];
        }
    }
}
