@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('messages.Welcome') }}</div>

                <div class="card-body">
                    @guest
                        <h4>Bienvenido invitado!!!</h4>
                        {{-- <p class="mb-4">Por favor, inicia sesión para acceder al menú principal.</p> --}}
                        <p class="mt-4">Aquí puedes acceder a la información de contenido público</p>
                    @else
                        <h4>¡Hola, {{ Auth::user()->name }}!</h4>
                        <p class="mb-0">Explora nuestros productos o <a href="{{ route('home') }}">ve al menú principal</a>.</p>
                    @endguest
                </div>
            </div>
        </div>
    </div>

    {{-- Products Section --}}
    <div class="row mt-5">
        <div class="col-12">
            <h2 class="mb-4 text-center">Nuestros Productos</h2>
            
            @if($products->count() > 0)
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                    @foreach($products as $product)
                        <div class="col">
                            <div class="card h-100 product-card">
                                @if($product->image && Storage::disk('public')->exists($product->image))
                                    <img src="{{ asset('storage/' . $product->image) }}" 
                                         class="card-img-top product-image" 
                                         alt="{{ $product->name }}">
                                @else
                                    <div class="card-img-top product-image-placeholder d-flex align-items-center justify-content-center bg-light">
                                        <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                    </div>
                                @endif
                                
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">{{ $product->name }}</h5>
                                    <p class="card-text text-muted flex-grow-1">{{ Str::limit($product->description, 100) }}</p>
                                    <div class="mt-auto">
                                        <p class="h4 text-primary mb-3">${{ number_format($product->price, 2) }}</p>
                                        
                                        @guest
                                            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm w-100">
                                                <i class="bi bi-box-arrow-in-right me-1"></i>
                                                Ver más
                                            </a>
                                        @else
                                            <a href="{{ route('home') }}" class="btn btn-primary btn-sm w-100">
                                                <i class="bi bi-eye me-1"></i>
                                                Ver más
                                            </a>
                                        @endguest
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="alert alert-info text-center" role="alert">
                    <i class="bi bi-info-circle me-2"></i>
                    No hay productos disponibles en este momento.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .gap-3 {
        gap: 1rem;
    }
    .d-flex {
        display: flex;
    }
    .card {
        transition: all 0.3s ease;
    }
    .card:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    /* Product Card Styles */
    .product-card {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }
    
    .product-image {
        width: 100%;
        height: 250px;
        object-fit: cover;
    }
    
    .product-image-placeholder {
        width: 100%;
        height: 250px;
        background-color: #f8f9fa;
    }
    
    .card-title {
        font-weight: 600;
        color: #333;
        margin-bottom: 0.75rem;
    }
    
    .card-text {
        font-size: 0.9rem;
        line-height: 1.5;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .product-image,
        .product-image-placeholder {
            height: 200px;
        }
    }
</style>
@endpush

@push('scripts')
<script>
// Script section available for future enhancements
</script>
@endpush
