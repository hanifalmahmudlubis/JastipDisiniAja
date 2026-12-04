@php
    // Pesan khusus dari aplikasi (abort(403, '...') berbahasa Indonesia) dipakai untuk 403/429;
    // pesan bawaan framework yang berbahasa Inggris & error server tidak pernah ditampilkan.
    $raw = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $english = ['', 'This action is unauthorized.', 'Too Many Attempts.', 'Forbidden', 'Unauthorized', 'Not Found', 'Page Expired', 'Server Error', 'Service Unavailable'];
    if (in_array($code, [403, 429], true) && ! in_array($raw, $english, true)) {
        $message = $raw;
    }
@endphp
{{-- Halaman error ramah (DESIGN.md §6): bahasa manusia + jalan keluar. Mandiri, tidak bergantung layout/aset. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif; background: linear-gradient(135deg, #0f766e, #0e7490 50%, #6d28d9); color: #1c1917; padding: 1rem; }
        main { max-width: 28rem; width: 100%; background: #fff; border-radius: 1.5rem; padding: 2rem; text-align: center; box-shadow: 0 25px 50px -12px rgb(0 0 0 / .35); animation: up .5s cubic-bezier(.16,1,.3,1) both; }
        .code { font-size: 3.5rem; font-weight: 800; margin: 0; background: linear-gradient(90deg, #0f766e, #6d28d9); -webkit-background-clip: text; background-clip: text; color: transparent; }
        h1 { font-size: 1.25rem; margin: .5rem 0; }
        p { color: #57534e; line-height: 1.6; }
        a { display: inline-block; margin-top: 1rem; padding: .75rem 1.25rem; border-radius: .75rem; background: #0f766e; color: #fff; font-weight: 700; text-decoration: none; }
        a:hover { background: #115e59; }
        @keyframes up { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { main { animation: none; } }
    </style>
</head>
<body>
    <main>
        <p class="code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
