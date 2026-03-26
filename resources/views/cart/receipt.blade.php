@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                <div class="card-header bg-gradient-primary text-white p-4" style="background: linear-gradient(135deg, #D81B60, #8B1E3F); border: none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-0 fw-bold">Recibo de Pago</h2>
                            <p class="mb-0 opacity-75">Gracias por tu compra en Yadira's Store</p>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-white text-dark p-2 px-3 rounded-pill fw-bold">
                                #{{ $payment->reference }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-5">
                    <div class="row mb-4">
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-muted fw-bold mb-3">Detalles del Cliente</h6>
                            <p class="mb-1 fw-bold">{{ Auth::user()->name }}</p>
                            <p class="text-muted mb-0">{{ Auth::user()->email }}</p>
                        </div>
                        <div class="col-sm-6 text-sm-end mt-4 mt-sm-0">
                            <h6 class="text-uppercase text-muted fw-bold mb-3">Resumen de Orden</h6>
                            <p class="mb-1"><span class="fw-bold">Fecha:</span> {{ $payment->paid_at ? $payment->paid_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</p>
                            <p class="mb-1"><span class="fw-bold">Método:</span> {{ ucfirst(str_replace('_', ' ', $payment->provider)) }}</p>
                            <p class="mb-0"><span class="fw-bold">Estado:</span> 
                                <span class="badge @if($payment->status === 'paid') bg-success @else bg-warning text-dark @endif rounded-pill">
                                    {{ $payment->status === 'paid' ? 'Pagado' : 'Pendiente' }}
                                </span>
                            </p>
                        </div>
                    </div>

                    @if($payment->provider === 'bank_transfer')
                    <div class="alert alert-info border-0 shadow-sm mb-4" style="border-radius: 15px;">
                        <h6 class="fw-bold"><i class="bi bi-bank me-2"></i>Instrucciones de Transferencia</h6>
                        <p class="small mb-2">Por favor, realiza tu transferencia con los siguientes datos y usa la referencia <strong>{{ $payment->reference }}</strong></p>
                        <div class="row g-2">
                            <div class="col-6 col-md-4">
                                <span class="text-muted small">Banco:</span><br>
                                <strong>{{ $payment->provider_payload['bank_name'] ?? 'N/A' }}</strong>
                            </div>
                            <div class="col-6 col-md-4">
                                <span class="text-muted small">CLABE:</span><br>
                                <strong>{{ $payment->provider_payload['clabe'] ?? 'N/A' }}</strong>
                            </div>
                            <div class="col-12 col-md-4">
                                <span class="text-muted small">Beneficiario:</span><br>
                                <strong>{{ $payment->provider_payload['account_holder'] ?? 'N/A' }}</strong>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="table-responsive mb-4">
                        <table class="table table-borderless">
                            <thead class="bg-light">
                                <tr>
                                    <th class="p-3">Producto</th>
                                    <th class="p-3 text-center">Cant.</th>
                                    <th class="p-3 text-end">Precio Unit.</th>
                                    <th class="p-3 text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payment->cart_snapshot as $item)
                                <tr class="border-bottom">
                                    <td class="p-3">
                                        <div class="fw-bold text-dark">{{ $item['name'] }}</div>
                                    </td>
                                    <td class="p-3 text-center">{{ $item['qty'] }}</td>
                                    <td class="p-3 text-end">${{ number_format($item['unit_price_cents'] / 100, 2) }}</td>
                                    <td class="p-3 text-end fw-bold">${{ number_format($item['line_total_cents'] / 100, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="row justify-content-end">
                        <div class="col-md-5">
                            <div class="d-flex justify-content-between p-2">
                                <span class="text-muted">Subtotal</span>
                                <span class="fw-bold">${{ number_format($payment->amount_cents / 100, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between p-2">
                                <span class="text-muted">Envío</span>
                                <span class="text-success fw-bold">Gratis</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between p-2 bg-light rounded">
                                <span class="h5 mb-0 fw-bold">Total Pagado</span>
                                <span class="h5 mb-0 fw-bold text-primary" style="color: #D81B60 !important;">${{ number_format($payment->amount_cents / 100, 2) }} {{ $payment->currency }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-top text-center">
                        <p class="text-muted small mb-4">Este es un recibo oficial de tu transacción. Si tienes alguna duda, por favor contáctanos.</p>
                        <div class="d-print-none gap-2 d-flex justify-content-center flex-wrap">
                            <button onclick="window.print()" class="btn btn-outline-dark px-4 rounded-pill">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-printer me-2" viewBox="0 0 16 16">
                                  <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/>
                                  <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zM3 13V8h10v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1m1-9h8V5H4z"/>
                                </svg>
                                Imprimir Recibo
                            </button>
                            
                            <button onclick="printMini()" class="btn btn-outline-secondary px-4 rounded-pill">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-receipt me-2" viewBox="0 0 16 16">
                                  <path d="M1.92.506a.5.5 0 0 1 .434.14L3 1.293l.646-.647a.5.5 0 0 1 .708 0L5 1.293l.646-.647a.5.5 0 0 1 .708 0L7 1.293l.646-.647a.5.5 0 0 1 .708 0L9 1.293l.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .801.13l.5 1A.5.5 0 0 1 15 2v12a.5.5 0 0 1-.053.224l-.5 1a.5.5 0 0 1-.8.13L13 14.707l-.646.647a.5.5 0 0 1-.708 0L11 14.707l-.646.647a.5.5 0 0 1-.708 0L9 14.707l-.646.647a.5.5 0 0 1-.708 0L7 14.707l-.646.647a.5.5 0 0 1-.708 0L5 14.707l-.646.647a.5.5 0 0 1-.708 0L3 14.707l-.646.647a.5.5 0 0 1-.801-.13l-.5-1A.5.5 0 0 1 1 14V2a.5.5 0 0 1 .053-.224l.5-1a.5.5 0 0 1 .367-.27zm.217 1.338L2 2.118v11.764l.137.274.51-.51a.5.5 0 0 1 .707 0l.646.647.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.509.509.137-.274V2.118l-.137-.274-.51.51a.5.5 0 0 1-.707 0L12 1.707l-.646.647a.5.5 0 0 1-.708 0L10 1.707l-.646.647a.5.5 0 0 1-.708 0L8 1.707l-.646.647a.5.5 0 0 1-.708 0L6 1.707l-.646.647a.5.5 0 0 1-.708 0L4 1.707l-.646.647a.5.5 0 0 1-.708 0l-.509-.51z"/>
                                  <path d="M3 4.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5z"/>
                                </svg>
                                Ticket Mini
                            </button>

                            <div class="w-100"></div>
                            <small class="text-muted d-print-none">
                                Impresora predeterminada (app): {{ config('receipt.printer_name', 'POS-58-SERIES') }}
                            </small>

                            <a href="{{ route('home') }}" class="btn btn-primary px-4 rounded-pill" style="background: linear-gradient(135deg, #D81B60, #8B1E3F); border: none;">
                                Volver a la Tienda
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Layout oculto para Mini Impresora (Thermal Printer) --}}
<div id="mini-receipt" style="display: none;">
    <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px;">
        <h3 style="margin: 0; text-transform: uppercase;">Yadira's Store</h3>
        <p style="margin: 5px 0; font-size: 12px;">RFC: GARY880101XXX</p>
        <p style="margin: 0; font-size: 12px;">Calle Victoria #123, Centro</p>
    </div>
    
    <div style="font-size: 12px; margin-bottom: 10px;">
        <p style="margin: 2px 0;"><strong>TICKET:</strong> {{ $payment->reference }}</p>
        <p style="margin: 2px 0;"><strong>FECHA:</strong> {{ $payment->paid_at ? $payment->paid_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</p>
        <p style="margin: 2px 0;"><strong>CLIENTE:</strong> {{ Auth::user()->name }}</p>
    </div>

    <table style="width: 100%; font-size: 12px; border-collapse: collapse; margin-bottom: 10px; table-layout: fixed;">
        <colgroup>
            <col style="width: 60%;">
            <col style="width: 15%;">
            <col style="width: 25%;">
        </colgroup>
        <thead>
            <tr style="border-bottom: 1px dashed #000;">
                <th style="text-align: left; padding: 5px 0;">ART.</th>
                <th style="text-align: center; padding: 5px 0;">CANT.</th>
                <th style="text-align: right; padding: 5px 0;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payment->cart_snapshot as $item)
            <tr>
                <td style="padding: 5px 0;">{{ Str::limit($item['name'], 20) }}</td>
                <td style="text-align: center;">{{ $item['qty'] }}</td>
                <td style="text-align: right;">${{ number_format($item['line_total_cents'] / 100, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div style="border-top: 1px dashed #000; padding-top: 5px; font-size: 13px;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
            <span>SUBTOTAL:</span>
            <span>${{ number_format($payment->amount_cents / 100, 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
            <span>ENVIO:</span>
            <span>$0.00</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 15px; margin-top: 5px; border-top: 1px solid #000; padding-top: 5px;">
            <strong>TOTAL:</strong>
            <strong>${{ number_format($payment->amount_cents / 100, 2) }}</strong>
        </div>
    </div>

    <div style="text-align: center; margin-top: 20px; font-size: 11px;">
        <p>¡Gracias por su preferencia!</p>
        <p>Visite: www.yadira-store.com</p>
    </div>
</div>

<style>
    @media print {
        .app-navbar, .d-print-none, footer {
            display: none !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        .container {
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
        }
        body {
            background-color: white !important;
        }
    }
</style>

<script>
    function printMini() {
        // Obtenemos el ancho configurado (80mm)
        const paperWidthMm = @json((int) config('receipt.paper_width_mm', 80));
        const content = document.getElementById('mini-receipt').innerHTML;
        
        // Abrimos la ventana de impresión con un tamaño adecuado para previsualización
        const printWindow = window.open('', '', 'height=600,width=800');
        
        printWindow.document.write('<html><head><title>REPORTE DE VENTA</title>');
        const css = `
            @page { 
                size: ${paperWidthMm}mm auto; 
                margin: 0; 
            }
            * { 
                box-sizing: border-box; 
                -webkit-print-color-adjust: exact; 
            }
            html, body { 
                margin: 0; 
                padding: 0; 
                width: 100%; 
                background: #fff;
            }
            body {
                font-family: Arial, Helvetica, sans-serif; /* Cambiado a Arial para mejor legibilidad en 80mm */
                font-size: 14px;
                line-height: 1.5;
                padding: 5mm; /* Margen interno para que no pegue a los bordes físicos */
            }
            #print-container {
                width: 100%;
                max-width: ${paperWidthMm}mm;
                margin: 0 auto;
            }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                margin-bottom: 10px;
            }
            th, td { 
                text-align: left; 
                padding: 8px 0; 
                border-bottom: 1px solid #eee;
            }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .fw-bold { font-weight: bold; }
            h3 { 
                margin: 0 0 5px 0; 
                text-align: center; 
                font-size: 20px; 
                text-transform: uppercase; 
            }
            p { margin: 3px 0; }
            .line { border-bottom: 2px solid #000; margin: 10px 0; }
            .dashed-line { border-bottom: 1px dashed #ccc; margin: 10px 0; }
        `;
        printWindow.document.write('<style>' + css + '</style></head><body>');
        printWindow.document.write('<div id="print-container">' + content + '</div>');
        printWindow.document.write('</body></html>');
        
        printWindow.document.close();
        
        // Esperamos a que los estilos se apliquen
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 800);
    }
</script>
@endsection
