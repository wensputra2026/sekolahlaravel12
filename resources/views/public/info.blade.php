@extends('layouts.public')

@section('content')
    <section class="public-page-hero"><div class="public-container"><span class="public-eyebrow">{{ $eyebrow }}</span><h1>{{ $title }}<em>.</em></h1><p>Informasi resmi SMA Negeri Benlutu.</p><div class="public-breadcrumb"><a href="{{ route('dashboard') }}">Beranda</a><span>/</span><span>{{ $title }}</span></div></div></section>
    <section class="public-section"><div class="public-container"><div class="public-empty-state" data-aos="fade-up"><span class="public-empty-icon">✳</span><span class="public-eyebrow">Halaman informasi</span><h2>{{ $title }}.</h2><p>{{ $description }}</p><a class="public-button public-button-dark" href="{{ route('public.contact') }}">Hubungi sekolah <span aria-hidden="true">→</span></a></div></div></section>
@endsection
