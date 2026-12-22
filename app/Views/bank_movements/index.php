<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<?php $canCreate = tienePermiso('registrar_movimiento_bancario'); ?>
<style>
    .entity-filter-link.active { background: #e7f1ff; }

    /* ===== Hoja de registro rápido (pensada para celular) ===== */
    .bm-sheet { --bm-accent: #dc3545; }
    .bm-sheet.bm-mode-ingreso { --bm-accent: #198754; }
    .bm-sheet.bm-mode-transferencia { --bm-accent: #0d6efd; }
    .bm-sheet .modal-content { border: 0; border-radius: 1.1rem; }
    .bm-sheet .modal-header { border-bottom: 0; padding-bottom: .25rem; }
    .bm-sheet .modal-footer { border-top: 0; padding-top: .25rem; padding-bottom: calc(.75rem + env(safe-area-inset-bottom)); }
    .bm-sheet .modal-footer > * { margin: 0; }
    #editModal .form-select, #editModal .form-control { height: auto; min-height: 44px; padding-top: .45rem; padding-bottom: .45rem; line-height: 1.4; }
    #editModal .form-select { padding-right: 2.25rem; }
    #editModal .edit-step-n { flex: 1 1 auto; text-align: left; }
    #editModal .edit-step .bm-fundrow .form-select { min-height: 40px; }
    .bm-sheet .form-select, .bm-sheet .form-control {
        height: auto; min-height: 48px; font-size: 1rem; line-height: 1.4; padding-top: .6rem; padding-bottom: .6rem;
    }
    .bm-sheet .form-select { padding-right: 2.25rem; }
    /* Mismos campos grandes en los otros modales de la página */
    #fundsModal .form-select, #fundsModal .form-control, #repartoModal .form-select, #repartoModal .form-control {
        height: auto; min-height: 44px; font-size: 1rem; line-height: 1.4;
    }
    #fundsModal .form-select, #repartoModal .form-select { padding-right: 2.25rem; }
    .bm-kpi { font-size: 1.2rem; white-space: nowrap; }
    @media (min-width: 992px) { .bm-kpi { font-size: 1.5rem; } }
    .bm-sheet .input-group-text { font-size: 1rem; }
    .bm-sheet #bmSave { background: var(--bm-accent); border-color: var(--bm-accent); min-height: 52px; border-radius: .85rem; }
    .bm-sheet #bmSave:hover, .bm-sheet #bmSave:active { filter: brightness(.92); }

    .bm-tabs { display: grid; grid-template-columns: repeat(3, 1fr); gap: .4rem; }
    .bm-tab {
        border: 1.5px solid #dee2e6; background: #fff; border-radius: .8rem; padding: .65rem .25rem;
        font-weight: 600; color: #495057; font-size: .95rem; line-height: 1.2;
    }
    .bm-tab.active { color: #fff; background: var(--tab-color); border-color: var(--tab-color); }

    .bm-amount-wrap { display: flex; align-items: baseline; justify-content: center; gap: .25rem; padding: .25rem 0 .5rem; }
    .bm-amount-wrap .bm-cur { font-size: 2rem; font-weight: 700; color: var(--bm-accent); }
    #bmAmount {
        border: 0; border-bottom: 2px solid var(--bm-accent); border-radius: 0; background: transparent; outline: 0;
        text-align: center; font-size: 2.6rem; font-weight: 700; color: var(--bm-accent);
        width: 62%; max-width: 240px; padding: 0; line-height: 1.2;
    }
    #bmAmount::placeholder { color: #ced4da; }

    .bm-chip {
        flex: 0 0 auto; border: 1.5px solid #dee2e6; background: #fff; border-radius: 999px;
        padding: .35rem .9rem; font-size: .9rem; color: #495057; white-space: nowrap;
    }
    .bm-chip.active { background: var(--bm-accent); border-color: var(--bm-accent); color: #fff; }
    .bm-chips { display: flex; flex-wrap: wrap; gap: .4rem; padding: .15rem 0 .4rem; }
    #bmDates .bm-chip.active { background: #343a40; border-color: #343a40; }

    .bm-split { border: 1px solid #dee2e6; border-radius: .75rem; padding: .7rem; background: #f8f9fa; }
    .bm-split .input-group-text, .bm-split .form-control { min-height: 40px; }
    .bm-fab {
        position: fixed; right: 1rem; bottom: calc(1rem + env(safe-area-inset-bottom)); z-index: 1030;
        width: 58px; height: 58px; border: 0; border-radius: 50%; color: #fff; font-size: 1.5rem;
        background: #0d6efd; box-shadow: 0 6px 18px rgba(13, 110, 253, .45);
    }
    .bm-fab:active { transform: scale(.94); }

    @media (max-width: 575.98px) {
        .bm-sheet .modal-content { border-radius: 0; }
        #bmAmount { font-size: 2.8rem; }
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2">
                <h4 class="header-title mb-0 me-auto">Registros bancarios</h4>
                <?php if ($canCreate): ?>
                    <button class="btn btn-primary btn-sm bm-open d-none d-md-inline-block" data-mode="gasto"><i class="fa-solid fa-plus"></i> Registrar movimiento</button>
                    <button class="btn btn-outline-secondary btn-sm bm-open-reparto d-none d-md-inline-block"><i class="fa-solid fa-shuffle"></i> Repartir en controles</button>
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
                    <div class="col-md-2">
                        <button class="btn btn-sm btn-outline-secondary w-100" id="fClear" title="Mes actual, sin filtros"><i class="fa fa-times"></i> Limpiar</button>
                    </div>
                </div>

                <div id="summary-container" class="mb-4">
                    <?= $this->include('bank_movements/_summary') ?>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h5 class="mb-0">Historial</h5>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="d-flex align-items-center gap-1">
                            <label class="small text-muted mb-0" for="perPageSelect">Mostrar</label>
                            <select id="perPageSelect" class="form-select form-select-sm" style="width:auto">
                                <?php foreach ([50 => '50', 100 => '100', 500 => '500', 100000 => 'Todos'] as $n => $lbl): ?>
                                    <option value="<?= $n === 100000 ? 'all' : $n ?>" <?= $filters['perPage'] == $n ? 'selected' : '' ?>><?= $lbl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <label class="small text-muted mb-0" for="fBalance">Saldo de</label>
                            <select id="fBalance" class="form-select form-select-sm" style="width:auto;max-width:230px" title="Muestra solo los movimientos que afectan a esta cuenta o control, con su saldo">
                                <option value="">Igual al filtro / todas las cuentas</option>
                                <?php foreach (['accounts' => 'Cuentas', 'credit' => 'Tarjetas de crédito'] as $g => $gLabel): ?>
                                    <?php if (!empty($entities[$g])): ?>
                                        <optgroup label="<?= $gLabel ?>">
                                            <?php foreach ($entities[$g] as $o): ?>
                                                <option value="<?= esc($o['value']) ?>" <?= $filters['balance'] === $o['value'] ? 'selected' : '' ?>><?= esc($o['label']) ?></option>
                                                <?php foreach ($o['funds'] ?? [] as $fu): ?>
                                                    <option value="fund:<?= (int) $fu['id'] ?>" <?= $filters['balance'] === 'fund:' . $fu['id'] ? 'selected' : '' ?>>&nbsp;&nbsp;↳ <?= esc($fu['name']) ?></option>
                                                <?php endforeach; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <a href="#" id="fRefresh" class="btn btn-sm btn-outline-primary" title="Volver a consultar y recalcular"><i class="fa-solid fa-rotate"></i> Actualizar</a>
                        <a href="#" id="fExport" class="btn btn-sm btn-success"><i class="fa-solid fa-file-excel"></i> Exportar Excel</a>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Mes">
                            <button type="button" class="btn btn-outline-secondary" id="pPrev" title="Mes anterior"><i class="fa-solid fa-chevron-left"></i></button>
                            <button type="button" class="btn btn-outline-secondary" id="pLabel" style="min-width:140px" title="Volver al mes actual"></button>
                            <button type="button" class="btn btn-outline-secondary" id="pNext" title="Mes siguiente"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Períodos rápidos">
                            <button type="button" class="btn btn-outline-primary" data-period="3m">3 meses</button>
                            <button type="button" class="btn btn-outline-primary" data-period="year">Este año</button>
                            <button type="button" class="btn btn-outline-primary" data-period="all">Todo</button>
                        </div>
                    </div>
                </div>
                <div id="table-container">
                    <?= $this->include('bank_movements/_results') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canCreate): ?>
<!-- Registro rápido de movimientos (gasto / ingreso / transferencia) -->
<div class="modal fade bm-sheet bm-mode-gasto" id="movementModal" tabindex="-1" aria-labelledby="movementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content" id="movementForm" autocomplete="off" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="movementModalLabel">Registrar gasto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body pt-1">
                <!-- Tipo -->
                <div class="bm-tabs mb-3" id="bmTabs">
                    <button type="button" class="bm-tab" data-mode="gasto" style="--tab-color:#dc3545"><i class="fa-solid fa-arrow-up"></i> Gasto</button>
                    <button type="button" class="bm-tab" data-mode="ingreso" style="--tab-color:#198754"><i class="fa-solid fa-arrow-down"></i> Ingreso</button>
                    <button type="button" class="bm-tab" data-mode="transferencia" style="--tab-color:#0d6efd"><i class="fa-solid fa-right-left"></i> Transferir</button>
                </div>

                <!-- Monto -->
                <div class="bm-amount-wrap">
                    <label class="visually-hidden" for="bmAmount">Monto</label>
                    <span class="bm-cur">$</span>
                    <input type="text" id="bmAmount" inputmode="decimal" placeholder="0.00" autocomplete="off" enterkeyhint="done">
                </div>

                <!-- Fecha -->
                <div class="d-flex justify-content-center gap-2 mb-2" id="bmDates">
                    <button type="button" class="bm-chip" data-d="0">Hoy</button>
                    <button type="button" class="bm-chip" data-d="1">Ayer</button>
                    <button type="button" class="bm-chip" data-d="x"><i class="fa-regular fa-calendar"></i> <span id="bmDateOther">Otra fecha</span></button>
                </div>
                <input type="date" id="bmDate" class="form-control mb-2 d-none">

                <!-- Origen -->
                <div id="bmFromWrap" class="mt-3 mb-3">
                    <label class="form-label small fw-semibold mb-1" for="bmFrom" id="bmFromLabel">Pagué con</label>
                    <select id="bmFrom" class="form-select"></select>
                    <div class="bm-fundrow d-none mt-2">
                        <label class="form-label small text-muted mb-1" for="bmFromFund">Control</label>
                        <select id="bmFromFund" class="form-select"></select>
                    </div>
                </div>

                <!-- Destino -->
                <div id="bmToWrap" class="mt-3 mb-3 d-none">
                    <label class="form-label small fw-semibold mb-1" for="bmTo" id="bmToLabel">Llega a</label>
                    <select id="bmTo" class="form-select"></select>
                    <div class="bm-fundrow d-none mt-2">
                        <label class="form-label small text-muted mb-1" for="bmToFund">Control</label>
                        <select id="bmToFund" class="form-select"></select>
                    </div>

                </div>

                <!-- Repartir entre los controles de la cuenta (gasto: de dónde sale; ingreso/transferencia: a dónde llega) -->
                <div id="bmSplitArea" class="mb-3 d-none">
                    <div class="mt-2 d-none" id="bmSplitToggleWrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="bmSplitBtn"><i class="fa-solid fa-shuffle"></i> <span id="bmSplitBtnText">Repartir entre controles</span></button>
                    </div>
                    <div class="bm-split d-none mt-2" id="bmSplit">
                        <div class="d-flex align-items-center mb-2">
                            <span class="small fw-semibold me-auto"><i class="fa-solid fa-shuffle me-1"></i><span id="bmSplitTitle">Repartir entre controles</span></span>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none p-0" id="bmSplitClose">Quitar reparto</button>
                        </div>
                        <div id="bmSplitRows"></div>
                        <div class="d-flex justify-content-between small pt-2 border-top">
                            <span>Sin asignar (lo que sobre)</span><strong id="bmSplitRest">$0.00</strong>
                        </div>
                        <div class="input-group input-group-sm mt-2">
                            <input type="text" id="bmSplitNew" class="form-control" maxlength="100" placeholder="Crear un control nuevo">
                            <button type="button" class="btn btn-outline-success" id="bmSplitAdd"><i class="fa-solid fa-plus"></i> Crear</button>
                        </div>
                    </div>
                </div>

                <!-- Categoría -->
                <div id="bmCatWrap" class="mb-2">
                    <div class="small fw-semibold mb-1">Categoría <span class="text-muted fw-normal">(opcional)</span></div>
                    <div class="bm-chips" id="bmChips"></div>
                    <input type="text" id="bmCatOther" class="form-control mt-1 d-none" maxlength="80" placeholder="Escribe la categoría">
                </div>

                <!-- Nota -->
                <input type="text" id="bmNote" class="form-control mb-3" maxlength="255" placeholder="Nota (opcional)">

                <!-- Comisión (solo si se pide) -->
                <div id="bmFeeWrap" class="mb-3 d-none">
                    <label class="form-label small fw-semibold mb-1" for="bmFee">Comisión que cobró el banco</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="text" id="bmFee" class="form-control" inputmode="decimal" placeholder="0.00">
                    </div>
                </div>

                <!-- Pasos siguientes (el dinero sigue su camino) -->
                <div id="bmExtra"></div>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="bmFeeBtn"><i class="fa-solid fa-plus"></i> Comisión</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill d-none" id="bmAddStep"><i class="fa-solid fa-plus"></i> Otro paso</button>
                </div>

                <div id="bmSummary" class="small bg-light border rounded-3 p-2 d-none"></div>
                <div id="bmError" class="alert alert-danger py-2 small mt-2 mb-0 d-none" role="alert"></div>
            </div>

            <div class="modal-footer flex-column align-items-stretch gap-1">
                <button type="submit" class="btn btn-lg w-100 text-white fw-semibold" id="bmSave">Guardar gasto</button>
                <button type="button" class="btn btn-link btn-sm text-decoration-none" id="bmSaveAgain">Guardar y registrar otro</button>
            </div>
        </form>
    </div>
</div>

<!-- Botón flotante para registrar rápido desde el celular -->
<button type="button" class="bm-fab bm-open d-md-none" data-mode="gasto" aria-label="Registrar movimiento">
    <i class="fa-solid fa-plus"></i>
</button>

<!-- Modal: administrar controles de una cuenta -->
<div class="modal fade" id="fundsModal" tabindex="-1" aria-labelledby="fundsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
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
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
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
                        Mover dinero entre controles no cambia el saldo del banco; solo cambia cómo está repartido.<br>Un monto <strong>positivo</strong> agrega dinero al control y uno <strong>negativo</strong> se lo quita. Lo que sobre o falte lo cubre el origen elegido en "Tomar de".
                    </div>
                    <table class="table table-sm align-middle mb-2">
                        <thead><tr><th>Control</th><th class="text-end d-none d-sm-table-cell">Saldo actual</th><th style="min-width: 130px">Asignar</th><th class="text-end d-none d-sm-table-cell">Quedará</th></tr></thead>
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
<!-- Editar movimiento -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel"><i class="fa-solid fa-pen me-2"></i>Modificar movimiento <span id="editId" class="text-muted"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-5 col-md-3">
                        <label class="form-label small mb-1" for="editDate">Fecha</label>
                        <input type="date" id="editDate" class="form-control">
                    </div>
                    <div class="col-12 col-md-9">
                        <label class="form-label small mb-1" for="editDesc">Descripción</label>
                        <input type="text" id="editDesc" class="form-control" maxlength="255">
                    </div>
                </div>
                <div id="editSteps"></div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="editAddStep"><i class="fa-solid fa-plus"></i> Agregar paso</button>
                <datalist id="editCats"></datalist>
                <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="editError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="editSave"><i class="fa-solid fa-floppy-disk"></i> Guardar cambios</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="interestModal" tabindex="-1" aria-labelledby="interestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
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
        export:   '<?= base_url('bank-movements/export') ?>',
        summary:  '<?= base_url('bank-movements/summary') ?>',
        entities: '<?= base_url('bank-movements/entities') ?>',
        create:   '<?= base_url('bank-movements/create') ?>',
        remove:   '<?= base_url('bank-movements/delete') ?>',
        update:   '<?= base_url('bank-movements/update') ?>',
        show:     '<?= base_url('bank-movements/show') ?>',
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
        balance: document.getElementById('fBalance'),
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
            balance: f.balance.value,
            perPage: f.perPage.value,
            page: page || 'last',
        });
    }

    // ---------------- Historial y saldos ----------------
    function loadResults(page = 'last') {
        currentPage = page;
        spinner.style.display = 'inline-block';
        fetch(urls.search + '?' + filterParams(page) + '&_=' + Date.now(), { headers: headers(), cache: 'no-store' })
            .then(r => r.text())
            .then(html => { tableContainer.innerHTML = html; bindResults(); })
            .catch(() => { tableContainer.innerHTML = '<div class="alert alert-danger">Error al cargar los movimientos.</div>'; })
            .finally(() => { spinner.style.display = 'none'; });
    }

    function loadSummary() {
        fetch(urls.summary + '?' + filterParams(1) + '&_=' + Date.now(), { headers: headers(), cache: 'no-store' })
            .then(r => r.text())
            .then(html => { summaryContainer.innerHTML = html; bindSummary(); });
    }

    // Si la fecha guardada queda fuera del rango filtrado, se amplía para que el registro se vea
    function revealDate(d) {
        if (!d) return;
        if (f.from.value && d < f.from.value) f.from.value = d;
        if (f.to.value && d > f.to.value) f.to.value = d;
    }
    function reloadAll(page) { loadResults(page || 'last'); loadSummary(); }

    function bindResults() {
        tableContainer.querySelectorAll('#pagination-links a').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                loadResults(new URL(a.href).searchParams.get('page') || 1);
            });
        });
        const wrap = tableContainer.querySelector('.bm-sheet-wrap'); if (wrap) wrap.scrollTop = wrap.scrollHeight;
        tableContainer.querySelectorAll('td.t').forEach(td => { td.onclick = () => td.classList.toggle('open'); });
        tableContainer.querySelectorAll('.toggle-legs').forEach(btn => {
            btn.onclick = () => document.querySelector(btn.dataset.target)?.classList.toggle('d-none');
        });
        tableContainer.querySelectorAll('.edit-op').forEach(btn => { btn.onclick = () => openEdit(btn.dataset.id); });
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
                loadResults('last');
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

    document.getElementById('fExport').addEventListener('click', e => {
        e.preventDefault();
        window.location.href = urls.export + '?' + filterParams(1);
    });

    // F8 (PC): abre el registro rápido de movimientos
    document.addEventListener('keydown', e => {
        if (e.key !== 'F8' || e.ctrlKey || e.altKey || e.metaKey) return;
        const btn = document.querySelector('.bm-open[data-mode="gasto"]');
        if (!btn || document.querySelector('.modal.show')) return;
        e.preventDefault();
        btn.click();
    });

    let searchTimer;
    f.q.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(() => loadResults('last'), 300); });
    [f.entity, f.kind, f.perPage, f.balance].forEach(el => el.addEventListener('change', () => { markActiveEntity(); loadResults('last'); }));
    [f.from, f.to].forEach(el => el.addEventListener('change', () => reloadAll('last')));
    // Volver a presionar un filtro (aunque quede igual) reconsulta todo: al soltar el foco sin haber cambiado el valor
    [f.entity, f.kind, f.perPage, f.balance, f.from, f.to].forEach(el => {
        let touched = false, changed = false;
        el.addEventListener('mousedown', () => { touched = true; changed = false; });
        el.addEventListener('change', () => { changed = true; });
        el.addEventListener('blur', () => { if (touched && !changed) reloadAll('last'); touched = false; });
    });
    document.getElementById('fRefresh').addEventListener('click', e => { e.preventDefault(); reloadAll(currentPage); });
    document.getElementById('fClear').addEventListener('click', () => {
        f.q.value = ''; f.entity.value = ''; f.kind.value = ''; f.balance.value = '';
        f.from.value = defaultFrom; f.to.value = defaultTo;
        reloadAll('last');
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

    // ---------------- Registro rápido de movimientos ----------------
    const modalEl = document.getElementById('movementModal');
    if (!modalEl) return;

    // Los modales cuelgan directo del body: así ningún contenedor del layout los recorta ni los tapa.
    document.querySelectorAll('.modal').forEach(m => document.body.appendChild(m));

    let entities = <?= json_encode($entities, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    let serverCategories = <?= json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    const modal = new bootstrap.Modal(modalEl);
    const form  = document.getElementById('movementForm');
    const byId  = id => document.getElementById(id);
    const el = {
        amount: byId('bmAmount'), from: byId('bmFrom'), fromFund: byId('bmFromFund'),
        to: byId('bmTo'), toFund: byId('bmToFund'), note: byId('bmNote'), fee: byId('bmFee'),
        date: byId('bmDate'), catOther: byId('bmCatOther'), chips: byId('bmChips'),
        extra: byId('bmExtra'), summary: byId('bmSummary'), error: byId('bmError'),
        save: byId('bmSave'), again: byId('bmSaveAgain'),
        splitBtn: byId('bmSplitBtn'), splitArea: byId('bmSplitArea'), splitWrap: byId('bmSplitToggleWrap'), split: byId('bmSplit'),
        splitRows: byId('bmSplitRows'), splitRest: byId('bmSplitRest'), splitNew: byId('bmSplitNew'),
    };

    const MODES = {
        gasto:         { title: 'Registrar gasto',        save: 'Guardar gasto',         fromLabel: 'Pagué con' },
        ingreso:       { title: 'Registrar ingreso',      save: 'Guardar ingreso',       toLabel: 'Entra a' },
        transferencia: { title: 'Transferir dinero',      save: 'Guardar transferencia', fromLabel: 'Sale de', toLabel: 'Llega a' },
    };
    const BASE_CATS = {
        gasto:   ['Alimentación', 'Transporte', 'Servicios', 'Salud', 'Entretenimiento', 'Renta'],
        ingreso: ['Salario', 'Intereses', 'Ventas', 'Ahorro'],
    };
    const HIDDEN_CATS = ['Reparto', 'Comisión', 'Pago de tarjeta'];

    let mode = 'gasto';
    let category = '';
    let showFee = false;
    let saving = false;
    let splitOn = false;

    // ---------- Utilidades ----------
    function money(v) {
        const n = Number(v) || 0;
        return (n < 0 ? '-' : '') + '$' + Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function parseAmt(v) { const n = parseFloat(String(v ?? '').replace(/,/g, '')); return isFinite(n) ? n : 0; }
    const pad = n => String(n).padStart(2, '0');
    const fmtYmd = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    function todayStr() { return fmtYmd(new Date()); }
    function addDays(str, n) { const d = new Date(str + 'T12:00:00'); d.setDate(d.getDate() + n); return fmtYmd(d); }
    function remembered(key) { try { return localStorage.getItem('bm_' + key) || ''; } catch (e) { return ''; } }
    function remember(key, val) { try { if (val) localStorage.setItem('bm_' + key, val); } catch (e) {} }

    // Solo dígitos y un punto con máximo 2 decimales
    function cleanDecimal(input) {
        let v = input.value.replace(/[^\d.]/g, '');
        const p = v.split('.');
        if (p.length > 2) v = p[0] + '.' + p.slice(1).join('');
        const q = v.split('.');
        if (q[1] !== undefined) v = q[0] + '.' + q[1].slice(0, 2);
        if (v !== input.value) input.value = v;
    }

    // ---------- Cuentas, tarjetas y controles ----------
    function labelOf(value) {
        for (const g of ['accounts', 'credit', 'debit']) {
            const o = (entities[g] || []).find(x => x.value === value);
            if (o) return o.label;
        }
        return '—';
    }
    // Las tarjetas de débito afectan a su cuenta asociada
    function balanceKey(value) {
        const d = (entities.debit || []).find(x => x.value === value);
        return d && d.account ? d.account : value;
    }
    function accountOf(value) {
        const key = balanceKey(value);
        return (entities.accounts || []).find(a => a.value === key) || null;
    }
    function activeFunds(acc) { return acc ? acc.funds.filter(f => !f.archived) : []; }
    function fundName(acc, fundId) {
        if (!fundId || fundId === '0') return 'Sin asignar';
        const fu = acc && acc.funds.find(f => String(f.id) === String(fundId));
        return fu ? fu.name : 'Control #' + fundId;
    }
    // Clave de saldo: incluye el control cuando la cuenta tiene controles
    function fundKey(value, fund) {
        const acc = accountOf(value);
        if (!acc || !acc.funds.length) return balanceKey(value);
        return acc.value + '#' + (fund || '0');
    }

    // Los selectores de registro solo ofrecen cuentas (las tarjetas se controlan aparte).
    // includeCards = true solo en la edición, para no perder datos de operaciones antiguas con tarjetas.
    function optionsHtml(withExpense, includeCards) {
        const parts = ['<option value="">Seleccionar…</option>'];
        const group = (label, list) => {
            if (!list || !list.length) return;
            parts.push('<optgroup label="' + label + '">');
            list.forEach(o => parts.push(
                '<option value="' + escHtml(o.value) + '"' + (o.disabled ? ' disabled' : '') + '>' +
                escHtml(o.label) + (o.disabled ? ' (sin cuenta asociada)' : '') + (o.inactive ? ' (inactiva)' : '') + '</option>'
            ));
            parts.push('</optgroup>');
        };
        group('Cuentas bancarias', entities.accounts);
        if (includeCards) {
            group('Tarjetas de crédito', entities.credit);
            group('Tarjetas de débito', entities.debit);
        }
        if (withExpense) parts.push('<option value="expense">⬆ Gasto (sale del sistema)</option>');
        return parts.join('');
    }

    function fillSelect(select, withExpense, wanted) {
        const keep = wanted !== undefined ? wanted : select.value;
        select.innerHTML = optionsHtml(withExpense);
        const ok = Array.from(select.options).find(o => o.value === keep && !o.disabled);
        select.value = ok ? keep : '';
    }

    function fillFund(fundSel, accValue, preferred) {
        const row  = fundSel.closest('.bm-fundrow');
        const acc  = accountOf(accValue);
        const list = activeFunds(acc);
        const keep = preferred !== undefined ? preferred : fundSel.value;
        if (!list.length) {
            row.classList.add('d-none');
            fundSel.innerHTML = '';
            return;
        }
        fundSel.innerHTML = '<option value="">Sin asignar (' + money(acc.unassigned) + ')</option>' +
            list.map(f => '<option value="' + f.id + '">' + escHtml(f.name) + ' (' + money(f.balance) + ')</option>').join('');
        fundSel.value = list.some(f => String(f.id) === String(keep)) ? String(keep) : '';
        row.classList.remove('d-none');
    }

    // ---------- Tipo de movimiento ----------
    function applyMode(newMode) {
        mode = newMode;
        const m = MODES[mode];
        modalEl.classList.remove('bm-mode-gasto', 'bm-mode-ingreso', 'bm-mode-transferencia');
        modalEl.classList.add('bm-mode-' + mode);
        byId('movementModalLabel').textContent = m.title;
        el.save.textContent = m.save;
        document.querySelectorAll('#bmTabs .bm-tab').forEach(t => t.classList.toggle('active', t.dataset.mode === mode));
        byId('bmFromWrap').classList.toggle('d-none', mode === 'ingreso');
        byId('bmToWrap').classList.toggle('d-none', mode === 'gasto');
        byId('bmFromLabel').textContent = m.fromLabel || '';
        byId('bmToLabel').textContent = m.toLabel || '';
        byId('bmCatWrap').classList.toggle('d-none', mode === 'transferencia');
        if (mode === 'gasto') el.extra.innerHTML = '';
        if (mode === 'ingreso') { el.fee.value = ''; showFee = false; }
    }

    // ---------- Fecha ----------
    function setDate(str) {
        el.date.value = str;
        const today = todayStr();
        const which = str === today ? '0' : (str === addDays(today, -1) ? '1' : 'x');
        byId('bmDates').querySelectorAll('.bm-chip').forEach(c => c.classList.toggle('active', c.dataset.d === which));
        el.date.classList.toggle('d-none', which !== 'x');
        byId('bmDateOther').textContent = which === 'x' ? str.split('-').reverse().join('/') : 'Otra fecha';
    }
    byId('bmDates').addEventListener('click', e => {
        const chip = e.target.closest('.bm-chip');
        if (!chip) return;
        if (chip.dataset.d === 'x') {
            el.date.classList.remove('d-none');
            chip.parentElement.querySelectorAll('.bm-chip').forEach(c => c.classList.toggle('active', c === chip));
            el.date.focus();
            try { el.date.showPicker(); } catch (err) {}
        } else {
            setDate(addDays(todayStr(), -parseInt(chip.dataset.d, 10)));
        }
    });
    el.date.addEventListener('change', () => setDate(el.date.value || todayStr()));

    // ---------- Categorías ----------
    function categoryList() {
        const base  = BASE_CATS[mode] || [];
        const other = serverCategories.filter(c => !BASE_CATS.gasto.includes(c) && !BASE_CATS.ingreso.includes(c) && !HIDDEN_CATS.includes(c));
        const list  = base.concat(other);
        if (category && !list.includes(category)) list.push(category);
        return list;
    }
    function renderChips() {
        if (mode === 'transferencia') return;
        el.chips.innerHTML = categoryList().map(c =>
            '<button type="button" class="bm-chip' + (c === category ? ' active' : '') + '" data-cat="' + escHtml(c) + '">' + escHtml(c) + '</button>'
        ).join('') + '<button type="button" class="bm-chip" data-other="1">＋ Otra</button>';
    }
    el.chips.addEventListener('click', e => {
        const chip = e.target.closest('.bm-chip');
        if (!chip) return;
        if (chip.dataset.other) {
            el.catOther.classList.remove('d-none');
            el.catOther.focus();
            return;
        }
        category = category === chip.dataset.cat ? '' : chip.dataset.cat;
        el.catOther.classList.add('d-none');
        el.catOther.value = '';
        renderChips();
    });
    el.catOther.addEventListener('input', () => {
        category = el.catOther.value.trim();
        el.chips.querySelectorAll('.bm-chip').forEach(c => c.classList.remove('active'));
    });

    // ---------- Pasos siguientes ----------
    function extraNodes() { return Array.from(el.extra.querySelectorAll('.bm-extra-card')); }

    function addExtra(amount) {
        const node = document.createElement('div');
        node.className = 'bm-extra-card border rounded-3 p-2 mb-2 bg-light';
        node.innerHTML =
            '<div class="d-flex align-items-center mb-1">' +
                '<span class="small fw-semibold text-muted me-auto"><i class="fa-solid fa-arrow-turn-down me-1"></i>Luego pasa a</span>' +
                '<button type="button" class="btn btn-sm btn-link text-danger p-0 ex-del" aria-label="Quitar paso"><i class="fa-solid fa-xmark"></i></button>' +
            '</div>' +
            '<select class="form-select ex-to mb-2"></select>' +
            '<div class="bm-fundrow d-none mb-2"><label class="form-label small text-muted mb-1">Control</label><select class="form-select ex-fund"></select></div>' +
            '<div class="input-group"><span class="input-group-text">$</span>' +
            '<input type="text" inputmode="decimal" class="form-control ex-amount" placeholder="Monto"></div>';
        el.extra.appendChild(node);
        fillSelect(node.querySelector('.ex-to'), true, '');
        fillFund(node.querySelector('.ex-fund'), '', '');
        node.querySelector('.ex-amount').value = amount ? String(amount) : '';
        node.querySelector('.ex-to').focus();
        refresh();
    }
    el.extra.addEventListener('change', e => {
        const to = e.target.closest('.ex-to');
        if (to) fillFund(to.closest('.bm-extra-card').querySelector('.ex-fund'), to.value, '');
        refresh();
    });
    el.extra.addEventListener('input', e => {
        if (e.target.classList.contains('ex-amount')) cleanDecimal(e.target);
        refresh();
    });
    el.extra.addEventListener('click', e => {
        const del = e.target.closest('.ex-del');
        if (del) { del.closest('.bm-extra-card').remove(); refresh(); }
    });

    // ---------- Pasos del formulario -> arreglo para el servidor ----------
    function effectiveCategory(toValue) {
        if (mode === 'transferencia') {
            return (entities.credit || []).some(c => c.value === toValue) ? 'Pago de tarjeta' : '';
        }
        return category;
    }

    function stepsFromForm() {
        const first = {
            amount: parseAmt(el.amount.value),
            fee: mode === 'ingreso' ? 0 : parseAmt(el.fee.value),
            concept: '',
        };
        if (mode === 'gasto') {
            Object.assign(first, { from: el.from.value, from_fund: el.fromFund.value, to: 'expense', to_fund: '' });
        } else if (mode === 'ingreso') {
            Object.assign(first, { from: 'external', from_fund: '', to: el.to.value, to_fund: el.toFund.value });
        } else {
            Object.assign(first, { from: el.from.value, from_fund: el.fromFund.value, to: el.to.value, to_fund: el.toFund.value });
        }
        first.category = effectiveCategory(first.to);

        // Reparto entre controles: un paso por control.
        // Ingreso/transferencia: todos salen del mismo origen y llegan a controles distintos.
        // Gasto: todos salen de la misma cuenta, cada uno de un control distinto, y terminan como gasto.
        if (splitOn && splitAvailable() && first.amount > 0) {
            const parts = splitParts();
            const sum = parts.reduce((a, p) => a + p.v, 0);
            const rest = Math.round((first.amount - sum) * 100) / 100;
            if (rest > 0.004) parts.push({ fund: '', v: rest });
            if (parts.length) {
                return parts.map((p, i) => Object.assign({}, first, mode === 'gasto' ? { from_fund: p.fund } : { to_fund: p.fund }, { amount: p.v, fee: i === 0 ? first.fee : 0 }));
            }
        }

        const steps = [first];
        let prev = first;
        extraNodes().forEach(n => {
            const s = {
                from: prev.to, from_fund: prev.to_fund,
                to: n.querySelector('.ex-to').value, to_fund: n.querySelector('.ex-fund').value,
                amount: parseAmt(n.querySelector('.ex-amount').value), fee: 0, category: '', concept: '',
            };
            steps.push(s);
            prev = s;
        });
        return steps;
    }

    function validate(steps) {
        const f = steps[0];
        const total = parseAmt(el.amount.value);   // con reparto, steps[0] es solo el primer pedazo
        if (!(total > 0)) return ['Escribe el monto.', el.amount];
        if (mode !== 'ingreso' && !f.from) return [mode === 'gasto' ? 'Elige con qué pagaste.' : 'Elige de dónde sale el dinero.', el.from];
        if (mode !== 'gasto' && !f.to) return ['Elige a dónde llega el dinero.', el.to];
        if (splitOn && splitAvailable()) {
            const sum = splitParts().reduce((a, p) => a + p.v, 0);
            if (sum - total > 0.005) {
                return ['El reparto (' + money(sum) + ') supera el monto (' + money(total) + ').', el.splitRows.querySelector('.sp-amount') || el.amount];
            }
        }
        const nodes = extraNodes();
        const exSel = i => nodes[i - 1] ? nodes[i - 1].querySelector('.ex-to') : el.to;
        for (let i = 1; i < steps.length && nodes.length; i++) {
            if (!steps[i].to) return ['Paso ' + (i + 1) + ': elige a dónde pasa el dinero.', exSel(i)];
            if (!(steps[i].amount > 0)) return ['Paso ' + (i + 1) + ': escribe el monto.', nodes[i - 1].querySelector('.ex-amount')];
        }
        for (let i = 0; i < steps.length; i++) {
            const s = steps[i];
            if (s.from !== 'external' && s.to !== 'expense' && fundKey(s.from, s.from_fund) === fundKey(s.to, s.to_fund)) {
                return [(steps.length > 1 ? 'Paso ' + (i + 1) + ': ' : '') + 'el origen y el destino son la misma cuenta y el mismo control.', i === 0 ? el.to : exSel(i)];
            }
        }
        return null;
    }

    function showError(msg, target) {
        el.error.textContent = msg;
        el.error.classList.remove('d-none');
        if (target) { target.classList.add('is-invalid'); target.focus(); }
    }
    function clearError() {
        el.error.classList.add('d-none');
        form.querySelectorAll('.is-invalid').forEach(x => x.classList.remove('is-invalid'));
    }

    // ---------- Resumen de saldos ----------
    function renderSummary() {
        const steps = stepsFromForm().filter(s => s.amount > 0 && s.from && s.to);
        const acct = {}, funds = {}, cards = {};
        const add = (value, fund, delta) => {
            if (!value || value === 'external' || value === 'expense') return;
            const acc = accountOf(value);
            if (acc) {
                acct[acc.value] = (acct[acc.value] || 0) + delta;
                if (acc.funds.length) { const k = acc.value + '#' + (fund || '0'); funds[k] = (funds[k] || 0) + delta; }
            } else {
                cards[value] = (cards[value] || 0) + delta;
            }
        };
        steps.forEach(s => { add(s.from, s.from_fund, -(s.amount + s.fee)); add(s.to, s.to_fund, s.amount); });

        const line = (label, before, after, extra) =>
            '<div class="d-flex justify-content-between gap-2' + (extra || '') + '"><span class="text-truncate">' + escHtml(label) + '</span>' +
            '<span class="text-nowrap text-muted">' + money(before) + ' → <strong class="' + (after < 0 ? 'text-danger' : 'text-dark') + '">' + money(after) + '</strong></span></div>';

        const rows = [];
        Object.keys(acct).forEach(k => {
            const acc = entities.accounts.find(a => a.value === k);
            rows.push(line(acc.label, acc.balance, acc.balance + acct[k]));
            Object.keys(funds).filter(fk => fk.startsWith(k + '#')).forEach(fk => {
                const id = fk.split('#')[1];
                const before = id === '0' ? acc.unassigned : (acc.funds.find(x => String(x.id) === id) || { balance: 0 }).balance;
                rows.push(line('↳ ' + fundName(acc, id), before, before + funds[fk], ' ps-3 small'));
            });
        });
        Object.keys(cards).forEach(k => {
            const c = (entities.credit || []).find(x => x.value === k);
            if (!c) return;
            const debt = -(c.balance || 0);
            rows.push(line(c.label + ' · deuda', debt, debt - cards[k]));
        });

        el.summary.innerHTML = rows.join('');
        el.summary.classList.toggle('d-none', rows.length === 0);
    }

    // ---------- Reparto entre controles ----------
    // Disponible cuando el dinero llega a una cuenta (ingreso o transferencia) y no hay pasos encadenados
    // En gasto el reparto es de dónde sale (cuenta de origen); en ingreso/transferencia, a dónde llega.
    function splitAccount() {
        return accountOf(mode === 'gasto' ? el.from.value : el.to.value);
    }
    function splitAvailable() {
        return !!splitAccount() && extraNodes().length === 0;
    }
    function splitFundRow() {
        return (mode === 'gasto' ? el.fromFund : el.toFund).closest('.bm-fundrow');
    }
    function restoreFundRows() {
        fillFund(el.fromFund, el.from.value, '');
        fillFund(el.toFund, el.to.value, '');
    }

    function splitParts() {
        const parts = [];
        el.splitRows.querySelectorAll('.sp-amount').forEach(i => {
            const v = Math.round(parseAmt(i.value) * 100) / 100;
            if (v > 0) parts.push({ fund: i.dataset.fund, v });
        });
        return parts;
    }

    function renderSplit() {
        const acc = splitAccount();
        const keep = {};
        el.splitRows.querySelectorAll('.sp-amount').forEach(i => { keep[i.dataset.fund] = i.value; });
        const list = activeFunds(acc);
        if (!list.length) {
            el.splitRows.innerHTML = '<div class="small text-muted mb-2">Esta cuenta todavía no tiene controles. Crea el primero aquí abajo.</div>';
            return;
        }
        el.splitRows.innerHTML = list.map(fu =>
            '<div class="d-flex align-items-center gap-2 mb-2">' +
                '<div class="flex-grow-1 text-truncate"><i class="fa-solid fa-folder text-warning me-1"></i>' + escHtml(fu.name) +
                ' <span class="small text-muted">(' + money(fu.balance) + ')</span></div>' +
                '<div class="input-group input-group-sm" style="width: 145px"><span class="input-group-text">$</span>' +
                '<input type="text" inputmode="decimal" class="form-control sp-amount" data-fund="' + fu.id + '" placeholder="0.00"></div>' +
            '</div>').join('');
        // Se asigna como propiedad (no como atributo) para que form.reset() no reviva montos viejos
        el.splitRows.querySelectorAll('.sp-amount').forEach(i => { i.value = keep[i.dataset.fund] || ''; });
    }

    function updateSplit() {
        const rest = Math.round((parseAmt(el.amount.value) - splitParts().reduce((a, p) => a + p.v, 0)) * 100) / 100;
        el.splitRest.textContent = money(rest);
        el.splitRest.classList.toggle('text-danger', rest < 0);
    }

    function setSplit(on) {
        splitOn = on;
        if (on) renderSplit();
        else restoreFundRows();
        refresh();
    }

    el.splitBtn.addEventListener('click', () => setSplit(true));
    byId('bmSplitClose').addEventListener('click', () => setSplit(false));
    el.splitRows.addEventListener('input', e => {
        if (e.target.classList.contains('sp-amount')) cleanDecimal(e.target);
        refresh();
    });

    // Crear un control sin salir de la hoja
    function addFundInline() {
        const acc = splitAccount();
        const name = el.splitNew.value.trim();
        if (!acc || !name) return;
        postForm(urls.fundSave, { bank_account_id: acc.id, name }).then(({ ok, data }) => {
            if (ok && data.status === 'success') {
                el.splitNew.value = '';
                reloadEntities().then(() => { rebuildSelects(); renderSplit(); refresh(); loadSummary(); });
            } else {
                showError(data.message || 'No se pudo crear el control.', el.splitNew);
            }
        }).catch(() => showError('No se pudo comunicar con el servidor.'));
    }
    byId('bmSplitAdd').addEventListener('click', addFundInline);
    el.splitNew.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); addFundInline(); } });

    // ---------- Refresco general del formulario ----------
    function refresh() {
        byId('bmFeeWrap').classList.toggle('d-none', !showFee || mode === 'ingreso');
        byId('bmFeeBtn').classList.toggle('d-none', showFee || mode === 'ingreso');

        const avail = splitAvailable();
        if (!avail && splitOn) { splitOn = false; restoreFundRows(); }
        el.splitArea.classList.toggle('d-none', !avail);
        el.splitWrap.classList.toggle('d-none', !avail || splitOn);
        el.split.classList.toggle('d-none', !(avail && splitOn));
        byId('bmSplitBtnText').textContent = mode === 'gasto' ? 'Repartir el gasto entre controles' : 'Repartir entre controles';
        byId('bmSplitTitle').textContent = mode === 'gasto' ? 'Repartir el gasto entre controles' : 'Repartir entre controles';
        if (splitOn) { splitFundRow().classList.add('d-none'); updateSplit(); }

        const steps = stepsFromForm();
        const last = steps[steps.length - 1];
        // "Otro paso" solo en ingreso/transferencia, sin reparto y mientras el dinero no haya salido como gasto
        byId('bmAddStep').classList.toggle('d-none', mode === 'gasto' || splitOn || last.to === 'expense' || steps.length >= 10);
        renderSummary();
    }

    function rebuildSelects() {
        fillSelect(el.from, false);
        fillSelect(el.to, false);
        fillFund(el.fromFund, el.from.value);
        fillFund(el.toFund, el.to.value);
        extraNodes().forEach(n => {
            fillSelect(n.querySelector('.ex-to'), true);
            fillFund(n.querySelector('.ex-fund'), n.querySelector('.ex-to').value);
        });
        if (splitOn) renderSplit();
        renderChips();
        refresh();
    }

    // ---------- Eventos del formulario ----------
    el.amount.addEventListener('input', () => { cleanDecimal(el.amount); refresh(); });
    el.fee.addEventListener('input', () => { cleanDecimal(el.fee); refresh(); });
    el.from.addEventListener('change', () => { fillFund(el.fromFund, el.from.value, ''); if (splitOn && mode === 'gasto') renderSplit(); refresh(); });
    el.to.addEventListener('change', () => { fillFund(el.toFund, el.to.value, ''); if (splitOn && mode !== 'gasto') renderSplit(); refresh(); });
    el.fromFund.addEventListener('change', refresh);
    el.toFund.addEventListener('change', refresh);
    form.addEventListener('input', clearError);
    form.addEventListener('change', clearError);

    byId('bmTabs').addEventListener('click', e => {
        const tab = e.target.closest('.bm-tab');
        if (!tab || tab.dataset.mode === mode) return;
        const switchingKind = (tab.dataset.mode === 'gasto') !== (mode === 'gasto') || tab.dataset.mode === 'ingreso' || mode === 'ingreso';
        applyMode(tab.dataset.mode);
        splitOn = false;   // el reparto cambia de lado (origen/destino) según el tipo
        if (switchingKind) category = '';
        el.catOther.classList.add('d-none');
        el.catOther.value = '';
        if (!el.from.value) fillSelect(el.from, false, remembered('from_' + mode));
        if (!el.to.value) fillSelect(el.to, false, remembered('to_' + mode));
        fillFund(el.fromFund, el.from.value, '');
        fillFund(el.toFund, el.to.value, '');
        renderChips();
        refresh();
    });

    byId('bmFeeBtn').addEventListener('click', () => { showFee = true; refresh(); el.fee.focus(); });
    byId('bmAddStep').addEventListener('click', () => {
        const steps = stepsFromForm();
        const last = steps[steps.length - 1];
        if (!last.to) {
            const nodes = extraNodes();
            return showError('Primero elige a dónde llega el dinero.', nodes.length ? nodes[nodes.length - 1].querySelector('.ex-to') : el.to);
        }
        addExtra(last.amount);
    });

    // ---------- Abrir / guardar ----------
    // Refresca cuentas / tarjetas / controles / categorías desde el servidor
    function reloadEntities() {
        return fetch(urls.entities, { headers: headers() }).then(r => r.json()).then(d => {
            if (d.status !== 'success') return;
            entities = d.entities;
            serverCategories = d.categories || [];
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
     * prefill (opcional): { date, amount, note, category, from, to }
     */
    function openModal(newMode, prefill) {
        prefill = prefill || {};
        form.reset();
        el.extra.innerHTML = '';
        showFee = false;
        splitOn = false;
        category = prefill.category || '';
        el.catOther.classList.add('d-none');
        clearError();

        applyMode(MODES[newMode] ? newMode : 'gasto');
        fillSelect(el.from, false, prefill.from || remembered('from_' + mode));
        fillSelect(el.to, false, prefill.to || remembered('to_' + mode));
        fillFund(el.fromFund, el.from.value, '');
        fillFund(el.toFund, el.to.value, '');
        el.amount.value = prefill.amount || '';
        el.note.value = prefill.note || '';
        setDate(prefill.date || todayStr());
        renderChips();
        refresh();

        modal.show();
        reloadEntities().then(rebuildSelects);
    }

    modalEl.addEventListener('shown.bs.modal', () => { el.amount.focus(); });
    document.querySelectorAll('.bm-open').forEach(btn => btn.addEventListener('click', () => openModal(btn.dataset.mode)));

    // Enlace directo desde el dashboard: /bank-movements?nuevo=gasto|ingreso|transferencia
    const nuevo = new URLSearchParams(location.search).get('nuevo');
    if (['gasto', 'ingreso', 'transferencia'].includes(nuevo) && document.querySelector('.bm-open')) {
        openModal(nuevo);
        history.replaceState(null, '', location.pathname);
    }

    // Registrar la capitalización de interés del mes anterior (precargada; el usuario confirma)
    summaryContainer.addEventListener('click', e => {
        const btn = e.target.closest('.bm-register-interest');
        if (!btn) return;
        openModal('ingreso', {
            date: btn.dataset.date,
            to: btn.dataset.account,
            amount: btn.dataset.amount,
            category: 'Intereses',
            note: 'Interés capitalizado de ' + btn.dataset.month,
        });
    });

    function submit(again) {
        if (saving) return;
        clearError();
        const steps = stepsFromForm();
        const err = validate(steps);
        if (err) return showError(err[0], err[1]);

        saving = true;
        el.save.disabled = true;
        el.again.disabled = true;
        fetch(urls.create, {
            method: 'POST',
            headers: headers({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                operation_date: el.date.value || todayStr(),
                description: el.note.value.trim(),
                steps,
            })
        })
        .then(async r => ({ ok: r.ok, data: await r.json() }))
        .then(({ ok, data }) => {
            if (!(ok && data.status === 'success')) {
                showError(data.message || 'No se pudo guardar. Revisa los datos.');
                return;
            }
            if (mode !== 'ingreso') remember('from_' + mode, el.from.value);
            if (mode !== 'gasto') remember('to_' + mode, el.to.value);
            Swal.fire({ toast: true, position: 'top', icon: 'success', title: 'Guardado', timer: 1400, showConfirmButton: false });
            revealDate(el.date.value || todayStr());
            reloadAll('last');
            if (again) {
                // Se conserva tipo, cuenta y fecha: solo se limpia lo que cambia entre registros
                el.amount.value = '';
                el.note.value = '';
                el.fee.value = '';
                el.extra.innerHTML = '';
                showFee = false;
                el.splitRows.querySelectorAll('.sp-amount').forEach(i => { i.value = ''; });
                category = '';
                el.catOther.classList.add('d-none');
                el.catOther.value = '';
                renderChips();
                reloadEntities().then(rebuildSelects);
                el.amount.focus();
            } else {
                modal.hide();
                reloadEntities();
            }
        })
        .catch(() => showError('No se pudo comunicar con el servidor.'))
        .finally(() => { saving = false; el.save.disabled = false; el.again.disabled = false; });
    }

    form.addEventListener('submit', e => { e.preventDefault(); submit(false); });
    el.again.addEventListener('click', () => submit(true));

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
            '<li class="list-group-item d-flex gap-2" data-id="' + fu.id + '">' +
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
                '<td class="text-end d-none d-sm-table-cell">' + money(t.balance) + '</td>' +
                '<td><div class="input-group input-group-sm"><span class="input-group-text">$</span>' +
                    '<input type="number" class="form-control rp-amount" step="0.01" placeholder="0.00"></div></td>' +
                '<td class="text-end rp-after d-none d-sm-table-cell" data-base="' + t.balance + '">' + money(t.balance) + '</td>' +
            '</tr>').join('');
        updateRepartoTotals();
    }

    // Neto del reparto: lo que se agrega (+) menos lo que se quita (−). Ese neto sale (o regresa) al origen "Tomar de".
    function repartoNet() {
        let net = 0;
        rpRows.querySelectorAll('tr').forEach(tr => { net += parseFloat(tr.querySelector('.rp-amount').value) || 0; });
        return Math.round(net * 100) / 100;
    }

    function updateRepartoTotals() {
        const acc = rpAcc();
        if (!acc) return;
        rpRows.querySelectorAll('tr').forEach(tr => {
            const v = parseFloat(tr.querySelector('.rp-amount').value) || 0;
            const after = tr.querySelector('.rp-after');
            const res = parseFloat(after.dataset.base) + v;
            after.textContent = money(res);
            after.classList.toggle('text-danger', res < -0.004);
        });
        const net = repartoNet();
        const available = rpSourceBalance(acc);
        const remain = Math.round((available - net) * 100) / 100;
        document.getElementById('rpAvailable').textContent = money(available);
        document.getElementById('rpTotal').textContent = money(net);
        const remainEl = document.getElementById('rpRemain');
        remainEl.textContent = money(remain);
        remainEl.classList.toggle('text-danger', remain < 0);
    }

    function openReparto(accountId) {
        const withFunds = entities.accounts.filter(a => activeFunds(a).length);
        if (!withFunds.length) {
            Swal.fire({ toast: true, position: 'top', icon: 'info', title: 'Primero crea tus controles', timer: 2200, showConfirmButton: false });
            openFunds(accountId);
            return;
        }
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
        // Negativos = controles de donde se quita; positivos = controles a donde llega.
        // Primero se cruzan entre sí; lo que sobre o falte se cubre con el origen "Tomar de".
        const pos = [], neg = [];
        rpRows.querySelectorAll('tr').forEach(tr => {
            const c = Math.round((parseFloat(tr.querySelector('.rp-amount').value) || 0) * 100);
            if (c > 0) pos.push({ fund: tr.dataset.fund, c });
            else if (c < 0) neg.push({ fund: tr.dataset.fund, c: -c });
        });
        const steps = [];
        const addStep = (fromFund, toFund, cents) => steps.push({
            from: acc.value, from_fund: fromFund, to: acc.value, to_fund: toFund, amount: (cents / 100).toFixed(2), category: 'Reparto'
        });
        let i = 0, j = 0;
        while (i < neg.length && j < pos.length) {
            const m = Math.min(neg[i].c, pos[j].c);
            addStep(neg[i].fund, pos[j].fund, m);
            neg[i].c -= m; pos[j].c -= m;
            if (neg[i].c === 0) i++;
            if (pos[j].c === 0) j++;
        }
        for (; j < pos.length; j++) if (pos[j].c > 0) addStep(rpSource.value, pos[j].fund, pos[j].c);
        for (; i < neg.length; i++) if (neg[i].c > 0) addStep(neg[i].fund, rpSource.value, neg[i].c);

        if (!steps.length) {
            return Swal.fire({ icon: 'warning', title: 'Nada que repartir', text: 'Escribe al menos un monto.' });
        }
        const net = repartoNet();
        const available = rpSourceBalance(acc);
        let negativeRows = 0;
        rpRows.querySelectorAll('tr').forEach(tr => {
            const v = parseFloat(tr.querySelector('.rp-amount').value) || 0;
            if (parseFloat(tr.querySelector('.rp-after').dataset.base) + v < -0.004) negativeRows++;
        });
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
                revealDate(document.getElementById('rpDate').value);
                reloadAll('last');
                reloadEntities();
            } else {
                Swal.fire({ icon: 'error', title: 'No se guardó', text: data.message || 'Revisa los datos.' });
            }
        });

        if (net - available > 0.005 || negativeRows) {
            Swal.fire({
                icon: 'warning', title: 'Algún control quedará en negativo',
                text: net - available > 0.005
                    ? 'El reparto necesita ' + money(net) + ' pero el origen solo tiene ' + money(available) + '. ¿Continuar?'
                    : 'Con este reparto ' + negativeRows + ' control(es) quedarán con saldo negativo. ¿Continuar?',
                showCancelButton: true, confirmButtonText: 'Sí, continuar', cancelButtonText: 'Revisar'
            }).then(r => { if (r.isConfirmed) go(); });
        } else {
            go();
        }
    });


    // ---------- Navegación por períodos (historial) ----------
    const pLabel = byId('pLabel');
    const pad2 = n => String(n).padStart(2, '0');
    const ymd = d => d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    const MONTHS = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    function setRange(from, to) {
        f.from.value = from; f.to.value = to;
        updatePeriodLabel();
        reloadAll('last');
    }
    function monthRange(base, delta) {
        const d = new Date(base.getFullYear(), base.getMonth() + delta, 1);
        return [ymd(d), ymd(new Date(d.getFullYear(), d.getMonth() + 1, 0))];
    }
    function updatePeriodLabel() {
        const a = f.from.value, b = f.to.value;
        let t = 'Personalizado';
        if (!a && !b) t = 'Todo el historial';
        else if (a && b && a.slice(0, 8) === '' + b.slice(0, 8) && a.endsWith('-01') && b === ymd(new Date(+b.slice(0, 4), +b.slice(5, 7), 0))) {
            t = MONTHS[+a.slice(5, 7) - 1] + ' ' + a.slice(0, 4);
            t = t.charAt(0).toUpperCase() + t.slice(1);
        }
        pLabel.textContent = t;
    }
    function shiftMonth(delta) {
        const base = f.from.value ? new Date(f.from.value + 'T00:00:00') : (f.to.value ? new Date(f.to.value + 'T00:00:00') : new Date());
        const [a, b] = monthRange(base, delta);
        setRange(a, b);
    }
    byId('pPrev').addEventListener('click', () => shiftMonth(-1));
    byId('pNext').addEventListener('click', () => shiftMonth(1));
    pLabel.addEventListener('click', () => { const [a, b] = monthRange(new Date(), 0); setRange(a, b); });
    document.querySelectorAll('[data-period]').forEach(btn => btn.addEventListener('click', () => {
        const now = new Date();
        if (btn.dataset.period === 'all') setRange('', '');
        else if (btn.dataset.period === 'year') setRange(now.getFullYear() + '-01-01', now.getFullYear() + '-12-31');
        else setRange(monthRange(now, -2)[0], monthRange(now, 0)[1]);
    }));
    [f.from, f.to].forEach(x => x.addEventListener('change', updatePeriodLabel));
    document.getElementById('fClear').addEventListener('click', updatePeriodLabel);
    updatePeriodLabel();

    // ---------- Modificar un movimiento existente ----------
    const editEl    = byId('editModal');
    const editModal = new bootstrap.Modal(editEl);
    const editSteps = byId('editSteps');
    let editingId = null;

    function editShowError(msg) {
        const e = byId('editError');
        e.textContent = msg || '';
        e.classList.toggle('d-none', !msg);
    }
    function renumberSteps() {
        const cards = editSteps.querySelectorAll('.edit-step');
        cards.forEach((c, i) => {
            c.querySelector('.edit-step-n').textContent = 'Paso ' + (i + 1);
            c.querySelector('.edit-del').classList.toggle('d-none', cards.length < 2);
        });
    }
    function addEditStep(s) {
        s = s || {};
        const fromHtml = optionsHtml(false, true).replace('<option value="">Seleccionar…</option>', '<option value="">Seleccionar…</option><option value="external">⬇ Ingreso externo</option>');
        const div = document.createElement('div');
        div.className = 'edit-step border rounded p-2 p-md-3 mb-3 bg-light';
        div.innerHTML =
            '<div class="d-flex align-items-center gap-2 mb-2"><strong class="edit-step-n"></strong>' +
            '<button type="button" class="btn btn-sm btn-outline-danger edit-del"><i class="fa-solid fa-xmark"></i> Quitar</button></div>' +
            '<div class="row g-2">' +
              '<div class="col-12 col-md-6"><label class="form-label small mb-1">Sale de</label><select class="form-select e-from"></select>' +
                '<div class="bm-fundrow d-none mt-2"><select class="form-select e-from-fund"></select></div></div>' +
              '<div class="col-12 col-md-6"><label class="form-label small mb-1">Llega a</label><select class="form-select e-to"></select>' +
                '<div class="bm-fundrow d-none mt-2"><select class="form-select e-to-fund"></select></div></div>' +
              '<div class="col-6 col-md-3"><label class="form-label small mb-1">Monto</label><input type="text" inputmode="decimal" class="form-control e-amount"></div>' +
              '<div class="col-6 col-md-3"><label class="form-label small mb-1">Comisión</label><input type="text" inputmode="decimal" class="form-control e-fee" placeholder="0.00"></div>' +
              '<div class="col-12 col-md-6"><label class="form-label small mb-1">Categoría</label><input type="text" class="form-control e-cat" list="editCats" maxlength="80"></div>' +
              '<div class="col-12"><label class="form-label small mb-1">Concepto / nota</label><input type="text" class="form-control e-concept" maxlength="255"></div>' +
            '</div>';
        editSteps.appendChild(div);

        const q = c => div.querySelector(c);
        q('.e-from').innerHTML = fromHtml;
        q('.e-to').innerHTML = optionsHtml(true, true);
        const setSel = (sel, v) => {
            if (v && !Array.from(sel.options).some(o => o.value === v)) sel.insertAdjacentHTML('beforeend', '<option value="' + escHtml(v) + '">' + escHtml(v) + '</option>');
            sel.value = v || '';
        };
        setSel(q('.e-from'), s.from);
        setSel(q('.e-to'), s.to);
        fillFund(q('.e-from-fund'), q('.e-from').value, s.from_fund || '');
        fillFund(q('.e-to-fund'), q('.e-to').value, s.to_fund || '');
        q('.e-from').addEventListener('change', () => fillFund(q('.e-from-fund'), q('.e-from').value, ''));
        q('.e-to').addEventListener('change', () => fillFund(q('.e-to-fund'), q('.e-to').value, ''));
        q('.e-amount').value = s.amount ? String(s.amount) : '';
        q('.e-fee').value = s.fee ? String(s.fee) : '';
        q('.e-cat').value = s.category || '';
        q('.e-concept').value = s.concept || '';
        q('.edit-del').addEventListener('click', () => { div.remove(); renumberSteps(); });
        renumberSteps();
    }
    byId('editAddStep').addEventListener('click', () => addEditStep({}));

    function openEdit(id) {
        fetch(urls.show + '/' + id, { headers: headers() })
            .then(r => r.json())
            .then(d => {
                if (d.status !== 'success') { Swal.fire({ icon: 'error', title: 'No se pudo abrir', text: d.message || '' }); return; }
                editingId = d.operation.id;
                byId('editId').textContent = '#' + editingId;
                byId('editDate').value = d.operation.operation_date;
                byId('editDesc').value = d.operation.description || '';
                byId('editCats').innerHTML = serverCategories.map(c => '<option value="' + escHtml(c) + '">').join('');
                editSteps.innerHTML = '';
                d.steps.forEach(addEditStep);
                if (!d.steps.length) addEditStep({});
                editShowError('');
                editModal.show();
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error de conexión' }));
    }

    byId('editSave').addEventListener('click', () => {
        const steps = Array.from(editSteps.querySelectorAll('.edit-step')).map(c => {
            const q = x => c.querySelector(x);
            const vis = x => (q(x).closest('.bm-fundrow')?.classList.contains('d-none') ? '' : q(x).value);
            return {
                from: q('.e-from').value, from_fund: vis('.e-from-fund'),
                to: q('.e-to').value, to_fund: vis('.e-to-fund'),
                amount: q('.e-amount').value.trim(), fee: q('.e-fee').value.trim(),
                category: q('.e-cat').value.trim(), concept: q('.e-concept').value.trim(),
            };
        });
        if (!steps.length) { editShowError('Agrega al menos un paso.'); return; }
        const btn = byId('editSave');
        btn.disabled = true;
        fetch(urls.update, {
            method: 'POST',
            headers: headers({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ id: editingId, operation_date: byId('editDate').value, description: byId('editDesc').value.trim(), steps })
        })
        .then(async r => ({ ok: r.ok, data: await r.json() }))
        .then(({ ok, data }) => {
            if (!(ok && data.status === 'success')) { editShowError(data.message || 'No se pudo guardar.'); return; }
            editModal.hide();
            Swal.fire({ toast: true, position: 'top', icon: 'success', title: 'Movimiento modificado', timer: 1500, showConfirmButton: false });
            revealDate(byId('editDate').value);
            updatePeriodLabel();
            reloadAll(currentPage);
            reloadEntities();
        })
        .catch(() => editShowError('Error de conexión.'))
        .finally(() => { btn.disabled = false; });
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
