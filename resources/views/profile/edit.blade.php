@extends('layouts.app')

@section('title', 'Mi Perfil — Yadira\'s Store')

@section('content')
    <div class="container" style="max-width:640px;padding-top:2rem;padding-bottom:3rem;">

        {{-- Header --}}
        <div style="text-align:center;margin-bottom:2rem;">
            <div style="display:inline-flex;align-items:center;justify-content:center;
                        width:64px;height:64px;background:linear-gradient(135deg,#D81B60,#8B1E3F);
                        border-radius:50%;margin-bottom:14px;
                        box-shadow:0 6px 20px rgba(216,27,96,0.35);">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fff"
                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                </svg>
            </div>
            <h1 style="font-size:1.6rem;font-weight:800;color:#2d2d2d;margin:0;">Mi Perfil</h1>
            <p style="color:#888;font-size:0.9rem;margin:4px 0 0;">Actualiza tu información personal</p>
        </div>

        {{-- Alert de éxito --}}
        @if(session('success'))
            <div style="background:linear-gradient(135deg,#D81B60,#8B1E3F);color:#fff;
                        border-radius:14px;padding:14px 20px;margin-bottom:1.5rem;
                        display:flex;align-items:center;gap:12px;
                        box-shadow:0 4px 16px rgba(216,27,96,0.3);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff"
                    stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                <span style="font-weight:600;font-size:0.92rem;">{{ session('success') }}</span>
            </div>
        @endif

        {{-- Card principal --}}
        <div style="background:#fff;border-radius:20px;box-shadow:0 8px 32px rgba(139,30,63,0.12);
                    border:1.5px solid #FFE4EF;overflow:hidden;">

            {{-- Avatar header --}}
            <div
                style="background:linear-gradient(135deg,#D81B60,#8B1E3F);padding:28px;text-align:center;position:relative;">
                @if(Auth::user()->hasAvatar())
                    <img src="{{ Auth::user()->avatar_url }}" alt="Avatar" style="width:90px;height:90px;border-radius:50%;object-fit:cover;
                                    border:4px solid rgba(255,255,255,0.6);
                                    box-shadow:0 4px 18px rgba(0,0,0,0.25);">
                @else
                    <div style="width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,0.2);
                                    border:4px solid rgba(255,255,255,0.5);display:inline-flex;
                                    align-items:center;justify-content:center;
                                    font-size:2.4rem;font-weight:800;color:#fff;
                                    box-shadow:0 4px 18px rgba(0,0,0,0.2);">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                @endif
                <p style="color:rgba(255,255,255,0.9);margin:12px 0 0;font-size:1rem;font-weight:700;">
                    {{ Auth::user()->name }}
                </p>
                <p style="color:rgba(255,255,255,0.65);margin:2px 0 0;font-size:0.82rem;">
                    {{ Auth::user()->email }}
                </p>
            </div>

            {{-- Form --}}
            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data"
                style="padding:28px 32px;">
                @csrf
                @method('PATCH')

                {{-- Nombre --}}
                <div style="margin-bottom:1.2rem;">
                    <label
                        style="display:block;font-size:0.82rem;font-weight:700;color:#8B1E3F;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;">
                        Nombre completo
                    </label>
                    <input type="text" name="name" value="{{ old('name', Auth::user()->name) }}" style="width:100%;padding:11px 14px;border:1.5px solid {{ $errors->has('name') ? '#D81B60' : '#FFD0E8' }};
                                  border-radius:12px;font-size:0.95rem;outline:none;
                                  background:#FFF9FB;transition:border-color .2s;box-sizing:border-box;"
                        onfocus="this.style.borderColor='#D81B60'" onblur="this.style.borderColor='#FFD0E8'">
                    @error('name')
                        <p style="color:#D81B60;font-size:0.78rem;margin:4px 0 0;">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div style="margin-bottom:1.2rem;">
                    <label
                        style="display:block;font-size:0.82rem;font-weight:700;color:#8B1E3F;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;">
                        Correo electrónico
                    </label>
                    <input type="email" name="email" value="{{ old('email', Auth::user()->email) }}" style="width:100%;padding:11px 14px;border:1.5px solid {{ $errors->has('email') ? '#D81B60' : '#FFD0E8' }};
                                  border-radius:12px;font-size:0.95rem;outline:none;
                                  background:#FFF9FB;transition:border-color .2s;box-sizing:border-box;"
                        onfocus="this.style.borderColor='#D81B60'" onblur="this.style.borderColor='#FFD0E8'">
                    @error('email')
                        <p style="color:#D81B60;font-size:0.78rem;margin:4px 0 0;">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Avatar --}}
                <div style="margin-bottom:1.6rem;">
                    <label
                        style="display:block;font-size:0.82rem;font-weight:700;color:#8B1E3F;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;">
                        Foto de perfil
                    </label>
                    <label for="avatar-input" style="display:inline-flex;align-items:center;gap:9px;cursor:pointer;
                                  padding:10px 18px;border:1.5px dashed #FF8BBD;border-radius:12px;
                                  background:#FFF0F8;color:#D81B60;font-size:0.88rem;font-weight:600;
                                  transition:background .2s;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="17 8 12 3 7 8" />
                            <line x1="12" y1="3" x2="12" y2="15" />
                        </svg>
                        <span id="avatar-label">Seleccionar imagen</span>
                    </label>
                    <input type="file" id="avatar-input" name="avatar" accept="image/*" style="display:none;"
                        onchange="document.getElementById('avatar-label').textContent = this.files[0]?.name || 'Seleccionar imagen'">
                    <p style="font-size:0.76rem;color:#aaa;margin:5px 0 0;">JPG, PNG o WEBP · máx. 2 MB</p>
                    @error('avatar')
                        <p style="color:#D81B60;font-size:0.78rem;margin:4px 0 0;">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Separador contraseña --}}
                <div
                    style="border-top:1.5px solid #FFE4EF;margin:0 -32px 1.6rem;padding-top:1.4rem;padding-left:32px;padding-right:32px;">
                    <p
                        style="font-size:0.82rem;font-weight:700;color:#8B1E3F;text-transform:uppercase;letter-spacing:.04em;margin:0 0 1rem;">
                        Cambiar contraseña
                        <span style="font-weight:400;color:#aaa;text-transform:none;font-size:0.78rem;">(opcional)</span>
                    </p>

                    {{-- Contraseña actual --}}
                    <div style="margin-bottom:1rem;">
                        <label style="display:block;font-size:0.82rem;font-weight:600;color:#555;margin-bottom:6px;">
                            Contraseña actual
                        </label>
                        <input type="password" name="current_password" style="width:100%;padding:11px 14px;border:1.5px solid {{ $errors->has('current_password') ? '#D81B60' : '#FFD0E8' }};
                                      border-radius:12px;font-size:0.95rem;outline:none;
                                      background:#FFF9FB;transition:border-color .2s;box-sizing:border-box;"
                            onfocus="this.style.borderColor='#D81B60'" onblur="this.style.borderColor='#FFD0E8'"
                            placeholder="••••••••">
                        @error('current_password')
                            <p style="color:#D81B60;font-size:0.78rem;margin:4px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Nueva contraseña --}}
                    <div style="margin-bottom:1rem;">
                        <label style="display:block;font-size:0.82rem;font-weight:600;color:#555;margin-bottom:6px;">
                            Nueva contraseña
                        </label>
                        <input type="password" name="new_password" style="width:100%;padding:11px 14px;border:1.5px solid #FFD0E8;
                                      border-radius:12px;font-size:0.95rem;outline:none;
                                      background:#FFF9FB;transition:border-color .2s;box-sizing:border-box;"
                            onfocus="this.style.borderColor='#D81B60'" onblur="this.style.borderColor='#FFD0E8'"
                            placeholder="Mínimo 8 caracteres">
                        @error('new_password')
                            <p style="color:#D81B60;font-size:0.78rem;margin:4px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Confirmar contraseña --}}
                    <div>
                        <label style="display:block;font-size:0.82rem;font-weight:600;color:#555;margin-bottom:6px;">
                            Confirmar nueva contraseña
                        </label>
                        <input type="password" name="new_password_confirmation" style="width:100%;padding:11px 14px;border:1.5px solid #FFD0E8;
                                      border-radius:12px;font-size:0.95rem;outline:none;
                                      background:#FFF9FB;transition:border-color .2s;box-sizing:border-box;"
                            onfocus="this.style.borderColor='#D81B60'" onblur="this.style.borderColor='#FFD0E8'"
                            placeholder="Repite la nueva contraseña">
                    </div>
                </div>

                {{-- Botón guardar --}}
                <button type="submit" style="width:100%;padding:13px;background:linear-gradient(135deg,#D81B60,#8B1E3F);
                               color:#fff;border:none;border-radius:50px;font-size:1rem;font-weight:700;
                               cursor:pointer;box-shadow:0 4px 18px rgba(216,27,96,0.35);
                               transition:opacity .2s,transform .15s;display:flex;align-items:center;
                               justify-content:center;gap:9px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                        <polyline points="7 3 7 8 15 8" />
                    </svg>
                    Guardar cambios
                </button>
            </form>
        </div>

        <div id="mis-compras" style="margin-top:1.8rem;background:#fff;border-radius:20px;box-shadow:0 8px 32px rgba(139,30,63,0.12);
                    border:1.5px solid #FFE4EF;overflow:hidden;">
            <div style="padding:22px 24px;border-bottom:1.5px solid #FFE4EF;background:#FFF7FB;">
                <h2 style="font-size:1.1rem;font-weight:800;color:#2d2d2d;margin:0;">Historial de compras</h2>
                <p style="color:#888;font-size:0.88rem;margin:6px 0 0;">Consulta tus pedidos y pagos recientes.</p>
            </div>

            <div style="padding:20px 24px;">
                @forelse($user->payments as $payment)
                    <div style="border:1px solid #FFE4EF;border-radius:16px;padding:18px 18px 14px;background:#FFFDFE;
                                margin-bottom:14px;">
                        <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;">
                            <div>
                                <p style="margin:0;font-size:0.95rem;font-weight:800;color:#8B1E3F;">{{ $payment->reference }}</p>
                                <p style="margin:4px 0 0;color:#666;font-size:0.82rem;">
                                    {{ $payment->paid_at?->format('d/m/Y H:i') ?? $payment->created_at->format('d/m/Y H:i') }}
                                </p>
                                <p style="margin:6px 0 0;color:#888;font-size:0.8rem;">
                                    Metodo: {{ ucfirst(str_replace('_', ' ', $payment->provider)) }}
                                </p>
                            </div>
                            <div style="text-align:right;">
                                <span style="display:inline-block;padding:6px 12px;border-radius:999px;font-size:0.76rem;font-weight:700;
                                    background:{{ $payment->status === 'paid' ? '#E8FFF1' : '#FFF5DB' }};
                                    color:{{ $payment->status === 'paid' ? '#157347' : '#9A6700' }};">
                                    {{ $payment->status === 'paid' ? 'Pagado' : 'Pendiente' }}
                                </span>
                                <p style="margin:8px 0 0;font-size:1rem;font-weight:800;color:#2d2d2d;">
                                    ${{ number_format($payment->amount_cents / 100, 2) }} {{ $payment->currency }}
                                </p>
                            </div>
                        </div>

                        <div style="margin-top:14px;">
                            <p style="margin:0 0 8px;font-size:0.8rem;font-weight:700;color:#8B1E3F;text-transform:uppercase;letter-spacing:.04em;">
                                Productos
                            </p>
                            @foreach($payment->cart_snapshot as $item)
                                <div style="display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-top:1px solid #FCE3EE;">
                                    <span style="color:#444;font-size:0.9rem;">{{ $item['name'] }} x{{ $item['qty'] }}</span>
                                    <span style="color:#2d2d2d;font-size:0.88rem;font-weight:700;">
                                        ${{ number_format($item['line_total_cents'] / 100, 2) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <div style="margin-top:14px;text-align:right;">
                            <a href="{{ route('cart.receipt', $payment) }}" style="color:#D81B60;font-size:0.86rem;text-decoration:none;font-weight:700;">
                                Ver recibo
                            </a>
                        </div>
                    </div>
                @empty
                    <div style="border:1px dashed #FFB8D4;border-radius:16px;padding:22px;text-align:center;background:#FFF9FB;">
                        <p style="margin:0;font-size:0.92rem;font-weight:700;color:#8B1E3F;">Aun no tienes compras registradas.</p>
                        <p style="margin:6px 0 0;font-size:0.84rem;color:#888;">Cuando completes una compra, aparecera aqui.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Enlace volver --}}
        <div style="text-align:center;margin-top:1.4rem;">
            <a href="{{ route('home') }}" style="color:#D81B60;font-size:0.88rem;text-decoration:none;font-weight:600;
                      display:inline-flex;align-items:center;gap:5px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
                Volver a la tienda
            </a>
        </div>
    </div>
@endsection
