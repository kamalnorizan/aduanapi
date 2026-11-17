<div class="mb-3">
    <label for="name" class="form-label">Nama <span class="text-danger">*</span></label>
    <input
        type="text"
        id="name"
        name="name"
        value="{{ old('name', $user?->name) }}"
        maxlength="255"
        class="form-control @error('name') is-invalid @enderror"
        autocomplete="off"
        required
    >
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="email" class="form-label">Alamat Emel <span class="text-danger">*</span></label>
    <input
        type="email"
        id="email"
        name="email"
        value="{{ old('email', $user?->email) }}"
        maxlength="255"
        class="form-control @error('email') is-invalid @enderror"
        autocomplete="off"
        required
    >
    @error('email')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
        @foreach ($roles as $role)
            <option value="{{ $role->value }}" @selected(old('role', $user?->role ?? \App\UserRole::User->value) === $role->value)>
                {{ $role->label() }}
            </option>
        @endforeach
    </select>
    @error('role')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
