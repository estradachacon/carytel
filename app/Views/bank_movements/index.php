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
                    <button class="btn btn-info btn-sm bm-open-reparto"><i class="fa-solid fa-shuffle"></i> Repartir en controles</button>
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
                                            <?php foreach ($o['funds'] ?? [] as $fu): ?>
                                                <option value="fund:<?= (int) $fu['id'] ?>" <?= $filters['entity'] === 'fund:' . $fu['id'] ? 'selected' : '' ?>>&nbsp;&nbsp;&nbsp;↳ <?= esc($fu['name']) ?></option>
                                            <?php endforeach; ?>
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
                            <option value="reparto">Reparto</option>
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
                        <div class="input-group input-group-sm mt-1 d-none bm-from-fund-wrap">
                            <span class="input-group-text"><i class="fa-solid fa-folder text-warning"></i></span>
                            <select class="form-select bm-from-fund" title="Control del que sale"></select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Llega a</label>
                        <select class="form-select form-select-sm bm-to"></select>
                        <div class="input-group input-group-sm mt-1 d-none bm-to-fund-wrap">
                            <span class="input-group-text"><i class="fa-solid fa-folder text-warning"></i></span>
                            <select class="form-select bm-to-fund" title="Control al que llega"></select>
                        </div>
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

<!-- Modal: administrar controles de una cuenta -->
<div class="modal fade" id="fundsModal" tabindex="-1" aria-labelledby="fundsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fundsModalLabel">Controles de la cuenta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small mb-1" for="fmAccount">Cuenta</label>
                <select id="fmAccount" class="form-select form-select-sm mb-3"></select>
                <p class="small text-muted mb-2">
                    Un control es una parte del dinero de la cuenta con un propósito (casa, emergencia, viaje…).
                    El dinero que no está en ningún control aparece como "Sin asignar".
                </p>
                <ul class="list-group mb-3" id="fmList"></ul>
                <form id="fmNewForm" class="input-group input-group-sm" autocomplete="off">
                    <input type="text" id="fmNewName" class="form-control" maxlength="100" placeholder="Nombre del nuevo control">
                    <button class="btn btn-success" type="submit"><i class="fa-solid fa-plus"></i> Agregar</button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: repartir dinero entre controles de una cuenta -->
<div class="modal fade" id="repartoModal" tabindex="-1" aria-labelledby="repartoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="repartoModalLabel">Repartir entre controles</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="repartoForm" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small mb-1" for="rpAccount">Cuenta</label>
                            <select id="rpAccount" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1" for="rpSource">Tomar de</label>
                            <select id="rpSource" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1" for="rpDate">Fecha</label>
                            <input type="date" id="rpDate" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="small text-muted mb-2">
                        Mover dinero entre controles no cambia el saldo del banco; solo cambia cómo está repartido.
                    </div>
                    <table class="table table-sm align-middle mb-2">
                        <thead><tr><th>Control</th><th class="text-end">Saldo actual</th><th style="width: 160px">Asignar</th><th class="text-end">Quedará</th></tr></thead>
                        <tbody id="rpRows"></tbody>
                    </table>
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span>Disponible en el origen: <strong id="rpAvailable">$0.00</strong></span>
                        <span>Total a repartir: <strong id="rpTotal">$0.00</strong></span>
                        <span>Quedará en el origen: <strong id="rpRemain">$0.00</strong></span>
                    </div>
                    <div class="mt-3">
                        <label class="form-label small mb-1" for="rpDescription">Descripción</label>
                        <input type="text" id="rpDescription" class="form-control form-control-sm" maxlength="255" placeholder="Reparto entre controles">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Guardar reparto</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: cálculo de interés día por día -->
<div class="modal fade" id="interestModal" tabindex="-1" aria-labelledby="interestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="interestModalLabel">Cálculo de interés</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="interestBody"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const urls = {
        search:   '<?= base_url('bank-movements/searchAjax') ?>',
        summary:  '<?= base_url('bank-movements/summary') ?>',
        entities: '<?= base_url('bank-movements/entities') ?>',
        create:   '<?= base_url('bank-movements/create') ?>',
        remove:   '<?= base_url('bank-movements/delete') ?>',
        interest: '<?= base_url('bank-movements/interest') ?>',
        fundSave: '<?= base_url('bank-movements/funds/save') ?>',
        fundDel:  '<?= base_url('bank-movements/funds/delete') ?>',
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

    // ---------------- Cálculo de interés día por día ----------------
    const interestModalEl = document.getElementById('interestModal');
    const interestModal   = new bootstrap.Modal(interestModalEl);
    const interestBody    = document.getElementById('interestBody');

    function loadInterest(account, month) {
        interestBody.innerHTML = '<div class="text-center py-4"><i class="fa fa-spinner fa-spin"></i></div>';
        fetch(urls.interest + '?' + new URLSearchParams({ account, month }), { headers: headers() })
            .then(r => r.text())
            .then(html => { interestBody.innerHTML = html; })
            .catch(() => { interestBody.innerHTML = '<div class="alert alert-danger">No se pudo cargar el cálculo.</div>'; });
    }

    summaryContainer.addEventListener('click', e => {
        const btn = e.target.closest('.bm-interest-detail');
        if (!btn) return;
        loadInterest(btn.dataset.account, btn.dataset.month);
        interestModal.show();
    });
    interestBody.addEventListener('click', e => {
        const btn = e.target.closest('.bm-interest-nav');
        if (btn) loadInterest(btn.dataset.account, btn.dataset.month);
    });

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
        if (value && value.includes('#')) {
            const [acc, fund] = value.split('#');
            return labelOf(acc) + ' · ' + fundName(acc, fund);
        }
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

    // Cuenta (con sus controles) que afecta un origen/destino; null si no es cuenta
    function accountOf(value) {
        const key = balanceKey(value);
        return (entities.accounts || []).find(a => a.value === key) || null;
    }

    function activeFunds(acc) { return acc ? acc.funds.filter(f => !f.archived) : []; }

    function fundName(accValue, fundId) {
        if (!fundId || fundId === '0') return 'Sin asignar';
        const acc = accountOf(accValue);
        const fu = acc && acc.funds.find(f => String(f.id) === String(fundId));
        return fu ? fu.name : 'Control #' + fundId;
    }

    // Clave de saldo incluyendo el control cuando la cuenta tiene controles
    function fundKey(value, fund) {
        const acc = accountOf(value);
        if (!acc || !acc.funds.length) return balanceKey(value);
        return acc.value + '#' + (fund || '0');
    }

    function fillFund(node, side, selected) {
        const value = node.querySelector('.bm-' + side).value;
        const wrap  = node.querySelector('.bm-' + side + '-fund-wrap');
        const sel   = node.querySelector('.bm-' + side + '-fund');
        const acc   = accountOf(value);
        const list  = activeFunds(acc);
        if (selected === undefined) selected = sel.value;

        if (!list.length) {
            wrap.classList.add('d-none');
            sel.innerHTML = '';
            return;
        }
        sel.innerHTML = '<option value="">Sin asignar (' + money(acc.unassigned) + ')</option>' +
            list.map(f => '<option value="' + f.id + '">' + escHtml(f.name) + ' (' + money(f.balance) + ')</option>').join('');
        sel.value = list.some(f => String(f.id) === String(selected)) ? String(selected) : '';
        wrap.classList.remove('d-none');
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
        if (prefill.category) node.querySelector('.bm-category').value = prefill.category;
        if (prefill.concept) node.querySelector('.bm-concept').value = prefill.concept;

        node.querySelector('.bm-remove').addEventListener('click', () => { node.remove(); refresh(); });
        node.querySelectorAll('input').forEach(el => el.addEventListener('input', refresh));
        node.querySelector('.bm-from').addEventListener('change', () => fillFund(node, 'from', ''));
        node.querySelector('.bm-to').addEventListener('change', () => fillFund(node, 'to', ''));
        node.querySelectorAll('select').forEach(el => el.addEventListener('change', refresh));
        applyLocks();
        fillFund(node, 'from', prefill.fromFund || '');
        fillFund(node, 'to', prefill.toFund || '');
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
            fillFund(node, 'from');
            fillFund(node, 'to');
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
            from_fund: node.querySelector('.bm-from-fund').value,
            to_fund: node.querySelector('.bm-to-fund').value,
            amount: node.querySelector('.bm-amount').value,
            fee: node.querySelector('.bm-fee').value,
            category: node.querySelector('.bm-category').value.trim(),
            concept: node.querySelector('.bm-concept').value.trim(),
        }));
    }

    function money(v) { return '$' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    function renderPreview() {
        const data = collect();
        const chip = (value, fund) => {
            const cls = value === 'external' ? 'bg-success' : value === 'expense' ? 'bg-danger' : value ? 'bg-secondary' : 'bg-light text-muted border';
            let label = value ? labelOf(value) : '?';
            const acc = value ? accountOf(value) : null;
            if (acc && acc.funds.length) label += ' · ' + fundName(acc.value, fund);
            return '<span class="badge ' + cls + '">' + escHtml(label) + '</span>';
        };
        const arrow = amt => '<span class="text-muted small mx-1">— ' + (amt > 0 ? money(amt) : '') + ' →</span>';
        let html = '';
        data.forEach((s, i) => {
            const prev = data[i - 1];
            if (i === 0 || prev.to !== s.from || prev.to_fund !== s.from_fund) html += (i ? '<span class="text-muted mx-1">|</span>' : '') + chip(s.from, s.from_fund);
            html += arrow(parseFloat(s.amount) || 0) + chip(s.to, s.to_fund);
        });
        document.getElementById('bmRoutePreview').innerHTML = html;

        // Efecto neto por cuenta / tarjeta
        const impact = {};
        const add = (k, v) => { if (!k || k === 'external' || k === 'expense') return; impact[k] = (impact[k] || 0) + v; };
        let income = 0, expense = 0;
        data.forEach(s => {
            const amt = parseFloat(s.amount) || 0, fee = parseFloat(s.fee) || 0;
            add(fundKey(s.from, s.from_fund), -amt - fee);
            add(fundKey(s.to, s.to_fund), amt);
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
            if (prevTo && prevTo !== 'expense') {
                prefill.from = prevTo;
                prefill.fromFund = prev.querySelector('.bm-to-fund').value;
            }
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

    function todayStr() {
        const now = new Date();
        return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    }

    // Refresca cuentas / tarjetas / controles / categorías desde el servidor
    function reloadEntities() {
        return fetch(urls.entities, { headers: headers() }).then(r => r.json()).then(d => {
            if (d.status !== 'success') return;
            entities = d.entities;
            document.getElementById('bmCategories').innerHTML = d.categories.map(c => '<option value="' + escHtml(c) + '">').join('');
            rebuildEntityFilter();
        }).catch(() => {});
    }

    function rebuildEntityFilter() {
        const current = f.entity.value;
        const opt = (v, l) => '<option value="' + escHtml(v) + '">' + escHtml(l) + '</option>';
        let html = '<option value="">Todas</option>';
        if (entities.accounts.length) {
            html += '<optgroup label="Cuentas">';
            entities.accounts.forEach(a => {
                html += opt(a.value, a.label);
                a.funds.forEach(fu => { html += '<option value="fund:' + fu.id + '">&nbsp;&nbsp;&nbsp;↳ ' + escHtml(fu.name) + '</option>'; });
            });
            html += '</optgroup>';
        }
        if (entities.credit.length) html += '<optgroup label="Tarjetas de crédito">' + entities.credit.map(o => opt(o.value, o.label)).join('') + '</optgroup>';
        if (entities.debit.length) html += '<optgroup label="Tarjetas de débito">' + entities.debit.map(o => opt(o.value, o.label)).join('') + '</optgroup>';
        f.entity.innerHTML = html;
        f.entity.value = current;
        if (f.entity.value !== current) f.entity.value = '';
    }

    /**
     * prefill (opcional): { date, description, step: { from, to, toFund, amount, category, concept } }
     */
    function openModal(newMode, prefill = null) {
        form.reset();
        document.getElementById('bmDate').value = (prefill && prefill.date) || todayStr();
        document.getElementById('bmDescription').value = (prefill && prefill.description) || '';
        stepsBox.innerHTML = '';
        if (prefill && prefill.step) {
            setMode(newMode, false);
            addStep(prefill.step);
        } else {
            setMode(newMode, true);
        }
        modal.show();

        reloadEntities().then(() => { applyLocks(); refresh(); });
    }

    document.querySelectorAll('.bm-open').forEach(btn => btn.addEventListener('click', () => openModal(btn.dataset.mode)));

    // Registrar la capitalización de interés del mes anterior (precargada; el usuario confirma)
    summaryContainer.addEventListener('click', e => {
        const btn = e.target.closest('.bm-register-interest');
        if (!btn) return;
        openModal('ingreso', {
            date: btn.dataset.date,
            description: 'Interés capitalizado de ' + btn.dataset.month,
            step: { from: 'external', to: btn.dataset.account, amount: btn.dataset.amount, category: 'Intereses', concept: 'Capitalización de ' + btn.dataset.month },
        });
    });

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
            if (s.from !== 'external' && fundKey(s.from, s.from_fund) === fundKey(s.to, s.to_fund)) {
                return Swal.fire({ icon: 'warning', title: 'Origen y destino iguales', text: n + 'el origen y el destino son la misma cuenta y el mismo control.' });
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
                reloadEntities();
            } else {
                Swal.fire({ icon: 'error', title: 'No se guardó', text: data.message || 'Revisa los datos.' });
            }
        })
        .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo comunicar con el servidor.' }))
        .finally(() => { btn.disabled = false; });
    });

    function postForm(url, params) {
        return fetch(url, {
            method: 'POST',
            headers: headers({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams(params)
        }).then(async r => ({ ok: r.ok, data: await r.json() }));
    }

    function accountSelectOptions(select, selected) {
        select.innerHTML = entities.accounts.map(a =>
            '<option value="' + a.id + '">' + escHtml(a.label) + ' — ' + money(a.balance) + '</option>').join('');
        if (selected) select.value = String(selected);
    }

    // ---------------- Administrar controles ----------------
    const fundsModal = new bootstrap.Modal(document.getElementById('fundsModal'));
    const fmAccount  = document.getElementById('fmAccount');
    const fmList     = document.getElementById('fmList');

    function renderFunds() {
        const acc = entities.accounts.find(a => String(a.id) === fmAccount.value);
        if (!acc) { fmList.innerHTML = ''; return; }
        const rows = activeFunds(acc).map(fu =>
            '<li class="list-group-item d-flex align-items-center gap-2" data-id="' + fu.id + '">' +
                '<i class="fa-solid fa-folder text-warning"></i>' +
                '<input type="text" class="form-control form-control-sm fm-name" maxlength="100" value="' + escHtml(fu.name) + '">' +
                '<span class="text-nowrap small fw-semibold">' + money(fu.balance) + '</span>' +
                '<button type="button" class="btn btn-sm btn-outline-success fm-save" title="Guardar nombre"><i class="fa-solid fa-check"></i></button>' +
                '<button type="button" class="btn btn-sm btn-outline-danger fm-del" title="Eliminar"><i class="fa-solid fa-trash"></i></button>' +
            '</li>');
        rows.push('<li class="list-group-item d-flex justify-content-between text-muted small">' +
            '<span><i class="fa-regular fa-folder me-1"></i>Sin asignar</span><strong>' + money(acc.unassigned) + '</strong></li>');
        fmList.innerHTML = rows.join('');
    }

    function afterFundChange(message) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: message, timer: 1500, showConfirmButton: false });
        reloadEntities().then(renderFunds);
        loadSummary();
    }

    function openFunds(accountId) {
        accountSelectOptions(fmAccount, accountId);
        renderFunds();
        fundsModal.show();
        reloadEntities().then(() => { accountSelectOptions(fmAccount, accountId || fmAccount.value); renderFunds(); });
    }

    fmAccount.addEventListener('change', renderFunds);

    document.getElementById('fmNewForm').addEventListener('submit', e => {
        e.preventDefault();
        const input = document.getElementById('fmNewName');
        const name = input.value.trim();
        if (!name) return;
        postForm(urls.fundSave, { bank_account_id: fmAccount.value, name }).then(({ ok, data }) => {
            if (ok && data.status === 'success') { input.value = ''; afterFundChange(data.message); }
            else Swal.fire({ icon: 'error', title: 'No se guardó', text: data.message });
        });
    });

    fmList.addEventListener('click', e => {
        const li = e.target.closest('li[data-id]');
        if (!li) return;
        const id = li.dataset.id;
        if (e.target.closest('.fm-save')) {
            postForm(urls.fundSave, { id, name: li.querySelector('.fm-name').value.trim() }).then(({ ok, data }) => {
                if (ok && data.status === 'success') afterFundChange(data.message);
                else Swal.fire({ icon: 'error', title: 'No se guardó', text: data.message });
            });
        }
        if (e.target.closest('.fm-del')) {
            Swal.fire({
                title: '¿Eliminar el control "' + li.querySelector('.fm-name').value + '"?',
                text: 'Debe estar en $0.00. El historial de movimientos se conserva.',
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar'
            }).then(res => {
                if (!res.isConfirmed) return;
                postForm(urls.fundDel, { id }).then(({ ok, data }) => {
                    if (ok && data.status === 'success') afterFundChange(data.message);
                    else Swal.fire({ icon: 'error', title: 'No se eliminó', text: data.message });
                });
            });
        }
    });

    // ---------------- Repartir entre controles ----------------
    const repartoModal = new bootstrap.Modal(document.getElementById('repartoModal'));
    const rpAccount = document.getElementById('rpAccount');
    const rpSource  = document.getElementById('rpSource');
    const rpRows    = document.getElementById('rpRows');

    function rpAcc() { return entities.accounts.find(a => String(a.id) === rpAccount.value); }

    function rpSourceBalance(acc) {
        if (!rpSource.value) return acc.unassigned;
        const fu = acc.funds.find(x => String(x.id) === rpSource.value);
        return fu ? fu.balance : 0;
    }

    function renderReparto() {
        const acc = rpAcc();
        if (!acc) { rpRows.innerHTML = ''; return; }
        const keep = rpSource.value;
        rpSource.innerHTML = '<option value="">Sin asignar (' + money(acc.unassigned) + ')</option>' +
            activeFunds(acc).map(fu => '<option value="' + fu.id + '">' + escHtml(fu.name) + ' (' + money(fu.balance) + ')</option>').join('');
        rpSource.value = keep;
        if (rpSource.value !== keep) rpSource.value = '';

        const targets = [{ id: '', name: 'Sin asignar', balance: acc.unassigned }].concat(activeFunds(acc))
            .filter(t => String(t.id) !== rpSource.value);
        rpRows.innerHTML = targets.map(t =>
            '<tr data-fund="' + t.id + '">' +
                '<td>' + (t.id ? '<i class="fa-solid fa-folder text-warning me-1"></i>' : '<i class="fa-regular fa-folder me-1"></i>') + escHtml(t.name) + '</td>' +
                '<td class="text-end">' + money(t.balance) + '</td>' +
                '<td><div class="input-group input-group-sm"><span class="input-group-text">$</span>' +
                    '<input type="number" class="form-control rp-amount" min="0" step="0.01" placeholder="0.00"></div></td>' +
                '<td class="text-end rp-after" data-base="' + t.balance + '">' + money(t.balance) + '</td>' +
            '</tr>').join('');
        updateRepartoTotals();
    }

    function updateRepartoTotals() {
        const acc = rpAcc();
        if (!acc) return;
        let total = 0;
        rpRows.querySelectorAll('tr').forEach(tr => {
            const v = parseFloat(tr.querySelector('.rp-amount').value) || 0;
            total += v;
            const after = tr.querySelector('.rp-after');
            after.textContent = money(parseFloat(after.dataset.base) + v);
        });
        const available = rpSourceBalance(acc);
        const remain = Math.round((available - total) * 100) / 100;
        document.getElementById('rpAvailable').textContent = money(available);
        document.getElementById('rpTotal').textContent = money(total);
        const remainEl = document.getElementById('rpRemain');
        remainEl.textContent = money(remain);
        remainEl.classList.toggle('text-danger', remain < 0);
    }

    function openReparto(accountId) {
        const withFunds = entities.accounts.filter(a => activeFunds(a).length);
        document.getElementById('repartoForm').reset();
        document.getElementById('rpDate').value = todayStr();
        rpSource.value = '';
        accountSelectOptions(rpAccount, accountId || (withFunds[0] && withFunds[0].id));
        renderReparto();
        repartoModal.show();
        reloadEntities().then(() => { accountSelectOptions(rpAccount, accountId || rpAccount.value); renderReparto(); });
    }

    rpAccount.addEventListener('change', () => { rpSource.value = ''; renderReparto(); });
    rpSource.addEventListener('change', renderReparto);
    rpRows.addEventListener('input', updateRepartoTotals);

    document.getElementById('repartoForm').addEventListener('submit', e => {
        e.preventDefault();
        const acc = rpAcc();
        if (!acc) return;
        if (!activeFunds(acc).length) {
            return Swal.fire({ icon: 'info', title: 'Sin controles', text: 'Esta cuenta todavía no tiene controles. Créalos primero con el botón "Controles".' });
        }
        const steps = [];
        rpRows.querySelectorAll('tr').forEach(tr => {
            const v = parseFloat(tr.querySelector('.rp-amount').value) || 0;
            if (v > 0) steps.push({ from: acc.value, from_fund: rpSource.value, to: acc.value, to_fund: tr.dataset.fund, amount: v.toFixed(2), category: 'Reparto' });
        });
        if (!steps.length) {
            return Swal.fire({ icon: 'warning', title: 'Nada que repartir', text: 'Escribe al menos un monto.' });
        }
        const total = steps.reduce((s, x) => s + parseFloat(x.amount), 0);
        const available = rpSourceBalance(acc);
        const go = () => fetch(urls.create, {
            method: 'POST',
            headers: headers({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                operation_date: document.getElementById('rpDate').value,
                description: document.getElementById('rpDescription').value.trim() || 'Reparto entre controles',
                steps,
            })
        })
        .then(async r => ({ ok: r.ok, data: await r.json() }))
        .then(({ ok, data }) => {
            if (ok && data.status === 'success') {
                repartoModal.hide();
                Swal.fire({ icon: 'success', title: 'Reparto guardado', timer: 1500, showConfirmButton: false });
                reloadAll(1);
                reloadEntities();
            } else {
                Swal.fire({ icon: 'error', title: 'No se guardó', text: data.message || 'Revisa los datos.' });
            }
        });

        if (total - available > 0.005) {
            Swal.fire({
                icon: 'warning', title: 'El origen quedará en negativo',
                text: 'Vas a repartir ' + money(total) + ' pero el origen solo tiene ' + money(available) + '. ¿Continuar?',
                showCancelButton: true, confirmButtonText: 'Sí, continuar', cancelButtonText: 'Revisar'
            }).then(r => { if (r.isConfirmed) go(); });
        } else {
            go();
        }
    });

    // Botones del panel de saldos y del encabezado
    document.addEventListener('click', e => {
        const manage = e.target.closest('.bm-manage-funds');
        if (manage) { openFunds(manage.dataset.account); return; }
        const rep = e.target.closest('.bm-open-reparto');
        if (rep) openReparto(rep.dataset.account);
    });
});
</script>

<?= $this->endSection() ?>
