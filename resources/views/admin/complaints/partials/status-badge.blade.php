@php($complaintStatus = \App\ComplaintStatus::tryFrom($status))
<span class="badge {{ $complaintStatus?->badgeClass() ?? 'text-bg-secondary' }}">{{ $complaintStatus?->label() ?? $status }}</span>
