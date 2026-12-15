@extends('layouts.dashboard')

@section('title', 'Tambah produk')
@section('page_title', 'Tambah dagangan')
@section('page_subtitle', 'Isi data, lalu simpan.')
@section('back_url', route('pedagang.products.index'))
@section('back_label', 'Kembali ke daftar produk')

@section('content')
    @include('pedagang.products.partials.form')
@endsection
