@extends('layouts.app')

@section('page_heading', 'Staff Documents')

@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Staff file</span><h1 class="display-6 fw-bold mb-2">{{ $staff->name }} documents</h1><p class="text-muted mb-0">DBS, multiple training certificates, contract, two references, and other evidence.</p></div></div>
    @include('staff.partials.tabs', ['active' => 'documents'])
    {{-- Visible page buttons (the page hero is hidden site-wide). --}}
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3"><a class="btn btn-outline-secondary" href="{{ route('staff.profile.download', $staff) }}">Print profile</a>@if($canManageStaff)<a class="btn btn-outline-primary" href="{{ route('staff.edit', $staff) }}">Edit profile</a>@else<a class="btn btn-outline-primary" href="{{ route('staff.my-profile') }}">Edit profile</a>@endif</div>
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if(!$canManageStaff)
    {{-- Staff: their own agreement (the references are confidential to the owner). --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="section-card h-100"><div class="d-flex justify-content-between align-items-start"><div><span class="hero-tag">Structured form</span><h2 class="h5 fw-bold mt-2">Employment Agreement</h2></div><span class="badge {{ $staffContract?->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($staffContract?->status ?? 'not started') }}</span></div><p class="text-muted small">Fill in your details, bank details and signature. Your manager completes it.</p><div class="d-flex gap-2"><a class="btn btn-primary btn-sm" href="{{ route('staff.contract', $staff) }}">Open agreement</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.contract.download', $staff) }}">Print</a></div></div></div>
    </div>
    @endif
    @if($canManageStaff)
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="section-card h-100"><div class="d-flex justify-content-between align-items-start"><div><span class="hero-tag">Structured form</span><h2 class="h5 fw-bold mt-2">Employment Agreement</h2></div><span class="badge {{ $staffContract?->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($staffContract?->status ?? 'not started') }}</span></div><p class="text-muted small">Hours, pay, encrypted bank data, responsibilities and dual signatures.</p><div class="d-flex gap-2"><a class="btn btn-primary btn-sm" href="{{ route('staff.contract', $staff) }}">Open agreement</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.contract.download', $staff) }}">Print</a></div></div></div>
        @foreach([1,2] as $referenceNumber)
            @php($structuredReference = $structuredReferences->get($referenceNumber))
            <div class="col-md-4"><div class="section-card h-100"><div class="d-flex justify-content-between align-items-start"><div><span class="hero-tag">Confidential</span><h2 class="h5 fw-bold mt-2">Reference {{ $referenceNumber }}</h2></div><span class="badge {{ $structuredReference?->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($structuredReference?->status ?? 'not started') }}</span></div><p class="text-muted small">Referee assessment, safeguarding answer, recommendation and office outcome.</p><a class="btn btn-primary btn-sm" href="{{ route('staff.references', [$staff, 'reference' => $referenceNumber]) }}">Open reference</a></div></div>
        @endforeach
    </div>
    @endif
    @if($canUpload)
    <div class="section-card mb-4"><div class="section-header"><div><h2 class="section-title">Upload document</h2><p class="section-subtitle">{{ $canManageStaff ? 'PDF, Word, JPG, or PNG up to 10 MB.' : 'Add your DBS, training certificates and other evidence. PDF, Word, JPG, or PNG up to 10 MB.' }}</p></div></div>
        <form method="POST" action="{{ route('staff.documents.store', $staff) }}" enctype="multipart/form-data">@csrf
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">File section</label><select class="form-select" name="category" required>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category')===$key)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-8"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ old('title') }}" required></div>
                <div class="col-md-3"><label class="form-label">Document date</label><input class="form-control" type="date" name="document_date" value="{{ old('document_date') }}"></div>
                <div class="col-md-3"><label class="form-label">Expiry date</label><input class="form-control" type="date" name="expires_at" value="{{ old('expires_at') }}"></div>
                <div class="col-md-6"><label class="form-label">Choose file</label><input class="form-control @error('document') is-invalid @enderror" type="file" name="document" required>@error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div><button class="btn btn-primary mt-3">Upload document</button>
        </form>
    </div>
    @endif
    @foreach($categories as $key=>$label)
        @php($items=$documents->get($key, collect()))
        <div class="section-card mb-3"><div class="section-header"><div><h2 class="section-title">{{ $label }}</h2><p class="section-subtitle">{{ $items->count() }} saved file(s)</p></div></div>
        @if($items->isEmpty())<div class="placeholder-box">No document uploaded in this section.</div>@else
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Title</th><th>File</th><th>Date</th><th>Expiry</th><th class="text-end">Actions</th></tr></thead><tbody>
        @foreach($items as $document)<tr><td class="fw-semibold">{{ $document->title }}</td><td>{{ $document->original_name }}</td><td>{{ optional($document->document_date)->format('d/m/Y') ?: '—' }}</td><td>{{ optional($document->expires_at)->format('d/m/Y') ?: '—' }}</td><td class="text-end"><div class="d-flex justify-content-end gap-1"><a class="btn btn-outline-primary btn-sm" target="_blank" href="{{ route('staff.documents.open', $document) }}">View</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.documents.download', $document) }}">Download</a>@if($canManageStaff)<form method="POST" action="{{ route('staff.documents.destroy', $document) }}" onsubmit="return confirm('Remove this document?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form>@endif</div></td></tr>@endforeach
        </tbody></table></div>@endif</div>
    @endforeach
</div>
@endsection
