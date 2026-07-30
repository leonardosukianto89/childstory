<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $story->title }} - Child Story</title>
    <style>
        :root{--ink:#fff;--muted:rgba(255,255,255,.74);--panel:rgba(255,255,255,.12);--brand:#f97316}
        *{box-sizing:border-box}html,body{height:100%}body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#201512;color:var(--ink)}a{text-decoration:none;color:inherit}.top{position:sticky;top:0;z-index:2;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:12px 14px;background:linear-gradient(180deg,rgba(32,21,18,.96),rgba(32,21,18,.72));backdrop-filter:blur(10px)}.back{display:inline-flex;align-items:center;gap:8px;border-radius:8px;padding:10px 12px;background:var(--panel);font-weight:900}.title{min-width:0;flex:1}.title h1{margin:0;font-size:17px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.title p{margin:4px 0 0;color:var(--muted);font-size:13px}.reader{height:calc(100dvh - 76px);display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;-webkit-overflow-scrolling:touch}.page{min-width:100%;height:100%;scroll-snap-align:center;display:grid;place-items:center;padding:14px}.frame{width:100%;height:100%;border-radius:8px;background:#fff8f1;display:grid;place-items:center;overflow:hidden}.frame img{max-width:100%;max-height:100%;object-fit:contain}.empty{height:calc(100dvh - 76px);display:grid;place-items:center;text-align:center;color:var(--muted);padding:24px}.hint{position:fixed;left:50%;bottom:14px;transform:translateX(-50%);padding:9px 12px;border-radius:8px;background:rgba(0,0,0,.42);font-size:13px;color:#fff}@media(min-width:760px){.page{padding:24px}.top{padding:14px 24px}.title h1{font-size:20px}.frame{max-width:960px}}
    </style>
</head>
<body>
<header class="top">
    <a class="back" href="{{ route('public.stories.index') }}">&larr; Daftar</a>
    <div class="title">
        <h1>{{ $story->title }}</h1>
        <p>{{ $story->images->count() }} halaman - geser untuk membaca</p>
    </div>
</header>

@if($story->images->isEmpty())
    <main class="empty">Cerita ini belum memiliki gambar.</main>
@else
    <main class="reader" aria-label="Reader cerita {{ $story->title }}">
        @foreach($story->images as $image)
            <section class="page" aria-label="Halaman {{ $loop->iteration }} dari {{ $story->images->count() }}">
                <div class="frame">
                    <img src="{{ $image->url }}" alt="Halaman {{ $loop->iteration }} {{ $story->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                </div>
            </section>
        @endforeach
    </main>
    <div class="hint">Geser kiri/kanan</div>
@endif
</body>
</html>
