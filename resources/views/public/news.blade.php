@extends('layouts.public')

@section('content')
    <section class="public-page-hero"><div class="public-container"><span class="public-eyebrow">Kabar sekolah</span><h1>Berita &amp; <em>pengumuman.</em></h1><p>Informasi dan kabar terbaru dari SMA Negeri Benlutu.</p><div class="public-breadcrumb"><a href="{{ route('dashboard') }}">Beranda</a><span>/</span><span>Berita</span></div></div></section>
    <section class="public-section"><div class="public-container"><div class="public-empty-state" data-aos="fade-up"><span class="public-empty-icon">▤</span><span class="public-eyebrow">Belum ada konten</span><h2>Berita sekolah akan tampil di sini.</h2><p>Saat ini belum ada berita atau pengumuman yang terhubung ke halaman public ini.</p><a class="public-button public-button-dark" href="{{ route('public.contact') }}">Hubungi sekolah <span aria-hidden="true">→</span></a></div></div></section>
@endsection
