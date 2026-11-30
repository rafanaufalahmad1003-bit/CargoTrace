@php
    $code = $code ?? 500;
    $pages = [
        403 => ['Access denied', 'Your role does not allow this action. If you believe this is a mistake, contact an administrator.'],
        404 => ['Page not found', 'The page or shipment you are looking for does not exist, or it was archived.'],
        419 => ['Session expired', 'Your security token expired after a period of inactivity. Sign in again to continue.'],
        500 => ['Something went wrong', 'An unexpected error occurred. The details were logged; please try again in a moment.'],
    ];
    [$title, $message] = $pages[$code] ?? $pages[500];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $title }} · CargoTrace</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23225BA0'/><path d='M8 20l6-9 4 5 3-4 3 8z' fill='%2328B2BE'/></svg>">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="error-page">
    <main class="error-card">
        <div class="error-code">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p class="muted">{{ $message }}</p>
        <div class="error-actions">
            @auth
                <a class="btn btn--primary" href="{{ url('/dashboard') }}">Back to dashboard</a>
                <a class="btn btn--ghost" href="{{ url('/shipments') }}">Open shipments</a>
            @else
                <a class="btn btn--primary" href="{{ url('/login') }}">Sign in</a>
            @endauth
        </div>
        <div class="tiny muted" style="margin-top: 24px;">CargoTrace · Global Shipment Visibility &amp; Tracking Platform</div>
    </main>
</body>
</html>
