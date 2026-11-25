@extends('layouts.admin')
@php $isEdit = isset($frame); @endphp
@section('title', $isEdit ? 'Edit Frame Record' : 'Add Frame Record')
@section('breadcrumb', 'NGD002 Module / Frames / ')

@php
    $frameImgUrl = function ($categoryName, $f, $which = 'thumb') {
        $cat = rawurlencode($categoryName);
        if ($which === 'zip' && ! empty($f['zip_path'])) {
            return url('upload/ngd002/frame/' . $cat . '/frame_zip/' . rawurlencode($f['zip_path']));
        }
        if ($which === 'front' && ! empty($f['front_image_path'])) {
            return url('upload/ngd002/frame/' . $cat . '/frame_front/' . rawurlencode($f['front_image_path']));
        }
        if ($which === 'back' && ! empty($f['back_image_path'])) {
            return url('upload/ngd002/frame/' . $cat . '/frame_back/' . rawurlencode($f['back_image_path']));
        }
        return ! empty($f['thumbnail_path'])
            ? url('upload/ngd002/frame/' . $cat . '/frame_thumbnail/' . rawurlencode($f['thumbnail_path']))
            : '';
    };
    $existing = $isEdit ? collect($frame->frames ?? [])->sortByDesc('frame_index')->values() : collect();
    $framesListUrl = route('ngd002.frames.index', array_filter([
        'page' => request('page'), 'search' => request('search'),
        'category_filter' => request('category_filter'), 'per_page' => request('per_page'),
    ]));
@endphp

@push('styles')
<style>
    #frameRows .frame-row { position:relative; }
    #frameRows .drag-handle { cursor:grab; color:var(--muted); font-size:1.2rem; }
    #frameRows .drag-handle:active { cursor:grabbing; }
    #frameRows .pos { width:26px; height:26px; flex-shrink:0; border-radius:7px; background:var(--brand-50); color:var(--brand-600); font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; justify-content:center; }
    #frameRows .sortable-ghost { opacity:.45; }
    #frameRows .sortable-chosen { box-shadow:0 10px 24px rgba(2,6,23,.18); }
    #frameRows .zip-name { font-size:.72rem; }
</style>
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $isEdit ? 'Edit Frame Record' : 'Add Frame Record' }}</h1>
        <p>Add frames, then <b>drag</b> them to set the order (top = first in the API).</p>
    </div>
    <a href="{{ $framesListUrl }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>

<form id="frameForm" method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('ngd002.frames.update', array_merge(['id' => $frame->id], array_filter(['page' => request('page'), 'search' => request('search'), 'category_filter' => request('category_filter'), 'per_page' => request('per_page')]))) : route('ngd002.frames.store') }}">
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
                    <select name="category_id" class="form-select" required>
                        <option value="">— Select category —</option>
                        @foreach($categories as $c)
                            @php
                                $disabled = in_array($c->id, $usedCategoryIds);
                                $selected = $isEdit ? $frame->category_id === $c->id : false;
                            @endphp
                            <option value="{{ $c->id }}" @disabled($disabled && !$selected) @selected($selected)>
                                {{ $c->category_name }}{{ $disabled && !$selected ? ' (already has a record)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Only categories without an existing frame record can be chosen.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-semibold mb-0"><i class="bi bi-images me-1 text-primary"></i>Frames</h6>
                <button type="button" class="btn btn-sm btn-primary" id="addRow"><i class="bi bi-plus-lg me-1"></i> Add Frame</button>
            </div>
            <p class="text-muted small">ZIP <b>on</b> = upload a zip. ZIP <b>off</b> = upload a front &amp; back image instead.</p>

            <div id="frameRows">
                @foreach($existing as $k => $f)
                    @php
                        $paid = (int)($f['is_paid'] ?? 0);
                        $show = (int)($f['status'] ?? 1);
                        $hasZip = (int)($f['has_zip'] ?? 1);
                        $catName = $frame->category->category_name;
                    @endphp
                    <div class="builder-row frame-row" data-key="e{{ $k }}">
                        <div class="row g-3 align-items-start">
                            <div class="col-auto d-flex align-items-center gap-2 pt-4">
                                <span class="drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                                <span class="pos"></span>
                                <input type="hidden" name="keep_thumbnail_paths[e{{ $k }}]" value="{{ $f['thumbnail_path'] ?? '' }}">
                                <input type="hidden" name="keep_zip_paths[e{{ $k }}]" value="{{ $f['zip_path'] ?? '' }}">
                                <input type="hidden" name="keep_front_paths[e{{ $k }}]" value="{{ $f['front_image_path'] ?? '' }}">
                                <input type="hidden" name="keep_back_paths[e{{ $k }}]" value="{{ $f['back_image_path'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Thumbnail <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ !empty($f['thumbnail_path']) ? $frameImgUrl($catName, $f, 'thumb') : '' }}" class="preview-thumb thumb-preview {{ !empty($f['thumbnail_path']) ? '' : 'd-none' }}" style="width:46px;height:46px;flex:0 0 auto" alt="" loading="lazy">
                                    <input type="file" name="keep_thumbnails[e{{ $k }}]" class="form-control form-control-sm input-thumb" accept="image/*">
                                </div>
                            </div>
                            <div class="col-md-auto">
                                <label class="form-label small text-muted d-block">ZIP</label>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="keep_has_zip[e{{ $k }}]" value="0">
                                    <input class="form-check-input zip-toggle" type="checkbox" role="switch" name="keep_has_zip[e{{ $k }}]" value="1" {{ $hasZip ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="col-md asset-area">
                                <div class="asset-zip {{ $hasZip ? '' : 'd-none' }}">
                                    <label class="form-label small text-muted">Zip (.zip)</label>
                                    <input type="file" name="keep_zips[e{{ $k }}]" class="form-control form-control-sm" accept=".zip,application/zip">
                                    @if(!empty($f['zip_path']))
                                        <a href="{{ $frameImgUrl($catName, $f, 'zip') }}" class="zip-name text-success d-inline-block text-truncate mt-1" style="max-width:100%" target="_blank"><i class="bi bi-file-earmark-zip"></i> current</a>
                                    @endif
                                </div>
                                <div class="asset-images {{ $hasZip ? 'd-none' : '' }}">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small text-muted">Front</label>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="{{ !empty($f['front_image_path']) ? $frameImgUrl($catName, $f, 'front') : '' }}" class="preview-front thumb-preview {{ !empty($f['front_image_path']) ? '' : 'd-none' }}" style="width:40px;height:40px;flex:0 0 auto" alt="">
                                                <input type="file" name="keep_fronts[e{{ $k }}]" class="form-control form-control-sm input-front" accept="image/*">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small text-muted">Back</label>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="{{ !empty($f['back_image_path']) ? $frameImgUrl($catName, $f, 'back') : '' }}" class="preview-back thumb-preview {{ !empty($f['back_image_path']) ? '' : 'd-none' }}" style="width:40px;height:40px;flex:0 0 auto" alt="">
                                                <input type="file" name="keep_backs[e{{ $k }}]" class="form-control form-control-sm input-back" accept="image/*">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-auto">
                                <label class="form-label small text-muted d-block">Paid</label>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="keep_paid[e{{ $k }}]" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="keep_paid[e{{ $k }}]" value="1" {{ $paid ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="col-md-auto">
                                <label class="form-label small text-muted d-block">Show</label>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="keep_status[e{{ $k }}]" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="keep_status[e{{ $k }}]" value="1" {{ $show ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="col-md-auto ms-auto pt-4">
                                <button type="button" class="btn btn-sm btn-light border text-danger remove-row"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="text-muted small mb-0" id="emptyHint">No frames yet. Click <b>Add Frame</b> to add one.</p>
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
                    <label class="form-label small text-muted">Thumbnail <span class="text-danger">*</span></label>
                    <div class="d-flex align-items-center gap-2">
                        <img src="" class="preview-thumb thumb-preview d-none" style="width:46px;height:46px;flex:0 0 auto" alt="">
                        <input type="file" name="new_thumbnails[${key}]" class="form-control form-control-sm input-thumb" accept="image/*" required>
                    </div>
                </div>
                <div class="col-md-auto">
                    <label class="form-label small text-muted d-block">ZIP</label>
                    <div class="form-check form-switch">
                        <input type="hidden" name="new_has_zip[${key}]" value="0">
                        <input class="form-check-input zip-toggle" type="checkbox" role="switch" name="new_has_zip[${key}]" value="1" checked>
                    </div>
                </div>
                <div class="col-md asset-area">
                    <div class="asset-zip">
                        <label class="form-label small text-muted">Zip (.zip)</label>
                        <input type="file" name="new_zips[${key}]" class="form-control form-control-sm" accept=".zip,application/zip">
                    </div>
                    <div class="asset-images d-none">
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small text-muted">Front</label>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="" class="preview-front thumb-preview d-none" style="width:40px;height:40px;flex:0 0 auto" alt="">
                                    <input type="file" name="new_fronts[${key}]" class="form-control form-control-sm input-front" accept="image/*">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-muted">Back</label>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="" class="preview-back thumb-preview d-none" style="width:40px;height:40px;flex:0 0 auto" alt="">
                                    <input type="file" name="new_backs[${key}]" class="form-control form-control-sm input-back" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-auto">
                    <label class="form-label small text-muted d-block">Paid</label>
                    <div class="form-check form-switch">
                        <input type="hidden" name="new_paid[${key}]" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="new_paid[${key}]" value="1">
                    </div>
                </div>
                <div class="col-md-auto">
                    <label class="form-label small text-muted d-block">Show</label>
                    <div class="form-check form-switch">
                        <input type="hidden" name="new_status[${key}]" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="new_status[${key}]" value="1" checked>
                    </div>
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

        // ZIP on/off toggle: swap the zip input for the front/back inputs.
        if (inp.classList && inp.classList.contains('zip-toggle')) {
            const on = inp.checked;
            const zip = row.querySelector('.asset-zip');
            const imgs = row.querySelector('.asset-images');
            if (zip)  zip.classList.toggle('d-none', !on);
            if (imgs) imgs.classList.toggle('d-none', on);
            return;
        }

        // Live preview for thumbnail / front / back image inputs.
        const map = { 'input-thumb': '.preview-thumb', 'input-front': '.preview-front', 'input-back': '.preview-back' };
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
            Swal.fire({ icon: 'warning', title: 'Add at least one frame' });
            return;
        }
        document.getElementById('frameOrder').value = JSON.stringify(keys);

        const form = this;
        const btn = form.querySelector('button[type="submit"]');
        window.setBtnLoading(btn, true);

        // Drop empty file inputs so they don't count toward the server's
        // max_file_uploads / max_input_vars limits. With many rows (each has
        // thumbnail + zip + front + back inputs) the empty ones would otherwise
        // bloat the request and the server would silently drop the extra rows.
        const emptyFileInputs = Array.from(form.querySelectorAll('input[type="file"]'))
            .filter(fi => !fi.files || fi.files.length === 0);
        emptyFileInputs.forEach(fi => fi.disabled = true);
        const formData = new FormData(form);
        emptyFileInputs.forEach(fi => fi.disabled = false); // FormData already snapshotted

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
