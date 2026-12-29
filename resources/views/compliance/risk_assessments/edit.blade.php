@extends('layouts.app')

@section('page_heading', $assessment->title)

@section('content')
<div class="container risk-form" style="max-width:1050px"><div class="page-hero"><div><span class="hero-tag">{{ ucfirst($assessment->frequency) }} / {{ $assessment->assessed_on->format('d/m/Y') }}</span><h1 class="display-6 fw-bold mb-2">{{ $assessment->title }}</h1><p class="text-muted mb-0">{{ $assessment->context ?: 'No additional context' }}</p></div><div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('compliance.risk-assessments.index') }}">History</a><a class="btn btn-outline-primary" href="{{ route('compliance.risk-assessments.download',$assessment) }}">PDF</a></div></div>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('compliance.risk-assessments.update',$assessment) }}">@csrf @method('PUT')
@foreach($assessment->items->groupBy('category') as $category=>$items)<section class="risk-check-section mb-4"><h2>{{ $category }}</h2>@foreach($items as $item)<div class="risk-check-row"><label class="form-check"><input type="hidden" name="items[{{ $item->id }}][checked]" value="0"><input class="form-check-input" type="checkbox" name="items[{{ $item->id }}][checked]" value="1" @checked(old("items.{$item->id}.checked",$item->checked))><span class="form-check-label">{{ $item->checklist_item }}</span></label><textarea class="form-control form-control-sm" rows="1" name="items[{{ $item->id }}][action_taken]" placeholder="Notes / action taken">{{ old("items.{$item->id}.action_taken",$item->action_taken) }}</textarea></div>@endforeach</section>@endforeach
<section class="section-card"><label class="form-label">Overall notes</label><textarea class="form-control" rows="4" name="notes">{{ old('notes',$assessment->notes) }}</textarea><div class="d-flex flex-wrap justify-content-end gap-2 mt-3"><button class="btn btn-outline-primary" name="status" value="draft">Save draft</button><button class="btn btn-success" name="status" value="completed">Complete assessment</button></div></section></form></div>
<style>
.risk-check-section{background:#fff;border:1px solid #dfe6e2;border-radius:18px;overflow:hidden}
.risk-check-section h2{font-size:1.02rem;background:#f3f8f5;padding:15px 18px;margin:0}
.risk-check-row{display:grid;grid-template-columns:1fr 42%;gap:18px;align-items:center;padding:14px 18px;border-top:1px solid #edf0ee}
/* The whole item line is the tap target, with a large tick box for tablets. */
.risk-check-row .form-check{display:flex;align-items:center;gap:14px;margin:0;padding:6px 0;min-height:48px;cursor:pointer}
.risk-check-row .form-check-input{float:none;margin:0;width:1.7rem;height:1.7rem;flex:0 0 auto;cursor:pointer}
.risk-check-row .form-check-label{font-weight:600;font-size:1.02rem;cursor:pointer}
.risk-check-row textarea{min-height:44px}
.risk-form .btn{min-height:44px}
@media(max-width:991.98px){.risk-check-row{grid-template-columns:1fr;gap:8px}}
</style>
@endsection
