<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Daftar Cerita - Child Story</title>
    <style>
        :root{--bg:#fff8f1;--ink:#211610;--muted:#765f52;--line:#f1ded0;--brand:#f97316;--brand-dark:#c2410c;--card:#fff;--shadow:0 18px 45px rgba(124,58,18,.12)}
        *{box-sizing:border-box}body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:linear-gradient(180deg,#fff0df 0,#fff8f1 360px,#fff 100%);color:var(--ink)}a{text-decoration:none;color:inherit}.wrap{width:min(1120px,calc(100% - 32px));margin:auto}.nav{display:flex;align-items:center;justify-content:space-between;padding:20px 0}.brand{display:flex;gap:10px;align-items:center;font-weight:950}.logo{width:40px;height:40px;border-radius:8px;background:linear-gradient(135deg,#ffb36c,#f97316);display:grid;place-items:center;color:#fff}.hero{padding:22px 0 18px}.hero h1{margin:0;font-size:clamp(32px,8vw,56px);line-height:1;font-weight:950}.hero p{margin:10px 0 0;color:var(--muted);line-height:1.6}.toolbar{display:grid;grid-template-columns:1fr 230px auto;gap:10px;margin:18px 0}.toolbar input,.toolbar select{width:100%;border:1px solid var(--line);border-radius:8px;background:#fff;padding:12px 13px;font:inherit;color:var(--ink)}.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:8px;background:var(--brand);color:#fff;padding:12px 16px;font-weight:900;cursor:pointer}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;margin-top:14px}.card{background:#fff;border:1px solid var(--line);border-radius:8px;overflow:hidden;box-shadow:0 14px 34px rgba(124,58,18,.08)}.cover{aspect-ratio:4/3;background:#ffeadb;display:grid;place-items:center;color:var(--brand-dark);font-weight:900}.cover img{width:100%;height:100%;object-fit:cover}.content{padding:14px}.content h2{font-size:18px;line-height:1.2;margin:0 0 8px}.content p{margin:0;color:var(--muted);font-size:14px}.meta{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:13px;color:var(--brand-dark);font-weight:900;font-size:13px}.empty{margin:20px 0;padding:34px;text-align:center;background:#fff;border:1px dashed #f0b98d;border-radius:8px;color:var(--muted)}.pagination{display:flex;justify-content:center;margin:24px 0 34px}.pagination nav{display:flex;gap:6px;flex-wrap:wrap}.pagination a,.pagination span{display:inline-flex;min-width:40px;height:40px;align-items:center;justify-content:center;border-radius:8px;border:1px solid var(--line);background:#fff;padding:0 10px}.pagination span[aria-current]{background:var(--brand);color:#fff;border-color:var(--brand)}@media(max-width:680px){.wrap{width:min(100% - 24px,1120px)}.nav{align-items:flex-start}.toolbar{grid-template-columns:1fr}.grid{grid-template-columns:1fr}.card{display:grid;grid-template-columns:120px 1fr}.cover{height:100%;aspect-ratio:auto}.content h2{font-size:16px}.btn{width:100%}}
    </style>
</head>
<body>
<header class="wrap nav">
    <a class="brand" href="{{ url('/') }}"><span class="logo">CS</span><span>Child Story</span></a>
    <a class="btn" href="{{ route('login') }}">Login Admin</a>
</header>

<main class="wrap">
    <section class="hero">
        <h1>Daftar Cerita</h1>
        <p>Pilih cerita bergambar dan geser halaman seperti membaca di aplikasi mobile.</p>
    </section>

    <form class="toolbar" action="{{ route('public.stories.index') }}" method="get">
        <input type="search" name="search" value="{{ $search }}" placeholder="Cari judul cerita">
        <select name="sort">
            <option value="newest" @selected($sort === 'newest')>Terbaru dipublish</option>
            <option value="oldest" @selected($sort === 'oldest')>Terlama dipublish</option>
            <option value="title_asc" @selected($sort === 'title_asc')>A-Z</option>
            <option value="title_desc" @selected($sort === 'title_desc')>Z-A</option>
        </select>
        <button class="btn" type="submit">Terapkan</button>
    </form>

    @forelse($stories as $story)
        @if($loop->first)<section class="grid">@endif
        @php($cover = $story->cover_url ?: $story->firstImage?->url)
        <a class="card" href="{{ route('public.stories.show', $story->slug ?: $story->id) }}">
            <div class="cover">
                @if($cover)
                    <img src="{{ $cover }}" alt="Cover {{ $story->title }}" loading="lazy">
                @else
                    Belum ada gambar
                @endif
            </div>
            <div class="content">
                <h2>{{ $story->title }}</h2>
                <p>{{ \Illuminate\Support\Str::limit($story->description ?: 'Cerita bergambar untuk anak.', 92) }}</p>
                <div class="meta">
                    <span>{{ $story->images_count ?? $story->images()->count() }} halaman</span>
                    <span>{{ $story->published_at?->format('d M Y') }}</span>
                </div>
            </div>
        </a>
        @if($loop->last)</section>@endif
    @empty
        <div class="empty">Belum ada cerita yang cocok.</div>
    @endforelse

    <div class="pagination">{{ $stories->links() }}</div>
</main>
</body>
</html>
