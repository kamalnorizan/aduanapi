@extends('admin.layouts.app')

@section('title', 'Butiran Pengguna')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h3 text-navy mb-0">Butiran Pengguna</h1>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>

            @if ($user->trashed())
                <form method="POST" action="{{ route('admin.users.restore', $user) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Pulihkan
                    </button>
                </form>
            @else
                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i>
                    Kemaskini
                </a>

                @unless ($user->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-message="Nyahaktifkan pengguna ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-person-x me-1"></i>
                            Nyahaktifkan
                        </button>
                    </form>
                @endunless
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <dl class="mb-0">
                        <dt class="text-body-secondary fw-normal small">ID</dt>
                        <dd class="mb-3">{{ $user->id }}</dd>

                        <dt class="text-body-secondary fw-normal small">Nama</dt>
                        <dd class="mb-3 fw-semibold">{{ $user->name }}</dd>

                        <dt class="text-body-secondary fw-normal small">Alamat Emel</dt>
                        <dd class="mb-3">{{ $user->email }}</dd>

                        <dt class="text-body-secondary fw-normal small">Role</dt>
                        <dd class="mb-3">@include('admin.users.partials.badges', ['badge' => 'role'])</dd>

                        <dt class="text-body-secondary fw-normal small">Status</dt>
                        <dd class="mb-3">@include('admin.users.partials.badges', ['badge' => 'status'])</dd>

                        <dt class="text-body-secondary fw-normal small">Tarikh Daftar</dt>
                        <dd class="mb-3">{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>

                        <dt class="text-body-secondary fw-normal small">Jumlah Aduan</dt>
                        <dd class="mb-0 fs-4 fw-bold text-navy">{{ number_format($user->complaints_count) }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 text-navy mb-0">5 Aduan Terkini</h2>
                </div>

                @if ($latestComplaints->isEmpty())
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox display-4 text-body-tertiary"></i>
                        <p class="fw-semibold text-navy mt-3 mb-1">Belum ada aduan</p>
                        <p class="text-body-secondary mb-0">Pengguna ini belum menghantar sebarang aduan.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="ps-3">Tajuk</th>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="pe-3 text-nowrap">Tarikh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($latestComplaints as $complaint)
                                    <tr>
                                        <td class="ps-3">
                                            <a href="{{ route('admin.complaints.show', $complaint) }}" class="text-decoration-none">{{ $complaint->title }}</a>
                                        </td>
                                        <td>{{ $complaint->category?->name ?? '—' }}</td>
                                        <td>@include('admin.complaints.partials.status-badge', ['status' => $complaint->status])</td>
                                        <td class="pe-3 text-nowrap text-body-secondary">{{ $complaint->created_at->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
