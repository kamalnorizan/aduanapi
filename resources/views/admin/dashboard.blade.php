@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-4">
        <h1 class="h3 text-navy mb-1">Dashboard</h1>
        <p class="text-body-secondary mb-0">Selamat datang, {{ auth()->user()->name }}.</p>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['label' => 'Jumlah Pengguna', 'value' => $statistics['users'], 'icon' => 'bi-people', 'color' => 'primary'],
            ['label' => 'Jumlah Kategori', 'value' => $statistics['categories'], 'icon' => 'bi-tags', 'color' => 'info'],
            ['label' => 'Jumlah Aduan', 'value' => $statistics['complaints'], 'icon' => 'bi-chat-left-text', 'color' => 'secondary'],
            ['label' => 'Aduan Baharu', 'value' => $statistics['newComplaints'], 'icon' => 'bi-envelope-exclamation', 'color' => 'primary'],
            ['label' => 'Aduan Dalam Proses', 'value' => $statistics['inProgressComplaints'], 'icon' => 'bi-hourglass-split', 'color' => 'warning'],
            ['label' => 'Aduan Selesai', 'value' => $statistics['resolvedComplaints'], 'icon' => 'bi-check2-circle', 'color' => 'success'],
        ] as $statisticCard)
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="admin-stat-icon bg-{{ $statisticCard['color'] }}-subtle text-{{ $statisticCard['color'] }}-emphasis">
                            <i class="bi {{ $statisticCard['icon'] }}"></i>
                        </span>
                        <div>
                            <div class="text-body-secondary small">{{ $statisticCard['label'] }}</div>
                            <div class="fs-3 fw-bold text-navy lh-1 mt-1">{{ number_format($statisticCard['value']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h6 text-navy mb-0">10 Aduan Terkini</h2>
        </div>

        @if ($latestComplaints->isEmpty())
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox display-4 text-body-tertiary"></i>
                <p class="fw-semibold text-navy mt-3 mb-1">Belum ada aduan</p>
                <p class="text-body-secondary mb-0">Aduan yang dihantar oleh pengguna akan dipaparkan di sini.</p>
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
                            <th scope="col" class="pe-3 text-nowrap">Tarikh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($latestComplaints as $complaint)
                            @php($complaintStatus = \App\ComplaintStatus::tryFrom($complaint->status))
                            <tr>
                                <td class="ps-3">{{ $complaint->title }}</td>
                                <td>{{ $complaint->user?->name ?? '—' }}</td>
                                <td>{{ $complaint->category?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $complaintStatus?->badgeClass() ?? 'text-bg-secondary' }}">
                                        {{ $complaintStatus?->label() ?? $complaint->status }}
                                    </span>
                                </td>
                                <td class="pe-3 text-nowrap text-body-secondary">{{ $complaint->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
