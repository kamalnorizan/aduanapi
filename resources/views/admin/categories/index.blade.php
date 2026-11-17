@extends('admin.layouts.app')

@section('title', 'Kategori Aduan')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 text-navy mb-1">Kategori Aduan</h1>
            <p class="text-body-secondary mb-0">Urus kategori yang boleh dipilih semasa membuat aduan.</p>
        </div>

        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Kategori
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2" role="search">
                <div class="col-12 col-sm">
                    <label for="search" class="visually-hidden">Cari nama kategori</label>
                    <input type="search" id="search" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nama kategori...">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search me-1"></i>
                        Cari
                    </button>
                </div>
                @if ($search !== '')
                    <div class="col-auto">
                        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Set Semula</a>
                    </div>
                @endif
            </form>
        </div>

        @if ($categories->isEmpty())
            <div class="card-body text-center py-5">
                <i class="bi bi-tags display-4 text-body-tertiary"></i>
                @if ($search !== '')
                    <p class="fw-semibold text-navy mt-3 mb-1">Tiada kategori ditemui</p>
                    <p class="text-body-secondary mb-0">Tiada kategori yang sepadan dengan carian "{{ $search }}".</p>
                @else
                    <p class="fw-semibold text-navy mt-3 mb-1">Belum ada kategori</p>
                    <p class="text-body-secondary mb-0">Tambah kategori pertama untuk mula menerima aduan.</p>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-3">Nama</th>
                            <th scope="col">Penerangan</th>
                            <th scope="col" class="text-center text-nowrap">Aduan Aktif</th>
                            <th scope="col" class="pe-3 text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $category->name }}</td>
                                <td class="text-body-secondary">{{ $category->description ?? '—' }}</td>
                                <td class="text-center">{{ number_format($category->complaints_count) }}</td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                        <span class="d-none d-md-inline">Kemaskini</span>
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.categories.destroy', $category) }}"
                                        class="d-inline"
                                        data-confirm-message="Padam kategori ini?"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            @if ($category->complaints_count > 0)
                                                disabled
                                                title="Kategori yang mempunyai aduan aktif tidak boleh dipadam"
                                            @endif
                                        >
                                            <i class="bi bi-trash"></i>
                                            <span class="d-none d-md-inline">Padam</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="card-footer bg-white">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </div>

    <script>
        document.querySelectorAll('form[data-confirm-message]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (! window.confirm(form.dataset.confirmMessage)) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endsection
