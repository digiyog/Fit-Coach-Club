@extends('nutrition-panel.layouts.main-layout')

@section('page-title', 'Body Checkups | ' . ($user->name ?? 'User') . ' | ' . __('language.page_main_title'))

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    .fcc-checkups-wrap {
        font-family: 'Outfit', sans-serif !important;
        color: #0f172a;
        padding: 6px 4px 40px 4px;
    }
    .fcc-breadcrumb-nav {
        display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748b; margin-bottom: 12px;
    }
    .fcc-breadcrumb-nav a { color: #64748b; text-decoration: none; }
    .fcc-breadcrumb-nav a:hover { color: #3b46f1; }
    .fcc-breadcrumb-active { color: #3b46f1; font-weight: 600; }
    .fcc-page-header {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 22px;
    }
    .fcc-page-title { font-size: 26px; font-weight: 700; margin: 0; }
    .fcc-page-subtitle { font-size: 13.5px; color: #64748b; margin: 5px 0 0 0; }
    .fcc-card {
        background: #ffffff;
        border: 1px solid #edf2f7;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 22px;
    }
    .fcc-card-title { font-size: 17px; font-weight: 700; margin: 0 0 4px 0; }
    .fcc-card-sub { font-size: 13px; color: #64748b; margin: 0 0 18px 0; }
    .fcc-member-nav-tabs {
        display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 20px;
    }
    .fcc-tab-link {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px;
        font-size: 13px; font-weight: 600; color: #475569; background: #f8fafc; text-decoration: none;
        border: 1px solid #e2e8f0;
    }
    .fcc-tab-link.active, .fcc-tab-link:hover {
        background: #3b46f1; color: #ffffff !important; border-color: #3b46f1;
    }
    .fcc-form-label { font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 5px; }
    .fcc-btn-primary {
        background: #3b46f1; border-color: #3b46f1; color: #fff; font-weight: 600; border-radius: 9px; padding: 9px 20px;
    }
    .fcc-btn-primary:hover { background: #2b35d8; border-color: #2b35d8; color: #fff; }
</style>
@endpush

@section('content')
@php
    $userEncryptedId = ev($user->id);
@endphp

<div class="fcc-checkups-wrap">
    <div class="fcc-breadcrumb-nav">
        <a href="{{ route('nutritionPanel.users.index') }}">User management</a>
        <span>/</span>
        <a href="{{ route('nutritionPanel.users.details', ['id' => $userEncryptedId]) }}">{{ $user->name ?? 'Member' }}</a>
        <span>/</span>
        <span class="fcc-breadcrumb-active">Body Checkups</span>
    </div>

    <div class="fcc-page-header">
        <div>
            <h1 class="fcc-page-title">Body Checkups</h1>
            <p class="fcc-page-subtitle">{{ $user->name ?? 'Member' }} · Add, edit and track date-wise body measurements</p>
        </div>
        <div>
            <a href="{{ route('nutritionPanel.users.details', ['id' => $userEncryptedId]) }}" class="btn btn-outline-secondary">
                <i class="fa fa-arrow-left me-1"></i> Back to Profile
            </a>
        </div>
    </div>

    <div class="fcc-member-nav-tabs">
        <a href="{{ route('nutritionPanel.users.details', ['id' => $userEncryptedId]) }}" class="fcc-tab-link">
            <span>Overview</span>
        </a>
        <a href="{{ route('nutritionPanel.users.viewWeights', ['id' => $userEncryptedId]) }}" class="fcc-tab-link">
            <span>Weight</span>
        </a>
        <a href="{{ route('nutritionPanel.users.viewAttendance', ['id' => $userEncryptedId]) }}" class="fcc-tab-link">
            <span>Attendance</span>
        </a>
        <a href="{{ route('nutritionPanel.manual-attendances.manual-attendance', ['id' => $userEncryptedId]) }}" class="fcc-tab-link">
            <span>Manual attendance</span>
        </a>
        <a href="{{ route('nutritionPanel.track-shake.index', ['id' => $userEncryptedId]) }}" class="fcc-tab-link">
            <span>Shake tracking</span>
        </a>
        <a href="{{ route('nutritionPanel.orders.index', ['id' => $userEncryptedId]) }}" class="fcc-tab-link">
            <span>Purchases</span>
        </a>
        <a href="{{ route('nutritionPanel.users.bodyCheckups', ['id' => $userEncryptedId]) }}" class="fcc-tab-link active">
            <span>Body Checkups</span>
        </a>
    </div>

    @if(session('notification'))
        <div class="alert alert-{{ session('notification._type') === 'success' ? 'success' : 'danger' }} alert-dismissible fade show" role="alert">
            {{ session('notification._message') }}
            <button type="button" class="btn-close close" data-bs-dismiss="alert" data-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Add Body Checkup Form -->
    <div class="fcc-card">
        <h3 class="fcc-card-title">Add Body Checkup Record</h3>
        <p class="fcc-card-sub">Enter body composition measurements for a specific date</p>

        <form method="POST" action="{{ route('nutritionPanel.users.storeBodyCheckup', ['id' => $userEncryptedId]) }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Weight (kg)</label>
                    <input type="number" step="0.01" min="0" name="weight" class="form-control" value="{{ old('weight') }}" placeholder="e.g. 72.5">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Body Fat (%)</label>
                    <input type="number" step="0.01" min="0" name="body_fat" class="form-control" value="{{ old('body_fat') }}" placeholder="e.g. 22.4">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Visceral Fat</label>
                    <input type="number" step="0.01" min="0" name="visceral_fat" class="form-control" value="{{ old('visceral_fat') }}" placeholder="e.g. 8.0">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Body Age</label>
                    <input type="number" step="1" min="1" name="body_age" class="form-control" value="{{ old('body_age') }}" placeholder="e.g. 29">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Muscle Mass (%)</label>
                    <input type="number" step="0.01" min="0" name="muscle_mass" class="form-control" value="{{ old('muscle_mass') }}" placeholder="e.g. 34.2">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">RM (Resting Metabolism)</label>
                    <input type="number" step="0.01" min="0" name="rm" class="form-control" value="{{ old('rm') }}" placeholder="e.g. 1580">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">BMI</label>
                    <input type="number" step="0.01" min="0" name="bmi" class="form-control" value="{{ old('bmi') }}" placeholder="e.g. 24.1">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Hip (cm/in)</label>
                    <input type="number" step="0.01" min="0" name="hip" class="form-control" value="{{ old('hip') }}" placeholder="e.g. 96.0">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="fcc-form-label">Waist (cm/in)</label>
                    <input type="number" step="0.01" min="0" name="waist" class="form-control" value="{{ old('waist') }}" placeholder="e.g. 82.0">
                </div>
                <div class="col-12 mt-3">
                    <button type="submit" class="btn fcc-btn-primary">
                        <i class="fa fa-plus-circle me-1"></i> Save Checkup Record
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Historical Checkups Table -->
    <div class="fcc-card">
        <h3 class="fcc-card-title">Checkup History</h3>
        <p class="fcc-card-sub">All recorded body checkups ordered date-wise</p>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Weight</th>
                        <th>Body Fat</th>
                        <th>Visceral Fat</th>
                        <th>Body Age</th>
                        <th>Muscle Mass</th>
                        <th>RM</th>
                        <th>BMI</th>
                        <th>Hip</th>
                        <th>Waist</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($checkups as $item)
                        <tr>
                            <td><strong>{{ $item->date ? $item->date->format('d M Y') : '-' }}</strong></td>
                            <td>{{ $item->weight !== null ? $item->weight : '-' }}</td>
                            <td>{{ $item->body_fat !== null ? $item->body_fat : '-' }}</td>
                            <td>{{ $item->visceral_fat !== null ? $item->visceral_fat : '-' }}</td>
                            <td>{{ $item->body_age !== null ? $item->body_age : '-' }}</td>
                            <td>{{ $item->muscle_mass !== null ? $item->muscle_mass : '-' }}</td>
                            <td>{{ $item->rm !== null ? $item->rm : '-' }}</td>
                            <td>{{ $item->bmi !== null ? $item->bmi : '-' }}</td>
                            <td>{{ $item->hip !== null ? $item->hip : '-' }}</td>
                            <td>{{ $item->waist !== null ? $item->waist : '-' }}</td>
                            <td>
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary edit-checkup-btn"
                                    data-action="{{ route('nutritionPanel.users.updateBodyCheckup', ['id' => $userEncryptedId, 'checkupId' => ev($item->id)]) }}"
                                    data-date="{{ $item->date ? $item->date->format('Y-m-d') : '' }}"
                                    data-weight="{{ $item->weight }}"
                                    data-body_fat="{{ $item->body_fat }}"
                                    data-visceral_fat="{{ $item->visceral_fat }}"
                                    data-body_age="{{ $item->body_age }}"
                                    data-muscle_mass="{{ $item->muscle_mass }}"
                                    data-rm="{{ $item->rm }}"
                                    data-bmi="{{ $item->bmi }}"
                                    data-hip="{{ $item->hip }}"
                                    data-waist="{{ $item->waist }}">
                                    <i class="fa fa-pencil"></i> Edit
                                </button>
                                <button type="button"
                                    class="btn btn-sm btn-outline-danger delete-checkup-btn"
                                    data-id="{{ ev($item->id) }}">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">No body checkup records found yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Checkup Modal -->
<div class="modal fade" id="editCheckupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editCheckupForm" method="POST" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Edit Body Checkup Record</h5>
                    <button type="button" class="btn-close close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="fcc-form-label">Date *</label>
                            <input type="date" name="date" id="edit_date" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Weight</label>
                            <input type="number" step="0.01" min="0" name="weight" id="edit_weight" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Body Fat</label>
                            <input type="number" step="0.01" min="0" name="body_fat" id="edit_body_fat" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Visceral Fat</label>
                            <input type="number" step="0.01" min="0" name="visceral_fat" id="edit_visceral_fat" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Body Age</label>
                            <input type="number" step="1" min="1" name="body_age" id="edit_body_age" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Muscle Mass</label>
                            <input type="number" step="0.01" min="0" name="muscle_mass" id="edit_muscle_mass" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">RM</label>
                            <input type="number" step="0.01" min="0" name="rm" id="edit_rm" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">BMI</label>
                            <input type="number" step="0.01" min="0" name="bmi" id="edit_bmi" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Hip</label>
                            <input type="number" step="0.01" min="0" name="hip" id="edit_hip" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fcc-form-label">Waist</label>
                            <input type="number" step="0.01" min="0" name="waist" id="edit_waist" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn fcc-btn-primary">Update Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.edit-checkup-btn').on('click', function() {
        var btn = $(this);
        $('#editCheckupForm').attr('action', btn.data('action'));
        $('#edit_date').val(btn.data('date'));
        $('#edit_weight').val(btn.data('weight'));
        $('#edit_body_fat').val(btn.data('body_fat'));
        $('#edit_visceral_fat').val(btn.data('visceral_fat'));
        $('#edit_body_age').val(btn.data('body_age'));
        $('#edit_muscle_mass').val(btn.data('muscle_mass'));
        $('#edit_rm').val(btn.data('rm'));
        $('#edit_bmi').val(btn.data('bmi'));
        $('#edit_hip').val(btn.data('hip'));
        $('#edit_waist').val(btn.data('waist'));

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            new bootstrap.Modal(document.getElementById('editCheckupModal')).show();
        } else {
            $('#editCheckupModal').modal('show');
        }
    });

    $('.delete-checkup-btn').on('click', function() {
        var id = $(this).data('id');
        if (!confirm('Are you sure you want to delete this body checkup record?')) return;

        $.ajax({
            url: "{{ route('nutritionPanel.users.destroyBodyCheckup') }}",
            type: 'DELETE',
            data: {
                _token: "{{ csrf_token() }}",
                id: id
            },
            success: function(res) {
                if (res._status) {
                    location.reload();
                } else {
                    alert(res._message || 'Failed to delete record.');
                }
            },
            error: function() {
                alert('Failed to delete record.');
            }
        });
    });
});
</script>
@endpush
