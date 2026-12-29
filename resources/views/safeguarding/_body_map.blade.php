{{-- Body map on a safeguarding concern: click the body to add a numbered mark, then describe it. --}}
@php($bodyMap = old('body_map', isset($record) && $record?->body_map ? json_encode($record->body_map) : '[]'))
<div class="col-12">
    <div class="nf-body-map" data-body-map>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
                <label class="form-label mb-0">Body map <span class="text-muted fw-normal">(optional)</span></label>
                <div class="field-hint">Click on the body where a mark, bruise or injury was seen. Each click adds a numbered mark — describe it in the list.</div>
            </div>
        </div>
        <div class="row g-3 align-items-start">
            <div class="col-lg-5">
                <div class="nf-body-figures">
                    <div class="text-center"><div class="small fw-semibold mb-1">Front</div>@include('partials.body_figure', ['side' => 'front'])</div>
                    <div class="text-center"><div class="small fw-semibold mb-1">Back</div>@include('partials.body_figure', ['side' => 'back'])</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="nf-body-empty text-muted small" data-body-empty>No marks added.</div>
                <ol class="nf-body-list" data-body-list></ol>
            </div>
        </div>
        <input type="hidden" name="body_map" value="{{ $bodyMap }}" data-body-input>
    </div>
</div>
@once
<style>
    .nf-body-map{border:1px solid #d8dfdc;border-radius:14px;padding:14px;background:#fafcfb}
    .nf-body-figures{display:flex;justify-content:center;gap:16px}
    .nf-body-figures svg{width:100%;max-width:180px;height:auto;cursor:crosshair;background:#fff;border:1px solid #e3e8e6;border-radius:10px}
    .nf-body-list{padding-left:0;list-style:none;margin:0;display:grid;gap:8px}
    .nf-body-list li{display:flex;align-items:center;gap:8px}
    .nf-body-num{flex:0 0 26px;height:26px;border-radius:50%;background:#dc2626;color:#fff;font-weight:700;font-size:.8rem;display:flex;align-items:center;justify-content:center}
    .nf-body-side{flex:0 0 44px;font-size:.8rem;color:#5b6b66}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-body-map]').forEach(function (wrap) {
        var input = wrap.querySelector('[data-body-input]');
        var list = wrap.querySelector('[data-body-list]');
        var empty = wrap.querySelector('[data-body-empty]');
        var marks = [];
        try { marks = JSON.parse(input.value || '[]') || []; } catch (e) { marks = []; }
        var NS = 'http://www.w3.org/2000/svg';

        function save() { input.value = JSON.stringify(marks); }

        function render() {
            wrap.querySelectorAll('.nf-body-marks').forEach(function (g) { g.innerHTML = ''; });
            list.innerHTML = '';
            empty.style.display = marks.length ? 'none' : '';
            marks.forEach(function (m, i) {
                var g = wrap.querySelector('svg[data-side="' + m.side + '"] .nf-body-marks');
                if (g) {
                    var c = document.createElementNS(NS, 'circle');
                    c.setAttribute('cx', m.x); c.setAttribute('cy', m.y); c.setAttribute('r', 9);
                    c.setAttribute('fill', '#dc2626'); c.setAttribute('stroke', '#fff'); c.setAttribute('stroke-width', 2);
                    var t = document.createElementNS(NS, 'text');
                    t.setAttribute('x', m.x); t.setAttribute('y', m.y + 4); t.setAttribute('font-size', 11);
                    t.setAttribute('font-weight', 'bold'); t.setAttribute('fill', '#fff'); t.setAttribute('text-anchor', 'middle');
                    t.textContent = i + 1;
                    g.appendChild(c); g.appendChild(t);
                }
                var li = document.createElement('li');
                li.innerHTML = '<span class="nf-body-num"></span><span class="nf-body-side"></span>' +
                    '<input type="text" class="form-control form-control-sm" maxlength="200" placeholder="Describe the mark (size, colour, shape)">' +
                    '<button type="button" class="btn btn-outline-danger btn-sm" title="Remove mark">&times;</button>';
                li.querySelector('.nf-body-num').textContent = i + 1;
                li.querySelector('.nf-body-side').textContent = m.side === 'back' ? 'Back' : 'Front';
                var note = li.querySelector('input');
                note.value = m.note || '';
                note.addEventListener('input', function () { m.note = note.value; save(); });
                li.querySelector('button').addEventListener('click', function () { marks.splice(i, 1); save(); render(); });
                list.appendChild(li);
            });
        }

        wrap.querySelectorAll('svg[data-side]').forEach(function (svg) {
            svg.addEventListener('click', function (e) {
                if (marks.length >= 30) return;
                var pt = svg.createSVGPoint(); pt.x = e.clientX; pt.y = e.clientY;
                var p = pt.matrixTransform(svg.getScreenCTM().inverse());
                marks.push({ side: svg.getAttribute('data-side'), x: Math.round(p.x), y: Math.round(p.y), note: '' });
                save(); render();
                var inputs = list.querySelectorAll('input'); if (inputs.length) inputs[inputs.length - 1].focus();
            });
        });

        render();
    });
});
</script>
@endonce
