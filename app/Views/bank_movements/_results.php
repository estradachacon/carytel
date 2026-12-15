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
$sumIn = 0.0; $sumOut = 0.0; $sumOutOnly = 0.0; $sumMoved = 0.0; $sumFees = 0.0;
foreach ($operations as $o) {
    $sumFees += (float) $o->fees;
    if ($o->kind === 'ingreso') $sumIn += (float) $o->total_amount;
    elseif ($o->kind === 'gasto') { $sumOut += (float) $o->total_amount + (float) $o->fees; $sumOutOnly += (float) $o->total_amount; }
    else $sumMoved += (float) $o->total_amount;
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

<style>
    .bm-sheet-wrap { overflow: auto; max-height: calc(100vh - 160px); min-height: 460px; border: 1px solid #c8ccd0; background: #fff; }
    .bm-grid { border-collapse: separate; border-spacing: 0; width: 100%; font-size: .86rem; font-variant-numeric: tabular-nums; }
    .bm-grid th, .bm-grid td { padding: .3rem .6rem; border-right: 1px solid #e1e4e8; border-bottom: 1px solid #e1e4e8; white-space: nowrap; line-height: 1.35; }
    .bm-grid thead th { position: sticky; top: 0; z-index: 2; background: #1f4e78; color: #fff; font-weight: 600; border-color: #3a6b94; }
    .bm-grid tfoot td { position: sticky; bottom: 0; background: #eef1f4; font-weight: 700; border-top: 2px solid #9aa3ab; }
    .bm-grid tbody tr.bm-row:nth-child(4n+1) td { background: #f7f9fb; }
    .bm-grid tbody tr.bm-row:hover td { background: #e8f1fb; }
    .bm-grid .num { text-align: right; font-family: Consolas, 'Courier New', monospace; }
    .bm-grid td.t { max-width: 150px; overflow: hidden; text-overflow: ellipsis; cursor: pointer; }
    .bm-grid td.t.cat { max-width: 90px; }
    .bm-grid td.t.open { white-space: normal; max-width: 380px; min-width: 200px; overflow: visible; word-break: break-word; background: #fffbe6 !important; }
    .bm-grid td.bal { font-weight: 600; background: #f3f6f9; }
    .bm-grid .c-id { width: 48px; text-align: right; }
    .bm-grid .c-date { width: 86px; }
    .bm-grid .c-act { width: 86px; text-align: center; padding: .1rem .25rem; }
    .bm-kind { font-weight: 600; font-size: .75rem; padding: .05rem .4rem; border-radius: 3px; }
    .bm-k-ingreso { background: #d1e7dd; color: #0f5132; } .bm-k-gasto { background: #f8d7da; color: #842029; }
    .bm-k-transferencia { background: #cfe2ff; color: #084298; } .bm-k-multiple { background: #fff3cd; color: #664d03; }
    .bm-k-reparto { background: #cff4fc; color: #055160; }
    .bm-ic { border: 0; background: transparent; padding: .1rem .3rem; color: #495057; border-radius: 3px; }
    .bm-ic:hover { background: #dde3e9; }
    .bm-detail > td { background: #f1f4f7; padding: .5rem .75rem; white-space: normal; }
</style>

<!-- Resumen de la página -->
<div class="d-flex flex-wrap align-items-center gap-2 mb-2 small">
    <span class="text-muted">
        <?php if ($total > 0): ?>Mostrando <strong><?= $firstN ?>–<?= $lastN ?></strong> de <strong><?= $total ?></strong> movimientos<?php else: ?>Sin movimientos<?php endif; ?>
    </span>
    <?php if ($sumIn > 0): ?><span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Ingresos en esta página: <?= $money($sumIn) ?></span><?php endif; ?>
    <?php if ($sumOut > 0): ?><span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Gastos en esta página: <?= $money($sumOut) ?></span><?php endif; ?>
</div>

<!-- Escritorio: hoja tipo Excel -->
<div class="d-none d-md-block bm-sheet-wrap">
    <table class="bm-grid">
        <thead>
            <tr>
                <th class="c-id">#</th>
                <th class="c-date">Fecha</th>
                <th class="c-kind">Tipo</th>
                <th>Origen</th>
                <th>Destino</th>
                <th>Categoría</th>
                <th>Descripción</th>
                <th class="num">Ingreso</th>
                <th class="num">Gasto</th>
                <th class="num">Transferido</th>
                <th class="num">Comisión</th>
                <th class="num">Saldo</th>
                <th class="c-act"></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($operations)): ?>
                <tr><td colspan="13" class="text-center text-muted py-5">No hay movimientos para los filtros seleccionados.</td></tr>
            <?php endif; ?>
            <?php foreach ($operations as $op):
                $amt = (float) $op->total_amount;
                $isIn = $op->kind === 'ingreso'; $isOut = $op->kind === 'gasto';
            ?>
                <tr class="bm-row">
                    <td class="c-id text-muted"><?= (int) $op->id ?></td>
                    <td class="c-date"><?= date('d/m/Y', strtotime($op->operation_date)) ?></td>
                    <td class="c-kind"><span class="bm-kind bm-k-<?= esc($op->kind) ?>"><?= esc(ucfirst($op->kind)) ?></span><?php if ($op->steps > 1): ?> <span class="text-muted small">·<?= (int) $op->steps ?></span><?php endif; ?></td>
                    <td class="t" title="Clic para expandir"><?= esc($op->origin) ?></td>
                    <td class="t" title="Clic para expandir"><?= esc($op->dest) ?></td>
                    <td class="t cat" title="Clic para expandir"><?= esc(implode(", ", $op->cats)) ?></td>
                    <td class="t" title="<?= esc($op->description ?? '') ?>"><?= esc($op->description ?? '') ?></td>
                    <td class="num text-success"><?= $isIn ? number_format($amt, 2) : '' ?></td>
                    <td class="num text-danger"><?= $isOut ? number_format($amt, 2) : '' ?></td>
                    <td class="num"><?= (!$isIn && !$isOut) ? number_format($amt, 2) : '' ?></td>
                    <td class="num text-danger"><?= $op->fees > 0 ? number_format($op->fees, 2) : '' ?></td>
                    <td class="num bal <?= ($op->balance ?? 0) < 0 ? 'text-danger' : '' ?>"><?= $op->balance !== null ? number_format($op->balance, 2) : '' ?></td>
                    <td class="c-act text-nowrap">
                        <button class="bm-ic toggle-legs" data-target="#legs-<?= (int) $op->id ?>" title="Ver recorrido y pasos"><i class="fa-solid fa-list"></i></button>
                        <?php if ($canEdit): ?><button class="bm-ic edit-op" data-id="<?= (int) $op->id ?>" title="Modificar"><i class="fa-solid fa-pen"></i></button><?php endif; ?>
                        <?php if ($canDelete): ?><button class="bm-ic text-danger delete-op" data-id="<?= (int) $op->id ?>" title="Eliminar"><i class="fa-solid fa-trash"></i></button><?php endif; ?>
                    </td>
                </tr>
                <tr id="legs-<?= (int) $op->id ?>" class="d-none bm-detail">
                    <td colspan="13">
                        <div class="mb-2 small"><strong>Recorrido:</strong> <?= $route($op) ?></div>
                        <?= $legsTable($op) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <?php if (!empty($operations)): ?>
        <tfoot>
            <tr>
                <td colspan="7" class="text-end">Totales de esta página</td>
                <td class="num text-success"><?= number_format($sumIn, 2) ?></td>
                <td class="num text-danger"><?= number_format($sumOutOnly, 2) ?></td>
                <td class="num"><?= number_format($sumMoved, 2) ?></td>
                <td class="num text-danger"><?= number_format($sumFees, 2) ?></td>
                <td class="num"><?= number_format((float) (end($operations)->balance ?? 0), 2) ?></td>
                <td></td>
            </tr>
        </tfoot>
        <?php endif; ?>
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
