@csrf

<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="user_id" class="form-label">Pengadu <span class="text-danger">*</span></label>
        <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
            <option value="">Pilih pengadu</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id', $complaint?->user_id) === (string) $user->id)>
                    {{ $user->name }} ({{ $user->email }})
                </option>
            @endforeach
        </select>
        @error('user_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="category_id" class="form-label">Kategori <span class="text-danger">*</span></label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $complaint?->category_id) === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="title" class="form-label">Tajuk <span class="text-danger">*</span></label>
        <input
            type="text"
            id="title"
            name="title"
            value="{{ old('title', $complaint?->title) }}"
            maxlength="255"
            class="form-control @error('title') is-invalid @enderror"
            required
        >
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Butiran Aduan <span class="text-danger">*</span></label>
        <textarea
            id="description"
            name="description"
            rows="5"
            class="form-control @error('description') is-invalid @enderror"
            required
        >{{ old('description', $complaint?->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 @if ($complaint) col-md-8 @endif">
        <label for="location" class="form-label">Lokasi</label>
        <input
            type="text"
            id="location"
            name="location"
            value="{{ old('location', $complaint?->location) }}"
            maxlength="255"
            class="form-control @error('location') is-invalid @enderror"
        >
        @error('location')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @if ($complaint)
        <div class="col-12 col-md-4">
            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $complaint->status) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    @else
        @php($imageErrors = collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())->unique())

        <div class="col-12">
            <label for="images" class="form-label">Gambar</label>
            <input
                type="file"
                id="images"
                name="images[]"
                accept="image/jpeg,image/png,image/webp"
                class="form-control @if ($imageErrors->isNotEmpty()) is-invalid @endif"
                multiple
            >
            @foreach ($imageErrors as $imageError)
                <div class="invalid-feedback">{{ $imageError }}</div>
            @endforeach
            <div class="form-text">
                Pilihan. Boleh pilih beberapa gambar sekali gus: JPG, PNG atau WebP, maksimum
                {{ \App\Http\Requests\Admin\StoreComplaintImageRequest::MaxImagesPerUpload }} gambar, 2 MB setiap gambar.
                @if ($errors->any())
                    Sila pilih semula gambar sebelum menyimpan.
                @endif
            </div>
        </div>

        <div class="col-12">
            <p class="form-text mb-0">Aduan baharu akan disimpan dengan status "Baharu".</p>
        </div>
    @endif
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>
        Simpan
    </button>
    <a href="{{ $complaint ? route('admin.complaints.show', $complaint) : route('admin.complaints.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
