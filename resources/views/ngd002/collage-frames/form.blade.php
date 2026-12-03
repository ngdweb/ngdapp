@extends('layouts.admin')
@php $isEdit = isset($frame); @endphp
@section('title', $isEdit ? 'Edit Collage Frame Record' : 'Add Collage Frame Record')
@section('breadcrumb', 'NGD002 Module / Collage Frames / ')

@php
    $catName = $isEdit ? ($frame->category->name ?? '') : '';
    $imgUrl = function ($image) use ($catName) {
        return ! empty($image) ? url('upload/ngd002/collage-frame/' . rawurlencode($catName) . '/frame/' . rawurlencode($image)) : '';
    };
    $thumbUrl = function ($thumb) use ($catName) {
        return ! empty($thumb) ? url('upload/ngd002/collage-frame/' . rawurlencode($catName) . '/frame_thumbnail_image/' . rawurlencode($thumb)) : '';
    };
    // Build the existing slots (parallel arrays -> list of slot maps).
    $existing = collect();
    if ($isEdit) {
        $imgs = $frame->images ?? [];
        $ths  = $frame->frame_thumbnail ?? [];
        $cnts = $frame->image_input_counts ?? [];
        $tps  = $frame->image_types ?? [];
        foreach ($imgs as $i => $img) {
            if (! is_string($img) || $img === '') continue;
            $existing->push([
                'image' => $img,
                'thumb' => $ths[$i] ?? null,
                'count' => (int) ($cnts[$i] ?? 1),
                'type'  => ($tps[$i] ?? 'free') === 'pro' ? 'pro' : 'free',
            ]);
        }
    }
    $framesListUrl = route('ngd002.collage-frames.index', array_filter([
        'page' => request('page'), 'search' => request('search'),
        'category_filter' => request('category_filter'), 'per_page' => request('per_page'),
    ]));
@endphp

@push('styles')
{{-- Raw CSS: the layout already wraps @stack('styles') in a <style>. --}}
    #frameRows .frame-row { position:relative; }
    #frameRows .drag-handle { cursor:grab; color:var(--muted); font-size:1.2rem; }
    #frameRows .drag-handle:active { cursor:grabbing; }
    #frameRows .pos { width:26px; height:26px; flex-shrink:0; border-radius:7px; background:var(--brand-50); color:var(--brand-600); font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; justify-content:center; }
    #frameRows .sortable-ghost { opacity:.45; }
    #frameRows .sortable-chosen { box-shadow:0 10px 24px rgba(2,6,23,.18); }
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $isEdit ? 'Edit Collage Frame Record' : 'Add Collage Frame Record' }}</h1>
        <p>Add images, then <b>drag</b> them to set the order (top = first in the API).</p>
    </div>
    <a href="{{ $framesListUrl }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>

<form id="frameForm" method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('ngd002.collage-frames.update', array_merge(['id' => $frame->id], array_filter(['page' => request('page'), 'search' => request('search'), 'category_filter' => request('category_filter'), 'per_page' => request('per_page')]))) : route('ngd002.collage-frames.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <input type="hidden" name="frame_order" id="frameOrder">
    <input type="hidden" name="page" value="{{ request('page', 1) }}">
    <input type="hidden" name="search" value="{{ request('search') }}">
    <input type="hidden" name="category_filter" value="{{ request('category_filter') }}">
    <input type="hidden" name="per_page" value="{{ request('per_page') }}">

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                    <select name="frame_category_id" class="form-select" required>
                        <option value="">— Select category —</option>
                        @foreach($categories as $c)
                            @php
                                $disabled = in_array($c->id, $usedCategoryIds);
                                $selected = $isEdit ? $frame->frame_category_id === $c->id : false;
                            @endphp
                            <option value="{{ $c->id }}" @disabled($disabled && !$selected) @selected($selected)>
                                {{ $c->name }}{{ $disabled && !$selected ? ' (already has a record)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Only categories without an existing collage frame record can be chosen.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-semibold mb-0"><i class="bi bi-images me-1 text-primary"></i>Images</h6>
                <button type="button" class="btn btn-sm btn-primary" id="addRow"><i class="bi bi-plus-lg me-1"></i> Add Image</button>
            </div>
            <p class="text-muted small">Each image (.webp) carries an input count, a Free/Pro type and an optional .webp thumbnail.</p>

            <div id="frameRows">
                @foreach($existing as $k => $f)
                    <div class="builder-row frame-row" data-key="e{{ $k }}">
                        <div class="row g-3 align-items-start">
                            <div class="col-auto d-flex align-items-center gap-2 pt-4">
                                <span class="drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                                <span class="pos"></span>
                                <input type="hidden" name="keep_images[e{{ $k }}]" value="{{ $f['image'] }}">
                                <input type="hidden" name="keep_thumbs[e{{ $k }}]" value="{{ $f['thumb'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Image <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $imgUrl($f['image']) }}" class="preview-img thumb-preview" style="width:46px;height:46px;flex:0 0 auto" alt="" loading="lazy">
                                    <input type="file" name="keep_image_files[e{{ $k }}]" class="form-control form-control-sm input-img" accept=".webp,image/webp">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Thumbnail</label>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $thumbUrl($f['thumb'] ?? null) }}" class="preview-thumb thumb-preview {{ !empty($f['thumb']) ? '' : 'd-none' }}" style="width:40px;height:40px;flex:0 0 auto" alt="">
                                    <input type="file" name="keep_thumb_files[e{{ $k }}]" class="form-control form-control-sm input-thumb" accept=".webp,image/webp">
                                </div>
                            </div>
                            <div class="col-md-auto">
                                <label class="form-label small text-muted d-block">Input count</label>
                                <input type="number" name="keep_counts[e{{ $k }}]" class="form-control form-control-sm" style="width:90px" min="1" value="{{ $f['count'] }}">
                            </div>
                            <div class="col-md-auto">
                                <label class="form-label small text-muted d-block">Type</label>
                                <select name="keep_types[e{{ $k }}]" class="form-select form-select-sm" style="width:100px">
                                    <option value="free" @selected($f['type']==='free')>Free</option>
                                    <option value="pro" @selected($f['type']==='pro')>Pro</option>
                                </select>
                            </div>
                            <div class="col-md-auto ms-auto pt-4">
                                <button type="button" class="btn btn-sm btn-light border text-danger remove-row"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="text-muted small mb-0" id="emptyHint">No images yet. Click <b>Add Image</b> to add one.</p>
        </div>
    </div>

    <div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> {{ $isEdit ? 'Update Record' : 'Save Record' }}</button>
        <a href="{{ $framesListUrl }}" class="btn btn-light border">Cancel</a>
    </div>
</form>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
(function () {
    const isEdit = @json($isEdit);
    const rows = document.getElementById('frameRows');
    let idx = 0;

    function newRowHtml(key) {
        return `
        <div class="builder-row frame-row" data-key="${key}">
            <div class="row g-3 align-items-start">
                <div class="col-auto d-flex align-items-center gap-2 pt-4">
                    <span class="drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                    <span class="pos"></span>
                    <span class="badge-pill badge-soft-success">New</span>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Image <span class="text-danger">*</span></label>
                    <div class="d-flex align-items-center gap-2">
                        <img src="" class="preview-img thumb-preview d-none" style="width:46px;height:46px;flex:0 0 auto" alt="">
                        <input type="file" name="new_image_files[${key}]" class="form-control form-control-sm input-img" accept=".webp,image/webp" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Thumbnail</label>
                    <div class="d-flex align-items-center gap-2">
                        <img src="" class="preview-thumb thumb-preview d-none" style="width:40px;height:40px;flex:0 0 auto" alt="">
                        <input type="file" name="new_thumb_files[${key}]" class="form-control form-control-sm input-thumb" accept=".webp,image/webp">
                    </div>
                </div>
                <div class="col-md-auto">
                    <label class="form-label small text-muted d-block">Input count</label>
                    <input type="number" name="new_counts[${key}]" class="form-control form-control-sm" style="width:90px" min="1" value="1">
                </div>
                <div class="col-md-auto">
                    <label class="form-label small text-muted d-block">Type</label>
                    <select name="new_types[${key}]" class="form-select form-select-sm" style="width:100px">
                        <option value="free" selected>Free</option>
                        <option value="pro">Pro</option>
                    </select>
                </div>
                <div class="col-md-auto ms-auto pt-4">
                    <button type="button" class="btn btn-sm btn-light border text-danger remove-row"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>
        </div>`;
    }

    function renumber() {
        rows.querySelectorAll('.frame-row').forEach((r, i) => {
            const pos = r.querySelector('.pos');
            if (pos) pos.textContent = i + 1;
        });
        document.getElementById('emptyHint').style.display = rows.querySelectorAll('.frame-row').length ? 'none' : '';
    }

    function addRow() {
        const key = 'n' + (idx++);
        rows.insertAdjacentHTML('afterbegin', newRowHtml(key)); // newest first
        renumber();
    }

    if (window.Sortable) {
        Sortable.create(rows, { handle: '.drag-handle', animation: 150, ghostClass: 'sortable-ghost', chosenClass: 'sortable-chosen', onSort: renumber });
    }

    document.getElementById('addRow').addEventListener('click', addRow);
    rows.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-row');
        if (btn) { btn.closest('.frame-row').remove(); renumber(); }
    });

    rows.addEventListener('change', function (e) {
        const inp = e.target;
        const row = inp.closest('.frame-row');
        if (!row) return;
        const map = { 'input-img': '.preview-img', 'input-thumb': '.preview-thumb' };
        const cls = Object.keys(map).find(c => inp.classList && inp.classList.contains(c));
        if (!cls) return;
        const file = inp.files && inp.files[0];
        const target = row.querySelector(map[cls]);
        if (file && target) {
            target.src = URL.createObjectURL(file);
            target.classList.remove('d-none');
        }
    });

    if (!isEdit) addRow(); else renumber();

    document.getElementById('frameForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const keys = Array.from(rows.querySelectorAll('.frame-row')).map(r => r.dataset.key);
        if (keys.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Add at least one image' });
            return;
        }
        document.getElementById('frameOrder').value = JSON.stringify(keys);

        const form = this;
        const btn = form.querySelector('button[type="submit"]');
        window.setBtnLoading(btn, true);

        // Drop empty file inputs so they don't bloat the request (PHP max_file_uploads / max_input_vars).
        const emptyFileInputs = Array.from(form.querySelectorAll('input[type="file"]'))
            .filter(fi => !fi.files || fi.files.length === 0);
        emptyFileInputs.forEach(fi => fi.disabled = true);
        const formData = new FormData(form);
        emptyFileInputs.forEach(fi => fi.disabled = false);

        $.ajax({
            url: form.action, method: 'POST', data: formData,
            processData: false, contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                try { sessionStorage.setItem('ngd_flash', res.message || 'Saved'); } catch (err) {}
                window.location = res.redirect || @json($framesListUrl);
            },
            error: function (xhr) { window.showAjaxError(xhr); window.setBtnLoading(btn, false); }
        });
    });
})();
</script>
@endpush
