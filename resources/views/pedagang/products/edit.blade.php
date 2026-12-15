@extends('layouts.dashboard')

@section('title', 'Ubah produk')
@section('page_title', 'Ubah produk')
@section('page_subtitle', $product->name)
@section('back_url', route('pedagang.products.show', $product))
@section('back_label', 'Kembali ke detail produk')

@section('content')
    @include('pedagang.products.partials.form')
@endsection
