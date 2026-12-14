@extends('layouts.app')

@section('title', 'PetCare | Sitter CCTV Links')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>
.admin-wrap{padding:22px 18px 90px}.link-card{padding:18px;margin:14px 0}.link-card label{display:block;font-weight:700;margin:12px 0 7px}.link-card input{width:100%;padding:12px;border:1px solid #d9e6f6;border-radius:12px}.link-card button{margin-top:12px}.admin-note{font-size:13px;color:#71829a;line-height:1.6}
    </style>
@endpush

@section('content')
<div id="adminNavMount"></div><main class="shell admin-wrap"><header class="topline"><a href="{{ url('/admin/refunds') }}">← Admin</a><h1>Sitter CCTV Links</h1></header><p class="admin-note">Demo admin utility. Add the authorized HTTPS link for each Pet Care House sitter. Pet Owners will only see the external Open CCTV link on the sitter profile.</p><div id="linkForms"></div></main>
@endsection

@push('scripts')

<script>
(()=>{const sitters=[['s1','Evan Luca'],['s2','Noah Rhase'],['s3','Milan Chase']];const root=document.getElementById('linkForms');root.innerHTML=sitters.map(([id,name])=>`<form class="card link-card" data-sitter="${id}"><h2>${name}</h2><label for="url-${id}">External CCTV URL</label><input id="url-${id}" type="url" placeholder="https://camera-provider.example/secure-link" value="${(localStorage.getItem('petcareCCTVLink_'+id)||'').replace(/&/g,'&amp;').replace(/"/g,'&quot;')}" required><button class="btn" type="submit">Save link</button><p class="admin-note">The URL opens in a separate browser tab. No camera stream is embedded in PetCare.</p></form>`).join('');root.querySelectorAll('form').forEach(form=>form.addEventListener('submit',e=>{e.preventDefault();const id=form.dataset.sitter,url=form.querySelector('input').value.trim();try{const u=new URL(url);if(!['http:','https:'].includes(u.protocol))throw Error();localStorage.setItem('petcareCCTVLink_'+id,url);alert('CCTV external link saved for '+form.querySelector('h2').textContent+'.');}catch{alert('Please enter a valid http or https URL.');}}));})();
</script>

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

