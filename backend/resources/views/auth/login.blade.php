<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Artha Buana Presence</title>
    <style>
        :root { font-family: Inter, system-ui, -apple-system, Segoe UI, sans-serif; color: #21364b; background: #f3f7f8; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1fr) minmax(400px, 46%); }
        .welcome { padding: clamp(32px, 6vw, 80px); display: flex; flex-direction: column; justify-content: space-between; background: linear-gradient(140deg, #142b45, #087f6b); color: #fff; overflow: hidden; position: relative; }
        .welcome::after { content: ''; position: absolute; width: 500px; height: 500px; right: -180px; bottom: -190px; border: 1px solid #ffffff3b; border-radius: 50%; box-shadow: 0 0 0 80px #ffffff0d, 0 0 0 160px #ffffff0a; }
        .welcome strong { font-size: 18px; letter-spacing: -.03em; }
        .welcome .login-brand { display: flex; align-items: center; gap: 12px; }
        .welcome .login-brand img { width: 43px; height: 43px; object-fit: contain; padding: 5px; margin: 0; background: #fff; border-radius: 11px; }
        .welcome div { position: relative; z-index: 1; }
        .welcome h2 { max-width: 540px; margin: 0 0 14px; font-size: clamp(32px, 4vw, 54px); line-height: 1.1; letter-spacing: -.04em; }
        .welcome p { color: #d2eee7; max-width: 430px; font-size: 16px; line-height: 1.7; }
        .welcome small { position: relative; z-index: 1; color: #d2eee7; }
        .form-side { display: grid; place-items: center; padding: 35px; }
        main { width: min(100%, 420px); animation: appear .5s ease both; }
        img { display: block; width: 235px; max-height: 95px; object-fit: contain; object-position: left; margin-bottom: 42px; }
        .eyebrow { color: #087f6b; font-size: 11px; font-weight: 800; letter-spacing: .15em; }
        h1 { margin: 9px 0 7px; color: #142b45; font-size: 29px; letter-spacing: -.035em; }
        main p { margin: 0 0 32px; color: #718398; font-size: 14px; }
        label { display: block; margin: 0 0 7px; font-size: 13px; font-weight: 700; }
        input { width: 100%; height: 48px; padding: 0 14px; margin-bottom: 19px; border: 1px solid #dce5eb; border-radius: 10px; background: #fff; font: inherit; transition: border-color .2s, box-shadow .2s; }
        input:focus { outline: none; border-color: #087f6b; box-shadow: 0 0 0 4px #087f6b1f; }
        button { width: 100%; height: 49px; margin-top: 8px; border: 0; border-radius: 10px; background: #087f6b; color: #fff; font: inherit; font-weight: 700; cursor: pointer; transition: background .2s, transform .2s; }
        button:hover { background: #056653; transform: translateY(-2px); }
        .error { margin-bottom: 18px; color: #b42318; font-size: 14px; }
        @keyframes appear { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 800px) { body { display: block; } .welcome { min-height: 180px; padding: 28px; } .welcome h2, .welcome p, .welcome small { display: none; } .form-side { min-height: calc(100vh - 180px); padding: 32px 24px; } img { margin-bottom: 30px; } }
        @media (prefers-reduced-motion: reduce) { *, *::after { animation: none !important; transition: none !important; } }
    </style>
</head>
<body>
<section class="welcome"><div class="login-brand"><img src="{{ asset('images/logo-mark-artha-2026.png') }}" alt="Logo Artha Buana"><strong>Artha Buana Presence</strong></div><div><h2>Kehadiran tim, dalam satu ruang kerja.</h2><p>Pantau aktivitas, kelola pengajuan, dan lihat laporan dengan lebih mudah setiap hari.</p></div><small>PT Artha Buana Primacoal</small></section>
<div class="form-side"><main>
    <img src="{{ asset('images/logo-artha-2026.png') }}" alt="Logo PT Artha Buana Primacoal">
    <span class="eyebrow">ADMIN WORKSPACE</span>
    <h1>Selamat datang kembali</h1>
    <p>Masuk untuk melanjutkan pengelolaan kehadiran.</p>
    @if ($errors->any()) <div class="error" role="alert">{{ $errors->first() }}</div> @endif
    <form method="post" action="{{ route('login.submit') }}">
        @csrf
        <label for="username">Username</label>
        <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Masuk</button>
    </form>
    @if (session('status')) <p style="margin-top:18px;color:#087f6b">{{ session('status') }}</p> @endif
    <a href="{{ route('password.request') }}" style="display:block;margin-top:18px;text-align:center;color:#087f6b;font-size:13px">Lupa password?</a>
</main></div>
</body>
</html>
