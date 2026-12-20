<?php
/**
 * Panel del control de tarjetas de crédito.
 * @var array $cards
 * @var array $totals
 */
$money   = fn ($v) => ((float) $v < 0 ? '-' : '') . '$' . number_format(abs((float) $v), 2);
$fmt     = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
$canEdit = tienePermiso('registrar_movimiento_bancario');
$canDel  = tienePermiso('eliminar_movimiento_bancario');
$daysTxt = function ($n) {
    if ($n === null) return '';
    if ($n === 0) return 'hoy';
    if ($n === 1) return 'mañana';
    if ($n > 1) return 'en ' . $n . ' días';
    return 'hace ' . abs($n) . ($n === -1 ? ' día' : ' días');
};
$statusMap = [
    'vencido'    => ['danger', 'fa-triangle-exclamation', 'Vencido'],
    'por_vencer' => ['warning', 'fa-bell', 'Por vencer'],
    'pendiente'  => ['primary', 'fa-clock', 'Pendiente'],
    'al_dia'     => ['success', 'fa-circle-check', 'Al día'],
];
$typeMap = [
    'compra'   => ['text-danger', 'fa-cart-shopping', 'Compra'],
    'cuotas'   => ['text-danger', 'fa-layer-group', 'Compra a cuotas'],
    'comision' => ['text-danger', 'fa-percent', 'Comisión'],
    'pago'     => ['text-success', 'fa-money-bill-transfer', 'Pago'],
];
?>

<?php if (empty($cards)): ?>
    <div class="alert alert-info">
        No tienes tarjetas de crédito registradas. Agrégalas en <a href="<?= base_url('cards') ?>">Lista de Tarjetas</a> con tipo “Crédito”.
    </div>
<?php else: ?>

<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="border rounded bg-white p-3 h-100">
            <div class="small text-muted"><i class="fa-solid fa-credit-card me-1"></i> Deuda total</div>
            <div class="cc-kpi fw-bold"><?= $money($totals['debt']) ?></div>
            <div class="small text-muted"><?= (int) $totals['cards'] ?> tarjeta(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded bg-white p-3 h-100">
            <div class="small text-muted"><i class="fa-solid fa-hand-holding-dollar me-1"></i> A pagar ahora</div>
            <div class="cc-kpi fw-bold <?= $totals['due'] > 0 ? 'text-danger' : 'text-success' ?>"><?= $money($totals['due']) ?></div>
            <div class="small text-muted"><?= $totals['next_due'] ? 'Primer vencimiento: ' . $fmt($totals['next_due']) : 'Sin pagos pendientes' ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded bg-white p-3 h-100">
            <div class="small text-muted"><i class="fa-solid fa-calendar-plus me-1"></i> Próximo estado</div>
            <div class="cc-kpi fw-bold"><?= $money($totals['upcoming']) ?></div>
            <div class="small text-muted">Lo acumulado desde el último corte</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded bg-white p-3 h-100">
            <div class="small text-muted"><i class="fa-solid fa-layer-group me-1"></i> Cuotas por facturar</div>
            <?php $pendingAll = array_sum(array_map(fn ($c) => $c->pending_installments, $cards)); ?>
            <div class="cc-kpi fw-bold"><?= $money($pendingAll) ?></div>
            <div class="small text-muted">Cuotas aún no cargadas a la tarjeta</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($cards as $c): ?>
        <?php
        [$stCls, $stIcon, $stLabel] = $statusMap[$c->status] ?? ['secondary', 'fa-gear', 'Sin configurar'];
        $usedPct = ($c->limit && $c->limit > 0) ? max(0, min(100, $c->debt / $c->limit * 100)) : 0;
        $daysCut = $c->next_cut ? (int) round((strtotime($c->next_cut) - strtotime(date('Y-m-d'))) / 86400) : null;
        ?>
        <div class="col-xl-6">
            <div class="card shadow-sm h-100 text-start">
                <div class="card-header bg-white d-flex justify-content-between gap-2">
                    <div class="min-w-0">
                        <strong><?= esc(ucwords($c->name)) ?></strong>
                        <?php if ($c->last4): ?><span class="text-muted small">··<?= esc($c->last4) ?></span><?php endif; ?>
                        <?= $c->class ? '<span class="badge bg-light text-dark border ms-1 text-uppercase">' . esc($c->class) . '</span>' : '' ?>
                        <div class="small text-muted"><?= esc($c->bank) ?></div>
                    </div>
                    <?php if ($canEdit): ?>
                        <button class="btn btn-sm btn-outline-secondary cc-settings"
                                data-card="<?= $c->id ?>" data-name="<?= esc(ucwords($c->name)) ?>"
                                data-limit="<?= $c->limit !== null ? esc($c->limit) : '' ?>"
                                data-cut="<?= (int) $c->cut_day ?: '' ?>" data-pay="<?= (int) $c->pay_day ?: '' ?>">
                            <i class="fa-solid fa-gear"></i> <span class="d-none d-sm-inline">Corte y pago</span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <div class="small text-muted"><?= $c->balance > 0 ? 'Saldo a favor' : 'Deuda actual' ?></div>
                            <div class="fs-3 fw-bold <?= $c->balance > 0 ? 'text-success' : '' ?>"><?= $money($c->balance > 0 ? $c->balance : $c->debt) ?></div>
                        </div>
                        <?php if ($c->configured): ?>
                            <span class="badge text-bg-<?= $stCls ?> fs-6"><i class="fa-solid <?= $stIcon ?> me-1"></i><?= $stLabel ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($c->debt > 0): ?>
                        <div class="row g-2 mt-2 small">
                            <div class="col-6">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted">Saldo revolvente</div>
                                    <div class="fw-bold fs-6"><?= $money($c->revolving) ?></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted">Tasa cero por cargar</div>
                                    <div class="fw-bold fs-6"><?= $money($c->zero_rate) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="small text-muted mt-1">Deuda actual = revolvente <?= $money($c->revolving) ?> + tasa cero <?= $money($c->zero_rate) ?></div>
                    <?php endif; ?>

                    <?php if ($c->limit !== null): ?>
                        <div class="progress my-2" style="height:8px" title="Usado <?= number_format($usedPct, 0) ?>%">
                            <div class="progress-bar <?= $usedPct >= 90 ? 'bg-danger' : ($usedPct >= 70 ? 'bg-warning' : 'bg-primary') ?>" style="width:<?= $usedPct ?>%"></div>
                        </div>
                        <div class="small text-muted">Disponible <strong><?= $money($c->available) ?></strong> de <?= $money($c->limit) ?></div>
                    <?php endif; ?>

                    <?php if (!$c->configured): ?>
                        <div class="alert alert-warning small py-2 mt-3 mb-0">
                            Indica el día de corte y el día de pago para ver cuánto pagar y cuándo.
                            <?php if ($canEdit): ?><a href="#" class="cc-settings fw-semibold"
                                data-card="<?= $c->id ?>" data-name="<?= esc(ucwords($c->name)) ?>"
                                data-limit="<?= $c->limit !== null ? esc($c->limit) : '' ?>"
                                data-cut="<?= (int) $c->cut_day ?: '' ?>" data-pay="<?= (int) $c->pay_day ?: '' ?>">Configurar ahora</a><?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="rounded border p-2 p-md-3 mt-3 bg-<?= $stCls ?>-subtle">
                            <?php if ($c->due_now > 0): ?>
                                <div class="small">A pagar del corte del <?= $fmt($c->last_cut) ?></div>
                                <div class="fs-4 fw-bold"><?= $money($c->due_now) ?></div>
                                <div class="small">Fecha límite: <strong><?= $fmt($c->due_date) ?></strong> (<?= $daysTxt($c->days_to_due) ?>)</div>
                            <?php else: ?>
                                <div class="fw-semibold"><i class="fa-solid fa-circle-check text-success me-1"></i> Sin saldo pendiente del corte del <?= $fmt($c->last_cut) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="row g-2 mt-1 small">
                            <div class="col-6">
                                <div class="text-muted">Próximo corte</div>
                                <strong><?= $fmt($c->next_cut) ?></strong> <span class="text-muted">(<?= $daysTxt($daysCut) ?>)</span>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Llevas en este ciclo</div>
                                <strong><?= $money($c->upcoming) ?></strong>
                                <?php if ($c->cycle_cuotas > 0): ?><span class="text-muted">(incl. cuotas <?= $money($c->cycle_cuotas) ?>)</span><?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($canEdit): ?>
                        <div class="d-grid gap-2 d-sm-flex mt-3">
                            <button class="btn btn-danger flex-fill cc-buy" data-card="<?= $c->id ?>"><i class="fa-solid fa-cart-plus me-1"></i> Registrar gasto</button>
                            <button class="btn btn-success flex-fill cc-pay" data-card="<?= $c->id ?>" data-due="<?= $c->due_now ?>" data-debt="<?= $c->debt ?>"><i class="fa-solid fa-money-bill-transfer me-1"></i> Pagar tarjeta</button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($c->plans)): ?>
                        <h6 class="mt-4 mb-2"><i class="fa-solid fa-layer-group me-1 text-primary"></i> Compras a cuotas tasa 0%</h6>
                        <?php foreach ($c->plans as $pl): $pp = $pl->n > 0 ? min(100, $pl->done / $pl->n * 100) : 0; ?>
                            <div class="border rounded p-2 mb-2 <?= $pl->finished ? 'bg-light' : '' ?>">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="fw-semibold"><?= esc($pl->text) ?></div>
                                    <div class="text-nowrap"><?= $money($pl->total) ?></div>
                                </div>
                                <div class="progress my-1" style="height:6px"><div class="progress-bar bg-success" style="width:<?= $pp ?>%"></div></div>
                                <div class="d-flex justify-content-between small text-muted flex-wrap gap-1">
                                    <span>Cuotas cargadas <?= $pl->done ?> de <?= $pl->n ?></span>
                                    <?php if ($pl->finished): ?>
                                        <span class="text-success">Terminada</span>
                                    <?php elseif ($pl->next_cut): ?>
                                        <span>Falta <?= $money($pl->remaining) ?> · próxima cuota <?= $money($pl->cuota) ?>: se aplica el <?= $fmt($pl->next_applied) ?> y se carga en el corte del <?= $fmt($pl->next_cut) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($canDel): ?>
                                    <div class="text-end"><button class="btn btn-link btn-sm text-danger p-0 cc-plan-del" data-id="<?= $pl->id ?>" data-op="<?= $pl->has_op ? 1 : 0 ?>">Eliminar plan</button></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between gap-2 mt-4 mb-2">
                        <h6 class="mb-0">Movimientos (<?= count($c->recent) ?>)</h6>
                        <?php if (!empty($c->recent)): ?><a class="btn btn-outline-success btn-sm" href="<?= base_url('card-control/export?card=' . (int) $c->id) ?>"><i class="fa-solid fa-file-excel me-1"></i>Exportar a Excel</a><?php endif; ?>
                    </div>
                    <?php if (empty($c->recent)): ?>
                        <div class="small text-muted">Aún no hay movimientos en esta tarjeta.</div>
                    <?php endif; ?>
                    <div style="max-height: 460px; overflow-y: auto">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($c->recent as $r): [$tc, $ti, $tl] = $typeMap[$r->type]; ?>
                            <li class="list-group-item px-0 text-start d-flex justify-content-between gap-2">
                                <div class="min-w-0">
                                    <i class="fa-solid <?= $ti ?> <?= $tc ?> me-1"></i>
                                    <span class="fw-semibold"><?= esc($r->text ?: $tl) ?></span>
                                    <div class="small text-muted"><?= $fmt($r->date) ?> · <?= $tl ?><?= $r->cat && $r->type !== 'pago' ? ' · ' . esc($r->cat) : '' ?> · #<?= $r->op ?></div>
                                </div>
                                <div class="text-end text-nowrap">
                                    <div class="fw-bold <?= $tc ?>"><?= $r->type === 'pago' ? '+ ' : '− ' ?><?= $money($r->amount) ?></div>
                                    <?php if ($canDel): ?><button class="btn btn-link btn-sm text-danger p-0 cc-op-del" data-id="<?= $r->op ?>">Eliminar</button><?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    </div>
                    <div class="small mt-2"><a href="<?= base_url('bank-movements') ?>">Ver todo en Registros bancarios</a></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<script type="application/json" id="ccData"><?= json_encode(array_map(fn ($c) => [
    'id' => $c->id, 'name' => ucwords($c->name), 'cut' => $c->cut_day, 'pay' => $c->pay_day,
    'due' => $c->due_now, 'debt' => $c->debt,
], $cards), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
