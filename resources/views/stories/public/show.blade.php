<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $story->title }} - Child Story</title>
    <style>
        :root{--ink:#fff;--muted:rgba(255,255,255,.74);--panel:rgba(255,255,255,.12);--brand:#f97316;--dark:#201512}
        *{box-sizing:border-box}html,body{height:100%}body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:radial-gradient(circle at top,#4c2414 0,#201512 48%,#120c0a 100%);color:var(--ink);overflow:hidden}a{text-decoration:none;color:inherit}button{font:inherit}.top{position:sticky;top:0;z-index:4;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:12px 14px;background:linear-gradient(180deg,rgba(32,21,18,.96),rgba(32,21,18,.72));backdrop-filter:blur(10px);border-bottom:1px solid rgba(255,255,255,.1)}.back{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:10px 13px;background:var(--panel);font-weight:900}.title{min-width:0;flex:1}.title h1{margin:0;font-size:17px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.title p{margin:4px 0 0;color:var(--muted);font-size:13px}.reader-shell{position:relative;height:calc(100dvh - 76px);overflow:hidden}.reader{height:100%;overflow:hidden;touch-action:pan-y}.track{height:100%;display:flex;transition:transform .34s ease;will-change:transform}.page{min-width:100%;height:100%;display:grid;place-items:center;padding:14px 14px 82px}.frame{width:100%;height:100%;border-radius:18px;background:#fff8f1;box-shadow:0 24px 70px rgba(0,0,0,.28);display:grid;place-items:center;overflow:hidden}.frame img{max-width:100%;max-height:100%;object-fit:contain}.empty{height:calc(100dvh - 76px);display:grid;place-items:center;text-align:center;color:var(--muted);padding:24px}.controls{position:absolute;inset:0;pointer-events:none;display:flex;align-items:center;justify-content:space-between;padding:0 12px}.nav{pointer-events:auto;width:46px;height:46px;border:0;border-radius:999px;background:rgba(255,255,255,.9);color:#2a1710;font-size:28px;font-weight:900;line-height:1;display:grid;place-items:center;box-shadow:0 12px 36px rgba(0,0,0,.28);cursor:pointer;transition:transform .16s ease,opacity .16s ease}.nav:hover{transform:scale(1.05)}.nav:disabled{opacity:.32;cursor:not-allowed;transform:none}.bottom{position:absolute;left:50%;bottom:16px;transform:translateX(-50%);display:flex;align-items:center;gap:10px;max-width:calc(100% - 24px);padding:9px 12px;border-radius:999px;background:rgba(0,0,0,.48);backdrop-filter:blur(10px);font-size:13px;color:#fff}.counter{font-weight:900}.hint{color:rgba(255,255,255,.72);white-space:nowrap}@media(min-width:760px){.top{padding:14px 24px}.title h1{font-size:20px}.page{padding:28px 96px 86px}.frame{max-width:1040px;border-radius:24px}.nav{width:58px;height:58px;font-size:34px}.controls{padding:0 26px}.hint::after{content:" • tombol keyboard ← →"}}@media(max-width:759px){.hint{font-size:0}.hint::after{content:"Swipe atau tombol";font-size:13px}.controls{align-items:flex-end;padding:0 16px 16px}.nav{width:44px;height:44px;background:rgba(255,255,255,.82)}}
    </style>
</head>
<body>
<header class="top">
    <a class="back" href="{{ route('public.stories.index') }}">&larr; Daftar</a>
    <div class="title">
        <h1>{{ $story->title }}</h1>
        <p>{{ $story->images->count() }} halaman - gunakan tombol atau swipe</p>
    </div>
</header>

@if($story->images->isEmpty())
    <main class="empty">Cerita ini belum memiliki gambar.</main>
@else
    <main class="reader-shell" aria-label="Reader cerita {{ $story->title }}">
        <div class="reader" id="reader">
            <div class="track" id="readerTrack">
                @foreach($story->images as $image)
                    <section class="page" aria-label="Halaman {{ $loop->iteration }} dari {{ $story->images->count() }}">
                        <div class="frame">
                            <img src="{{ $image->url }}" alt="Halaman {{ $loop->iteration }} {{ $story->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
        <div class="controls" aria-hidden="false">
            <button class="nav" id="prevPage" type="button" aria-label="Halaman sebelumnya">&lsaquo;</button>
            <button class="nav" id="nextPage" type="button" aria-label="Halaman berikutnya">&rsaquo;</button>
        </div>
        <div class="bottom">
            <span class="counter"><span id="currentPage">1</span> / {{ $story->images->count() }}</span>
            <span class="hint">Gunakan Prev/Next</span>
        </div>
    </main>
    <script>
        (() => {
            const reader = document.getElementById('reader');
            const track = document.getElementById('readerTrack');
            const prev = document.getElementById('prevPage');
            const next = document.getElementById('nextPage');
            const current = document.getElementById('currentPage');
            const total = {{ $story->images->count() }};
            let index = 0;
            let touchStartX = 0;
            let touchStartY = 0;

            const preloadNext = () => {
                const image = track.children[index + 1]?.querySelector('img');
                if (image?.dataset?.src) {
                    image.src = image.dataset.src;
                }
            };

            const render = () => {
                track.style.transform = `translateX(-${index * 100}%)`;
                current.textContent = index + 1;
                prev.disabled = index === 0;
                next.disabled = index === total - 1;
                preloadNext();
            };

            const goTo = (target) => {
                index = Math.max(0, Math.min(total - 1, target));
                render();
            };

            prev.addEventListener('click', () => goTo(index - 1));
            next.addEventListener('click', () => goTo(index + 1));

            document.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') goTo(index - 1);
                if (event.key === 'ArrowRight') goTo(index + 1);
            });

            reader.addEventListener('touchstart', (event) => {
                touchStartX = event.changedTouches[0].clientX;
                touchStartY = event.changedTouches[0].clientY;
            }, {passive: true});

            reader.addEventListener('touchend', (event) => {
                const dx = event.changedTouches[0].clientX - touchStartX;
                const dy = event.changedTouches[0].clientY - touchStartY;
                if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy)) {
                    goTo(index + (dx < 0 ? 1 : -1));
                }
            }, {passive: true});

            render();
        })();
    </script>
@endif
</body>
</html>
