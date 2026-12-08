<?php
/**
 * Historial de operaciones bancarias (escritorio + móvil + paginación).
 * @var array $operations
 */
$money = fn ($v) => '$' . number_format((float) $v, 2);
$kindBadge = function ($k) {
    $map = [
        'ingreso'       => ['bg-success', 'fa-arrow-down', 'Ingreso'],
        'gasto'         => ['bg-danger', 'fa-arrow-up', 'Gasto'],
        'transferencia' => ['bg-primary', 'fa-right-left', 'Transferencia'],
        'multiple'      => ['bg-warning text-dark', 'fa-route', 'Múltiple'],
        'reparto'       => ['bg-info text-dark', 'fa-shuffle', 'Reparto'],
    ];
    [$cls, $icon, $label] = $map[$k] ?? ['bg-secondary', 'fa-circle', ucfirst((string) $k)];
    return '<span class="badge ' . $cls . '"><i class="fa-solid ' . $icon . ' me-1"></i>' . $label . '</span>';
};
$sideClass = function ($label) {
    if ($label === 'Ingreso externo') return 'bg-success-subtle text-success-emphasis border-success-subtle';
    if ($label === 'Gasto') return 'bg-danger-subtle text-danger-emphasis border-danger-subtle';
    return 'bg-light text-dark';
};
$route = function ($op) use ($sideClass) {
    $html = '';
    $prevSep = true;
    foreach ($op->route as $r) {
        if ($r === '|') {
            $html .= ' <span class="text-muted mx-1">|</span> ';
            $prevSep = true;
            continue;
        }
        $html .= ($prevSep ? '' : ' <i class="fa-solid fa-arrow-right-long text-muted small"></i> ')
            . '<span class="badge border fw-normal ' . $sideClass($r) . '">' . esc($r) . '</span>';
        $prevSep = false;
    }
    return $html;
};
$canDelete = tienePermiso('eliminar_movimiento_bancario');
?>

<!-- Escritorio -->
<div class="d-none d-md-block">
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th style="width:110px">Fecha</th>
                <th style="width:130px">Tipo</th>
                <th>Recorrido</th>
                <th>Descripción</th>
                <th class="text-end" style="width:140px">Monto</th>
                <th class="text-center" style="width:100px">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($operations)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No hay movimientos para los filtros seleccionados.</td></tr>
            <?php endif; ?>
            <?php foreach ($operations as $op): ?>
                <tr>
                    <td class="text-nowrap"><?= date('d/m/Y', strtotime($op->operation_date)) ?><div class="small text-muted">#<?= (int) $op->id ?></div></td>
                    <td><?= $kindBadge($op->kind) ?></td>
                    <td><?= $route($op) ?></td>
                    <td>
                        <?= esc($op->description ?? '') ?>
                        <?php $cats = array_unique(array_filter(array_map(fn ($l) => $l->is_fee ? null : $l->category, $op->legs))); ?>
                        <?php foreach ($cats as $cat): ?><span class="badge bg-secondary-subtle text-secondary-emphasis ms-1"><?= esc($cat) ?></span><?php endforeach; ?>
                    </td>
                    <td class="text-end fw-bold text-nowrap <?= $op->kind === 'ingreso' ? 'text-success' : ($op->kind === 'gasto' ? 'text-danger' : '') ?>">
                        <?= $money($op->total_amount) ?>
                        <?php if ($op->fees > 0): ?><div class="small fw-normal text-danger">+ <?= $money($op->fees) ?> comisión</div><?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <button class="btn btn-sm btn-outline-secondary toggle-legs" data-target="#legs-<?= (int) $op->id ?>" title="Ver pasos">
                            <i class="fa-solid fa-list"></i>
                        </button>
                        <?php if ($canDelete): ?>
                            <button class="btn btn-sm btn-danger delete-op" data-id="<?= (int) $op->id ?>" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr id="legs-<?= (int) $op->id ?>" class="d-none">
                    <td colspan="6" class="bg-light">
                        <table class="table table-sm mb-0 bg-white">
                            <thead><tr><th>Paso</th><th>Origen</th><th>Destino</th><th>Categoría</th><th>Concepto</th><th class="text-end">Monto</th></tr></thead>
                            <tbody>
                                <?php foreach ($op->legs as $leg): ?>
                                    <tr class="<?= $leg->is_fee ? 'text-danger' : '' ?>">
                                        <td><?= (int) $leg->step ?><?= $leg->is_fee ? ' <span class="badge bg-danger-subtle text-danger-emphasis">comisión</span>' : '' ?></td>
                                        <td><?= esc($leg->from_label) ?></td>
                                        <td><?= esc($leg->to_label) ?></td>
                                        <td><?= esc($leg->category ?? '') ?></td>
                                        <td><?= esc($leg->concept ?? '') ?></td>
                                        <td class="text-end text-nowrap"><?= $money($leg->amount) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Móvil -->
<div class="d-block d-md-none">
    <?php if (empty($operations)): ?>
        <div class="text-center text-muted py-4 border rounded">No hay movimientos para los filtros seleccionados.</div>
    <?php endif; ?>
    <div class="list-group shadow-sm">
        <?php foreach ($operations as $op): ?>
            <div class="list-group-item py-3">
                <div class="d-flex justify-content-between">
                    <div><?= $kindBadge($op->kind) ?> <small class="text-muted ms-1"><?= date('d/m/Y', strtotime($op->operation_date)) ?></small></div>
                    <div class="fw-bold <?= $op->kind === 'ingreso' ? 'text-success' : ($op->kind === 'gasto' ? 'text-danger' : '') ?>"><?= $money($op->total_amount) ?></div>
                </div>
                <?php if (!empty($op->description)): ?><div class="mt-1"><?= esc($op->description) ?></div><?php endif; ?>
                <div class="mt-2 small"><?= $route($op) ?></div>
                <?php if ($op->fees > 0): ?><div class="small text-danger mt-1">Comisión: <?= $money($op->fees) ?></div><?php endif; ?>
                <?php if ($canDelete): ?>
                    <div class="text-end mt-2">
                        <button class="btn btn-sm btn-outline-danger delete-op" data-id="<?= (int) $op->id ?>"><i class="fa-solid fa-trash"></i> Eliminar</button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="mt-3 d-flex justify-content-end" id="pagination-links">
    <?= $pager ? $pager->links('default', 'bitacora_pagination') : '' ?>
</div>
