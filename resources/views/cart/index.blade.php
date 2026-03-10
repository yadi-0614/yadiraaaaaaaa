@extends('layouts.app')

@section('content')
    @php
        $stripeEnabled = filled(config('services.stripe.secret'));
        $paypalEnabled = filled(config('services.paypal.client_id')) && filled(config('services.paypal.client_secret'));
        $defaultMethod = $stripeEnabled ? 'stripe' : ($paypalEnabled ? 'paypal' : 'bank_transfer');
    @endphp

    {{-- ===== HERO ===== --}}
    <section class="cart-hero">
        <div class="container">
            <div class="cart-hero__inner">
                <div class="cart-hero__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none"
                        stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1" />
                        <circle cx="20" cy="21" r="1" />
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                    </svg>
                </div>
                <div>
                    <h1 class="cart-hero__title">Mi Carrito</h1>
                    <p class="cart-hero__sub">Revisa y gestiona tus productos seleccionados</p>
                </div>
            </div>
        </div>
    </section>

    <div class="container cart-page">

        {{-- Flash success --}}
        @if(session('success'))
            <div class="cart-alert cart-alert--success">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="cart-alert cart-alert--error">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
                {{ session('error') }}
            </div>
        @endif

        @if(count($items) > 0)

            <div class="cart-layout">

                {{-- ===== PRODUCTS TABLE ===== --}}
                <div class="cart-table-wrap">

                    <div class="cart-table-header">
                        <h2 class="cart-table-title">
                            Productos
                            <span class="cart-count-pill" id="total-items-count">{{ array_sum(array_column($items, 'qty')) }}</span>
                        </h2>
                        <button id="btn-clear-cart" class="btn-clear">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6" />
                                <path d="M19 6l-1 14H6L5 6" />
                                <path d="M10 11v6M14 11v6" />
                                <path d="M9 6V4h6v2" />
                            </svg>
                            Vaciar carrito
                        </button>
                    </div>

                    <div class="cart-items" id="cart-items-container">
                        @foreach($items as $item)
                            <div class="cart-item" id="cart-item-{{ $item['id'] }}" data-id="{{ $item['id'] }}">

                                {{-- Image --}}
                                <div class="cart-item__img-wrap">
                                    @if($item['image'] && \Illuminate\Support\Facades\Storage::disk('public')->exists($item['image']))
                                        <img src="{{ asset('storage/' . $item['image']) }}"
                                             alt="{{ $item['name'] }}" class="cart-item__img">
                                    @else
                                        <div class="cart-item__img-placeholder">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                                                fill="none" stroke="#D81B60" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                                                <circle cx="8.5" cy="8.5" r="1.5" />
                                                <polyline points="21 15 16 10 5 21" />
                                            </svg>
                                        </div>
                                    @endif
                                </div>

                                {{-- Info --}}
                                <div class="cart-item__info">
                                    <p class="cart-item__name">{{ $item['name'] }}</p>
                                    <p class="cart-item__price">${{ number_format($item['price'], 2) }} c/u</p>
                                </div>

                                {{-- Qty controls --}}
                                <div class="cart-item__qty">
                                    <button class="qty-btn qty-btn--minus" onclick="changeQtyDelta({{ $item['id'] }}, -1)" title="Reducir">−</button>
                                    <input
                                        type="number"
                                        class="qty-input"
                                        id="qty-{{ $item['id'] }}"
                                        value="{{ $item['qty'] }}"
                                        min="1" max="99"
                                        onchange="setQty({{ $item['id'] }}, this.value)"
                                        onkeydown="if(event.key==='Enter'){this.blur();}"
                                    >
                                    <button class="qty-btn qty-btn--plus" onclick="changeQtyDelta({{ $item['id'] }}, 1)" title="Aumentar">+</button>
                                </div>

                                {{-- Subtotal --}}
                                <div class="cart-item__subtotal" id="subtotal-{{ $item['id'] }}">
                                    ${{ number_format($item['subtotal'], 2) }}
                                </div>

                                {{-- Remove --}}
                                <button class="cart-item__remove" onclick="removeItem({{ $item['id'] }})" title="Eliminar">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18" />
                                        <line x1="6" y1="6" x2="18" y2="18" />
                                    </svg>
                                </button>

                            </div>
                        @endforeach
                    </div>

                    <div class="cart-back">
                        <a href="{{ route('home') }}" class="btn-back">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="19" y1="12" x2="5" y2="12" />
                                <polyline points="12 19 5 12 12 5" />
                            </svg>
                            Seguir comprando
                        </a>
                    </div>

                </div>

                {{-- ===== ORDER SUMMARY ===== --}}
                <div class="cart-summary" id="cart-summary">
                    <h3 class="cart-summary__title">Resumen del pedido</h3>

                    <div class="cart-summary__row">
                        <span>Subtotal</span>
                        <span id="summary-subtotal">${{ number_format($total, 2) }}</span>
                    </div>
                    <div class="cart-summary__row">
                        <span>Envío</span>
                        <span class="cart-summary__free">Gratis</span>
                    </div>
                    <div class="cart-summary__divider"></div>
                    <div class="cart-summary__row cart-summary__row--total">
                        <span>Total</span>
                        <span id="summary-total">${{ number_format($total, 2) }}</span>
                    </div>

                    <form id="checkout-form" action="{{ route('cart.checkout') }}" method="POST">
                        @csrf
                        <div class="payment-methods">
                            <p class="payment-methods__title">Metodo de pago</p>

                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="bank_transfer"
                                    {{ old('payment_method', $defaultMethod) === 'bank_transfer' ? 'checked' : '' }}>
                                <span>
                                    Referencia bancaria unica
                                    <small>Genera una referencia para transferencia</small>
                                </span>
                            </label>

                            <label class="payment-option {{ !$stripeEnabled ? 'payment-option--disabled' : '' }}">
                                <input type="radio" name="payment_method" value="stripe"
                                    {{ old('payment_method', $defaultMethod) === 'stripe' ? 'checked' : '' }}
                                    {{ !$stripeEnabled ? 'disabled' : '' }}>
                                <span>
                                    Stripe
                                    <small>
                                        {{ $stripeEnabled ? 'Pago unico con tarjeta en Stripe Checkout' : 'No disponible: falta configurar Stripe' }}
                                    </small>
                                </span>
                            </label>

                            <label class="payment-option {{ !$paypalEnabled ? 'payment-option--disabled' : '' }}">
                                <input type="radio" name="payment_method" value="paypal"
                                    {{ old('payment_method', $defaultMethod) === 'paypal' ? 'checked' : '' }}
                                    {{ !$paypalEnabled ? 'disabled' : '' }}>
                                <span>
                                    PayPal
                                    <small>
                                        {{ $paypalEnabled ? 'Pago unico con tu cuenta PayPal' : 'No disponible: falta configurar PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET' }}
                                    </small>
                                </span>
                            </label>

                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="mock_card" id="radio-mock-card"
                                    {{ old('payment_method', $defaultMethod) === 'mock_card' ? 'checked' : '' }}>
                                <span>
                                    Tarjeta de Crédito (Simulada)
                                    <small>Prueba diferentes situaciones de rechazo para la Práctica 8</small>
                                </span>
                            </label>

                            <div id="mock-scenarios-wrap" style="display: {{ old('payment_method') === 'mock_card' ? 'block' : 'none' }}; margin-left: 24px; margin-top: 10px;">
                                <select name="mock_scenario" class="qty-input" style="width: 100%; height: 40px; border: 1.5px solid #FFD0E8; border-radius: 8px; padding: 0 10px;">
                                    <option value="success">Pago Exitoso (Válida)</option>
                                    <option value="expired">Tarjeta Vencida</option>
                                    <option value="no_funds">Sin Fondos</option>
                                    <option value="stolen">Reportada por Robo</option>
                                    <option value="lost">Reportada por Pérdida</option>
                                    <option value="incorrect_cvc">CVC Incorrecto</option>
                                    <option value="procedure_error">Error de Procedimiento</option>
                                    <option value="incorrect_number">Número Incorrecto</option>
                                    <option value="velocity_limit">Excede Límite de Velocidad</option>
                                </select>
                            </div>

                        </div>
                        @error('payment_method')
                            <p class="payment-error">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="btn-checkout" id="btn-checkout">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                            Finalizar compra
                        </button>
                    </form>

                    <p class="cart-summary__note">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none"
                            stroke="#aaa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        Pago seguro y encriptado
                    </p>
                </div>

            </div>

        @else

            {{-- ===== EMPTY STATE ===== --}}
            <div class="cart-empty" id="cart-empty-state">
                <div class="cart-empty__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none"
                        stroke="#FF8BBD" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1" />
                        <circle cx="20" cy="21" r="1" />
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                    </svg>
                </div>
                <h3 class="cart-empty__title">Tu carrito está vacío</h3>
                <p class="cart-empty__sub">Explora nuestro catálogo y agrega productos que te gusten.</p>
                <a href="{{ route('home') }}" class="btn-checkout" style="display:inline-flex;text-decoration:none;max-width:240px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                        <polyline points="9 22 9 12 15 12 15 22" />
                    </svg>
                    Ir a la tienda
                </a>
            </div>

        @endif

    </div>

@endsection

@push('styles')
<style>
    :root {
        --pink-dark:  #8B1E3F;
        --pink-main:  #D81B60;
        --pink-mid:   #F06292;
        --pink-light: #FF8BBD;
        --bg-page:    #fdf6f9;
        --radius:     14px;
        --shadow:     0 4px 20px rgba(139, 30, 63, 0.10);
    }

    body { background: var(--bg-page); }

    /* HERO */
    .cart-hero {
        background: linear-gradient(135deg, #1a0a12 0%, #3a0e22 55%, #1a0a12 100%);
        padding: 44px 0 36px;
        border-bottom: 2px solid rgba(216, 27, 96, .25);
    }
    .cart-hero__inner {
        display: flex;
        align-items: center;
        gap: 18px;
    }
    .cart-hero__icon {
        width: 52px; height: 52px;
        background: linear-gradient(135deg, var(--pink-main), var(--pink-dark));
        border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 4px 16px rgba(216, 27, 96, .45);
        flex-shrink: 0;
    }
    .cart-hero__title {
        font-size: 1.7rem;
        font-weight: 800;
        color: #fff;
        margin: 0 0 2px;
    }
    .cart-hero__sub {
        font-size: .9rem;
        color: rgba(255, 255, 255, .7);
        margin: 0;
    }

    /* ALERT */
    .cart-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px 18px;
        border-radius: 10px;
        font-size: .93rem;
        font-weight: 500;
        margin: 22px 0 0;
    }
    .cart-alert--success {
        background: #f0fff6;
        border: 1.5px solid #62d890;
        color: #1a6636;
    }
    .cart-alert--error {
        background: #fff5f5;
        border: 1.5px solid #f3a2a2;
        color: #962626;
    }

    /* PAGE LAYOUT */
    .cart-page { padding-top: 32px; padding-bottom: 60px; }

    .cart-layout {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 28px;
        align-items: start;
    }

    @media (max-width: 860px) {
        .cart-layout { grid-template-columns: 1fr; }
    }

    /* TABLE WRAP */
    .cart-table-wrap {
        background: #fff;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        border: 1px solid rgba(255, 139, 189, .2);
        overflow: hidden;
    }

    .cart-table-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 22px 14px;
        border-bottom: 1.5px solid #FFE4EF;
    }

    .cart-table-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #2d2d2d;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .cart-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 24px;
        background: linear-gradient(135deg, var(--pink-main), var(--pink-dark));
        color: #fff;
        font-size: .72rem;
        font-weight: 700;
        border-radius: 50px;
        padding: 0 7px;
    }

    .btn-clear {
        display: flex;
        align-items: center;
        gap: 6px;
        background: none;
        border: 1.5px solid #FFD0D0;
        color: #c0392b;
        font-size: .8rem;
        font-weight: 600;
        border-radius: 50px;
        padding: 6px 14px;
        cursor: pointer;
        transition: background .2s, border-color .2s;
    }
    .btn-clear:hover {
        background: #FFF5F5;
        border-color: #c0392b;
    }

    /* CART ITEM */
    .cart-items { padding: 8px 0; }

    .cart-item {
        display: grid;
        grid-template-columns: 70px 1fr auto auto auto;
        align-items: center;
        gap: 14px;
        padding: 14px 22px;
        border-bottom: 1px solid #FFF0F5;
        transition: background .2s;
    }
    .cart-item:last-child { border-bottom: none; }
    .cart-item:hover { background: #FFFBFD; }

    .cart-item__img-wrap {
        width: 70px; height: 70px;
        border-radius: 10px;
        overflow: hidden;
        border: 1.5px solid #FFE4EF;
        flex-shrink: 0;
    }
    .cart-item__img {
        width: 100%; height: 100%;
        object-fit: cover;
    }
    .cart-item__img-placeholder {
        width: 100%; height: 100%;
        display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #fff0f5, #ffe4ef);
    }

    .cart-item__info { min-width: 0; }
    .cart-item__name {
        font-size: .9rem;
        font-weight: 700;
        color: #2d2d2d;
        margin: 0 0 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cart-item__price {
        font-size: .8rem;
        color: #999;
        margin: 0;
    }

    /* QTY */
    .cart-item__qty {
        display: flex;
        align-items: center;
        gap: 0;
        border: 1.5px solid #FFD0E8;
        border-radius: 50px;
        overflow: hidden;
    }
    .qty-btn {
        width: 32px; height: 34px;
        background: none;
        border: none;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--pink-main);
        cursor: pointer;
        transition: background .15s;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .qty-btn:hover { background: #FFF0F5; }
    .qty-input {
        width: 44px;
        height: 34px;
        text-align: center;
        font-size: .9rem;
        font-weight: 700;
        color: #2d2d2d;
        border: none;
        outline: none;
        background: #fff;
        -moz-appearance: textfield;
        padding: 0;
    }
    .qty-input::-webkit-inner-spin-button,
    .qty-input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    .qty-input:focus { background: #FFF0F5; }

    /* SUBTOTAL */
    .cart-item__subtotal {
        font-size: .92rem;
        font-weight: 700;
        color: var(--pink-main);
        min-width: 72px;
        text-align: right;
    }

    /* REMOVE */
    .cart-item__remove {
        display: flex; align-items: center; justify-content: center;
        width: 30px; height: 30px;
        background: none;
        border: 1.5px solid #FFD0D0;
        border-radius: 50%;
        color: #e74c3c;
        cursor: pointer;
        transition: background .2s, border-color .2s;
    }
    .cart-item__remove:hover {
        background: #FFF5F5;
        border-color: #c0392b;
    }

    /* BACK */
    .cart-back {
        padding: 16px 22px;
        border-top: 1.5px solid #FFF0F5;
    }
    .btn-back {
        display: inline-flex; align-items: center; gap: 7px;
        color: var(--pink-main);
        font-size: .88rem;
        font-weight: 600;
        text-decoration: none;
        transition: gap .2s;
    }
    .btn-back:hover { gap: 11px; color: var(--pink-dark); }

    /* SUMMARY */
    .cart-summary {
        background: #fff;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        border: 1px solid rgba(255, 139, 189, .2);
        padding: 22px;
        position: sticky;
        top: 84px;
    }
    .cart-summary__title {
        font-size: 1rem;
        font-weight: 700;
        color: #2d2d2d;
        margin: 0 0 18px;
    }
    .cart-summary__row {
        display: flex;
        justify-content: space-between;
        font-size: .9rem;
        color: #555;
        margin-bottom: 11px;
    }
    .cart-summary__row--total {
        font-size: 1.05rem;
        font-weight: 700;
        color: #2d2d2d;
        margin-bottom: 0;
    }
    .cart-summary__row--total span:last-child { color: var(--pink-main); font-size: 1.15rem; }
    .cart-summary__free { color: #27ae60; font-weight: 600; }
    .cart-summary__divider {
        border-top: 1.5px solid #FFE4EF;
        margin: 14px 0;
    }

    .payment-methods {
        margin-top: 16px;
        border: 1.5px solid #FFE4EF;
        border-radius: 12px;
        padding: 12px;
        background: #fff9fc;
    }
    .payment-methods__title {
        margin: 0 0 10px;
        font-size: .86rem;
        font-weight: 700;
        color: #5b2338;
    }
    .payment-option {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: .82rem;
        color: #2d2d2d;
        margin-bottom: 8px;
        cursor: pointer;
    }
    .payment-option:last-child { margin-bottom: 0; }
    .payment-option--disabled {
        opacity: .6;
        cursor: not-allowed;
    }
    .payment-option input {
        margin-top: 3px;
        accent-color: var(--pink-main);
    }
    .payment-option small {
        display: block;
        color: #7b6a72;
        font-size: .74rem;
        line-height: 1.3;
    }
    .payment-error {
        margin: 8px 2px 0;
        color: #a73939;
        font-size: .78rem;
        font-weight: 600;
    }

    .btn-checkout {
        width: 100%;
        margin-top: 20px;
        display: flex; align-items: center; justify-content: center; gap: 9px;
        background: linear-gradient(135deg, var(--pink-main), var(--pink-dark));
        color: #fff;
        border: none;
        border-radius: 50px;
        padding: 13px 22px;
        font-size: .95rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 4px 18px rgba(216, 27, 96, .35);
        transition: opacity .2s, transform .15s;
        text-align: center;
    }
    .btn-checkout:hover { opacity: .88; transform: translateY(-1px); color: #fff; }

    .cart-summary__note {
        display: flex; align-items: center; justify-content: center;
        font-size: .78rem;
        color: #aaa;
        margin: 12px 0 0;
        text-align: center;
    }

    /* EMPTY */
    .cart-empty {
        text-align: center;
        padding: 70px 20px;
    }
    .cart-empty__icon {
        width: 100px; height: 100px;
        background: linear-gradient(135deg, #fff0f5, #ffe4ef);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 24px;
        box-shadow: 0 4px 20px rgba(216, 27, 96, .10);
    }
    .cart-empty__title {
        font-size: 1.4rem;
        font-weight: 700;
        color: #2d2d2d;
        margin: 0 0 10px;
    }
    .cart-empty__sub {
        font-size: .93rem;
        color: #999;
        margin: 0 0 28px;
    }

    /* FADE OUT animation */
    .cart-item--removing {
        animation: fadeOut .35s forwards;
    }
    @keyframes fadeOut {
        from { opacity: 1; transform: translateX(0); }
        to   { opacity: 0; transform: translateX(20px); }
    }

    @media (max-width: 600px) {
        .cart-item {
            grid-template-columns: 54px 1fr;
            grid-template-rows: auto auto;
        }
        .cart-item__img-wrap { width: 54px; height: 54px; }
        .cart-item__qty, .cart-item__subtotal, .cart-item__remove {
            grid-column: 2;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    function formatMoney(v) {
        return '$' + parseFloat(v).toFixed(2);
    }

    function updateGlobalBadge(count) {
        var badge = document.getElementById('cart-badge');
        if (!badge) return;
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = 'inline-flex';
        } else {
            badge.style.display = 'none';
        }
        var pill = document.getElementById('total-items-count');
        if (pill) pill.textContent = count;
    }

    /* ---- CHANGE QTY (shared PATCH call) ---- */
    function patchQty(productId, newQty) {
        if (newQty < 1) newQty = 1;
        if (newQty > 99) newQty = 99;
        var qtyEl = document.getElementById('qty-' + productId);

        fetch('/cart/' + productId, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ qty: newQty })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            if (qtyEl) qtyEl.value = data.qty;
            document.getElementById('subtotal-' + productId).textContent = formatMoney(data.subtotal);
            document.getElementById('summary-subtotal').textContent = formatMoney(data.total);
            document.getElementById('summary-total').textContent     = formatMoney(data.total);
            updateGlobalBadge(data.count);
        })
        .catch(() => {});
    }

    /* Delta button click (+ / -) */
    function changeQtyDelta(productId, delta) {
        var qtyEl = document.getElementById('qty-' + productId);
        var current = parseInt(qtyEl.value, 10) || 1;
        patchQty(productId, current + delta);
    }

    /* Direct input change */
    function setQty(productId, value) {
        var newQty = parseInt(value, 10);
        if (isNaN(newQty) || newQty < 1) newQty = 1;
        patchQty(productId, newQty);
    }

    /* ---- REMOVE ITEM ---- */
    function removeItem(productId) {
        var row = document.getElementById('cart-item-' + productId);
        if (row) {
            row.classList.add('cart-item--removing');
            setTimeout(() => row.remove(), 360);
        }

        fetch('/cart/' + productId, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            document.getElementById('summary-subtotal').textContent = formatMoney(data.total);
            document.getElementById('summary-total').textContent     = formatMoney(data.total);
            updateGlobalBadge(data.count);

            if (data.count === 0) {
                setTimeout(() => location.reload(), 400);
            }
        })
        .catch(() => {});
    }

    /* ---- CLEAR CART ---- */
    document.getElementById('btn-clear-cart') && document.getElementById('btn-clear-cart').addEventListener('click', function () {
        if (!confirm('¿Estás segura de que deseas vaciar el carrito?')) return;

        fetch('/cart/clear', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            updateGlobalBadge(0);
            location.reload();
        })
        .catch(() => {});
    });

    /* ---- MOCK SCENARIOS TOGGLE ---- */
    var radios = document.querySelectorAll('input[name="payment_method"]');
    var mockWrap = document.getElementById('mock-scenarios-wrap');
    radios.forEach(r => {
        r.addEventListener('change', function() {
            if (this.value === 'mock_card') {
                mockWrap.style.display = 'block';
            } else {
                mockWrap.style.display = 'none';
            }
        });
    });

    /* ---- CHECKOUT BUTTON ---- */

    var checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function () {
            var btn = document.getElementById('btn-checkout');
            if (btn) { btn.disabled = true; btn.innerHTML = 'Procesando...'; }
        });
    }
</script>
@endpush
