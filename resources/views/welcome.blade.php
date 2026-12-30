{{-- View Layer: Pre-login landing page (Figure 6.2.1.1) --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('AESSS – Autism Early Screening Support System') }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:Arial,Helvetica,sans-serif}
        .hero{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#fff;padding:24px;background:linear-gradient(135deg,#1E4E9C,#3B8FD9)}
        .logo{width:56px;height:56px;border-radius:12px;background:#fff;color:#1E4E9C;font-weight:bold;font-size:26px;display:flex;align-items:center;justify-content:center;margin-bottom:14px}
        h1{font-size:40px;letter-spacing:2px;margin-bottom:6px}
        p{opacity:.9;margin-bottom:22px}
        a{display:inline-block;padding:10px 26px;border-radius:22px;background:#fff;color:#1E4E9C;font-weight:bold;text-decoration:none}
    </style>
</head>
<body>
<main class="hero">
    <div class="logo">A</div>
    <h1>{{ __('AESSS') }}</h1>
    <p>{{ __('Early screening. Better support.') }}</p>
    <a href="{{ route('login') }}">{{ __('Get started') }}</a>
</main>
</body>
</html>
