@extends('admin.layouts.app')

@section('title', 'Pengurusan Aduan')

@section('content')
    @php($hasFilters = $search !== '' || $selectedCategoryUuid !== null || $selectedStatus !== null)

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 text-navy mb-1">Pengurusan Aduan</h1>
            <p class="text-body-secondary mb-0">Semak dan urus aduan yang diterima.</p>
        </div>

        <a href="{{ route('admin.complaints.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Aduan
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('admin.complaints.index') }}" class="row g-2" role="search">
                <div class="col-12 col-lg">
                    <label for="search" class="visually-hidden">Cari tajuk aduan</label>
                    <input type="search" id="search" name="search" value="{{ $search }}" class="form-control" placeholder="Cari tajuk aduan...">
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="category" class="visually-hidden">Kategori</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->uuid }}" @selected($selectedCategoryUuid === $category->uuid)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="status" class="visually-hidden">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($selectedStatus === $status)>{{ $status->label() }}</option>
                        @endforeach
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
                        <a href="{{ route('admin.complaints.index') }}" class="btn btn-outline-secondary">Set Semula</a>
                    </div>
                @endif
            </form>
        </div>

        @if ($complaints->isEmpty())
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox display-4 text-body-tertiary"></i>
                @if ($hasFilters)
                    <p class="fw-semibold text-navy mt-3 mb-1">Tiada aduan ditemui</p>
                    <p class="text-body-secondary mb-0">Tiada aduan yang sepadan dengan tapisan semasa.</p>
                @else
                    <p class="fw-semibold text-navy mt-3 mb-1">Belum ada aduan</p>
                    <p class="text-body-secondary mb-0">Aduan yang diterima akan dipaparkan di sini.</p>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-3">Tajuk</th>
                            <th scope="col">Pengadu</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-nowrap">Tarikh</th>
                            <th scope="col" class="pe-3 text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($complaints as $complaint)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $complaint->title }}</td>
                                <td>{{ $complaint->user?->name ?? '—' }}</td>
                                <td>{{ $complaint->category?->name ?? '—' }}</td>
                                <td>@include('admin.complaints.partials.status-badge', ['status' => $complaint->status])</td>
                                <td class="text-nowrap text-body-secondary">{{ $complaint->created_at->format('d/m/Y H:i') }}</td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="{{ route('admin.complaints.show', $complaint) }}" class="btn btn-sm btn-outline-secondary" title="Lihat" aria-label="Lihat">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.complaints.edit', $complaint) }}" class="btn btn-sm btn-outline-primary" title="Kemaskini" aria-label="Kemaskini">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.complaints.destroy', $complaint) }}"
                                        class="d-inline"
                                        data-confirm-message="Padam aduan ini?"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Padam" aria-label="Padam">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($complaints->hasPages())
                <div class="card-footer bg-white">
                    {{ $complaints->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
