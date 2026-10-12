<div class="row g-3">
    @foreach($mapFields as $key => $label)
        <div class="col-md-6">
            <label class="form-label">{{ $label }}</label>
            <textarea class="form-control" name="details[{{ $key }}]" rows="2" placeholder="Describe the site-specific location or route">{{ old('details.'.$key, data_get($map?->details ?? [], $key)) }}</textarea>
        </div>
    @endforeach
    <div class="col-md-4"><label class="form-label">Review date</label><input class="form-control" type="date" name="review_date" value="{{ old('review_date', $map?->review_date?->format('Y-m-d')) }}"></div>
    <div class="col-md-4"><label class="form-label">Next review date</label><input class="form-control" type="date" name="next_review_date" value="{{ old('next_review_date', $map?->next_review_date?->format('Y-m-d')) }}"><div class="field-hint">Automatically appears on Calendar.</div></div>
    <div class="col-md-4"><label class="form-label">Review notes</label><input class="form-control" name="review_notes" value="{{ old('review_notes', $map?->review_notes) }}"></div>
</div>
