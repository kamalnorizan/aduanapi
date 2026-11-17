<div class="mb-3">
    <label for="password" class="form-label">{{ $label }} <span class="text-danger">*</span></label>
    <input
        type="password"
        id="password"
        name="password"
        class="form-control @error('password') is-invalid @enderror"
        autocomplete="new-password"
        required
    >
    @error('password')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="password_confirmation" class="form-label">Sahkan Kata Laluan <span class="text-danger">*</span></label>
    <input
        type="password"
        id="password_confirmation"
        name="password_confirmation"
        class="form-control"
        autocomplete="new-password"
        required
    >
</div>
