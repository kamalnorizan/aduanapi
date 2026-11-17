@extends('admin.layouts.app')

@section('title', 'Butiran Aduan')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h3 text-navy mb-0">Butiran Aduan</h1>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.complaints.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>
            <a href="{{ route('admin.complaints.edit', $complaint) }}" class="btn btn-primary">
                <i class="bi bi-pencil me-1"></i>
                Kemaskini
            </a>
            <form method="POST" action="{{ route('admin.complaints.destroy', $complaint) }}" data-confirm-message="Padam aduan ini?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-1"></i>
                    Padam
                </button>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                        <h2 class="h5 text-navy mb-0">{{ $complaint->title }}</h2>
                        @include('admin.complaints.partials.status-badge', ['status' => $complaint->status])
                    </div>

                    <h3 class="h6 text-body-secondary">Butiran</h3>
                    <p class="mb-4" style="white-space: pre-line">{{ $complaint->description }}</p>

                    <h3 class="h6 text-body-secondary">Lokasi</h3>
                    <p class="mb-0">{{ $complaint->location ?? '—' }}</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <dl class="mb-0">
                        <dt class="text-body-secondary fw-normal small">Pengadu</dt>
                        <dd class="mb-3">
                            {{ $complaint->user?->name ?? '—' }}
                            @if ($complaint->user)
                                <div class="small text-body-secondary">{{ $complaint->user->email }}</div>
                            @endif
                        </dd>

                        <dt class="text-body-secondary fw-normal small">Kategori</dt>
                        <dd class="mb-3">{{ $complaint->category?->name ?? '—' }}</dd>

                        <dt class="text-body-secondary fw-normal small">Tarikh Dihantar</dt>
                        <dd class="mb-3">{{ $complaint->created_at->format('d/m/Y H:i') }}</dd>

                        <dt class="text-body-secondary fw-normal small">Kemaskini Terakhir</dt>
                        <dd class="mb-0">{{ $complaint->updated_at->format('d/m/Y H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 text-navy mb-0">Gambar Aduan ({{ $complaint->images->count() }})</h2>
                </div>

                <div class="card-body p-4">
                    @if ($complaint->images->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-images display-4 text-body-tertiary"></i>
                            <p class="fw-semibold text-navy mt-3 mb-1">Belum ada gambar</p>
                            <p class="text-body-secondary mb-0">Muat naik gambar untuk menyokong aduan ini.</p>
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($complaint->images as $image)
                                @php($imageUrl = route('admin.complaints.images.show', [$complaint, $image]))
                                <div class="col-6 col-md-4 col-xl-3">
                                    <div class="border rounded overflow-hidden h-100 d-flex flex-column">
                                        <a href="{{ $imageUrl }}" target="_blank" rel="noopener" class="ratio ratio-4x3 bg-body-tertiary">
                                            <img src="{{ $imageUrl }}" alt="Gambar aduan {{ $loop->iteration }}" class="object-fit-cover" loading="lazy">
                                        </a>
                                        <div class="d-flex align-items-center justify-content-between gap-2 p-2">
                                            <span class="small text-body-secondary">{{ $image->created_at->format('d/m/Y H:i') }}</span>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.complaints.images.destroy', [$complaint, $image]) }}"
                                                data-confirm-message="Padam gambar ini?"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Padam gambar" aria-label="Padam gambar">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <hr class="my-4">

                    <form method="POST" action="{{ route('admin.complaints.images.store', $complaint) }}" enctype="multipart/form-data">
                        @csrf

                        @php($imageErrors = collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())->unique())

                        <label for="images" class="form-label">Muat Naik Gambar</label>
                        <div class="row g-2">
                            <div class="col-12 col-md">
                                <input
                                    type="file"
                                    id="images"
                                    name="images[]"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="form-control @if ($imageErrors->isNotEmpty()) is-invalid @endif"
                                    multiple
                                    required
                                >
                                @foreach ($imageErrors as $imageError)
                                    <div class="invalid-feedback">{{ $imageError }}</div>
                                @endforeach
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-upload me-1"></i>
                                    Muat Naik
                                </button>
                            </div>
                        </div>
                        <div class="form-text">
                            JPG, PNG atau WebP. Maksimum {{ \App\Http\Requests\Admin\StoreComplaintImageRequest::MaxImagesPerUpload }} gambar setiap muat naik, 2 MB setiap gambar.
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
