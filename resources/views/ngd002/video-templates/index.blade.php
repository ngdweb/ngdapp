@extends('layouts.admin')
@section('title', 'Video Templates')
@section('breadcrumb', 'NGD002 Module / ')

@php
    $base = fn ($cat, $sub, $file) => url('upload/ngd002/video-template/' . rawurlencode($cat) . '/' . $sub . '/' . rawurlencode($file));
    $thumbUrl   = fn ($t) => $t->category && $t->thumbnail ? $base($t->category->name, 'thumbnail', $t->thumbnail) : null;
    $zipUrl     = fn ($t) => $t->category && $t->zip ? $base($t->category->name, 'zip', $t->zip) : null;
    $videoUrl   = fn ($t) => $t->category && $t->preview_video ? $base($t->category->name, 'preview_video', $t->preview_video) : null;
@endphp

@push('styles')
{{-- Raw CSS: the layout already wraps @stack('styles') inside a <style>. --}}
    .vt-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:16px; }
    .vt-grid .empty-state { grid-column:1 / -1; }
    @media (max-width:1200px){ .vt-grid { grid-template-columns:repeat(3, 1fr); } }
    @media (max-width:860px) { .vt-grid { grid-template-columns:repeat(2, 1fr); } }
    @media (max-width:520px) { .vt-grid { grid-template-columns:1fr; } }
    .vt-card { position:relative; border:1px solid var(--line); border-radius:12px; background:var(--surface); overflow:hidden; display:flex; flex-direction:column; }
    .vt-card .pos { position:absolute; top:8px; left:8px; z-index:3; width:24px; height:24px; border-radius:50%; background:var(--brand-600); color:#fff; font-size:.72rem; font-weight:700; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(79,70,229,.5); }
    .vt-card .drag-handle { position:absolute; top:8px; right:8px; z-index:3; width:26px; height:26px; border-radius:7px; background:rgba(0,0,0,.45); color:#fff; display:flex; align-items:center; justify-content:center; cursor:grab; font-size:.8rem; }
    .vt-card .drag-handle:active { cursor:grabbing; }
    .vt-card .vt-thumb { position:relative; height:180px; background:var(--surface-2); display:flex; align-items:center; justify-content:center; }
    .vt-card .vt-thumb img { width:100%; height:100%; object-fit:cover; }
    .vt-card .vt-thumb .no-thumb { color:var(--muted); font-size:1.8rem; }
    .vt-card .vt-play { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,.12); color:#fff; border:none; cursor:pointer; opacity:0; transition:opacity .15s; }
    .vt-card .vt-thumb:hover .vt-play { opacity:1; }
    .vt-card .vt-play i { font-size:2.4rem; text-shadow:0 2px 10px rgba(0,0,0,.6); }
    .vt-card .paid-badge { position:absolute; bottom:8px; left:8px; z-index:3; }
    .vt-card .vt-body { padding:10px 12px; display:flex; flex-direction:column; gap:8px; }
    .vt-card .vt-cat { font-weight:600; font-size:.9rem; }
    .vt-card .vt-meta { display:flex; flex-wrap:wrap; gap:6px; }
    .vt-card .vt-foot { display:flex; align-items:center; justify-content:space-between; gap:6px; padding:0 12px 12px; margin-top:auto; }
    .vt-card .vt-links { display:flex; gap:6px; }
    .vt-card.sortable-ghost { opacity:.4; }
    #vtPreviewVideo { width:100%; border-radius:10px; background:#000; max-height:70vh; }
@endpush

@section('grid')
<div id="vtGrid" class="vt-grid">
    @forelse($templates as $t)
        <div class="vt-card" data-id="{{ $t->id }}">
            <span class="pos">{{ $loop->iteration }}</span>
            <span class="drag-handle" title="Drag to reorder"><i class="bi bi-arrows-move"></i></span>
            <div class="vt-thumb">
                @if($thumbUrl($t))
                    <img src="{{ $thumbUrl($t) }}" alt="" loading="lazy" decoding="async">
                @else
                    <span class="no-thumb"><i class="bi bi-film"></i></span>
                @endif
                @if($videoUrl($t))
                    <button type="button" class="vt-play" data-video="{{ $videoUrl($t) }}" title="Preview video"><i class="bi bi-play-circle-fill"></i></button>
                @endif
                <span class="paid-badge badge-pill {{ $t->paid ? 'badge-soft-warning' : 'badge-soft-success' }}">{{ $t->paid ? 'Paid' : 'Free' }}</span>
            </div>
            <div class="vt-body">
                <span class="vt-cat">{{ $t->category->name ?? '—' }}</span>
                <div class="vt-meta">
                    @if($zipUrl($t))
                        <a href="{{ $zipUrl($t) }}" class="badge-pill badge-soft-muted text-decoration-none" download title="Download .zip"><i class="bi bi-file-earmark-zip me-1"></i>ZIP</a>
                    @endif
                    @if($videoUrl($t))
                        <span class="badge-pill badge-soft-muted"><i class="bi bi-camera-video me-1"></i>Video</span>
                    @endif
                </div>
            </div>
            <div class="vt-foot">
                <span class="text-muted small">#{{ $t->id }}</span>
                <div class="vt-links">
                    <button type="button" class="btn btn-sm btn-light border btn-icon btn-edit"
                            data-id="{{ $t->id }}"
                            data-category="{{ $t->category_id }}"
                            data-paid="{{ $t->paid }}"
                            data-thumb="{{ $thumbUrl($t) }}"
                            data-zip="{{ $t->zip }}"
                            data-video="{{ $t->preview_video }}" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-light border btn-icon text-danger btn-del" title="Delete"><i class="bi bi-trash"></i></button>
                </div>
            </div>
        </div>
    @empty
        <div class="empty-state w-100"><i class="bi bi-collection-play"></i>No video templates yet. Click “Add Template”.</div>
    @endforelse
</div>
@endsection

@section('content')
<div class="page-head">
    <div>
        <h1>Video Templates</h1>
        <p>NGD002 — zip, thumbnail, preview video &amp; paid flag per template. Drag to reorder; the top (newest / last edited) shows first.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-light border" id="btnSaveOrder" disabled><i class="bi bi-check2-square me-1"></i> Save Order</button>
        <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Add Template</button>
    </div>
</div>

<div class="card data-card">
    <div class="card-body">
        <div class="toolbar">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Drag any card to change its order, then press <b>Save Order</b>.</span>
                <span class="badge-pill badge-soft-muted">Total: <b id="totalCount">{{ $templates->count() }}</b></span>
            </div>
        </div>

        <div id="gridWrap">
            @yield('grid')
        </div>
    </div>
</div>

<!-- Add / Edit Template modal -->
<div class="modal fade" id="templateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form id="templateForm" method="POST" enctype="multipart/form-data" action="{{ route('ngd002.video-templates.store') }}">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">
            <div class="modal-content" style="border:none;border-radius:14px;">
                <div class="modal-header border-0 pb-1">
                    <div>
                        <h5 class="modal-title fw-semibold mb-0" id="modalTitle">Add Template</h5>
                        <p class="text-muted small mb-0">Pick a category, upload the files and set the paid flag.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="category_id" class="form-select" required>
                                <option value="">Select category…</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}{{ $c->is_active ? '' : ' (off)' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Paid <span class="text-danger">*</span></label>
                            <select name="paid" id="paid" class="form-select" required>
                                <option value="0">Free</option>
                                <option value="1">Paid</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Thumbnail <span class="text-danger" id="thumbReq">*</span></label>
                            <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
                            <div class="form-text">Any image type.</div>
                            <div class="mt-2"><img id="currentThumb" src="" class="thumb-preview d-none" style="max-height:90px"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Preview Video <span class="text-danger" id="videoReq">*</span></label>
                            <input type="file" name="preview_video" id="preview_video" class="form-control" accept="video/*">
                            <div class="form-text">mp4, mov, webm, avi, mkv or m4v.</div>
                            <div class="form-text mt-1 d-none" id="currentVideo"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Template (.zip) <span class="text-danger" id="zipReq">*</span></label>
                            <input type="file" name="zip" id="zip" class="form-control" accept=".zip,application/zip">
                            <div class="form-text">A single .zip archive.</div>
                            <div class="form-text mt-1 d-none" id="currentZip"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Video preview modal -->
<div class="modal fade" id="videoPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border:none;border-radius:14px;">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-semibold mb-0">Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <video id="vtPreviewVideo" controls preload="metadata"></video>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
(function () {
    const listUrl   = @json(route('ngd002.video-templates.index'));
    const orderUrl  = @json(route('ngd002.video-templates.order'));
    const storeUrl  = @json(route('ngd002.video-templates.store'));
    const baseUrl   = @json(url('ngd002/video-templates'));
    const csrf      = @json(csrf_token());

    let sortable = null;
    let dirty    = false;

    function renumber() {
        document.querySelectorAll('#vtGrid .vt-card .pos').forEach((p, i) => { p.textContent = i + 1; });
    }

    function initSortable() {
        const grid = document.getElementById('vtGrid');
        if (!grid) return;
        if (sortable) sortable.destroy();
        sortable = Sortable.create(grid, {
            animation: 150,
            handle: '.drag-handle',
            ghostClass: 'sortable-ghost',
            onSort: function () { renumber(); dirty = true; document.getElementById('btnSaveOrder').disabled = false; },
        });
    }

    function reloadGrid(cb) {
        $.get(listUrl, { _: Date.now() }, function (res) {
            $('#gridWrap').html(res.grid);
            $('#totalCount').text(res.total);
            dirty = false;
            document.getElementById('btnSaveOrder').disabled = true;
            initSortable();
            if (cb) cb();
        });
    }

    // ---- Add ----
    $('#btnAdd').on('click', function () {
        const f = document.getElementById('templateForm');
        f.reset();
        f.action = storeUrl;
        $('#formMethod').val('POST');
        $('#modalTitle').text('Add Template');
        $('#thumbnail').prop('required', true);  $('#thumbReq').show();
        $('#zip').prop('required', true);        $('#zipReq').show();
        $('#preview_video').prop('required', true); $('#videoReq').show();
        $('#currentThumb').addClass('d-none').attr('src', '');
        $('#currentZip').addClass('d-none').text('');
        $('#currentVideo').addClass('d-none').text('');
        new bootstrap.Modal('#templateModal').show();
    });

    // ---- Edit ----
    $(document).on('click', '.btn-edit', function () {
        const d = $(this).data();
        const f = document.getElementById('templateForm');
        f.reset();
        f.action = baseUrl + '/' + d.id;
        $('#formMethod').val('PUT');
        $('#modalTitle').text('Edit Template');
        $('#category_id').val(String(d.category));
        $('#paid').val(String(d.paid));
        // Files optional on edit — keep existing unless replaced.
        $('#thumbnail').prop('required', false); $('#thumbReq').hide();
        $('#zip').prop('required', false);       $('#zipReq').hide();
        $('#preview_video').prop('required', false); $('#videoReq').hide();
        if (d.thumb) { $('#currentThumb').removeClass('d-none').attr('src', d.thumb); }
        else { $('#currentThumb').addClass('d-none').attr('src', ''); }
        if (d.zip) { $('#currentZip').removeClass('d-none').html('<i class="bi bi-file-earmark-zip me-1"></i>Current: ' + d.zip); }
        else { $('#currentZip').addClass('d-none').text(''); }
        if (d.video) { $('#currentVideo').removeClass('d-none').html('<i class="bi bi-camera-video me-1"></i>Current: ' + d.video); }
        else { $('#currentVideo').addClass('d-none').text(''); }
        new bootstrap.Modal('#templateModal').show();
    });

    $('#thumbnail').on('change', function () {
        const file = this.files && this.files[0];
        if (file) { $('#currentThumb').removeClass('d-none').attr('src', URL.createObjectURL(file)); }
    });

    $('#templateForm').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        const btn = $(form).find('button[type="submit"]')[0];
        window.setBtnLoading(btn, true);
        $.ajax({
            url: form.action, method: 'POST', data: new FormData(form),
            processData: false, contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                bootstrap.Modal.getInstance(document.getElementById('templateModal'))?.hide();
                Toast.fire({ icon: 'success', title: res.message || 'Saved' });
                reloadGrid();
            },
            error: function (xhr) { window.showAjaxError(xhr); },
            complete: function () { window.setBtnLoading(btn, false); }
        });
    });

    // ---- Video preview ----
    $(document).on('click', '.vt-play', function () {
        const src = $(this).data('video');
        if (!src) return;
        const v = document.getElementById('vtPreviewVideo');
        v.src = src;
        const modalEl = document.getElementById('videoPreviewModal');
        new bootstrap.Modal(modalEl).show();
        modalEl.addEventListener('hidden.bs.modal', function handler() {
            v.pause(); v.removeAttribute('src'); v.load();
            modalEl.removeEventListener('hidden.bs.modal', handler);
        });
    });

    // ---- Delete ----
    $(document).on('click', '.btn-del', function () {
        const id = $(this).closest('.vt-card').data('id');
        Swal.fire({
            title: 'Delete this template?',
            text: 'Its zip, thumbnail and preview video will be removed.',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Yes, delete it'
        }).then((r) => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: baseUrl + '/' + id, method: 'POST',
                data: { _token: csrf, _method: 'DELETE' },
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                success: function (res) {
                    Toast.fire({ icon: 'success', title: res.message || 'Deleted' });
                    reloadGrid();
                },
                error: function (xhr) { window.showAjaxError(xhr); }
            });
        });
    });

    // ---- Save reorder ----
    $('#btnSaveOrder').on('click', function () {
        const order = Array.from(document.querySelectorAll('#vtGrid .vt-card')).map(el => el.dataset.id);
        if (!order.length) return;
        const btn = this; btn.disabled = true;
        $.post(orderUrl, { _token: csrf, order: order }, function (res) {
            Toast.fire({ icon: 'success', title: res.message || 'Order saved' });
            dirty = false;
        }).fail(function (xhr) { window.showAjaxError(xhr); btn.disabled = false; });
    });

    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });

    initSortable();
})();
</script>
@endpush
