<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<?php $canCreate = tienePermiso('registrar_movimiento_bancario'); ?>
<style>
    .bm-step { border-left: 4px solid #0d6efd; }
    .bm-step.bm-step-income { border-left-color: #198754; }
    .bm-step.bm-step-expense { border-left-color: #dc3545; }
    .bm-step-number { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }
    .bm-connector { text-align: center; color: #6c757d; line-height: 1; margin: -4px 0 4px; }
    #bmRoutePreview .badge { font-size: .8rem; }
    .entity-filter-link.active { background: #e7f1ff; }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <h4 class="header-title mb-0 me-auto">Registros bancarios</h4>
                <?php if ($canCreate): ?>
                    <button class="btn btn-success btn-sm bm-open" data-mode="ingreso"><i class="fa-solid fa-arrow-down"></i> Ingreso</button>
                    <button class="btn btn-danger btn-sm bm-open" data-mode="gasto"><i class="fa-solid fa-arrow-up"></i> Gasto</button>
                    <button class="btn btn-primary btn-sm bm-open" data-mode="transferencia"><i class="fa-solid fa-right-left"></i> Transferencia</button>
                    <button class="btn btn-warning btn-sm bm-open" data-mode="multiple"><i class="fa-solid fa-route"></i> Movimiento múltiple</button>
                <?php endif; ?>
            </div>
            <div class="card-body">

                <!-- Filtros -->
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="fQ">Buscar</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="fQ" class="form-control" placeholder="Descripción, categoría o #" value="<?= esc($filters['q']) ?>">
                            <span class="input-group-text" id="loading-spinner" style="display:none"><i class="fa fa-spinner fa-spin"></i></span>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="fFrom">Desde</label>
                        <input type="date" id="fFrom" class="form-control form-control-sm" value="<?= esc($filters['date_from']) ?>">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="fTo">Hasta</label>
                        <input type="date" id="fTo" class="form-control form-control-sm" value="<?= esc($filters['date_to']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="fEntity">Cuenta / tarjeta</label>
                        <select id="fEntity" class="form-select form-select-sm">
                            <option value="">Todas</option>
                            <?php foreach (['accounts' => 'Cuentas', 'credit' => 'Tarjetas de crédito', 'debit' => 'Tarjetas de débito'] as $g => $gLabel): ?>
                                <?php if (!empty($entities[$g])): ?>
                                    <optgroup label="<?= $gLabel ?>">
                                        <?php foreach ($entities[$g] as $o): ?>
                                            <option value="<?= esc($o['value']) ?>" <?= $filters['entity'] === $o['value'] ? 'selected' : '' ?>><?= esc($o['label']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label small mb-1" for="fKind">Tipo</label>
                        <select id="fKind" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <option value="ingreso">Ingreso</option>
                            <option value="gasto">Gasto</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="multiple">Múltiple</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label small mb-1" for="perPageSelect">Mostrar</label>
                        <select id="perPageSelect" class="form-select form-select-sm">
                            <?php foreach ([10, 20, 50, 100] as $n): ?>
                                <option value="<?= $n ?>" <?= $filters['perPage'] == $n ? 'selected' : '' ?>><?= $n ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-sm btn-outline-secondary w-100" id="fClear" title="Mes actual, sin filtros"><i class="fa fa-times"></i> Limpiar</button>
                    </div>
                </div>

                <div id="summary-container" class="mb-4">
                    <?= $this->include('bank_movements/_summary') ?>
                </div>

                <h5 class="mb-2">Historial</h5>
                <div id="table-container">
                    <?= $this->include('bank_movements/_results') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canCreate): ?>
<!-- Modal de movimiento (ingreso / gasto / transferencia / varios pasos) -->
<div class="modal fade" id="movementModal" tabindex="-1" aria-labelledby="movementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="movementModalLabel">Nuevo movimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="movementForm" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="btn-group btn-group-sm mb-3 w-100" role="group" id="bmModeGroup">
                        <input type="radio" class="btn-check" name="bm_mode" id="bmModeIngreso" value="ingreso">
                        <label class="btn btn-outline-success" for="bmModeIngreso"><i class="fa-solid fa-arrow-down"></i> Ingreso</label>
                        <input type="radio" class="btn-check" name="bm_mode" id="bmModeGasto" value="gasto">
                        <label class="btn btn-outline-danger" for="bmModeGasto"><i class="fa-solid fa-arrow-up"></i> Gasto</label>
                        <input type="radio" class="btn-check" name="bm_mode" id="bmModeTransfer" value="transferencia">
                        <label class="btn btn-outline-primary" for="bmModeTransfer"><i class="fa-solid fa-right-left"></i> Transferencia</label>
                        <input type="radio" class="btn-check" name="bm_mode" id="bmModeMultiple" value="multiple">
                        <label class="btn btn-outline-warning" for="bmModeMultiple"><i class="fa-solid fa-route"></i> Múltiple</label>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label small mb-1" for="bmDate">Fecha</label>
                            <input type="date" id="bmDate" class="form-control">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label small mb-1" for="bmDescription">Descripción general</label>
                            <input type="text" id="bmDescription" class="form-control" maxlength="255" placeholder="Ej: Pago de tarjeta BAC desde Cuscatlán">
                        </div>
                    </div>

                    <div id="bmHelp" class="alert alert-light border small py-2"></div>

                    <div id="bmSteps"></div>

                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="bmAddStep">
                            <i class="fa-solid fa-plus"></i> Agregar paso (continúa desde el destino anterior)
                        </button>
                        <span class="small text-muted" id="bmStepCount"></span>
                    </div>

                    <hr>
                    <div class="row g-3">
                        <div class="col-lg-7">
                            <div class="small text-muted mb-1">Recorrido</div>
                            <div id="bmRoutePreview" class="d-flex flex-wrap align-items-center gap-1"></div>
                        </div>
                        <div class="col-lg-5">
                            <div class="small text-muted mb-1">Efecto en saldos</div>
                            <ul id="bmImpact" class="list-unstyled small mb-0"></ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Guardar movimiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<datalist id="bmCategories">
    <?php foreach ($categories as $c): ?><option value="<?= esc($c) ?>"><?php endforeach; ?>
</datalist>

<template id="bmStepTpl">
    <div class="bm-step-wrap">
        <div class="bm-connector d-none"><i class="fa-solid fa-arrow-down"></i></div>
        <div class="bm-step card mb-2">
            <div class="card-body py-2">
                <div class="d-flex align-items-center mb-2">
                    <span class="bm-step-number bg-primary text-white me-2"></span>
                    <strong class="me-auto bm-step-title">Paso</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger bm-remove" title="Quitar paso"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Sale de</label>
                        <select class="form-select form-select-sm bm-from"></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Llega a</label>
                        <select class="form-select form-select-sm bm-to"></select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1">Monto</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control bm-amount" min="0.01" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1">Comisión <span class="text-muted">(opc.)</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control bm-fee" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Categoría</label>
                        <input type="text" class="form-control form-control-sm bm-category" list="bmCategories" maxlength="80" placeholder="Ej: Alimentación">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small mb-1">Concepto</label>
                        <input type="text" class="form-control form-control-sm bm-concept" maxlength="255" placeholder="Detalle de este paso">
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const urls = {
        search:   '<?= base_url('bank-movements/searchAjax') ?>',
        summary:  '<?= base_url('bank-movements/summary') ?>',
        entities: '<?= base_url('bank-movements/entities') ?>',
        create:   '<?= base_url('bank-movements/create') ?>',
        remove:   '<?= base_url('bank-movements/delete') ?>',
    };
    const csrfHeader  = document.querySelector('meta[name="csrf-header"]')?.content;
    const csrfToken   = document.querySelector('meta[name="csrf-token"]')?.content;
    const defaultFrom = '<?= date('Y-m-01') ?>';
    const defaultTo   = '<?= date('Y-m-t') ?>';

    const f = {
        q: document.getElementById('fQ'),
        from: document.getElementById('fFrom'),
        to: document.getElementById('fTo'),
        entity: document.getElementById('fEntity'),
        kind: document.getElementById('fKind'),
        perPage: document.getElementById('perPageSelect'),
    };
    const tableContainer   = document.getElementById('table-container');
    const summaryContainer = document.getElementById('summary-container');
    const spinner          = document.getElementById('loading-spinner');
    let currentPage = 1;

    const escHtml = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    function headers(extra = {}) {
        const h = Object.assign({ 'X-Requested-With': 'XMLHttpRequest' }, extra);
        if (csrfHeader && csrfToken) h[csrfHeader] = csrfToken;
        return h;
    }

    function filterParams(page) {
        return new URLSearchParams({
            q: f.q.value.trim(),
            date_from: f.from.value,
            date_to: f.to.value,
            entity: f.entity.value,
            kind: f.kind.value,
            perPage: f.perPage.value,
            page: page || 1,
        });
    }

    // ---------------- Historial y saldos ----------------
    function loadResults(page = 1) {
        currentPage = page;
        spinner.style.display = 'inline-block';
        fetch(urls.search + '?' + filterParams(page), { headers: headers() })
            .then(r => r.text())
            .then(html => { tableContainer.innerHTML = html; bindResults(); })
            .catch(() => { tableContainer.innerHTML = '<div class="alert alert-danger">Error al cargar los movimientos.</div>'; })
            .finally(() => { spinner.style.display = 'none'; });
    }

    function loadSummary() {
        fetch(urls.summary + '?' + filterParams(1), { headers: headers() })
            .then(r => r.text())
            .then(html => { summaryContainer.innerHTML = html; bindSummary(); });
    }

    function reloadAll(page) { loadResults(page || 1); loadSummary(); }

    function bindResults() {
        tableContainer.querySelectorAll('#pagination-links a').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                loadResults(new URL(a.href).searchParams.get('page') || 1);
            });
        });
        tableContainer.querySelectorAll('.toggle-legs').forEach(btn => {
            btn.onclick = () => document.querySelector(btn.dataset.target)?.classList.toggle('d-none');
        });
        tableContainer.querySelectorAll('.delete-op').forEach(btn => { btn.onclick = () => deleteOperation(btn.dataset.id); });
    }

    function markActiveEntity() {
        summaryContainer.querySelectorAll('.entity-filter-link').forEach(a => a.classList.toggle('active', a.dataset.entity === f.entity.value));
    }

    function bindSummary() {
        summaryContainer.querySelectorAll('.entity-filter-link').forEach(a => {
            a.onclick = e => {
                e.preventDefault();
                f.entity.value = (f.entity.value === a.dataset.entity) ? '' : a.dataset.entity;
                markActiveEntity();
                loadResults(1);
            };
        });
        markActiveEntity();
    }

    function deleteOperation(id) {
        Swal.fire({
            title: '¿Eliminar movimiento #' + id + '?',
            text: 'Se eliminarán todos sus pasos y los saldos se recalcularán.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(res => {
            if (!res.isConfirmed) return;
            fetch(urls.remove, {
                method: 'POST',
                headers: headers({ 'Content-Type': 'application/x-www-form-urlencoded' }),
                body: new URLSearchParams({ id })
            })
            .then(r => r.json())
            .then(data => {
                const ok = data.status === 'success';
                Swal.fire({ icon: ok ? 'success' : 'error', title: ok ? 'Eliminado' : 'Error', text: data.message, timer: 2000, showConfirmButton: false });
                if (ok) reloadAll(currentPage);
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo comunicar con el servidor.' }));
        });
    }

    let searchTimer;
    f.q.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(() => loadResults(1), 300); });
    [f.entity, f.kind, f.perPage].forEach(el => el.addEventListener('change', () => { markActiveEntity(); loadResults(1); }));
    [f.from, f.to].forEach(el => el.addEventListener('change', () => reloadAll(1)));
    document.getElementById('fClear').addEventListener('click', () => {
        f.q.value = ''; f.entity.value = ''; f.kind.value = '';
        f.from.value = defaultFrom; f.to.value = defaultTo;
        reloadAll(1);
    });

    bindResults();
    bindSummary();

    // ---------------- Modal de movimiento ----------------
    const modalEl = document.getElementById('movementModal');
    if (!modalEl) return;

    let entities = <?= json_encode($entities, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    let mode = 'multiple';
    const stepsBox = document.getElementById('bmSteps');
    const tpl      = document.getElementById('bmStepTpl');
    const addBtn   = document.getElementById('bmAddStep');
    const form     = document.getElementById('movementForm');
    const modal    = new bootstrap.Modal(modalEl);

    const titles = {
        ingreso: 'Registrar ingreso',
        gasto: 'Registrar gasto',
        transferencia: 'Transferencia entre cuentas / tarjetas',
        multiple: 'Movimiento múltiple',
    };
    const helps = {
        ingreso: 'Dinero que entra desde fuera (salario, venta, etc.) a una cuenta o tarjeta.',
        gasto: 'Dinero que sale como gasto desde una cuenta o tarjeta. Las tarjetas de débito descuentan de su cuenta asociada; las de crédito suman a su deuda.',
        transferencia: 'Pasa dinero de una cuenta o tarjeta a otra. Para pagar una tarjeta de crédito, elige la cuenta como origen y la tarjeta como destino.',
        multiple: 'Encadena pasos: por ejemplo, sale de una cuenta, pasa por otra y termina en una tercera o como gasto. Cada paso nuevo parte del destino del paso anterior.',
    };

    function labelOf(value) {
        if (value === 'external') return 'Ingreso externo';
        if (value === 'expense') return 'Gasto';
        for (const g of ['accounts', 'credit', 'debit']) {
            const o = (entities[g] || []).find(x => x.value === value);
            if (o) return o.label;
        }
        return '—';
    }

    // Clave de saldo: las tarjetas de débito afectan a su cuenta asociada
    function balanceKey(value) {
        const d = (entities.debit || []).find(x => x.value === value);
        return d && d.account ? d.account : value;
    }

    function buildOptions(select, side, selected) {
        const parts = ['<option class="mb-3" value="">Seleccionar…</option>'];
        const allowExternal = side === 'from' && mode !== 'gasto' && mode !== 'transferencia';
        const allowExpense  = side === 'to' && mode !== 'ingreso' && mode !== 'transferencia';

        if (allowExternal) parts.push('<option class="mb-3" value="external">⬇ Ingreso externo</option>');
        const group = (label, list) => {
            if (!list || !list.length) return;
            parts.push('<optgroup label="' + label + '">');
            list.forEach(o => parts.push(
                '<option class="mb-3" value="' + escHtml(o.value) + '"' + (o.disabled ? ' disabled' : '') + '>' +
                escHtml(o.label) + (o.disabled ? ' (sin cuenta asociada)' : '') + (o.inactive ? ' (inactiva)' : '') + '</option>'
            ));
            parts.push('</optgroup>');
        };
        group('Cuentas bancarias', entities.accounts);
        group('Tarjetas de crédito', entities.credit);
        group('Tarjetas de débito', entities.debit);
        if (allowExpense) parts.push('<option class="mb-3" value="expense">⬆ Gasto (sale del sistema)</option>');

        select.innerHTML = parts.join('');
        if (selected && select.querySelector('option[value="' + CSS.escape(selected) + '"]:not([disabled])')) {
            select.value = selected;
        }
    }

    function steps() { return Array.from(stepsBox.querySelectorAll('.bm-step-wrap')); }

    function addStep(prefill = {}) {
        const node = tpl.content.firstElementChild.cloneNode(true);
        stepsBox.appendChild(node);
        buildOptions(node.querySelector('.bm-from'), 'from', prefill.from);
        buildOptions(node.querySelector('.bm-to'), 'to', prefill.to);
        if (prefill.amount) node.querySelector('.bm-amount').value = prefill.amount;

        node.querySelector('.bm-remove').addEventListener('click', () => { node.remove(); refresh(); });
        node.querySelectorAll('input').forEach(el => el.addEventListener('input', refresh));
        node.querySelectorAll('select').forEach(el => el.addEventListener('change', refresh));
        applyLocks();
        refresh();
        return node;
    }

    // Ingreso: el origen siempre es externo. Gasto: el destino siempre es gasto.
    function applyLocks() {
        steps().forEach(node => {
            const from = node.querySelector('.bm-from');
            const to   = node.querySelector('.bm-to');
            buildOptions(from, 'from', from.value);
            buildOptions(to, 'to', to.value);
            from.disabled = false;
            to.disabled = false;
            if (mode === 'ingreso') { from.value = 'external'; from.disabled = true; }
            if (mode === 'gasto')   { to.value = 'expense'; to.disabled = true; }
        });
    }

    function setMode(newMode, resetSteps) {
        mode = newMode;
        document.querySelector('#bmModeGroup input[value="' + mode + '"]').checked = true;
        document.getElementById('movementModalLabel').textContent = titles[mode];
        document.getElementById('bmHelp').textContent = helps[mode];
        if (resetSteps) {
            stepsBox.innerHTML = '';
            addStep();
            if (mode === 'multiple') addStep();
        }
        applyLocks();
        refresh();
    }

    function refresh() {
        const list = steps();
        const multi = list.length > 1;
        list.forEach((node, i) => {
            node.querySelector('.bm-step-number').textContent = i + 1;
            node.querySelector('.bm-step-title').textContent = multi ? 'Paso ' + (i + 1) : 'Detalle';
            node.querySelector('.bm-connector').classList.toggle('d-none', i === 0);
            node.querySelector('.bm-remove').classList.toggle('invisible', list.length === 1);

            const from = node.querySelector('.bm-from').value;
            const to   = node.querySelector('.bm-to').value;
            const card = node.querySelector('.bm-step');
            card.classList.toggle('bm-step-income', from === 'external');
            card.classList.toggle('bm-step-expense', to === 'expense');
            const fee = node.querySelector('.bm-fee');
            fee.disabled = from === 'external';
            if (fee.disabled) fee.value = '';
        });

        const last = list[list.length - 1];
        addBtn.disabled = !last || last.querySelector('.bm-to').value === 'expense' || list.length >= 20;
        document.getElementById('bmStepCount').textContent = list.length + (list.length === 1 ? ' paso' : ' pasos');

        renderPreview();
    }

    function collect() {
        return steps().map(node => ({
            from: node.querySelector('.bm-from').value,
            to: node.querySelector('.bm-to').value,
            amount: node.querySelector('.bm-amount').value,
            fee: node.querySelector('.bm-fee').value,
            category: node.querySelector('.bm-category').value.trim(),
            concept: node.querySelector('.bm-concept').value.trim(),
        }));
    }

    function money(v) { return '$' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    function renderPreview() {
        const data = collect();
        const chip = value => {
            const cls = value === 'external' ? 'bg-success' : value === 'expense' ? 'bg-danger' : value ? 'bg-secondary' : 'bg-light text-muted border';
            return '<span class="badge ' + cls + '">' + escHtml(value ? labelOf(value) : '?') + '</span>';
        };
        const arrow = amt => '<span class="text-muted small mx-1">— ' + (amt > 0 ? money(amt) : '') + ' →</span>';
        let html = '';
        data.forEach((s, i) => {
            if (i === 0 || data[i - 1].to !== s.from) html += (i ? '<span class="text-muted mx-1">|</span>' : '') + chip(s.from);
            html += arrow(parseFloat(s.amount) || 0) + chip(s.to);
        });
        document.getElementById('bmRoutePreview').innerHTML = html;

        // Efecto neto por cuenta / tarjeta
        const impact = {};
        const add = (k, v) => { if (!k || k === 'external' || k === 'expense') return; impact[k] = (impact[k] || 0) + v; };
        let income = 0, expense = 0;
        data.forEach(s => {
            const amt = parseFloat(s.amount) || 0, fee = parseFloat(s.fee) || 0;
            add(balanceKey(s.from), -amt - fee);
            add(balanceKey(s.to), amt);
            if (s.from === 'external') income += amt;
            if (s.to === 'expense') expense += amt;
            expense += fee;
        });
        const rows = Object.entries(impact).filter(([, v]) => Math.abs(v) >= 0.005).map(([k, v]) =>
            '<li class="d-flex justify-content-between"><span>' + escHtml(labelOf(k)) + '</span><strong class="' + (v < 0 ? 'text-danger' : 'text-success') + '">' + (v < 0 ? '-' : '+') + money(Math.abs(v)) + '</strong></li>');
        if (income)  rows.push('<li class="d-flex justify-content-between border-top mt-1 pt-1"><span>Ingreso registrado</span><strong class="text-success">' + money(income) + '</strong></li>');
        if (expense) rows.push('<li class="d-flex justify-content-between' + (income ? '' : ' border-top mt-1 pt-1') + '"><span>Gasto registrado</span><strong class="text-danger">' + money(expense) + '</strong></li>');
        document.getElementById('bmImpact').innerHTML = rows.join('') || '<li class="text-muted">Completa los pasos para ver el efecto.</li>';
    }

    addBtn.addEventListener('click', () => {
        const list = steps();
        const prev = list[list.length - 1];
        const prefill = {};
        if (prev) {
            const prevTo = prev.querySelector('.bm-to').value;
            if (prevTo && prevTo !== 'expense') prefill.from = prevTo;
            prefill.amount = prev.querySelector('.bm-amount').value;
        }
        if (mode !== 'multiple') setMode('multiple', false);
        addStep(prefill);
    });

    document.querySelectorAll('#bmModeGroup input').forEach(r => r.addEventListener('change', () => {
        // Ingreso / gasto / transferencia son de un solo paso: se conserva el primero
        if (r.value !== 'multiple') steps().slice(1).forEach(n => n.remove());
        setMode(r.value, steps().length === 0);
    }));

    function openModal(newMode) {
        form.reset();
        const now = new Date();
        document.getElementById('bmDate').value = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        stepsBox.innerHTML = '';
        setMode(newMode, true);
        modal.show();

        // Refrescar cuentas / tarjetas / categorías por si cambiaron en otra pestaña
        fetch(urls.entities, { headers: headers() }).then(r => r.json()).then(d => {
            if (d.status !== 'success') return;
            entities = d.entities;
            document.getElementById('bmCategories').innerHTML = d.categories.map(c => '<option value="' + escHtml(c) + '">').join('');
            applyLocks();
            refresh();
        }).catch(() => {});
    }

    document.querySelectorAll('.bm-open').forEach(btn => btn.addEventListener('click', () => openModal(btn.dataset.mode)));

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const data = collect();
        for (let i = 0; i < data.length; i++) {
            const s = data[i], n = data.length > 1 ? 'Paso ' + (i + 1) + ': ' : '';
            if (!s.from || !s.to) {
                return Swal.fire({ icon: 'warning', title: 'Falta información', text: n + 'elige de dónde sale y a dónde llega el dinero.' });
            }
            if (!(parseFloat(s.amount) > 0)) {
                return Swal.fire({ icon: 'warning', title: 'Monto inválido', text: n + 'el monto debe ser mayor a cero.' });
            }
            if (s.from !== 'external' && balanceKey(s.from) === balanceKey(s.to)) {
                return Swal.fire({ icon: 'warning', title: 'Origen y destino iguales', text: n + 'el origen y el destino afectan la misma cuenta.' });
            }
        }

        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        fetch(urls.create, {
            method: 'POST',
            headers: headers({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                operation_date: document.getElementById('bmDate').value,
                description: document.getElementById('bmDescription').value.trim(),
                steps: data,
            })
        })
        .then(async r => ({ ok: r.ok, data: await r.json() }))
        .then(({ ok, data }) => {
            if (ok && data.status === 'success') {
                modal.hide();
                Swal.fire({ icon: 'success', title: 'Guardado', text: data.message, timer: 1800, showConfirmButton: false });
                reloadAll(1);
            } else {
                Swal.fire({ icon: 'error', title: 'No se guardó', text: data.message || 'Revisa los datos.' });
            }
        })
        .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo comunicar con el servidor.' }))
        .finally(() => { btn.disabled = false; });
    });
});
</script>

<?= $this->endSection() ?>
