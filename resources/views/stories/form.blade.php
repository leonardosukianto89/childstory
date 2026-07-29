<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $story->exists ? 'Edit' : 'Tambah' }} Cerita</title>
    <style>
        :root{--bg:#fff8f1;--card:#fff;--ink:#211610;--muted:#765f52;--line:#f1ded0;--brand:#f97316;--brand-dark:#c2410c;--red:#b91c1c;--shadow:0 18px 45px rgba(124,58,18,.12)}
        *{box-sizing:border-box}body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:linear-gradient(180deg,#fff3e6 0,#fff8f1 360px);color:var(--ink)}a{color:inherit;text-decoration:none}.wrap{max-width:1120px;margin:auto;padding:28px 20px 42px}.topbar{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;margin-bottom:18px}.back{display:inline-flex;align-items:center;gap:8px;color:var(--brand-dark);font-weight:900}.panel{background:var(--card);border:1px solid var(--line);border-radius:8px;box-shadow:var(--shadow);overflow:hidden}.hero{padding:24px;background:linear-gradient(135deg,#ffb36c,#f97316);color:#fff}.hero h1{margin:0;font-size:clamp(28px,4vw,40px);line-height:1;font-weight:900}.hero p{margin:10px 0 0;color:rgba(255,255,255,.9)}.body{display:grid;grid-template-columns:minmax(0,420px) 1fr;gap:22px;padding:22px}.field{margin-bottom:18px}label{display:block;margin-bottom:8px;font-weight:900}input[type=text],textarea{width:100%;padding:12px 13px;border:1px solid #ead6c6;border-radius:8px;background:#fffdfb;color:var(--ink);font:inherit}textarea{resize:vertical}.drop{display:grid;place-items:center;min-height:190px;padding:24px;border:2px dashed #f0b98d;border-radius:8px;text-align:center;background:#fff7ed;color:var(--muted);transition:.18s ease}.drop strong{display:block;color:var(--brand-dark);font-size:18px}.drop.over{border-color:var(--brand);background:#ffedd5}.pick{display:inline;color:var(--brand-dark);font-weight:900;cursor:pointer;margin:0}.hint{font-size:13px;color:var(--muted)}.btn,button{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:8px;padding:11px 15px;background:var(--brand);color:#fff;text-decoration:none;font-weight:900;cursor:pointer;min-height:44px}.save{width:100%;margin-top:8px}.remove{background:#fee2e2;color:var(--red);padding:8px 10px;min-height:36px}.flash{margin:0 0 16px;padding:12px 14px;background:#dcfce7;color:#14532d;border-radius:8px;font-weight:700}.error{margin:0 0 16px;padding:12px 14px;background:#fee2e2;color:#7f1d1d;border-radius:8px}.pages-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}.pages-head h2{margin:0;font-size:20px}.counter{padding:6px 10px;border-radius:8px;background:#fff7ed;color:var(--brand-dark);font-weight:900}.list{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}.item{position:relative;border:1px solid var(--line);border-radius:8px;background:#fffdfb;overflow:hidden;cursor:grab}.item.dragging{opacity:.55}.preview{aspect-ratio:4/3;background:#ffeadb;display:grid;place-items:center;color:var(--brand-dark);font-weight:900}.preview img{width:100%;height:100%;object-fit:cover}.info{padding:10px}.name{display:block;min-height:34px;font-size:13px;color:var(--muted);overflow:hidden;text-overflow:ellipsis}.tools{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:8px}.position{font-size:12px;font-weight:900;color:var(--brand-dark)}.progress{height:7px;background:#fed7aa;border-radius:8px;overflow:hidden;margin-top:8px}.bar{height:100%;background:var(--brand);width:0}.empty{padding:28px;border:1px dashed #f0b98d;border-radius:8px;text-align:center;color:var(--muted);background:#fff7ed}.broken .preview{background:#fee2e2;color:#7f1d1d}@media(max-width:860px){.body{grid-template-columns:1fr}.topbar{display:block}.list{grid-template-columns:repeat(auto-fill,minmax(138px,1fr))}}
    </style>
</head>
<body>
<main class="wrap">
    <div class="topbar">
        <a class="back" href="{{ route('dashboard', [], false) }}">&larr; Kembali ke dashboard</a>
    </div>

    <section class="panel">
        <div class="hero">
            <h1>{{ $story->exists ? 'Edit Cerita' : 'Tambah Cerita' }}</h1>
            <p>Atur detail cerita dan susun urutan gambar sesuai halaman baca.</p>
        </div>

        <div class="body">
            <section>
                @if(session('status'))
                    <p class="flash">{{ session('status') }}</p>
                @endif

                @if($errors->any())
                    <div class="error">
                        <strong>Periksa lagi inputnya:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="story-form" method="post" action="{{ $story->exists ? route('stories.update', $story, false) : route('stories.store', [], false) }}">
                    @csrf
                    @if($story->exists)
                        @method('PUT')
                    @endif

                    <div class="field">
                        <label for="title">Judul</label>
                        <input id="title" type="text" name="title" value="{{ old('title', $story->title) }}" maxlength="255" required>
                    </div>

                    <div class="field">
                        <label for="description">Deskripsi</label>
                        <textarea id="description" name="description" rows="6">{{ old('description', $story->description) }}</textarea>
                    </div>

                    <div id="drop" class="drop">
                        <div>
                            <strong>Upload gambar halaman</strong>
                            <p>Tarik dan lepas beberapa gambar di sini, atau <label class="pick">pilih file<input id="files" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden></label>.</p>
                            <p class="hint">Maksimum 10 MB per gambar. Gambar bisa ditarik untuk mengubah urutan.</p>
                        </div>
                    </div>

                    <div id="order"></div>
                    <button id="save" class="save" type="submit">Simpan Cerita</button>
                </form>
            </section>

            <section>
                <div class="pages-head">
                    <h2>Halaman cerita</h2>
                    <span id="counter" class="counter">0 halaman</span>
                </div>

                <div id="list" class="list">
                    @if($story->exists)
                        @foreach($story->images as $image)
                            <div class="item" draggable="true" data-key="old:{{ $image->id }}">
                                <div class="preview">
                                    <img src="{{ $image->url }}" alt="Halaman {{ $loop->iteration }}" loading="lazy" onerror="this.closest('.item').classList.add('broken');this.remove();this.parentElement.textContent='Gambar tidak ditemukan'">
                                </div>
                                <div class="info">
                                    <span class="name">Halaman tersimpan</span>
                                    <div class="tools">
                                        <span class="position">#{{ $loop->iteration }}</span>
                                        <button type="button" class="remove">Hapus</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div id="empty" class="empty" hidden>Belum ada gambar. Upload minimal satu halaman cerita.</div>
            </section>
        </div>
    </section>
</main>

<script>
const drop=document.querySelector('#drop'),input=document.querySelector('#files'),list=document.querySelector('#list'),order=document.querySelector('#order'),save=document.querySelector('#save'),counter=document.querySelector('#counter'),empty=document.querySelector('#empty');
const uploadUrl=@json(route('stories.upload', [], false));
const csrf=document.querySelector('input[name=_token]').value;
function sync(){
    order.innerHTML='';
    const items=[...list.querySelectorAll('.item[data-key]')];
    items.forEach((el,index)=>{
        const i=document.createElement('input');
        i.type='hidden';
        i.name='image_order[]';
        i.value=el.dataset.key;
        order.append(i);
        const pos=el.querySelector('.position');
        if(pos)pos.textContent=`#${index+1}`;
    });
    counter.textContent=`${items.length} halaman`;
    empty.hidden=items.length>0;
}
function wire(el){
    el.querySelector('.remove').onclick=()=>{el.remove();sync()};
    el.ondragstart=()=>el.classList.add('dragging');
    el.ondragend=()=>{el.classList.remove('dragging');sync()};
}
list.querySelectorAll('.item').forEach(wire);sync();
list.ondragover=e=>{
    e.preventDefault();
    const moving=list.querySelector('.dragging');
    if(!moving)return;
    const after=[...list.querySelectorAll('.item:not(.dragging)')].find(x=>e.clientY<=x.getBoundingClientRect().top+x.offsetHeight/2);
    list.insertBefore(moving,after||null);
};
['dragenter','dragover'].forEach(n=>drop.addEventListener(n,e=>{e.preventDefault();drop.classList.add('over')}));
['dragleave','drop'].forEach(n=>drop.addEventListener(n,e=>{e.preventDefault();drop.classList.remove('over')}));
drop.ondrop=e=>upload([...e.dataTransfer.files]);
input.onchange=()=>{upload([...input.files]);input.value=''};
function upload(files){files.forEach(file=>{
    if(!file.type.startsWith('image/')||file.size>10*1024*1024){alert(`${file.name}: harus gambar dan maksimum 10 MB`);return}
    const el=document.createElement('div');
    el.className='item';
    el.draggable=true;
    el.innerHTML=`<div class="preview"><img src="${URL.createObjectURL(file)}" alt=""></div><div class="info"><span class="name"></span><div class="progress"><div class="bar"></div></div><div class="tools"><span class="position">#</span><button type="button" class="remove">Hapus</button></div></div>`;
    el.querySelector('.name').textContent=file.name;
    list.append(el);
    wire(el);
    sync();

    const fd=new FormData();
    fd.append('image',file);
    const xhr=new XMLHttpRequest();
    xhr.open('POST',uploadUrl);
    xhr.setRequestHeader('X-CSRF-TOKEN',csrf);
    xhr.upload.onprogress=e=>{if(e.lengthComputable)el.querySelector('.bar').style.width=`${e.loaded/e.total*100}%`};
    xhr.onload=()=>{
        if(xhr.status>=200&&xhr.status<300){
            const response=JSON.parse(xhr.responseText);
            el.dataset.key='new:'+response.token;
            const progress=el.querySelector('.progress');
            if(progress)progress.remove();
            if(response.url)el.querySelector('img').src=response.url;
            sync();
        }else{
            el.remove();
            sync();
            alert(`Upload ${file.name} gagal.`);
        }
    };
    xhr.onerror=()=>{
        el.remove();
        sync();
        alert(`Upload ${file.name} gagal.`);
    };
    xhr.send(fd);
})}
document.querySelector('#story-form').onsubmit=e=>{
    if(list.querySelector('.progress')){
        e.preventDefault();
        alert('Tunggu seluruh upload selesai.');
        return;
    }
    sync();
    if(!order.children.length){
        e.preventDefault();
        alert('Tambahkan setidaknya satu gambar.');
    }
};
</script>
</body>
</html>
