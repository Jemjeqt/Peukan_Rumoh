@extends('layouts.dashboard')

@section('title', 'Tambah produk')
@section('page_title', 'Tambah dagangan')
@section('page_subtitle', 'Isi data, lalu simpan.')

@section('content')
    @include('pedagang.products.partials.form')
@endsection
