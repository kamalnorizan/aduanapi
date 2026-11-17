@extends('admin.layouts.app')

@section('title', 'Pengguna')

@section('content')
    @php($hasFilters = $search !== '' || $selectedRole !== null || $selectedStatus !== 'active')

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 text-navy mb-1">Pengguna</h1>
            <p class="text-body-secondary mb-0">Urus akaun admin dan pengguna sistem.</p>
        </div>

        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus me-1"></i>
            Tambah Pengguna
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2" role="search">
                <div class="col-12 col-lg">
                    <label for="search" class="visually-hidden">Cari nama atau emel</label>
                    <input type="search" id="search" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nama atau emel...">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="role" class="visually-hidden">Role</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">Semua role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($selectedRole === $role)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="status" class="visually-hidden">Status akaun</label>
                    <select id="status" name="status" class="form-select">
                        <option value="active" @selected($selectedStatus === 'active')>Aktif sahaja</option>
                        <option value="deleted" @selected($selectedStatus === 'deleted')>Dinyahaktifkan sahaja</option>
                        <option value="all" @selected($selectedStatus === 'all')>Semua status</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-funnel me-1"></i>
                        Tapis
                    </button>
                </div>
                @if ($hasFilters)
                    <div class="col-auto">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Set Semula</a>
                    </div>
                @endif
            </form>
        </div>

        @if ($users->isEmpty())
            <div class="card-body text-center py-5">
                <i class="bi bi-people display-4 text-body-tertiary"></i>
                <p class="fw-semibold text-navy mt-3 mb-1">Tiada pengguna ditemui</p>
                <p class="text-body-secondary mb-0">Tiada pengguna yang sepadan dengan tapisan semasa.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-3">ID</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Emel</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-3 text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td class="ps-3 text-body-secondary">{{ $user->id }}</td>
                                <td class="fw-semibold">{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>@include('admin.users.partials.badges', ['badge' => 'role'])</td>
                                <td>@include('admin.users.partials.badges', ['badge' => 'status'])</td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-secondary" title="Lihat" aria-label="Lihat">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @if ($user->trashed())
                                        <form method="POST" action="{{ route('admin.users.restore', $user) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Pulihkan" aria-label="Pulihkan">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="Kemaskini" aria-label="Kemaskini">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        @unless ($user->is(auth()->user()))
                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.destroy', $user) }}"
                                                class="d-inline"
                                                data-confirm-message="Nyahaktifkan pengguna ini?"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Nyahaktifkan" aria-label="Nyahaktifkan">
                                                    <i class="bi bi-person-x"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="card-footer bg-white">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
