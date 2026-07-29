<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $story->exists?'Edit':'Tambah' }} Cerita</title>
<style>
body{font-family:system-ui;background:#f5f7fb;color:#172033}.wrap{max-width:850px;margin:30px auto;padding:24px;background:white;border-radius:14px}label{display:block;font-weight:650;margin-top:18px}input[type=text],textarea{width:100%;box-sizing:border-box;padding:11px;border:1px solid #ccd3df;border-radius:8px}.drop{margin-top:18px;padding:32px;border:2px dashed #94a3b8;border-radius:12px;text-align:center;background:#f8fafc}.drop.over{border-color:#3157d5;background:#eef2ff}.item{display:flex;align-items:center;gap:14px;padding:10px;margin-top:9px;background:#f1f5f9;border-radius:9px;cursor:grab}.item img{width:80px;height:60px;object-fit:cover;border-radius:6px}.item .name{flex:1}.progress{height:6px;background:#cbd5e1;border-radius:8px;overflow:hidden}.bar{height:100%;background:#3157d5;width:0}.btn,button{margin-top:18px;border:0;border-radius:8px;padding:11px 16px;background:#3157d5;color:#fff;text-decoration:none;cursor:pointer}.remove{margin:0;background:#c53030}.error{color:#b91c1c}.flash{background:#dcfce7;padding:10px}
</style></head><body><main class="wrap">
<a href="{{ route('dashboard') }}">← Kembali</a><h1>{{ $story->exists?'Edit':'Tambah' }} Cerita</h1>
@if(session('status'))<p class="flash">{{ session('status') }}</p>@endif
@if($errors->any())<div class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form id="story-form" method="post" action="{{ $story->exists?route('stories.update',$story):route('stories.store') }}">
@csrf @if($story->exists) @method('PUT') @endif
<label>Judul</label><input type="text" name="title" value="{{ old('title',$story->title) }}" maxlength="255" required>
<label>Deskripsi</label><textarea name="description" rows="5">{{ old('description',$story->description) }}</textarea>
<div id="drop" class="drop">Tarik & lepas beberapa gambar di sini, atau <label style="display:inline;color:#3157d5;cursor:pointer">pilih file<input id="files" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden></label><br><small>Maksimum 10 MB per gambar. Tarik item untuk mengatur urutan halaman.</small></div>
<div id="list">
@if($story->exists) @foreach($story->images as $image)
<div class="item" draggable="true" data-key="old:{{ $image->id }}"><img src="{{ Storage::disk('public')->url($image->path) }}"><span class="name">Halaman tersimpan</span><button type="button" class="remove">Hapus</button></div>
@endforeach @endif
</div>
<div id="order"></div><button id="save" type="submit">Simpan Cerita</button>
</form></main>
<script>
const drop=document.querySelector('#drop'),input=document.querySelector('#files'),list=document.querySelector('#list'),order=document.querySelector('#order'),save=document.querySelector('#save');
const csrf=document.querySelector('input[name=_token]').value;
function sync(){order.innerHTML='';list.querySelectorAll('.item[data-key]').forEach(el=>{const i=document.createElement('input');i.type='hidden';i.name='image_order[]';i.value=el.dataset.key;order.append(i)})}
function wire(el){el.querySelector('.remove').onclick=()=>{el.remove();sync()};el.ondragstart=()=>el.classList.add('dragging');el.ondragend=()=>{el.classList.remove('dragging');sync()}}
list.querySelectorAll('.item').forEach(wire);sync();
list.ondragover=e=>{e.preventDefault();const moving=list.querySelector('.dragging');if(!moving)return;const after=[...list.querySelectorAll('.item:not(.dragging)')].find(x=>e.clientY<=x.getBoundingClientRect().top+x.offsetHeight/2);list.insertBefore(moving,after||null)};
['dragenter','dragover'].forEach(n=>drop.addEventListener(n,e=>{e.preventDefault();drop.classList.add('over')}));
['dragleave','drop'].forEach(n=>drop.addEventListener(n,e=>{e.preventDefault();drop.classList.remove('over')}));
drop.ondrop=e=>upload([...e.dataTransfer.files]);input.onchange=()=>upload([...input.files]);
function upload(files){files.forEach(file=>{
 if(!file.type.startsWith('image/')||file.size>10*1024*1024){alert(`${file.name}: harus gambar dan maksimum 10 MB`);return}
 const el=document.createElement('div');el.className='item';el.draggable=true;el.innerHTML=`<img src="${URL.createObjectURL(file)}"><span class="name"></span><div class="progress"><div class="bar"></div></div><button type="button" class="remove">Hapus</button>`;el.querySelector('.name').textContent=file.name;list.append(el);wire(el);
 const fd=new FormData();fd.append('image',file);const xhr=new XMLHttpRequest();xhr.open('POST','{{ route('stories.upload') }}');xhr.setRequestHeader('X-CSRF-TOKEN',csrf);
 xhr.upload.onprogress=e=>{if(e.lengthComputable)el.querySelector('.bar').style.width=`${e.loaded/e.total*100}%`};
 xhr.onload=()=>{if(xhr.status>=200&&xhr.status<300){el.dataset.key='new:'+JSON.parse(xhr.responseText).token;el.querySelector('.progress').remove();sync()}else{el.remove();alert(`Upload ${file.name} gagal.`)}};xhr.onerror=()=>{el.remove();alert(`Upload ${file.name} gagal.`)};xhr.send(fd);
})}
document.querySelector('#story-form').onsubmit=e=>{if(list.querySelector('.progress')){e.preventDefault();alert('Tunggu seluruh upload selesai.');return}sync();if(!order.children.length){e.preventDefault();alert('Tambahkan setidaknya satu gambar.')}}
</script></body></html>
