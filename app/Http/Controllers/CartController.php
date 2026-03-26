<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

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
            'message' => 'Producto anadido al carrito.',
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
     * Vacia completamente el carrito.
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
     * Procesa el checkout segun el metodo de pago seleccionado.
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:bank_transfer,stripe,paypal,mock_card',
            'mock_scenario' => 'required_if:payment_method,mock_card|in:success,expired,no_funds,stolen,lost,incorrect_cvc,procedure_error,incorrect_number,velocity_limit',

        ]);

        $paymentMethod = $request->input('payment_method');
        if (!$this->isPaymentMethodConfigured($paymentMethod)) {
            return redirect()->route('cart.index')
                ->with('error', 'El metodo seleccionado no esta disponible en este momento.');
        }

        $cartData = $this->buildCartData();
        if ($cartData['count'] === 0 || $cartData['total_cents'] <= 0) {
            return redirect()->route('cart.index')
                ->with('error', 'Tu carrito esta vacio.');
        }

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'provider' => $request->input('payment_method'),
            'status' => 'pending',
            'reference' => $this->generateReference(),
            'currency' => 'MXN',
            'amount_cents' => $cartData['total_cents'],
            'cart_snapshot' => $cartData['items'],
        ]);

        return match ($paymentMethod) {
            'bank_transfer' => $this->processBankTransfer($payment),
            'stripe' => $this->processStripe($request, $payment, $cartData['items']),
            'paypal' => $this->processPaypal($payment),
            'mock_card' => $this->processMockCard($request, $payment),
            default => redirect()->route('cart.index')->with('error', 'Metodo de pago no valido.'),

        };
    }

    public function stripeSuccess(Request $request, Payment $payment)
    {
        $this->ensurePaymentOwnership($request, $payment, 'stripe');

        if ($payment->status === 'paid') {
            return redirect()->route('cart.index')
                ->with('success', 'Pago Stripe confirmado. Referencia: ' . $payment->reference);
        }

        $sessionId = (string) $request->query('session_id');
        if ($sessionId === '') {
            return redirect()->route('cart.index')
                ->with('error', 'No se pudo validar el pago de Stripe.');
        }

        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            return redirect()->route('cart.index')
                ->with('error', 'Stripe no esta configurado.');
        }

        $response = Http::withToken($secret)
            ->get('https://api.stripe.com/v1/checkout/sessions/' . $sessionId);

        if (!$response->successful()) {
            $payment->update([
                'status' => 'failed',
                'provider_payload' => ['stripe_verify_error' => $response->json()],
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'Stripe no pudo confirmar el pago.');
        }

        $session = $response->json();
        $isPaid = ($session['payment_status'] ?? null) === 'paid';
        $matchesPayment = ($session['id'] ?? null) === $payment->provider_payment_id;

        if (!$isPaid || !$matchesPayment) {
            return redirect()->route('cart.index')
                ->with('error', 'El pago de Stripe aun no esta completado.');
        }

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'provider_payload' => ['stripe_session' => $session],
        ]);
        session()->forget('cart');

        return redirect()->route('cart.receipt', $payment)
            ->with('success', 'Pago Stripe confirmado. Referencia: ' . $payment->reference);
    }

    public function stripeCancel(Request $request, Payment $payment)
    {
        $this->ensurePaymentOwnership($request, $payment, 'stripe');

        if (in_array($payment->status, ['pending', 'requires_action'], true)) {
            $payment->update(['status' => 'cancelled']);
        }

        return redirect()->route('cart.index')
            ->with('error', 'Pago Stripe cancelado.');
    }

    public function paypalSuccess(Request $request, Payment $payment)
    {
        $this->ensurePaymentOwnership($request, $payment, 'paypal');

        if ($payment->status === 'paid') {
            return redirect()->route('cart.index')
                ->with('success', 'Pago PayPal confirmado. Referencia: ' . $payment->reference);
        }

        $paypalOrderId = (string) $request->query('token', '');
        if ($paypalOrderId === '' || $paypalOrderId !== $payment->provider_payment_id) {
            return redirect()->route('cart.index')
                ->with('error', 'No se pudo validar la orden de PayPal.');
        }

        $accessToken = $this->paypalAccessToken();
        if ($accessToken === null) {
            return redirect()->route('cart.index')
                ->with('error', 'PayPal no esta configurado correctamente.');
        }

        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');
        $captureResponse = Http::withToken($accessToken)
            ->post($baseUrl . '/v2/checkout/orders/' . $paypalOrderId . '/capture');

        if (!$captureResponse->successful()) {
            $payment->update([
                'status' => 'failed',
                'provider_payload' => ['paypal_capture_error' => $captureResponse->json()],
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'PayPal no pudo capturar el pago.');
        }

        $capture = $captureResponse->json();
        $status = $capture['status'] ?? null;

        if ($status !== 'COMPLETED') {
            return redirect()->route('cart.index')
                ->with('error', 'La orden de PayPal no se completo.');
        }

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'provider_payload' => ['paypal_capture' => $capture],
        ]);
        session()->forget('cart');

        return redirect()->route('cart.receipt', $payment)
            ->with('success', 'Pago PayPal confirmado. Referencia: ' . $payment->reference);
    }

    public function paypalCancel(Request $request, Payment $payment)
    {
        $this->ensurePaymentOwnership($request, $payment, 'paypal');

        if (in_array($payment->status, ['pending', 'requires_action'], true)) {
            $payment->update(['status' => 'cancelled']);
        }

        return redirect()->route('cart.index')
            ->with('error', 'Pago PayPal cancelado.');
    }

    private function processBankTransfer(Payment $payment)
    {
        $payment->update([
            'status' => 'pending_bank_transfer',
            'provider_payload' => [
                'bank_name' => config('services.bank_transfer.bank_name'),
                'account_holder' => config('services.bank_transfer.account_holder'),
                'clabe' => config('services.bank_transfer.clabe'),
            ],
        ]);

        session()->forget('cart');

        return redirect()->route('cart.receipt', $payment)
            ->with('success', 'Pedido generado. Referencia bancaria unica: ' . $payment->reference . '. Usa esta referencia al transferir.');
    }

    private function processStripe(Request $request, Payment $payment, array $items)
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            return redirect()->route('cart.index')
                ->with('error', 'Falta configurar STRIPE_SECRET en el archivo .env.');
        }

        // Stripe exige un monto minimo de 10.00 MXN en Checkout para esta cuenta.
        if ($payment->currency === 'MXN' && $payment->amount_cents < 1000) {
            $payment->update([
                'status' => 'failed',
                'provider_payload' => [
                    'stripe_error' => [
                        'error' => [
                            'code' => 'amount_too_small',
                            'message' => 'El total para pagar con Stripe debe ser al menos $10.00 MXN.',
                        ],
                    ],
                ],
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'Stripe requiere un total minimo de $10.00 MXN.');
        }

        $payload = $this->buildStripePayload($request, $payment, $items);
        $response = Http::withToken($secret)
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        if (!$response->successful()) {
            $stripeErrorMessage = (string) data_get($response->json(), 'error.message', '');

            $payment->update([
                'status' => 'failed',
                'provider_payload' => ['stripe_error' => $response->json()],
            ]);

            return redirect()->route('cart.index')
                ->with(
                    'error',
                    $stripeErrorMessage !== ''
                    ? 'No fue posible iniciar Stripe Checkout: ' . $stripeErrorMessage
                    : 'No fue posible iniciar Stripe Checkout.'
                );
        }

        $session = $response->json();
        $checkoutUrl = $session['url'] ?? null;
        if (!$checkoutUrl) {
            $payment->update([
                'status' => 'failed',
                'provider_payload' => ['stripe_invalid_response' => $session],
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'Stripe no devolvio una URL de pago valida.');
        }

        $payment->update([
            'status' => 'requires_action',
            'provider_payment_id' => $session['id'] ?? null,
            'provider_payload' => ['stripe_session' => $session],
        ]);

        return redirect()->away($checkoutUrl);
    }

    private function processPaypal(Payment $payment)
    {
        $accessToken = $this->paypalAccessToken();
        if ($accessToken === null) {
            return redirect()->route('cart.index')
                ->with('error', 'Falta configurar PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET.');
        }

        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');
        $amount = number_format($payment->amount_cents / 100, 2, '.', '');

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $payment->reference,
                    'description' => 'Compra en ' . config('app.name'),
                    'amount' => [
                        'currency_code' => $payment->currency,
                        'value' => $amount,
                    ],
                ],
            ],
            'application_context' => [
                'return_url' => route('cart.checkout.paypal.success', $payment),
                'cancel_url' => route('cart.checkout.paypal.cancel', $payment),
                'user_action' => 'PAY_NOW',
                'brand_name' => config('app.name', 'Tienda'),
            ],
        ];

        $createOrderResponse = Http::withToken($accessToken)
            ->post($baseUrl . '/v2/checkout/orders', $payload);

        if (!$createOrderResponse->successful()) {
            $payment->update([
                'status' => 'failed',
                'provider_payload' => ['paypal_order_error' => $createOrderResponse->json()],
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'No fue posible iniciar el pago con PayPal.');
        }

        $order = $createOrderResponse->json();
        $approvalUrl = collect($order['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;
        if (!$approvalUrl) {
            $payment->update([
                'status' => 'failed',
                'provider_payload' => ['paypal_invalid_response' => $order],
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'PayPal no devolvio una URL de aprobacion valida.');
        }

        $payment->update([
            'status' => 'requires_action',
            'provider_payment_id' => $order['id'] ?? null,
            'provider_payload' => ['paypal_order' => $order],
        ]);

        return redirect()->away($approvalUrl);
    }

    private function buildCartData(): array
    {
        $cart = session()->get('cart', []);
        $items = [];
        $totalCents = 0;

        if (!empty($cart)) {
            $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
            foreach ($cart as $productId => $qty) {
                if (!$products->has($productId)) {
                    continue;
                }

                $product = $products[$productId];
                $unitCents = (int) round(((float) $product->price) * 100);
                $lineTotal = $unitCents * (int) $qty;
                $totalCents += $lineTotal;

                $items[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'qty' => (int) $qty,
                    'unit_price_cents' => $unitCents,
                    'line_total_cents' => $lineTotal,
                ];
            }
        }

        return [
            'items' => $items,
            'count' => array_sum($cart),
            'total_cents' => $totalCents,
        ];
    }

    private function generateReference(): string
    {
        do {
            $reference = 'ORD-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
        } while (Payment::where('reference', $reference)->exists());

        return $reference;
    }

    private function buildStripePayload(Request $request, Payment $payment, array $items): array
    {
        $payload = [
            'mode' => 'payment',
            'success_url' => route('cart.checkout.stripe.success', $payment) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('cart.checkout.stripe.cancel', $payment),
            'metadata[payment_id]' => (string) $payment->id,
            'metadata[reference]' => $payment->reference,
        ];

        if ($request->user() && $request->user()->email) {
            $payload['customer_email'] = $request->user()->email;
        }

        foreach ($items as $index => $item) {
            $payload["line_items[{$index}][price_data][currency]"] = strtolower($payment->currency);
            $payload["line_items[{$index}][price_data][unit_amount]"] = $item['unit_price_cents'];
            $payload["line_items[{$index}][price_data][product_data][name]"] = Str::limit($item['name'], 120);
            $payload["line_items[{$index}][quantity]"] = $item['qty'];
        }

        return $payload;
    }

    private function paypalAccessToken(): ?string
    {
        $clientId = (string) config('services.paypal.client_id');
        $clientSecret = (string) config('services.paypal.client_secret');
        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');

        if ($clientId === '' || $clientSecret === '' || $baseUrl === '') {
            return null;
        }

        $response = Http::asForm()
            ->withBasicAuth($clientId, $clientSecret)
            ->post($baseUrl . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (!$response->successful()) {
            return null;
        }

        return $response->json('access_token');
    }

    private function ensurePaymentOwnership(Request $request, Payment $payment, string $provider): void
    {
        abort_if($payment->user_id !== $request->user()->id, 403);
        abort_if($payment->provider !== $provider, 404);
    }

    private function isPaymentMethodConfigured(string $method): bool
    {
        return match ($method) {
            'bank_transfer' => true,
            'stripe' => (string) config('services.stripe.secret', '') !== '',
            'paypal' => (string) config('services.paypal.client_id', '') !== ''
            && (string) config('services.paypal.client_secret', '') !== '',
            'mock_card' => true, // Siempre disponible para pruebas
            default => false,

        };
    }
    private function processMockCard(Request $request, Payment $payment)
    {
        $scenario = $request->input('mock_scenario');

        $scenarios = [
            'success' => [
                'status' => 'paid',
                'message' => '¡Pago simulado exitoso! Referencia: ' . $payment->reference,
                'msg_type' => 'success'
            ],
            'expired' => [
                'status' => 'failed',
                'error' => 'La tarjeta ha vencido (Tarjeta Vencida).',
                'msg_type' => 'error'
            ],
            'no_funds' => [
                'status' => 'failed',
                'error' => 'La tarjeta no tiene fondos (Fondos Insuficientes).',
                'msg_type' => 'error'
            ],
            'stolen' => [
                'status' => 'failed',
                'error' => 'Estamos rechazando su pago porque la tarjeta ha sido reportada por robo.',
                'msg_type' => 'error'
            ],
            'lost' => [
                'status' => 'failed',
                'error' => 'Estamos rechazando su pago porque la tarjeta ha sido reportada por pérdida.',
                'msg_type' => 'error'
            ],
            'incorrect_cvc' => [
                'status' => 'failed',
                'error' => 'El código CVC es incorrecto.',
                'msg_type' => 'error'
            ],
            'procedure_error' => [
                'status' => 'failed',
                'error' => 'Error de procedimiento en la transacción.',
                'msg_type' => 'error'
            ],
            'incorrect_number' => [
                'status' => 'failed',
                'error' => 'El número de tarjeta es incorrecto.',
                'msg_type' => 'error'
            ],
            'velocity_limit' => [
                'status' => 'failed',
                'error' => 'Se ha excedido el límite de velocidad por reporte o frecuencia.',
                'msg_type' => 'error'
            ],
        ];

        $outcome = $scenarios[$scenario] ?? $scenarios['procedure_error'];

        $payment->update([
            'status' => $outcome['status'],
            'provider_payload' => array_merge($payment->provider_payload ?? [], [
                'mock_scenario' => $scenario,
                'mock_error' => $outcome['error'] ?? null
            ]),
            'paid_at' => $outcome['status'] === 'paid' ? now() : null
        ]);

        if ($outcome['status'] === 'paid') {
            session()->forget('cart');
            return redirect()->route('cart.receipt', $payment)->with('success', $outcome['message']);
        }

        return redirect()->route('cart.index')->with('error', $outcome['error']);
    }

    /**
     * Muestra el recibo de pago.
     */
    public function receipt(Request $request, Payment $payment)
    {
        // Asegurar que el usuario es dueño del pago
        abort_if($payment->user_id !== $request->user()->id, 403);

        return view('cart.receipt', compact('payment'));
    }
}

