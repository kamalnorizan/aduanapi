@extends('admin.layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <h1 class="h3 text-navy mb-4">Tambah Pengguna</h1>

    <div class="row">
        <div class="col-12 col-lg-8 col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.users.store') }}" novalidate>
                        @csrf

                        @include('admin.users.partials.profile-fields', ['user' => null])
                        @include('admin.users.partials.password-fields', ['label' => 'Kata Laluan'])

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>
                                Simpan
                            </button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
