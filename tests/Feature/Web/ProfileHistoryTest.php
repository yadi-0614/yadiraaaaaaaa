<?php

use App\Models\Payment;
use App\Models\User;

it('muestra el historial de compras en el perfil del usuario', function () {
    $user = User::factory()->create();

    Payment::create([
        'user_id' => $user->id,
        'provider' => 'mock_card',
        'status' => 'paid',
        'reference' => 'ORD-TEST-PAID',
        'currency' => 'MXN',
        'amount_cents' => 259900,
        'cart_snapshot' => [
            [
                'id' => 1,
                'name' => 'Vestido Floral',
                'qty' => 2,
                'unit_price_cents' => 129950,
                'line_total_cents' => 259900,
            ],
        ],
        'paid_at' => now(),
    ]);

    Payment::create([
        'user_id' => $user->id,
        'provider' => 'paypal',
        'status' => 'failed',
        'reference' => 'ORD-TEST-FAILED',
        'currency' => 'MXN',
        'amount_cents' => 109900,
        'cart_snapshot' => [
            [
                'id' => 2,
                'name' => 'Blusa Casual',
                'qty' => 1,
                'unit_price_cents' => 109900,
                'line_total_cents' => 109900,
            ],
        ],
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
    $response->assertSee('Historial de compras');
    $response->assertSee('ORD-TEST-PAID');
    $response->assertSee('Vestido Floral');
    $response->assertDontSee('ORD-TEST-FAILED');
});
