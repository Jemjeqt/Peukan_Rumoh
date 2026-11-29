@extends('layouts.dashboard')

@section('title', 'Ubah produk')
@section('page_title', 'Ubah produk')
@section('page_subtitle', $product->name)

@section('content')
    @include('pedagang.products.partials.form')
@endsection
