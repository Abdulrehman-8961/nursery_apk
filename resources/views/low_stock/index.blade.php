@extends('layouts.app')

@section('page_heading', 'Stock')

@section('content')
@php
    $catalogGroups = $catalogItems->groupBy(fn($item) => $item->category ?: 'Uncategorised');
    $lowNames = $list->items->pluck('quantity', 'item')->mapWithKeys(fn ($qty, $name) => [mb_strtolower($name) => $qty]);
    $stockFilter = request('show') === 'low' ? 'low' : 'all';
@endphp
<div class="row g-3">
    <div class="col-12">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title mb-0">Stock</h2>
                    <div class="text-muted small">Mark the items that are running low, then send the order by email.</div>
                </div>
                <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                    <button type="button" class="btn btn-primary btn-sm" data-stock-order>Order</button>
                    <div class="dropdown">
                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Export</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('low-stock.export.csv', $list) }}">Export CSV</a></li>
                            <li><a class="dropdown-item" href="{{ route('low-stock.export.pdf', $list) }}">Export PDF</a></li>
                        </ul>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#lowStockCatalogModal">Manage items</button>
                    <a href="{{ route('low-stock.history') }}" class="btn btn-outline-secondary btn-sm">Order history</a>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3" data-stock-filters>
                <button type="button" class="btn btn-sm {{ $stockFilter === 'all' ? 'btn-primary' : 'btn-outline-primary' }}" data-stock-filter="all">All items ({{ $catalogItems->count() }})</button>
                <button type="button" class="btn btn-sm {{ $stockFilter === 'low' ? 'btn-primary' : 'btn-outline-primary' }}" data-stock-filter="low">Low stock ({{ $list->items->count() }})</button>
            </div>

            <div class="{{ $stockFilter === 'all' ? '' : 'd-none' }}" data-stock-panel="all">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Item</th><th>Category</th><th>Supplier</th><th>Status</th><th class="text-end"></th></tr></thead>
                        <tbody>
                            @forelse ($catalogItems->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $catalogItem)
                                @php $lowKey = mb_strtolower($catalogItem->name); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $catalogItem->name }}</td>
                                    <td>{{ $catalogItem->category ?: 'Uncategorised' }}</td>
                                    <td>{{ $catalogItem->supplier ?: '—' }}</td>
                                    <td>@if ($lowNames->has($lowKey))<span class="badge bg-warning text-dark">Low{{ filled($lowNames[$lowKey]) ? ' · qty ' . $lowNames[$lowKey] : '' }}</span>@else<span class="badge bg-success">In stock</span>@endif</td>
                                    <td class="text-end"><button type="button" class="btn btn-outline-primary btn-sm" data-stock-mark-low="{{ $catalogItem->id }}">Mark low</button></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted small">No items yet. Use Manage items to add them.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="{{ $stockFilter === 'low' ? '' : 'd-none' }}" data-stock-panel="low">

            <div class="alert alert-info py-2">
                Starter catalog included from the stock-list requirements: <strong>Groceries, Household, Baby Care, Amazon / Online, and Kosher Store</strong>. You can also add and edit your own items, category titles, and suppliers.
            </div>

            @if (($list->items?->count() ?? 0) > 0)
                <div class="alert alert-warning d-flex align-items-center gap-2 phase-four-alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <strong>Low stock alert:</strong>
                        {{ $list->items->count() }} item{{ $list->items->count() === 1 ? '' : 's' }} currently on this draft list.
                    </div>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <div class="d-flex gap-2 align-items-end low-stock-entry-row">
                        <div class="flex-grow-1 low-stock-item-field">
                            <label class="form-label">Item</label>
                            <select class="form-select" data-low-stock-item>
                                <option value="">Select item</option>
                                @foreach ($catalogGroups as $category => $items)
                                    <optgroup label="{{ $category }}">
                                        @foreach ($items as $catalogItem)
                                            <option value="{{ $catalogItem->id }}">{{ $catalogItem->name }}{{ $catalogItem->supplier ? ' — '.$catalogItem->supplier : '' }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            {{-- <div class="form-text">Use the Add Item button to save more stock items.</div> --}}
                            <div class="text-danger small mt-1 d-none" data-low-stock-item-error></div>
                        </div>
                        <div class="low-stock-qty-field">
                            <label class="form-label">Qty</label>
                            <input type="number" class="form-control" min="0" step="1" placeholder="e.g. 2" data-low-stock-qty>
                        </div>
                        <button type="button" class="btn btn-primary" data-low-stock-add>Add</button>
                    </div>

                    <div class="table-responsive mt-3">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th>Items</th>
                                    <th style="width: 110px;">Qty</th>
                                    <th class="text-end" style="width: 70px;"></th>
                                </tr>
                            </thead>
                            <tbody data-low-stock-list>
                                @forelse ($list->items as $item)
                                    @include('low_stock.partials.item_row', ['item' => $item])
                                @empty
                                    <tr data-low-stock-empty>
                                        <td colspan="4" class="text-muted small">No items yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-lg-5">
                    <label class="form-label">Message for the order</label>
                    <textarea class="form-control" rows="10" placeholder="Add any details for the email…" data-low-stock-message>{{ $list->message }}</textarea>
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" class="btn btn-success ms-auto" data-low-stock-send>Send order</button>
                    </div>
                    <div class="text-muted small mt-2">
                        Recipient: {{ config('mail.low_stock_to') ?: ($nursery->owner?->email ?? 'Not configured') }}
                    </div>
                    <div class="alert alert-success mt-3 d-none" data-low-stock-success></div>
                    <div class="alert alert-danger mt-3 d-none" data-low-stock-fail></div>
                </div>
            </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="lowStockCatalogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manage Stock Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2" data-low-stock-catalog-form-title>Add item</div>
                <div class="row g-2">
                    <div class="col-md-4">
                    <input type="text" class="form-control" placeholder="e.g. Nappies, Wipes, Milk..." data-low-stock-catalog-name>
                    </div>
                    <div class="col-md-3"><input type="text" class="form-control" placeholder="Category title" data-low-stock-catalog-category></div>
                    <div class="col-md-3"><input type="text" class="form-control" placeholder="Supplier (e.g. ASDA)" data-low-stock-catalog-supplier></div>
                    <div class="col-md-2 d-flex gap-1">
                    <button type="button" class="btn btn-primary" data-low-stock-catalog-add>Save</button>
                    <button type="button" class="btn btn-outline-secondary d-none" data-low-stock-catalog-cancel>Cancel</button>
                    </div>
                </div>
                <div class="text-danger small mt-2 d-none" data-low-stock-catalog-error></div>
                <div class="text-success small mt-2 d-none" data-low-stock-catalog-success></div>

                <div class="mt-4">
                    <div class="small text-muted mb-2">Saved items</div>
                    <div class="table-responsive border rounded-3">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th>Category</th>
                                    <th>Supplier</th>
                                    <th class="text-end" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody data-low-stock-catalog-list>
                        @forelse ($catalogItems as $catalogItem)
                                @include('low_stock.partials.catalog_row', ['catalogItem' => $catalogItem])
                        @empty
                                <tr data-low-stock-catalog-empty>
                                    <td colspan="4" class="text-muted small">No items added yet.</td>
                                </tr>
                        @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    .ls-dragging { opacity: 0.65; }
    .ls-drop-target { outline: 2px dashed #93c5fd; outline-offset: -2px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const showStockPanel = (key) => {
        document.querySelectorAll('[data-stock-panel]').forEach((panel) => panel.classList.toggle('d-none', panel.dataset.stockPanel !== key));
        document.querySelectorAll('[data-stock-filter]').forEach((button) => {
            button.classList.toggle('btn-primary', button.dataset.stockFilter === key);
            button.classList.toggle('btn-outline-primary', button.dataset.stockFilter !== key);
        });
    };
    document.querySelectorAll('[data-stock-filter]').forEach((button) => button.addEventListener('click', () => showStockPanel(button.dataset.stockFilter)));
    document.querySelectorAll('[data-stock-mark-low]').forEach((button) => button.addEventListener('click', () => {
        showStockPanel('low');
        const select = document.querySelector('[data-low-stock-item]');
        if (select) select.value = button.dataset.stockMarkLow;
        document.querySelector('[data-low-stock-qty]')?.focus();
    }));
    document.querySelector('[data-stock-order]')?.addEventListener('click', () => {
        showStockPanel('low');
        document.querySelector('[data-low-stock-send]')?.click();
    });

    const addUrl = @json(route('low-stock.items.store', $list));
    const catalogStoreUrl = @json(route('low-stock.catalog-items.store'));
    const catalogUpdateTemplate = @json(route('low-stock.catalog-items.update', ['catalogItem' => '__ITEM__']));
    const catalogDeleteTemplate = @json(route('low-stock.catalog-items.destroy', ['catalogItem' => '__ITEM__']));
    const sendUrl = @json(route('low-stock.send', $list));
    const msgUrl = @json(route('low-stock.message.update', $list));
    const reorderUrl = @json(route('low-stock.items.reorder', $list));
    const csrf = document.querySelector('meta[name=\"csrf-token\"]')?.getAttribute('content') || '';

    const itemSelect = document.querySelector('[data-low-stock-item]');
    const qtyInput = document.querySelector('[data-low-stock-qty]');
    const addBtn = document.querySelector('[data-low-stock-add]');
    const tbody = document.querySelector('[data-low-stock-list]');
    const msg = document.querySelector('[data-low-stock-message]');
    const sendBtn = document.querySelector('[data-low-stock-send]');
    const err = document.querySelector('[data-low-stock-item-error]');
    const ok = document.querySelector('[data-low-stock-success]');
    const fail = document.querySelector('[data-low-stock-fail]');
    const catalogModalEl = document.getElementById('lowStockCatalogModal');
    const catalogNameInput = document.querySelector('[data-low-stock-catalog-name]');
    const catalogCategoryInput = document.querySelector('[data-low-stock-catalog-category]');
    const catalogSupplierInput = document.querySelector('[data-low-stock-catalog-supplier]');
    const catalogAddBtn = document.querySelector('[data-low-stock-catalog-add]');
    const catalogCancelBtn = document.querySelector('[data-low-stock-catalog-cancel]');
    const catalogErr = document.querySelector('[data-low-stock-catalog-error]');
    const catalogOk = document.querySelector('[data-low-stock-catalog-success]');
    const catalogList = document.querySelector('[data-low-stock-catalog-list]');
    const catalogFormTitle = document.querySelector('[data-low-stock-catalog-form-title]');

    let editingCatalogId = null;

    const flash = (el, text) => {
        if (!el) return;
        el.textContent = text || '';
        el.classList.toggle('d-none', !text);
    };

    const sortCatalogOptions = () => {
        if (!itemSelect) return;
        const placeholder = itemSelect.querySelector('option[value=""]');
        const options = Array.from(itemSelect.querySelectorAll('option'))
            .filter((option) => option.value !== '')
            .sort((a, b) => a.text.localeCompare(b.text, undefined, { sensitivity: 'base' }));

        options.forEach((option) => itemSelect.appendChild(option));
        if (placeholder) {
            itemSelect.insertBefore(placeholder, itemSelect.firstChild);
        }
    };

    const sortCatalogRows = () => {
        if (!catalogList) return;
        const rows = Array.from(catalogList.querySelectorAll('tr[data-catalog-item-id]'));
        rows.sort((a, b) => {
            const left = a.querySelector('[data-low-stock-catalog-name-cell]')?.textContent?.trim() || '';
            const right = b.querySelector('[data-low-stock-catalog-name-cell]')?.textContent?.trim() || '';
            return left.localeCompare(right, undefined, { sensitivity: 'base' });
        });
        rows.forEach((row) => catalogList.appendChild(row));
    };

    const ensureCatalogEmptyState = () => {
        if (!catalogList) return;
        const rows = catalogList.querySelectorAll('tr[data-catalog-item-id]');
        const empty = catalogList.querySelector('[data-low-stock-catalog-empty]');

        if (rows.length === 0 && !empty) {
            catalogList.insertAdjacentHTML(
                'beforeend',
                '<tr data-low-stock-catalog-empty><td colspan="4" class="text-muted small">No items added yet.</td></tr>'
            );
        }

        if (rows.length > 0 && empty) {
            empty.remove();
        }
    };

    const resetCatalogForm = () => {
        editingCatalogId = null;
        if (catalogFormTitle) catalogFormTitle.textContent = 'Add item';
        if (catalogAddBtn) catalogAddBtn.textContent = 'Save';
        catalogCancelBtn?.classList.add('d-none');
        if (catalogNameInput) catalogNameInput.value = '';
        if (catalogCategoryInput) catalogCategoryInput.value = '';
        if (catalogSupplierInput) catalogSupplierInput.value = '';
    };

    const startCatalogEdit = (id, name, category, supplier) => {
        editingCatalogId = String(id);
        if (catalogFormTitle) catalogFormTitle.textContent = 'Edit item';
        if (catalogAddBtn) catalogAddBtn.textContent = 'Update';
        catalogCancelBtn?.classList.remove('d-none');
        if (catalogNameInput) {
            catalogNameInput.value = name || '';
            catalogNameInput.focus();
            catalogNameInput.select?.();
        }
        if (catalogCategoryInput) catalogCategoryInput.value = category || '';
        if (catalogSupplierInput) catalogSupplierInput.value = supplier || '';
        flash(catalogErr, '');
        flash(catalogOk, '');
    };

    const upsertCatalogOption = (item) => {
        if (!item?.id || !itemSelect || !catalogList) return;

        let option = itemSelect.querySelector(`option[value="${item.id}"]`);
        if (!option) {
            option = new Option(`${item.name}${item.category ? ' — ' + item.category : ''}`, item.id);
            itemSelect.add(option);
        } else {
            option.text = `${item.name}${item.category ? ' — ' + item.category : ''}`;
        }
        itemSelect.value = String(item.id);
        sortCatalogOptions();
    };

    const upsertCatalogRow = (item, html) => {
        if (!item?.id || !catalogList || !html) return;
        const existing = catalogList.querySelector(`tr[data-catalog-item-id="${item.id}"]`);

        if (existing) {
            existing.outerHTML = html;
        } else {
            catalogList.insertAdjacentHTML('beforeend', html);
        }

        ensureCatalogEmptyState();
        sortCatalogRows();
    };

    const removeCatalogOption = (id) => {
        if (!itemSelect) return;
        const wasSelected = itemSelect.value === String(id);
        const option = itemSelect.querySelector(`option[value="${id}"]`);
        if (option) option.remove();
        if (wasSelected) {
            itemSelect.value = '';
        }
    };

    const saveCatalogItem = async () => {
        flash(catalogErr, '');
        flash(catalogOk, '');

        const name = (catalogNameInput?.value || '').trim();
        if (!name) {
            flash(catalogErr, 'Item name is required.');
            return;
        }

        if (catalogAddBtn) catalogAddBtn.disabled = true;

        try {
            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('name', name);
            fd.append('category', (catalogCategoryInput?.value || '').trim());
            fd.append('supplier', (catalogSupplierInput?.value || '').trim());
            const isEditing = !!editingCatalogId;
            let url = catalogStoreUrl;

            if (isEditing) {
                fd.append('_method', 'PUT');
                url = catalogUpdateTemplate.replace('__ITEM__', encodeURIComponent(editingCatalogId));
            }

            const res = await fetch(url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const message = data?.errors?.name?.[0] || data?.message || 'Could not save item.';
                flash(catalogErr, message);
                return;
            }

            if (data?.item && data?.html) {
                upsertCatalogOption(data.item);
                upsertCatalogRow(data.item, data.html);
            }

            flash(catalogOk, data?.message || 'Item added.');
            resetCatalogForm();
            catalogNameInput?.focus?.();
        } finally {
            if (catalogAddBtn) catalogAddBtn.disabled = false;
        }
    };

    const addItem = async () => {
        flash(err, '');
        const value = (itemSelect?.value || '').trim();
        if (!value) {
            flash(err, 'Select an item first.');
            return;
        }

        addBtn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('catalog_item_id', value);
            const qtyVal = (qtyInput?.value || '').trim();
            if (qtyVal !== '') {
                fd.append('quantity', qtyVal);
            }

            const res = await fetch(addUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const message = data?.errors?.catalog_item_id?.[0] || data?.errors?.item?.[0] || data?.message || 'Could not add item.';
                flash(err, message);
                return;
            }
            if (tbody && data?.html) {
                const empty = tbody.querySelector('[data-low-stock-empty]');
                if (empty) empty.remove();
                tbody.insertAdjacentHTML('beforeend', data.html);
            }
            if (itemSelect) itemSelect.value = '';
            if (qtyInput) qtyInput.value = '';
            itemSelect?.focus?.();
            await persistOrder();
        } finally {
            addBtn.disabled = false;
        }
    };

    if (addBtn) addBtn.addEventListener('click', addItem);
    if (itemSelect) itemSelect.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addItem();
        }
    });
    if (qtyInput) qtyInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addItem();
        }
    });
    if (catalogAddBtn) catalogAddBtn.addEventListener('click', saveCatalogItem);
    if (catalogNameInput) catalogNameInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            saveCatalogItem();
        }
    });
    if (catalogCancelBtn) {
        catalogCancelBtn.addEventListener('click', () => {
            flash(catalogErr, '');
            flash(catalogOk, '');
            resetCatalogForm();
            catalogNameInput?.focus?.();
        });
    }
    if (catalogModalEl) {
        catalogModalEl.addEventListener('shown.bs.modal', () => {
            catalogNameInput?.focus?.();
        });
        catalogModalEl.addEventListener('hidden.bs.modal', () => {
            flash(catalogErr, '');
            flash(catalogOk, '');
            resetCatalogForm();
        });
    }
    if (catalogList) {
        catalogList.addEventListener('click', async (e) => {
            const editBtn = e.target.closest('[data-low-stock-catalog-edit]');
            if (editBtn) {
                e.preventDefault();
                startCatalogEdit(
                    editBtn.getAttribute('data-item-id'),
                    editBtn.getAttribute('data-item-name') || '',
                    editBtn.getAttribute('data-item-category') || '',
                    editBtn.getAttribute('data-item-supplier') || ''
                );
                return;
            }

            const deleteBtn = e.target.closest('[data-low-stock-catalog-delete]');
            if (!deleteBtn) return;

            e.preventDefault();
            const id = deleteBtn.getAttribute('data-item-id');
            const name = deleteBtn.getAttribute('data-item-name') || 'this item';
            if (!id || !confirm(`Delete "${name}"?`)) return;

            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('_method', 'DELETE');

            const res = await fetch(catalogDeleteTemplate.replace('__ITEM__', encodeURIComponent(id)), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                flash(catalogErr, data?.message || 'Could not delete item.');
                return;
            }

            const row = catalogList.querySelector(`tr[data-catalog-item-id="${id}"]`);
            if (row) row.remove();
            removeCatalogOption(id);
            ensureCatalogEmptyState();
            flash(catalogOk, data?.message || 'Item deleted.');

            if (editingCatalogId === String(id)) {
                resetCatalogForm();
            }
        });
    }
    ensureCatalogEmptyState();
    sortCatalogOptions();
    sortCatalogRows();

    // Delete (event delegation)
    if (tbody) {
        tbody.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-low-stock-delete]');
            if (!btn) return;
            e.preventDefault();
            const id = btn.getAttribute('data-item-id');
            if (!id) return;
            if (!confirm('Delete this item?')) return;

            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('_method', 'DELETE');

            const delTemplate = @json(route('low-stock.items.destroy', ['list' => $list->id, 'item' => '__ITEM__']));
            const delUrl = delTemplate.replace('__ITEM__', encodeURIComponent(id));
            const res = await fetch(delUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            if (!res.ok) return;
            const row = tbody.querySelector(`tr[data-item-id=\"${id}\"]`);
            if (row) row.remove();
            if (tbody.querySelectorAll('tr[data-item-id]').length === 0) {
                tbody.insertAdjacentHTML('beforeend', '<tr data-low-stock-empty><td colspan=\"4\" class=\"text-muted small\">No items yet.</td></tr>');
            }
            await persistOrder();
        });
    }

    // Message autosave (debounced)
    let msgTimer = null;
    const saveMessage = async () => {
        if (!msg) return;
        const fd = new FormData();
        fd.append('_token', csrf);
        fd.append('_method', 'PUT');
        fd.append('message', msg.value || '');
        await fetch(msgUrl, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd });
    };
    if (msg) {
        msg.addEventListener('input', () => {
            if (msgTimer) clearTimeout(msgTimer);
            msgTimer = setTimeout(saveMessage, 500);
        });
    }

    // Reorder (DnD)
    let dragging = null;
    const getRow = (el) => el?.closest?.('tr[data-item-id]');
    const persistOrder = async () => {
        if (!tbody) return;
        const ids = Array.from(tbody.querySelectorAll('tr[data-item-id]'))
            .map((tr) => tr.getAttribute('data-item-id'))
            .filter(Boolean);
        if (ids.length === 0) return;

        const fd = new FormData();
        fd.append('_token', csrf);
        ids.forEach((id) => fd.append('ordered_ids[]', id));

        try {
            await fetch(reorderUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
        } catch (e) {
            // ignore
        }
    };
    if (tbody) {
        tbody.addEventListener('dragstart', (e) => {
            const row = getRow(e.target);
            if (!row) return;
            dragging = row;
            row.classList.add('ls-dragging');
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', ''); } catch (err) {}
        });
        tbody.addEventListener('dragend', () => {
            if (dragging) dragging.classList.remove('ls-dragging');
            tbody.querySelectorAll('tr.ls-drop-target').forEach((r) => r.classList.remove('ls-drop-target'));
            dragging = null;
        });
        tbody.addEventListener('dragover', (e) => {
            if (!dragging) return;
            e.preventDefault();
            const over = getRow(e.target);
            tbody.querySelectorAll('tr.ls-drop-target').forEach((r) => r.classList.remove('ls-drop-target'));
            if (!over || over === dragging) return;
            over.classList.add('ls-drop-target');
        });
        tbody.addEventListener('drop', async (e) => {
            if (!dragging) return;
            e.preventDefault();
            const over = getRow(e.target);
            tbody.querySelectorAll('tr.ls-drop-target').forEach((r) => r.classList.remove('ls-drop-target'));
            if (!over || over === dragging) return;
            const rect = over.getBoundingClientRect();
            const after = (e.clientY - rect.top) > rect.height / 2;
            if (after) over.insertAdjacentElement('afterend', dragging);
            else over.insertAdjacentElement('beforebegin', dragging);
            await persistOrder();
        });
    }

    // Send email
    const send = async () => {
        flash(ok, '');
        flash(fail, '');
        if (!sendBtn) return;
        sendBtn.disabled = true;
        const original = sendBtn.textContent;
        sendBtn.textContent = 'Sending...';
        try {
            const fd = new FormData();
            fd.append('_token', csrf);
            const res = await fetch(sendUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                flash(fail, data?.message || 'Could not send email.');
                return;
            }
            flash(ok, data?.message || 'Email sent.');
            if (data?.redirect) {
                window.location.assign(data.redirect);
            }
        } finally {
            sendBtn.disabled = false;
            sendBtn.textContent = original;
        }
    };
    if (sendBtn) sendBtn.addEventListener('click', send);
});
</script>
@endsection
