@extends('admin.layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <h1 class="h3 text-navy mb-4">Tambah Kategori</h1>

    <div class="row">
        <div class="col-12 col-lg-8 col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.categories.store') }}" novalidate>
                        @include('admin.categories.partials.form', ['category' => null])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
