<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Masuk Ke Sistem' }} - SIMPEG PPSDMAP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ppsdmap.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-ppsdmap.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f0f2f5] min-h-screen flex items-center justify-center font-sans antialiased text-slate-800 p-4">
    {{ $slot ?? '' }}
    @yield('content')
</body>
</html>
