@extends('layouts.app')
@section('title', 'Customers')
@section('heading', 'Customer management')
@section('content')
<p class="mb-5 text-sm text-slate-500">Search, register and maintain assigned customer accounts.</p>
<livewire:customer-directory />
@endsection
