<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard Cerita</title>
    <style>
        :root{--bg:#fff8f1;--card:#fff;--ink:#211610;--muted:#765f52;--line:#f1ded0;--brand:#f97316;--brand-dark:#c2410c;--green:#15803d;--red:#b91c1c;--shadow:0 18px 45px rgba(124,58,18,.12)}
        *{box-sizing:border-box}body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:linear-gradient(180deg,#fff3e6 0,#fff8f1 360px);color:var(--ink)}a{color:inherit}.wrap{max-width:1180px;margin:auto;padding:28px 20px 42px}.hero{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;padding:24px;background:linear-gradient(135deg,#ffb36c,#f97316);border-radius:8px;color:#fff;box-shadow:var(--shadow)}.hero h1{margin:0;font-size:clamp(28px,4vw,42px);line-height:1;font-weight:900}.hero p{max-width:620px;margin:10px 0 0;color:rgba(255,255,255,.9);font-size:16px}.hero-actions,.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.btn,button{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:8px;padding:10px 14px;background:var(--brand);color:#fff;text-decoration:none;font-weight:800;cursor:pointer;min-height:42px}.hero .btn{background:#fff;color:var(--brand-dark)}.muted{background:#7c6254}.danger{background:var(--red)}.ghost{background:#fff7ed;color:var(--brand-dark);border:1px solid var(--line)}form{display:inline}.flash{margin:18px 0 0;padding:12px 14px;background:#dcfce7;color:#14532d;border-radius:8px;font-weight:700}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-top:20px}.card{display:flex;gap:14px;align-items:stretch;background:var(--card);border:1px solid var(--line);border-radius:8px;padding:12px;box-shadow:0 10px 30px rgba(124,58,18,.07)}.thumb{width:104px;min-width:104px;border-radius:8px;background:#ffeadb;overflow:hidden;display:grid;place-items:center;color:var(--brand);font-weight:900}.thumb img{width:100%;height:100%;object-fit:cover}.content{min-width:0;flex:1;display:flex;flex-direction:column}.title-row{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}.card h2{margin:0;font-size:18px;line-height:1.2}.status{display:inline-flex;align-items:center;border-radius:8px;padding:5px 8px;font-size:12px;font-weight:900}.published{background:#dcfce7;color:var(--green)}.draft{background:#f1f5f9;color:#475569}.meta{margin:9px 0 14px;color:var(--muted);font-size:14px}.actions{margin-top:auto}.empty{margin-top:20px;padding:36px;background:#fff;border:1px dashed #f0b98d;border-radius:8px;text-align:center;color:var(--muted)}.pagination{margin-top:22px}@media(max-width:720px){.hero{display:block}.hero-actions{margin-top:18px}.card{display:block}.thumb{width:100%;height:180px;margin-bottom:12px}.actions .btn,.actions button{flex:1}}
    </style>
</head>
<body>
<main class="wrap">
    <section class="hero">
        <div>
            <h1>Daftar Cerita</h1>
            <p>Kelola cerita, urutan halaman, dan status publikasi untuk aplikasi baca anak.</p>
        </div>
        <div class="hero-actions">
            <a class="btn" href="{{ route('stories.create') }}">+ Tambah Cerita</a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="muted">Logout</button>
            </form>
        </div>
    </section>

    @if(session('status'))
        <p class="flash">{{ session('status') }}</p>
    @endif

    @forelse($stories as $story)
        @if($loop->first)<section class="grid">@endif
        @php($cover = $story->cover_url ?: $story->images->first()?->url)
        <article class="card">
            <div class="thumb">
                @if($cover)
                    <img src="{{ $cover }}" alt="Cover {{ $story->title }}" loading="lazy" onerror="this.remove();this.parentElement.textContent='No image'">
                @else
                    No image
                @endif
            </div>
            <div class="content">
                <div class="title-row">
                    <h2>{{ $story->title }}</h2>
                    <span class="status {{ $story->is_published ? 'published' : 'draft' }}">
                        {{ $story->is_published ? 'Published' : 'Draft' }}
                    </span>
                </div>
                <p class="meta">{{ $story->images_count }} halaman &middot; diperbarui {{ $story->updated_at->diffForHumans() }}</p>
                <div class="actions">
                    <a class="btn" href="{{ route('stories.edit', $story) }}">Edit</a>
                    <form method="post" action="{{ route('stories.publish', $story) }}">
                        @csrf
                        @method('PATCH')
                        <button class="ghost">{{ $story->is_published ? 'Unpublish' : 'Publish' }}</button>
                    </form>
                    <form method="post" action="{{ route('stories.destroy', $story) }}" onsubmit="return confirm('Hapus cerita ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="danger">Hapus</button>
                    </form>
                </div>
            </div>
        </article>
        @if($loop->last)</section>@endif
    @empty
        <div class="empty">
            <h2>Belum ada cerita</h2>
            <p>Mulai dengan menambahkan cerita pertama dan upload gambar halamannya.</p>
            <a class="btn" href="{{ route('stories.create') }}">Tambah Cerita</a>
        </div>
    @endforelse

    <div class="pagination">{{ $stories->links() }}</div>
</main>
</body>
</html>
