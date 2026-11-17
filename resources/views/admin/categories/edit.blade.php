@extends('admin.layouts.app')

@section('title', 'Kemaskini Kategori')

@section('content')
    <h1 class="h3 text-navy mb-4">Kemaskini Kategori</h1>

    <div class="row">
        <div class="col-12 col-lg-8 col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" novalidate>
                        @method('PUT')
                        @include('admin.categories.partials.form', ['category' => $category])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
