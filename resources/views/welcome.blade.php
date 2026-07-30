<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>StoryChild</title>
    <style>
        :root{--bg:#fff8f1;--ink:#211610;--muted:#765f52;--line:#f1ded0;--brand:#f97316;--brand-dark:#c2410c;--card:#fff;--green:#15803d;--shadow:0 24px 60px rgba(124,58,18,.14)}
        *{box-sizing:border-box}body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:linear-gradient(180deg,#fff0df 0,#fff8f1 58%,#fff 100%);color:var(--ink)}a{text-decoration:none;color:inherit}.wrap{width:min(1120px,calc(100% - 40px));margin:auto}.nav{display:flex;align-items:center;justify-content:space-between;padding:22px 0}.brand{display:flex;align-items:center;gap:10px;font-weight:950;font-size:20px}.logo{width:42px;height:42px;border-radius:8px;background:linear-gradient(135deg,#ffb36c,#f97316);display:grid;place-items:center;color:#fff;box-shadow:0 12px 28px rgba(249,115,22,.25)}.login{display:inline-flex;align-items:center;justify-content:center;border-radius:8px;padding:11px 16px;background:var(--brand);color:#fff;font-weight:900;box-shadow:0 12px 28px rgba(249,115,22,.22)}.hero{display:grid;grid-template-columns:minmax(0,1fr) 430px;gap:36px;align-items:center;padding:46px 0 64px}.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:7px 10px;border-radius:8px;background:#fff7ed;border:1px solid var(--line);color:var(--brand-dark);font-weight:900;font-size:13px}.hero h1{margin:18px 0 14px;font-size:clamp(42px,7vw,76px);line-height:.95;letter-spacing:0;font-weight:950}.hero p{margin:0;max-width:660px;color:var(--muted);font-size:18px;line-height:1.7}.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:28px}.btn{display:inline-flex;align-items:center;justify-content:center;border-radius:8px;padding:13px 18px;font-weight:950}.primary{background:var(--brand);color:#fff;box-shadow:0 14px 32px rgba(249,115,22,.24)}.secondary{background:#fff;color:var(--brand-dark);border:1px solid var(--line)}.preview{position:relative;min-height:500px}.book{position:absolute;inset:20px 0 0 34px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:var(--shadow);overflow:hidden;transform:rotate(2deg)}.cover{height:64%;padding:28px;background:linear-gradient(145deg,#ffb36c,#fb7185);display:flex;flex-direction:column;justify-content:space-between;color:#fff}.cover small{font-weight:900;opacity:.9}.cover strong{display:block;font-size:44px;line-height:1;font-weight:950}.pages{padding:20px}.line{height:12px;border-radius:8px;background:#ffe3cf;margin-bottom:12px}.line:nth-child(2){width:82%}.line:nth-child(3){width:62%}.mini{position:absolute;left:0;bottom:34px;width:210px;background:#fff;border:1px solid var(--line);border-radius:8px;padding:14px;box-shadow:0 18px 38px rgba(124,58,18,.13)}.mini h3{margin:0 0 9px;font-size:15px}.mini-row{display:flex;align-items:center;gap:9px;color:var(--muted);font-weight:800;font-size:13px}.dot{width:10px;height:10px;border-radius:50%;background:var(--green)}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;padding:0 0 42px}.stat{background:#fff;border:1px solid var(--line);border-radius:8px;padding:18px;box-shadow:0 12px 34px rgba(124,58,18,.07)}.stat strong{display:block;font-size:26px}.stat span{color:var(--muted);font-weight:750}.footer{padding:26px 0;color:var(--muted);border-top:1px solid var(--line);font-size:14px}@media(max-width:880px){.hero{grid-template-columns:1fr;padding-top:26px}.preview{min-height:430px}.book{left:24px;right:0}.stats{grid-template-columns:1fr}}@media(max-width:560px){.wrap{width:min(100% - 28px,1120px)}.nav{align-items:flex-start}.hero h1{font-size:42px}.actions .btn{width:100%}.preview{min-height:360px}.book{inset:10px 0 0 18px}.mini{bottom:10px}.cover strong{font-size:34px}}
    </style>
</head>
<body>
<header class="wrap nav">
    <a class="brand" href="{{ url('/') }}">
        <span class="logo">SC</span>
        <span>StoryChild</span>
    </a>
    <a class="login" href="{{ route('login') }}">Login Admin</a>
</header>

<main class="wrap">
    <section class="hero">
        <div>
            <span class="eyebrow">Platform cerita anak digital</span>
            <h1>Kelola cerita bergambar dengan lebih mudah.</h1>
            <p>StoryChild membantu admin menata cerita, mengurutkan halaman gambar, mengatur publikasi, dan menyiapkan konten agar bisa dibaca nyaman dari aplikasi mobile.</p>
            <div class="actions">
                <a class="btn primary" href="{{ route('login') }}">Masuk Dashboard</a>
                <a class="btn secondary" href="{{ route('public.stories.index') }}">Lihat Cerita</a>
            </div>
        </div>

        <div class="preview" aria-hidden="true">
            <div class="book">
                <div class="cover">
                    <small>Cerita pilihan</small>
                    <strong>Kancil dan Pelangi</strong>
                    <small>Siap dibaca online dan offline</small>
                </div>
                <div class="pages">
                    <div class="line"></div>
                    <div class="line"></div>
                    <div class="line"></div>
                </div>
            </div>
            <div class="mini">
                <h3>Status publikasi</h3>
                <div class="mini-row"><span class="dot"></span><span>Konten siap tampil di aplikasi</span></div>
            </div>
        </div>
    </section>

    <section class="stats">
        <div class="stat">
            <strong>Upload</strong>
            <span>Tambah banyak gambar halaman sekaligus.</span>
        </div>
        <div class="stat">
            <strong>Urutkan</strong>
            <span>Susun halaman dengan drag and drop.</span>
        </div>
        <div class="stat">
            <strong>Publish</strong>
            <span>Kontrol cerita yang tampil di aplikasi.</span>
        </div>
    </section>
</main>

<footer class="wrap footer">
    StoryChild admin panel
</footer>
</body>
</html>
