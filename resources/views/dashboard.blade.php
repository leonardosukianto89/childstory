<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Cerita</title>
<style>
body{font-family:system-ui;margin:0;background:#f5f7fb;color:#172033}.wrap{max-width:1100px;margin:auto;padding:32px}.top,.actions{display:flex;gap:12px;align-items:center;justify-content:space-between}.btn,button{border:0;border-radius:8px;padding:10px 14px;background:#3157d5;color:#fff;text-decoration:none;cursor:pointer}.muted{background:#64748b}.danger{background:#c53030}.card{background:#fff;border-radius:12px;padding:20px;margin:16px 0;box-shadow:0 2px 12px #18233a14}.status{padding:4px 9px;border-radius:99px;background:#e6ebf5}form{display:inline}.flash{background:#dcfce7;padding:12px;border-radius:8px}
</style></head><body><main class="wrap">
<div class="top"><div><h1>Daftar Cerita</h1><p>Kelola halaman dan publikasi cerita.</p></div><div>
<a class="btn" href="{{ route('stories.create') }}">Add New Cerita</a>
<form method="post" action="{{ route('logout') }}">@csrf<button class="muted">Logout</button></form>
</div></div>
@if(session('status'))<p class="flash">{{ session('status') }}</p>@endif
@forelse($stories as $story)<article class="card"><div class="top"><div>
<h2>{{ $story->title }}</h2><span class="status">{{ $story->is_published ? 'Published' : 'Draft' }}</span>
<p>{{ $story->images_count }} halaman · diperbarui {{ $story->updated_at->diffForHumans() }}</p>
</div><div class="actions">
<a class="btn" href="{{ route('stories.edit',$story) }}">Edit</a>
<form method="post" action="{{ route('stories.publish',$story) }}">@csrf @method('PATCH')<button class="muted">{{ $story->is_published?'Unpublish':'Publish' }}</button></form>
<form method="post" action="{{ route('stories.destroy',$story) }}" onsubmit="return confirm('Hapus cerita ini?')">@csrf @method('DELETE')<button class="danger">Hapus</button></form>
</div></div></article>
@empty<div class="card">Belum ada cerita.</div>@endforelse
{{ $stories->links() }}
</main></body></html>
