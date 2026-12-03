@extends('layouts.admin')
@section('title', 'Greetings')
@section('breadcrumb', 'NGD002 Module / ')

@php
    $greetImgUrl = fn ($g) => url('upload/ngd002/greeting/' . rawurlencode($g->image_path));
@endphp

@section('grid')
<div id="greetGrid" class="greet-grid">
    @forelse($greetings as $g)
        <div class="greet-card" data-id="{{ $g->id }}">
            <span class="pos">{{ $loop->iteration }}</span>
            <span class="drag-handle" title="Drag to reorder"><i class="bi bi-arrows-move"></i></span>
            <div class="greet-thumb">
                <img src="{{ $greetImgUrl($g) }}" alt="" loading="lazy" decoding="async">
            </div>
            <div class="greet-foot">
                <span class="badge-pill {{ $g->status ? 'badge-soft-success' : 'badge-soft-muted' }} status-badge">
                    {{ $g->status ? 'Show' : 'Hide' }}
                </span>
                <div class="greet-actions">
                    <button type="button" class="btn btn-sm btn-light border btn-icon btn-replace" title="Replace image">
                        <i class="bi bi-arrow-repeat"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-light border btn-icon btn-toggle" title="Show / hide">
                        <i class="bi {{ $g->status ? 'bi-eye' : 'bi-eye-slash' }}"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-light border btn-icon text-danger btn-del" title="Delete">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    @empty
        <div class="empty-state w-100"><i class="bi bi-images"></i>No greeting images yet. Click “Add Greetings”.</div>
    @endforelse
</div>
@endsection

@section('content')
<div class="page-head">
    <div>
        <h1>Greetings</h1>
        <p>NGD002 — webp-only gallery. Add many at once, drag to reorder; the top (newest / last edited) shows first.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-light border" id="btnSaveOrder" disabled><i class="bi bi-check2-square me-1"></i> Save Order</button>
        <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Add Greetings</button>
    </div>
</div>

<div class="card data-card">
    <div class="card-body">
        <div class="toolbar">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Drag any card to change its order, then press <b>Save Order</b>.</span>
                <span class="badge-pill badge-soft-muted">Total: <b id="totalCount">{{ $greetings->count() }}</b></span>
            </div>
        </div>

        <div id="gridWrap">
            @yield('grid')
        </div>
    </div>
</div>

<!-- Add Greetings modal (bulk, webp only) -->
<div class="modal fade" id="addGreetModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content" style="border:none;border-radius:14px;">
            <form id="addGreetForm" method="POST" action="{{ route('ngd002.greetings.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-0 pb-1">
                    <div>
                        <h5 class="modal-title fw-semibold mb-0">Add Greetings</h5>
                        <p class="text-muted small mb-0">Pick one or many <b>.webp</b> images, then drag to arrange — #1 shows first.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-semibold">Greeting images (.webp) *</label>
                    <input type="file" id="greetImagesInput" class="form-control"
                           accept=".webp,image/webp" multiple>
                    <div class="form-text">Only .webp images are accepted. Select several at once, then <b>drag the previews</b> to set the sequence — #1 shows first.</div>
                    <div id="greetPreview" class="d-flex flex-wrap gap-2 mt-3"></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="addGreetSubmit"><i class="bi bi-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden input used for per-card "Replace image" -->
<input type="file" id="replaceInput" accept=".webp,image/webp" class="d-none">
@endsection

@push('styles')
{{-- NOTE: the layout already wraps @stack('styles') inside a <style> element,
     so push raw CSS here (no <style> tags) — nesting them makes the CSS parser
     drop the first rule. --}}
    .greet-grid { display:grid; grid-template-columns:repeat(6, 1fr); gap:14px; }
    .greet-grid .empty-state { grid-column:1 / -1; }
    @media (max-width:1200px){ .greet-grid { grid-template-columns:repeat(5, 1fr); } }
    @media (max-width:992px) { .greet-grid { grid-template-columns:repeat(4, 1fr); } }
    @media (max-width:768px) { .greet-grid { grid-template-columns:repeat(3, 1fr); } }
    @media (max-width:480px) { .greet-grid { grid-template-columns:repeat(2, 1fr); } }
    .greet-card { position:relative; border:1px solid var(--line); border-radius:12px; background:var(--surface); overflow:hidden; }
    .greet-card .pos { position:absolute; top:6px; left:6px; z-index:2; width:24px; height:24px; border-radius:50%; background:var(--brand-600); color:#fff; font-size:.72rem; font-weight:700; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(79,70,229,.5); }
    .greet-card .drag-handle { position:absolute; top:6px; right:6px; z-index:2; width:26px; height:26px; border-radius:7px; background:rgba(0,0,0,.45); color:#fff; display:flex; align-items:center; justify-content:center; cursor:grab; font-size:.8rem; }
    .greet-card .drag-handle:active { cursor:grabbing; }
    .greet-card .greet-thumb { height:150px; background:var(--surface-2); display:flex; align-items:center; justify-content:center; }
    .greet-card .greet-thumb img { width:100%; height:100%; object-fit:cover; }
    .greet-card .greet-foot { display:flex; align-items:center; justify-content:space-between; gap:6px; padding:8px; flex-wrap:wrap; }
    .greet-card .greet-actions { display:flex; gap:4px; }
    .greet-card.sortable-ghost { opacity:.4; }
    #greetPreview .pv-card { position:relative; width:92px; border:1px solid var(--line); border-radius:10px; padding:5px; background:var(--surface); cursor:grab; text-align:center; }
    #greetPreview .pv-card:active { cursor:grabbing; }
    #greetPreview .pv-card img { width:100%; height:72px; object-fit:cover; border-radius:7px; background:var(--surface-2); }
    #greetPreview .pv-card .pv-pos { position:absolute; top:-8px; left:-8px; width:22px; height:22px; border-radius:50%; background:var(--brand-600); color:#fff; font-size:.7rem; font-weight:700; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(79,70,229,.5); }
    #greetPreview .pv-card .pv-rm { position:absolute; top:-8px; right:-8px; width:20px; height:20px; border-radius:50%; background:#dc2626; color:#fff; font-size:.7rem; line-height:1; border:none; display:flex; align-items:center; justify-content:center; cursor:pointer; }
    #greetPreview .pv-card.sortable-ghost { opacity:.4; }
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
(function () {
    const listUrl    = @json(route('ngd002.greetings.index'));
    const orderUrl   = @json(route('ngd002.greetings.order'));
    const toggleBase = @json(url('ngd002/greetings'));   // + /{id}/toggle-status
    const updateBase = @json(url('ngd002/greetings'));   // + /{id}
    const csrf       = @json(csrf_token());

    let sortable = null;
    let dirty    = false;   // unsaved reorder?

    function renumber() {
        document.querySelectorAll('#greetGrid .greet-card .pos').forEach((p, i) => { p.textContent = i + 1; });
    }

    function initSortable() {
        const grid = document.getElementById('greetGrid');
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

    // ---- Add (bulk, with drag-to-sequence previews) ----
    let batch = [];           // [{ id, file, url }] in the chosen sequence
    let batchSeq = 0;
    let pvSortable = null;

    function isWebp(file) { return /\.webp$/i.test(file.name) || file.type === 'image/webp'; }

    function renderBatch() {
        const box = document.getElementById('greetPreview');
        box.innerHTML = batch.map((it, i) => `
            <div class="pv-card" data-id="${it.id}">
                <span class="pv-pos">${i + 1}</span>
                <button type="button" class="pv-rm" data-id="${it.id}" title="Remove">&times;</button>
                <img src="${it.url}" alt="">
            </div>`).join('');
        if (pvSortable) pvSortable.destroy();
        pvSortable = Sortable.create(box, {
            animation: 150, ghostClass: 'sortable-ghost',
            onSort: function () {
                const order = Array.from(box.querySelectorAll('.pv-card')).map(el => el.dataset.id);
                batch.sort((a, b) => order.indexOf(String(a.id)) - order.indexOf(String(b.id)));
                renumberBatch();
            }
        });
    }
    function renumberBatch() {
        document.querySelectorAll('#greetPreview .pv-card .pv-pos').forEach((p, i) => { p.textContent = i + 1; });
    }

    $('#btnAdd').on('click', function () {
        $('#addGreetForm')[0].reset();
        batch = [];
        $('#greetPreview').empty();
        new bootstrap.Modal('#addGreetModal').show();
    });

    $('#greetImagesInput').on('change', function () {
        Array.from(this.files || []).forEach(file => {
            if (!isWebp(file)) return;
            batch.push({ id: ++batchSeq, file: file, url: URL.createObjectURL(file) });
        });
        this.value = '';   // allow re-picking the same file / adding more in a second pick
        renderBatch();
    });

    $(document).on('click', '#greetPreview .pv-rm', function (e) {
        e.stopPropagation();
        const id = String($(this).data('id'));
        batch = batch.filter(it => String(it.id) !== id);
        renderBatch();
    });

    $('#addGreetForm').on('submit', function (e) {
        e.preventDefault();
        if (!batch.length) {
            Swal.fire({ icon: 'error', title: 'Select at least one .webp image' });
            return;
        }
        const btn = document.getElementById('addGreetSubmit');
        btn.disabled = true;
        const fd = new FormData();
        fd.append('_token', csrf);
        // Append in the arranged sequence — #1 first — so the backend keeps it.
        batch.forEach(it => fd.append('images[]', it.file));
        $.ajax({
            url: @json(route('ngd002.greetings.store')), method: 'POST', data: fd,
            processData: false, contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                bootstrap.Modal.getInstance(document.getElementById('addGreetModal'))?.hide();
                Toast.fire({ icon: 'success', title: res.message || 'Greetings added' });
                reloadGrid();
            },
            error: function (xhr) { window.showAjaxError(xhr); },
            complete: function () { btn.disabled = false; }
        });
    });

    // ---- Replace one image (edit) ----
    let replaceId = null;
    $(document).on('click', '.btn-replace', function () {
        replaceId = $(this).closest('.greet-card').data('id');
        const inp = document.getElementById('replaceInput');
        inp.value = '';
        inp.click();
    });

    $('#replaceInput').on('change', function () {
        if (!replaceId || !this.files.length) return;
        const file = this.files[0];
        if (!/\.webp$/i.test(file.name) && file.type !== 'image/webp') {
            Swal.fire({ icon: 'error', title: 'Only .webp images are allowed' });
            return;
        }
        const fd = new FormData();
        fd.append('image', file);
        fd.append('_token', csrf);
        $.ajax({
            url: updateBase + '/' + replaceId, method: 'POST', data: fd,
            processData: false, contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                Toast.fire({ icon: 'success', title: res.message || 'Image replaced' });
                reloadGrid();
            },
            error: function (xhr) { window.showAjaxError(xhr); }
        });
    });

    // ---- Toggle show / hide ----
    $(document).on('click', '.btn-toggle', function () {
        const card = $(this).closest('.greet-card');
        const id = card.data('id');
        const btn = this;
        $.ajax({
            url: toggleBase + '/' + id + '/toggle-status', method: 'POST',
            data: { _token: csrf },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                const shown = res.status == 1;
                const badge = card.find('.status-badge');
                badge.text(shown ? 'Show' : 'Hide')
                     .toggleClass('badge-soft-success', shown)
                     .toggleClass('badge-soft-muted', !shown);
                $(btn).find('i').toggleClass('bi-eye', shown).toggleClass('bi-eye-slash', !shown);
            },
            error: function (xhr) { window.showAjaxError(xhr); }
        });
    });

    // ---- Delete ----
    $(document).on('click', '.btn-del', function () {
        const card = $(this).closest('.greet-card');
        const id = card.data('id');
        Swal.fire({
            title: 'Delete this greeting?',
            text: 'The image file will be removed.',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Yes, delete it'
        }).then((r) => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: updateBase + '/' + id, method: 'POST',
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
        const order = Array.from(document.querySelectorAll('#greetGrid .greet-card')).map(el => el.dataset.id);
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
