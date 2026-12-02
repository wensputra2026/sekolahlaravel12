@extends('layouts.public')

@section('content')
    <section class="public-page-hero"><div class="public-container"><span class="public-eyebrow">Kabar sekolah</span><h1>Informasi <em>berita.</em></h1><p>Detail berita dan pengumuman SMA Negeri Benlutu.</p><div class="public-breadcrumb"><a href="{{ route('dashboard') }}">Beranda</a><span>/</span><a href="{{ route('public.news') }}">Berita</a><span>/</span><span>Detail</span></div></div></section>
    <section class="public-section"><div class="public-container"><div class="public-empty-state" data-aos="fade-up"><span class="public-empty-icon">▤</span><span class="public-eyebrow">Konten belum tersedia</span><h2>Berita ini belum dapat ditampilkan.</h2><p>Artikel dengan tautan tersebut belum terhubung ke sumber berita public.</p><a class="public-button public-button-dark" href="{{ route('public.news') }}">Kembali ke berita <span aria-hidden="true">→</span></a></div></div></section>
@endsection
