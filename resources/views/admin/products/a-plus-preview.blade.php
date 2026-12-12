@extends('storefront.layouts.app')

@section('title', 'Preview A+ Content — ' . $product->name)

@section('content')
<div class="bg-warning text-dark text-center py-2 small fw-semibold">
    <i class="bi bi-eye"></i> Admin Draft Preview — Unpublished changes are only visible to administrators.
</div>
<div class="container py-4">
    <x-product-content.renderer :sections="$sections" :product="$product" />
</div>
@endsection
