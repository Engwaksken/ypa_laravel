@extends('layouts.app')

@section('title', 'Member Details')

@section('content')
@php
    $permission = app(\App\Services\PermissionService::class);
    $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
    $canEdit = $permission->can('members_edit') || $isSuperAdmin;
    $canDelete = $permission->can('members_delete') || $isSuperAdmin;
    $m = $member;
    $statusBadge = match($m->membership_status) {
        'Active' => 'success',
        'Pending' => 'warning',
        'Suspended' => 'danger',
        'Expired', 'Terminated' => 'dark',
        default => 'secondary',
    };
    $statusAccent = match($m->membership_status) {
        'Active' => 'success',
        'Pending' => 'warning',
        'Suspended', 'Expired', 'Terminated' => 'danger',
        default => 'muted',
    };
    $kin = $m->nextOfKin->first();
    $sections = [
        ['icon' => 'fa-user', 'title' => 'Personal Information', 'rows' => [
            'First Name' => $m->first_name,
            'Last Name' => $m->last_name,
            'Other Name' => $m->other_name,
            'Date of Birth' => $m->date_of_birth ? $m->date_of_birth->format('d M Y') : null,
            'Sex' => $m->sex,
            'Nationality' => $m->nationality,
            'NIN' => $m->nin,
            'TIN Number' => $m->tin_number,
            'Marital Status' => $m->marital_status,
            'Children' => $m->children_count ?? 0,
        ]],
        ['icon' => 'fa-location-dot', 'title' => 'Address & Location', 'rows' => [
            'Address' => $m->address,
            'Region' => $m->region,
            'District of Residence' => $m->district_residence,
            'Home District' => $m->district,
        ]],
        ['icon' => 'fa-briefcase', 'title' => 'Employment & Source', 'rows' => [
            'Employment' => $m->employment_status,
            'Source' => $m->source,
            'Source Station' => $m->source_station,
            'Source (Other)' => $m->source_other,
        ]],
        ['icon' => 'fa-phone', 'title' => 'Contact Information', 'rows' => [
            'Email' => $m->email,
            'Telephone 1' => $m->telephone1,
            'Telephone 2' => $m->telephone2,
            'Mother' => trim(($m->mother_name ?? '') . ($m->mother_phone ? ' (' . $m->mother_phone . ')' : '')),
            'Father' => trim(($m->father_name ?? '') . ($m->father_phone ? ' (' . $m->father_phone . ')' : '')),
        ]],
        ['icon' => 'fa-building-columns', 'title' => 'Bank Details', 'rows' => [
            'Account Type' => $m->account_type,
            'Account Number' => $m->bank_account,
            'Account Name' => $m->bank_account_name,
            'Bank Name' => $m->bank_name,
            'Bank Branch' => $m->bank_branch,
        ]],
    ];
    if ($kin) {
        $sections[] = ['icon' => 'fa-user-group', 'title' => 'Next of Kin', 'rows' => [
            'Name' => $kin->full_name,
            'Relationship' => $kin->relationship,
            'Phone' => $kin->phone,
            'Email' => $kin->email,
        ]];
    }
    if ($m->bankDetail) {
        $sections[] = ['icon' => 'fa-building-columns', 'title' => 'Bank Details (Linked)', 'rows' => [
            'Account Number' => $m->bankDetail->bank_account,
            'Account Name' => $m->bankDetail->account_name,
            'Bank Name' => $m->bankDetail->bank_name,
            'Bank Branch' => $m->bankDetail->bank_branch,
        ]];
    }
    $sections[] = ['icon' => 'fa-clock', 'title' => 'Record Info', 'rows' => [
        'Created' => $m->created_at ? $m->created_at->format('d M Y H:i') : null,
        'Updated' => $m->updated_at ? $m->updated_at->format('d M Y H:i') : null,
    ]];
@endphp

<div class="dash-wrap">

    <div class="dash-head">
        <div>
            <h1 class="dash-name">{{ $m->full_name }}</h1>
            <div class="dash-date">
                {{ $m->membership_id }}
                <span class="badge bg-{{ $statusBadge }} ms-2">{{ $m->membership_status ?? '-' }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('members.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            @if($canEdit && isset($memberRecord))
                <button type="button" class="btn btn-primary"
                    data-url="{{ route('members.update', $m) }}"
                    data-record='@json($memberRecord)'
                    onclick="openMemberEdit(this)">
                    <i class="fas fa-pen" aria-hidden="true"></i> Edit Member
                </button>
            @endif
            @if($canDelete)
                <form action="{{ route('members.destroy', $m) }}" method="POST" class="ypa-confirm-delete" data-confirm-title="Delete member?" data-confirm-message="Delete {{ $m->full_name }} ({{ $m->membership_id }})? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash"></i> Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="dash-grid d-grid-4 mb-4">
        <div class="dash-card accent-{{ $statusAccent }}">
            <div class="dash-card-top">
                <span class="dash-card-title">Membership Status</span>
                <span class="dash-card-icon"><i class="fas fa-id-card"></i></span>
            </div>
            <div class="dash-card-value">{{ $m->membership_status ?? '-' }}</div>
        </div>
        <div class="dash-card accent-primary">
            <div class="dash-card-top">
                <span class="dash-card-title">Branch</span>
                <span class="dash-card-icon"><i class="fas fa-building"></i></span>
            </div>
            <div class="dash-card-value">{{ $m->branch->name ?? '-' }}</div>
        </div>
        <div class="dash-card accent-info">
            <div class="dash-card-top">
                <span class="dash-card-title">Mobilizer</span>
                <span class="dash-card-icon"><i class="fas fa-users-cog"></i></span>
            </div>
            <div class="dash-card-value">{{ $m->mobilizer->full_name ?? '-' }}</div>
        </div>
        <div class="dash-card accent-purple">
            <div class="dash-card-top">
                <span class="dash-card-title">Account Type</span>
                <span class="dash-card-icon"><i class="fas fa-wallet"></i></span>
            </div>
            <div class="dash-card-value">{{ $m->account_type ?? '-' }}</div>
        </div>
    </div>

    <div class="dash-panel member-profile-panel">
        <div class="dash-panel-head flex-wrap gap-3">
            <span><i class="fas fa-address-card"></i> Member Profile</span>
            <span class="text-muted small">Complete membership record</span>
        </div>
        <div class="dash-panel-body">
            <ul class="nav nav-pills member-profile-tabs mb-4" id="memberProfileTabs" role="tablist">
                @foreach($sections as $index => $section)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $index === 0 ? 'active' : '' }}" id="member-tab-{{ $index }}" data-bs-toggle="pill" data-bs-target="#member-pane-{{ $index }}" type="button" role="tab" aria-controls="member-pane-{{ $index }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}">
                            <i class="fas {{ $section['icon'] }} me-1" aria-hidden="true"></i>{{ $section['title'] }}
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="tab-content" id="memberProfileTabContent">
                @foreach($sections as $index => $section)
                    <section class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="member-pane-{{ $index }}" role="tabpanel" aria-labelledby="member-tab-{{ $index }}" tabindex="0">
                        <div class="member-profile-section-title"><i class="fas {{ $section['icon'] }}"></i><h2>{{ $section['title'] }}</h2></div>
                        <div class="row g-3 mt-1">
                            @foreach($section['rows'] as $label => $value)
                                <div class="col-md-6 col-xl-4">
                                    <div class="member-profile-field">
                                        <div class="member-profile-label">{{ $label }}</div>
                                        <div class="member-profile-value">{{ filled($value) ? $value : 'N/A' }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>

</div>

@push('styles')
<style>
.member-profile-panel .dash-panel-body{padding:1.25rem}.member-profile-tabs{gap:.45rem;border-bottom:1px solid #e5eaf1;padding-bottom:1rem}.member-profile-tabs .nav-link{border-radius:999px;color:#475569;font-weight:600;padding:.6rem .9rem}.member-profile-tabs .nav-link.active{background:var(--ds-brand,#075985);color:#fff}.member-profile-section-title{display:flex;align-items:center;gap:.7rem;color:var(--ds-brand,#075985);border-bottom:1px solid #e8edf3;padding:.5rem 0 1rem}.member-profile-section-title h2{font-size:1.1rem;font-weight:700;margin:0}.member-profile-field{height:100%;min-height:78px;padding:.85rem 1rem;background:#f8fafc;border:1px solid #e8edf3;border-radius:12px}.member-profile-label{font-size:.75rem;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.035em;margin-bottom:.35rem}.member-profile-value{color:#172033;font-weight:600;overflow-wrap:anywhere}
@media(max-width:767px){.member-profile-tabs{flex-wrap:nowrap;overflow-x:auto;padding-bottom:.8rem}.member-profile-tabs .nav-item{flex:none}.member-profile-tabs .nav-link{white-space:nowrap;font-size:.88rem}}
</style>
@endpush

@if($canEdit && isset($memberRecord, $branches, $mobilizers))
    @include('members._modal_form')
@endif
@endsection
