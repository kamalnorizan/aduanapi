@extends('admin.layouts.guest')

@section('title', 'Log Masuk')

@section('content')
    <div class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="text-center mb-4">
                    <h1 class="h3 fw-bold text-primary mb-1">e-Aduan</h1>
                    <p class="text-body-secondary mb-0">Panel Pentadbir</p>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Log Masuk</h2>

                        <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">Alamat Emel</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    class="form-control @error('email') is-invalid @enderror"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Kata Laluan</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    autocomplete="current-password"
                                    required
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input" @checked(old('remember'))>
                                <label for="remember" class="form-check-label">Ingat saya</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Log Masuk</button>
                        </form>
                    </div>
                </div>

                <p class="text-center text-body-secondary small mt-4 mb-0">
                    Akses terhad kepada pentadbir sistem sahaja.
                </p>
            </div>
        </div>
    </div>
@endsection
