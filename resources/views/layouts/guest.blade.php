<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Trang dang nhap, dang ky, quen mat khau: khong co gi de cong cu thu thap. --}}
        <meta name="robots" content="noindex, nofollow">

        <title>{{ config('app.name', 'Nhà Thuốc') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
        <!-- Bootstrap Icons -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}?v={{ filemtime(public_path('images/logo-icon.svg')) }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body { font-family: 'Inter', sans-serif; }
        </style>
    </head>
    <body @if ($attributes->get('visual')) class="auth-page" @else style="background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 30%, #f8fafc 60%, #ecfdf5 100%); background-attachment: fixed;" @endif>
        @if ($attributes->get('visual'))
        <main class="auth-split">
            <div class="auth-visual">
                {{-- Ảnh minh họa: cottonbro studio, https://www.pexels.com/photo/8657370/ --}}
                <img src="{{ asset('images/auth-pharmacy.webp') }}" alt="" width="1600" height="1067" fetchpriority="high">
                @php($sloganPairs = __('messages.auth.visual.pairs'))
                <div class="auth-visual-overlay">
                    {{-- Lớp chạy hiệu ứng nằm ngoài accessibility tree: giữa lúc chuyển nó chứa
                         hai câu cùng lúc, screen reader sẽ đọc chồng. Bản tĩnh ngay dưới lo phần đó. --}}
                    <div class="auth-visual-rotator" data-auth-rotator aria-hidden="true">
                        @foreach ($sloganPairs as $index => $pair)
                            <div class="auth-visual-pair{{ $index === 0 ? ' is-active' : '' }}">
                                <p class="auth-visual-headline">{{ $pair['headline'] }}</p>
                                <p class="auth-visual-subline">{{ $pair['subline'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    {{-- Cùng chỗ, cùng thứ tự đọc; tắt JS hoặc giảm chuyển động thì đây là câu duy nhất. --}}
                    <p class="auth-visual-rotator-sr">
                        {{ collect($sloganPairs)->map(fn ($pair) => $pair['headline'] . '. ' . $pair['subline'])->implode(' ') }}
                    </p>
                </div>
            </div>
            <div class="auth-brand">
                <a href="{{ route('trang-chu') }}">
                    <img src="{{ asset('images/logo-icon.svg') }}" alt="" width="40" height="40">
                    <span>{{ __('messages.app_name') }}</span>
                </a>
                <a href="{{ route('trang-chu') }}" class="auth-home" aria-label="{{ __('messages.auth.home') }}">
                    <i class="bi bi-house-door" aria-hidden="true"></i>
                    <span>{{ __('messages.auth.home') }}</span>
                </a>
            </div>
            <section class="auth-form" aria-labelledby="auth-title">
                {{ $slot }}
            </section>
            <footer class="auth-footer">&copy; {{ date('Y') }} {{ __('messages.app_name') }}</footer>
        </main>
        @else
        <div class="min-vh-100 d-flex flex-column align-items-center justify-content-center px-3 py-5">
            <!-- Logo -->
            <a href="{{ route('trang-chu') }}" class="text-decoration-none d-flex align-items-center gap-2 mb-4">
                <img src="{{ asset('images/logo-icon.svg') }}" alt="" width="48" height="48" style="height: 48px; width: auto;">
                <span class="fw-bold fs-4 bg-clip-text text-transparent bg-gradient-to-r from-emerald-900 to-emerald-600">{{ __('messages.app_name') }}</span>
            </a>

            <!-- Card -->
            <div class="w-100" style="max-width: 440px;">
                <div class="glass-card rounded-4 border-0 p-4 p-md-5 shadow-lg" style="background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(20px);">
                    {{ $slot }}
                </div>
            </div>

            <!-- Footer -->
            <p class="text-gray-400 small mt-4">&copy; {{ date('Y') }} {{ __('messages.app_name') }}</p>
        </div>
        @endif
    </body>
</html>
