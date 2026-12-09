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
$canEdit   = tienePermiso('registrar_movimiento_bancario');
$amountClass = fn ($k) => $k === 'ingreso' ? 'text-success' : ($k === 'gasto' ? 'text-danger' : 'text-body');
$amountSign  = fn ($k) => $k === 'ingreso' ? '+ ' : ($k === 'gasto' ? '− ' : '');
$cats = fn ($op) => array_values(array_unique(array_filter(array_map(fn ($l) => $l->is_fee ? null : $l->category, $op->legs))));
$mainSteps = fn ($op) => count(array_filter($op->legs, fn ($l) => !$l->is_fee));
$sumIn = 0.0; $sumOut = 0.0;
foreach ($operations as $o) {
    if ($o->kind === 'ingreso') $sumIn += (float) $o->total_amount;
    if ($o->kind === 'gasto') $sumOut += (float) $o->total_amount + (float) $o->fees;
}
$total = $pager ? $pager->getTotal() : count($operations);
$curPage = $pager ? $pager->getCurrentPage() : 1;
$pages = $pager ? $pager->getPageCount() : 1;
$firstN = $total ? (($curPage - 1) * ($pager ? $pager->getPerPage() : 10)) + 1 : 0;
$lastN = $firstN ? $firstN + count($operations) - 1 : 0;
$days = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$dayLabel = function ($d) use ($days) {
    $t = strtotime($d);
    $today = date('Y-m-d');
    if ($d === $today) return 'Hoy';
    if ($d === date('Y-m-d', strtotime('-1 day'))) return 'Ayer';
    return $days[(int) date('w', $t)] . ' ' . date('d/m/Y', $t);
};
$legsTable = function ($op) use ($money) {
    ob_start(); ?>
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
    <?php return ob_get_clean();
};
?>

<!-- Resumen de la página -->
<div class="d-flex flex-wrap align-items-center gap-2 mb-2 small">
    <span class="text-muted">
        <?php if ($total > 0): ?>Mostrando <strong><?= $firstN ?>–<?= $lastN ?></strong> de <strong><?= $total ?></strong> movimientos<?php else: ?>Sin movimientos<?php endif; ?>
    </span>
    <?php if ($sumIn > 0): ?><span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Ingresos en esta página: <?= $money($sumIn) ?></span><?php endif; ?>
    <?php if ($sumOut > 0): ?><span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Gastos en esta página: <?= $money($sumOut) ?></span><?php endif; ?>
</div>

<!-- Escritorio -->
<div class="d-none d-md-block">
    <table class="table table-hover align-middle border">
        <thead class="table-light">
            <tr>
                <th style="width:120px">Fecha</th>
                <th style="width:130px">Tipo</th>
                <th>Recorrido</th>
                <th>Detalle</th>
                <th class="text-end" style="width:150px">Monto</th>
                <th class="text-center" style="width:100px">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($operations)): ?>
                <tr><td colspan="6" class="text-center text-muted py-5"><i class="fa-regular fa-folder-open fa-2x d-block mb-2"></i>No hay movimientos para los filtros seleccionados.</td></tr>
            <?php endif; ?>
            <?php foreach ($operations as $op): $n = $mainSteps($op); ?>
                <tr>
                    <td class="text-nowrap">
                        <div class="fw-semibold"><?= date('d/m/Y', strtotime($op->operation_date)) ?></div>
                        <div class="small text-muted"><?= $dayLabel($op->operation_date) ?> · #<?= (int) $op->id ?></div>
                    </td>
                    <td><?= $kindBadge($op->kind) ?><?php if ($n > 1): ?><div class="small text-muted mt-1"><?= $n ?> pasos</div><?php endif; ?></td>
                    <td><?= $route($op) ?></td>
                    <td>
                        <?php if (!empty($op->description)): ?><div><?= esc($op->description) ?></div><?php endif; ?>
                        <?php foreach ($cats($op) as $cat): ?><span class="badge bg-secondary-subtle text-secondary-emphasis me-1"><i class="fa-solid fa-tag me-1"></i><?= esc($cat) ?></span><?php endforeach; ?>
                    </td>
                    <td class="text-end fw-bold text-nowrap <?= $amountClass($op->kind) ?>">
                        <?= $amountSign($op->kind) . $money($op->total_amount) ?>
                        <?php if ($op->fees > 0): ?><div class="small fw-normal text-danger">+ <?= $money($op->fees) ?> comisión</div><?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <button class="btn btn-sm btn-outline-secondary toggle-legs" data-target="#legs-<?= (int) $op->id ?>" title="Ver pasos">
                            <i class="fa-solid fa-list"></i>
                        </button>
                        <?php if ($canEdit): ?>
                            <button class="btn btn-sm btn-primary edit-op" data-id="<?= (int) $op->id ?>" title="Modificar"><i class="fa-solid fa-pen"></i></button>
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                            <button class="btn btn-sm btn-danger delete-op" data-id="<?= (int) $op->id ?>" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr id="legs-<?= (int) $op->id ?>" class="d-none">
                    <td colspan="6" class="bg-light"><?= $legsTable($op) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Móvil -->
<div class="d-block d-md-none">
    <?php if (empty($operations)): ?>
        <div class="text-center text-muted py-5 border rounded"><i class="fa-regular fa-folder-open fa-2x d-block mb-2"></i>No hay movimientos para los filtros seleccionados.</div>
    <?php endif; ?>
    <?php $lastDay = null; ?>
    <?php foreach ($operations as $op): $n = $mainSteps($op); ?>
        <?php if ($op->operation_date !== $lastDay): $lastDay = $op->operation_date; ?>
            <div class="text-uppercase text-muted fw-semibold small mt-3 mb-1 px-1"><?= esc($dayLabel($op->operation_date)) ?></div>
        <?php endif; ?>
        <div class="card shadow-sm mb-2">
            <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <?= $kindBadge($op->kind) ?>
                        <?php if ($n > 1): ?><span class="badge bg-light text-muted border"><?= $n ?> pasos</span><?php endif; ?>
                    </div>
                    <div class="fw-bold fs-5 text-nowrap <?= $amountClass($op->kind) ?>"><?= $amountSign($op->kind) . $money($op->total_amount) ?></div>
                </div>
                <?php if (!empty($op->description)): ?><div class="mt-1 fw-semibold"><?= esc($op->description) ?></div><?php endif; ?>
                <div class="mt-1 small"><?= $route($op) ?></div>
                <div class="mt-1">
                    <?php foreach ($cats($op) as $cat): ?><span class="badge bg-secondary-subtle text-secondary-emphasis me-1"><i class="fa-solid fa-tag me-1"></i><?= esc($cat) ?></span><?php endforeach; ?>
                    <?php if ($op->fees > 0): ?><span class="badge bg-danger-subtle text-danger-emphasis">Comisión <?= $money($op->fees) ?></span><?php endif; ?>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <small class="text-muted">#<?= (int) $op->id ?></small>
                    <div>
                        <button class="btn btn-sm btn-outline-secondary toggle-legs" data-target="#mlegs-<?= (int) $op->id ?>"><i class="fa-solid fa-list"></i> Pasos</button>
                        <?php if ($canEdit): ?>
                            <button class="btn btn-sm btn-outline-primary edit-op" data-id="<?= (int) $op->id ?>" title="Modificar"><i class="fa-solid fa-pen"></i></button>
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                            <button class="btn btn-sm btn-outline-danger delete-op" data-id="<?= (int) $op->id ?>" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
                <div id="mlegs-<?= (int) $op->id ?>" class="d-none mt-2 table-responsive"><?= $legsTable($op) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-3 d-flex justify-content-center justify-content-md-end" id="pagination-links">
    <?= $pager ? $pager->links('default', 'bitacora_pagination') : '' ?>
</div>
