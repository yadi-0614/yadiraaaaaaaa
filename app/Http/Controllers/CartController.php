<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Muestra la vista completa del carrito.
     */
    public function index()
    {
        $cart = session()->get('cart', []);
        $items = [];
        $total = 0;

        if (!empty($cart)) {
            $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
            foreach ($cart as $productId => $qty) {
                if ($products->has($productId)) {
                    $product = $products[$productId];
                    $subtotal = $product->price * $qty;
                    $total += $subtotal;
                    $items[] = [
                        'id' => $product->id,
                        'name' => $product->name,
                        'price' => $product->price,
                        'image' => $product->image,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                    ];
                }
            }
        }

        return view('cart.index', compact('items', 'total'));
    }

    /**
     * Add a product to the session cart.
     */
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty' => 'nullable|integer|min:1|max:99',
        ]);

        $productId = $request->input('product_id');
        $qty = (int) $request->input('qty', 1);
        $cart = session()->get('cart', []);

        if (isset($cart[$productId])) {
            $cart[$productId] += $qty;
        } else {
            $cart[$productId] = $qty;
        }

        session()->put('cart', $cart);

        $totalCount = array_sum($cart);
        $product = Product::find($productId);

        return response()->json([
            'success' => true,
            'count' => $totalCount,
            'name' => $product ? $product->name : '',
            'message' => 'Producto añadido al carrito.',
        ]);
    }

    /**
     * Return the current cart item count.
     */
    public function count()
    {
        $cart = session()->get('cart', []);
        return response()->json(['count' => array_sum($cart)]);
    }

    /**
     * Return full cart details for the dropdown panel.
     */
    public function items()
    {
        $cart = session()->get('cart', []);
        $total = 0;
        $items = [];

        if (!empty($cart)) {
            $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
            foreach ($cart as $productId => $qty) {
                if ($products->has($productId)) {
                    $product = $products[$productId];
                    $subtotal = $product->price * $qty;
                    $total += $subtotal;
                    $items[] = [
                        'id' => $product->id,
                        'name' => $product->name,
                        'price' => $product->price,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                    ];
                }
            }
        }

        return response()->json([
            'items' => $items,
            'total' => $total,
            'count' => array_sum($cart),
        ]);
    }

    /**
     * Actualiza la cantidad de un producto en el carrito.
     */
    public function update(Request $request, $productId)
    {
        $request->validate([
            'qty' => 'required|integer|min:1|max:99',
        ]);

        $cart = session()->get('cart', []);

        if (!isset($cart[$productId])) {
            return response()->json(['success' => false, 'message' => 'Producto no encontrado en el carrito.'], 404);
        }

        $cart[$productId] = (int) $request->input('qty');
        session()->put('cart', $cart);

        $product = Product::find($productId);
        $subtotal = $product ? $product->price * $cart[$productId] : 0;
        $total = 0;

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
        foreach ($cart as $pid => $qty) {
            if ($products->has($pid)) {
                $total += $products[$pid]->price * $qty;
            }
        }

        return response()->json([
            'success' => true,
            'qty' => $cart[$productId],
            'subtotal' => $subtotal,
            'total' => $total,
            'count' => array_sum($cart),
        ]);
    }

    /**
     * Elimina un producto del carrito.
     */
    public function remove($productId)
    {
        $cart = session()->get('cart', []);
        unset($cart[$productId]);
        session()->put('cart', $cart);

        $total = 0;
        if (!empty($cart)) {
            $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
            foreach ($cart as $pid => $qty) {
                if ($products->has($pid)) {
                    $total += $products[$pid]->price * $qty;
                }
            }
        }

        return response()->json([
            'success' => true,
            'total' => $total,
            'count' => array_sum($cart),
        ]);
    }

    /**
     * Vacía completamente el carrito.
     */
    public function clear()
    {
        session()->forget('cart');

        return response()->json([
            'success' => true,
            'count' => 0,
            'total' => 0,
        ]);
    }

    /**
     * Procesa el checkout (simulado): vacía el carrito y redirige con mensaje.
     */
    public function checkout(Request $request)
    {
        session()->forget('cart');

        return redirect()->route('home')
            ->with('success', '¡Compra realizada con éxito! Gracias por tu pedido. 🎉');
    }
}
