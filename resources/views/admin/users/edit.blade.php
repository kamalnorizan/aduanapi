@extends('admin.layouts.app')

@section('title', 'Kemaskini Pengguna')

@section('content')
    <h1 class="h3 text-navy mb-4">Kemaskini Pengguna</h1>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 text-navy mb-3">Maklumat Pengguna</h2>

                    <form method="POST" action="{{ route('admin.users.update', $user) }}" novalidate>
                        @csrf
                        @method('PUT')

                        @include('admin.users.partials.profile-fields', ['user' => $user])

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>
                                Simpan
                            </button>
                            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 text-navy mb-1">Reset Kata Laluan</h2>
                    <p class="text-body-secondary small mb-3">
                        Kata laluan sedia ada tidak dipaparkan. Pengguna akan dilog keluar daripada sesi lain.
                    </p>

                    <form method="POST" action="{{ route('admin.users.password.update', $user) }}" novalidate>
                        @csrf
                        @method('PUT')

                        @include('admin.users.partials.password-fields', ['label' => 'Kata Laluan Baharu'])

                        <button type="submit" class="btn btn-outline-primary mt-2">
                            <i class="bi bi-key me-1"></i>
                            Reset Kata Laluan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
