@extends('admin.layouts.app')

@section('title', 'Tambah Aduan')

@section('content')
    <h1 class="h3 text-navy mb-4">Tambah Aduan</h1>

    <div class="row">
        <div class="col-12 col-xl-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.complaints.store') }}" enctype="multipart/form-data" novalidate>
                        @include('admin.complaints.partials.form', ['complaint' => null])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
