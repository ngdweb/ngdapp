@extends('layouts.admin')
@section('title', 'Collage Frames')
@section('breadcrumb', 'NGD002 Module / ')

@php
    $slotImgUrl = function ($categoryName, $image) {
        if (empty($image)) return '';
        return url('upload/ngd002/collage-frame/' . rawurlencode($categoryName) . '/frame/' . rawurlencode($image));
    };
@endphp

@section('table')
<table class="table align-middle">
    <thead>
        <tr>
            <th style="width:60px">#</th>
            <th>Category</th>
            <th>Images</th>
            <th class="text-end">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($frames as $record)
            <tr>
                <td class="text-muted">{{ $record->id }}</td>
                <td class="fw-semibold">{{ $record->category->name ?? '—' }}</td>
                <td>
                    @php $imgs = collect($record->images ?? [])->filter(fn($i) => is_string($i) && $i !== '')->values(); $count = $imgs->count(); @endphp
                    <div class="frame-strip d-flex flex-wrap align-items-center gap-2">
                        @foreach($imgs->take(3) as $img)
                            <img src="{{ $slotImgUrl($record->category->name ?? '', $img) }}" alt="" loading="lazy" decoding="async" width="42" height="42">
                        @endforeach
                        @if($count > 0)
                            <button type="button" class="btn btn-sm btn-light border btn-viewmore"
                                    data-category-id="{{ $record->frame_category_id }}"
                                    data-category-name="{{ $record->category->name ?? '' }}">
                                <i class="bi bi-grid-3x3-gap me-1"></i>View more @if($count > 3)<span class="badge-pill badge-soft-muted ms-1">+{{ $count - 3 }}</span>@endif
                            </button>
                        @else
                            <span class="text-muted small">No images</span>
                        @endif
                    </div>
                </td>
                <td class="text-end">
                    <a href="{{ route('ngd002.collage-frames.edit', array_merge(['id' => $record->id], array_filter(['page' => $frames->currentPage() > 1 ? $frames->currentPage() : null, 'search' => request('search'), 'category_filter' => request('category_filter'), 'per_page' => request('per_page')]))) }}" class="btn btn-sm btn-light border btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                    <form class="d-inline form-delete" method="POST" action="{{ route('ngd002.collage-frames.destroy', $record->id) }}">
                        @csrf @method('DELETE')
                        <input type="hidden" name="page" class="input-current-page" value="{{ $frames->currentPage() }}">
                        <button type="submit" class="btn btn-sm btn-light border btn-icon text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><i class="bi bi-images"></i>No collage frame records found.</div></td></tr>
        @endforelse
    </tbody>
</table>
@endsection

@section('pagination')
<div class="list-foot">
    <span class="text-muted small">
        Showing {{ $frames->firstItem() ?? 0 }}–{{ $frames->lastItem() ?? 0 }} of {{ $frames->total() }}
    </span>
    {{ $frames->onEachSide(1)->links() }}
</div>
@endsection

@section('content')
<div class="page-head">
    <div>
        <h1>Collage Frames</h1>
        <p>NGD002 — one ordered set of collage frames per category.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-light border" id="btnIndex"><i class="bi bi-list-ol me-1"></i> Index</button>
        <a href="{{ route('ngd002.collage-frames.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Collage Frame</a>
    </div>
</div>

<div class="card data-card">
    <div class="card-body">
        <div class="toolbar">
            <div class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-icon">
                        <i class="bi bi-search"></i>
                        <input type="text" id="search" class="form-control" placeholder="Search by category name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select id="category_filter" class="form-select">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" @selected((string)request('category_filter')===(string)$c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select id="per_page" class="form-select">
                        @foreach([10,25,50,100] as $pp)
                            <option value="{{ $pp }}" @selected((int)request('per_page',10)===$pp)>{{ $pp }} / page</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 text-md-end">
                    <span class="badge-pill badge-soft-muted">Total: <b id="totalCount">{{ $frames->total() }}</b></span>
                </div>
            </div>
        </div>

        <div class="table-responsive" id="tableWrap">
            @yield('table')
        </div>

        <div id="paginationWrap">
            @yield('pagination')
        </div>
    </div>
</div>

<!-- Index / Reorder modal -->
<div class="modal fade" id="framesIndexModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content" style="border:none;border-radius:14px;">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-semibold mb-0">Collage Frame Order</h5>
                    <p class="text-muted small mb-0">Pick a category, then drag images — top is first in the API.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Category</label>
                <select id="idxCategory" class="form-select mb-3">
                    <option value="">— Select a category —</option>
                    @foreach($categories as $c)
                        @if(in_array($c->id, $usedCategoryIds))
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endif
                    @endforeach
                </select>

                <div id="idxState" class="empty-state"><i class="bi bi-arrow-up-circle"></i>Select a category to load its images.</div>
                <div id="idxFramesGrid" class="d-flex flex-wrap gap-2"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveFramesOrderBtn" disabled><i class="bi bi-check-lg me-1"></i>Save Order</button>
            </div>
        </div>
    </div>
</div>

<!-- View more -->
<div class="modal fade" id="viewFramesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content" style="border:none;border-radius:14px;">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-semibold mb-0" id="vmTitle">Collage Frames</h5>
                    <p class="text-muted small mb-0" id="vmSubtitle">All images in this category.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="vmState" class="empty-state"><i class="bi bi-hourglass-split"></i>Loading…</div>
                <div id="vmGrid" class="row g-3"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
{{-- Raw CSS: the layout already wraps @stack('styles') in a <style>. --}}
    #idxFramesGrid .idx-frame { position:relative; width:92px; border:1px solid var(--line); border-radius:10px; padding:6px; background:var(--surface); cursor:grab; text-align:center; }
    #idxFramesGrid .idx-frame:active { cursor:grabbing; }
    #idxFramesGrid .idx-frame img { width:100%; height:78px; object-fit:cover; border-radius:7px; background:var(--surface-2); }
    #idxFramesGrid .idx-frame .pos { position:absolute; top:-8px; left:-8px; width:24px; height:24px; border-radius:50%; background:var(--brand-600); color:#fff; font-size:.72rem; font-weight:700; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(79,70,229,.5); }
    #idxFramesGrid .sortable-ghost { opacity:.4; }

    #vmGrid .vm-card { border:1px solid var(--line); border-radius:11px; padding:10px; background:var(--surface); height:100%; }
    #vmGrid .vm-col { text-align:center; }
    #vmGrid .vm-col img { width:100%; height:92px; object-fit:cover; border-radius:8px; border:1px solid var(--line); background:var(--surface-2); }
    #vmGrid .vm-meta { display:flex; align-items:center; justify-content:space-between; gap:6px; margin-top:8px; flex-wrap:wrap; }
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
(function () {
    const listUrl = @json(route('ngd002.collage-frames.index'));
    const orderUrl = @json(route('ngd002.collage-frames.order'));
    const framesUrlBase = @json(url('ngd002/collage-frames/category'));

    const grid = document.getElementById('idxFramesGrid');
    const stateEl = document.getElementById('idxState');
    const saveBtn = document.getElementById('saveFramesOrderBtn');
    let sortable = null;

    function renumber() {
        grid.querySelectorAll('.idx-frame .pos').forEach((p, i) => { p.textContent = i + 1; });
    }

    $('#btnIndex').on('click', function () { new bootstrap.Modal('#framesIndexModal').show(); });

    $(document).on('click', '.btn-viewmore', function () {
        const id = $(this).data('category-id');
        const name = $(this).data('category-name');
        $('#vmTitle').text(name ? name + ' — Collage Frames' : 'Collage Frames');
        const vmGrid = document.getElementById('vmGrid');
        const vmState = document.getElementById('vmState');
        vmGrid.innerHTML = '';
        vmState.style.display = '';
        vmState.innerHTML = '<i class="bi bi-hourglass-split"></i>Loading…';
        new bootstrap.Modal('#viewFramesModal').show();
        $.get(framesUrlBase + '/' + id + '/frames', function (res) {
            const frames = res.frames || [];
            if (!frames.length) { vmState.innerHTML = '<i class="bi bi-inbox"></i>No images in this category.'; return; }
            vmState.style.display = 'none';
            vmGrid.innerHTML = frames.map((f, i) => `
                <div class="col-sm-6 col-lg-4">
                    <div class="vm-card">
                        <div class="vm-col">
                            ${f.image_url ? `<img src="${f.image_url}" alt="" loading="lazy">` : '<div class="text-muted small">No image</div>'}
                        </div>
                        <div class="vm-meta">
                            <span class="text-muted small">#${i + 1}</span>
                            <span class="badge-pill ${f.type === 'pro' ? 'badge-soft-pro' : 'badge-soft-muted'}">${f.type === 'pro' ? 'Pro' : 'Free'}</span>
                            <span class="badge-pill badge-soft-muted"><i class="bi bi-images"></i> ${f.image_input_count}</span>
                            ${f.thumb_url ? `<a href="${f.thumb_url}" target="_blank" class="badge-pill badge-soft-muted text-decoration-none"><i class="bi bi-image"></i> Thumb</a>` : ''}
                        </div>
                    </div>
                </div>`).join('');
        }).fail(function () {
            vmState.innerHTML = '<i class="bi bi-exclamation-triangle"></i>Could not load images.';
        });
    });

    $('#idxCategory').on('change', function () {
        const id = this.value;
        grid.innerHTML = '';
        saveBtn.disabled = true;
        if (!id) { stateEl.style.display = ''; stateEl.innerHTML = '<i class="bi bi-arrow-up-circle"></i>Select a category to load its images.'; return; }
        stateEl.style.display = '';
        stateEl.innerHTML = '<i class="bi bi-hourglass-split"></i>Loading…';
        $.get(framesUrlBase + '/' + id + '/frames', function (res) {
            const frames = res.frames || [];
            if (!frames.length) { stateEl.innerHTML = '<i class="bi bi-inbox"></i>No images in this category.'; return; }
            stateEl.style.display = 'none';
            grid.innerHTML = frames.map((f, i) => `
                <div class="idx-frame" data-path="${f.image}">
                    <span class="pos">${i + 1}</span>
                    <img src="${f.thumb_url || f.image_url}" alt="" loading="lazy">
                </div>`).join('');
            if (sortable) sortable.destroy();
            sortable = Sortable.create(grid, { animation: 150, ghostClass: 'sortable-ghost', onSort: renumber });
            saveBtn.disabled = false;
        }).fail(function () {
            stateEl.innerHTML = '<i class="bi bi-exclamation-triangle"></i>Could not load images.';
        });
    });

    $('#saveFramesOrderBtn').on('click', function () {
        const id = $('#idxCategory').val();
        const order = Array.from(grid.querySelectorAll('.idx-frame')).map(el => el.dataset.path);
        if (!id || !order.length) return;
        const btn = this; btn.disabled = true;
        $.post(orderUrl, { frame_category_id: id, order: order }, function (res) {
            bootstrap.Modal.getInstance(document.getElementById('framesIndexModal'))?.hide();
            Toast.fire({ icon: 'success', title: res.message || 'Order saved' });
            reload();
        }).fail(function () {
            Swal.fire({ icon: 'error', title: 'Could not save order' });
        }).always(function () { btn.disabled = false; });
    });

    let currentPage = parseInt(new URL(window.location.href).searchParams.get('page'), 10) || {{ $frames->currentPage() }};

    function syncUrl(page) {
        const url = new URL(window.location.href);
        if (page > 1) { url.searchParams.set('page', page); } else { url.searchParams.delete('page'); }
        const search = $('#search').val();
        const cat = $('#category_filter').val();
        const perPage = $('#per_page').val();
        if (search) url.searchParams.set('search', search); else url.searchParams.delete('search');
        if (cat) url.searchParams.set('category_filter', cat); else url.searchParams.delete('category_filter');
        if (perPage && perPage != 10) url.searchParams.set('per_page', perPage); else url.searchParams.delete('per_page');
        window.history.replaceState({}, '', url.toString());
    }

    function reload(page) {
        if (typeof page !== 'undefined' && page !== null) { currentPage = parseInt(page, 10) || 1; }
        const params = { search: $('#search').val(), category_filter: $('#category_filter').val(), per_page: $('#per_page').val() };
        if (currentPage > 1) params.page = currentPage;
        syncUrl(currentPage);
        $.get(listUrl, params, function (res) {
            $('#tableWrap').html(res.table);
            $('#paginationWrap').html(res.pagination);
            $('#totalCount').text(res.total);
            $('.input-current-page').val(currentPage);
            const perPage = parseInt($('#per_page').val(), 10) || 10;
            const maxPage = Math.max(1, Math.ceil(res.total / perPage));
            if (currentPage > maxPage && res.total > 0) { reload(maxPage); }
        });
    }

    function reloadAfterDelete() {
        const rowCount = $('#tableWrap tbody tr').not(':has(.empty-state)').length;
        if (rowCount <= 1 && currentPage > 1) { currentPage = currentPage - 1; }
        reload(currentPage);
    }

    let t;
    $('#search').on('input', function () { clearTimeout(t); t = setTimeout(() => reload(1), 350); });
    $('#category_filter, #per_page').on('change', () => reload(1));

    $(document).on('click', '#paginationWrap a', function (e) {
        e.preventDefault();
        reload(new URL(this.href).searchParams.get('page'));
    });

    $(document).on('submit', '.form-delete', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: 'Delete this collage frame record?',
            text: 'All its images and thumbnails will be removed.',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Yes, delete it'
        }).then((r) => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: form.action, method: 'POST', data: new FormData(form),
                processData: false, contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Deleted!', text: res.message || 'Record deleted.', timer: 1800, showConfirmButton: false });
                    reloadAfterDelete();
                },
                error: function (xhr) { window.showAjaxError(xhr); }
            });
        });
    });
})();
</script>
@endpush
