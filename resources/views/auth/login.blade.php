<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login Admin - Child Story</title>
    <style>
        :root{--bg:#fff8f1;--card:#fff;--ink:#211610;--muted:#765f52;--line:#f1ded0;--brand:#f97316;--brand-dark:#c2410c;--red:#b91c1c;--shadow:0 24px 60px rgba(124,58,18,.14)}
        *{box-sizing:border-box}body{margin:0;min-height:100dvh;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:linear-gradient(135deg,#fff0df,#fff8f1 48%,#fff);color:var(--ink);display:grid;place-items:center;padding:20px}a{text-decoration:none;color:inherit}.shell{width:min(980px,100%);display:grid;grid-template-columns:1fr 420px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:var(--shadow);overflow:hidden}.intro{padding:34px;background:linear-gradient(135deg,#ffb36c,#f97316);color:#fff;display:flex;flex-direction:column;justify-content:space-between;min-height:520px}.brand{display:flex;align-items:center;gap:10px;font-weight:950;font-size:20px}.logo{width:42px;height:42px;border-radius:8px;background:rgba(255,255,255,.2);display:grid;place-items:center}.intro h1{font-size:clamp(34px,6vw,56px);line-height:1;margin:50px 0 14px;font-weight:950}.intro p{font-size:17px;line-height:1.65;margin:0;color:rgba(255,255,255,.9)}.panel{padding:34px;display:flex;flex-direction:column;justify-content:center}.panel h2{margin:0;font-size:28px}.panel .sub{margin:8px 0 26px;color:var(--muted)}.field{margin-bottom:16px}label{display:block;font-weight:900;margin-bottom:8px}input[type=email],input[type=password]{width:100%;border:1px solid var(--line);border-radius:8px;padding:13px 14px;font:inherit;color:var(--ink);background:#fffdfb}.remember{display:flex;align-items:center;gap:9px;color:var(--muted);font-weight:700;margin:4px 0 18px}.btn{width:100%;border:0;border-radius:8px;background:var(--brand);color:#fff;font-weight:950;padding:13px 16px;font:inherit;cursor:pointer}.back{display:inline-flex;margin-top:18px;color:var(--brand-dark);font-weight:900}.error,.flash{padding:12px 14px;border-radius:8px;margin:0 0 16px;font-weight:750}.error{background:#fee2e2;color:#7f1d1d}.flash{background:#dcfce7;color:#14532d}@media(max-width:780px){body{display:block;padding:0;background:#fff8f1}.shell{min-height:100dvh;display:block;border:0;border-radius:0}.intro{min-height:auto;padding:24px}.intro h1{margin:32px 0 12px;font-size:36px}.panel{padding:24px}.panel h2{font-size:25px}}
    </style>
</head>
<body>
<main class="shell">
    <section class="intro">
        <a class="brand" href="{{ url('/') }}"><span class="logo">CS</span><span>Child Story</span></a>
        <div>
            <h1>Masuk ke panel cerita.</h1>
            <p>Kelola cerita bergambar, upload halaman, dan publish konten untuk pembaca kecil dengan alur yang lebih rapi.</p>
        </div>
    </section>

    <section class="panel">
        <h2>Login Admin</h2>
        <p class="sub">Gunakan akun admin untuk melanjutkan ke dashboard.</p>

        @if(session('status'))
            <p class="flash">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="error">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="remember">
                <input type="checkbox" name="remember" value="1">
                Ingat saya
            </label>
            <button class="btn" type="submit">Masuk Dashboard</button>
        </form>
        <a class="back" href="{{ route('public.stories.index') }}">Lihat cerita publik</a>
    </section>
</main>
</body>
</html>
