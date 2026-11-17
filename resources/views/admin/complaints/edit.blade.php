@extends('admin.layouts.app')

@section('title', 'Kemaskini Aduan')

@section('content')
    <h1 class="h3 text-navy mb-4">Kemaskini Aduan</h1>

    <div class="row">
        <div class="col-12 col-xl-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.complaints.update', $complaint) }}" novalidate>
                        @method('PUT')
                        @include('admin.complaints.partials.form', ['complaint' => $complaint])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
