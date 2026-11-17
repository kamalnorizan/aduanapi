@if ($badge === 'role')
    @php($userRole = \App\UserRole::tryFrom($user->role))
    <span class="badge {{ $userRole === \App\UserRole::Admin ? 'text-bg-dark' : 'text-bg-light border' }}">{{ $userRole?->label() ?? $user->role }}</span>
@elseif ($user->trashed())
    <span class="badge text-bg-secondary">Dinyahaktifkan</span>
@else
    <span class="badge text-bg-success">Aktif</span>
@endif
