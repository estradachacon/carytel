<?php
/**
 * Saldos de cuentas (con sus controles), tarjetas, intereses, metas e indicadores del periodo.
 * @var array $accounts, $creditCards, $debitCards, $filters
 */
$money = fn ($v) => '$' . number_format((float) $v, 2);
$last4 = function ($n) {
    $d = preg_replace('/\D/', '', (string) $n);
    return $d !== '' ? '··' . substr($d, -4) : '';
};
$fmtDate   = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '';
$meses     = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$monthName = fn ($ym) => $meses[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
$canCreate = tienePermiso('registrar_movimiento_bancario');

$periodLabel = ($filters['date_from'] || $filters['date_to'])
    ? trim(($filters['date_from'] ? $fmtDate($filters['date_from']) : 'inicio') . ' – ' . ($filters['date_to'] ? $fmtDate($filters['date_to']) : 'hoy'))
    : 'todo el historial';

$debitByAccount = [];
foreach ($debitCards as $dc) {
    if ($dc->bank_account_id) {
        $debitByAccount[$dc->bank_account_id][] = $dc;
    }
}
$unlinked = array_filter($debitCards, fn ($dc) => !$dc->bank_account_id);
$net      = $periodIncome - $periodExpense;
$special  = array_filter($accounts, fn ($a) => $a->interest || $a->goal);
?>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-solid fa-building-columns me-1"></i> Saldo en cuentas</div>
            <div class="bm-kpi fw-bold <?= $totalAccounts < 0 ? 'text-danger' : 'text-dark' ?>"><?= $money($totalAccounts) ?></div>
            <div class="small text-muted"><?= count($accounts) ?> cuenta(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-regular fa-credit-card me-1"></i> Deuda en tarjetas de crédito</div>
            <div class="bm-kpi fw-bold <?= $creditDebt > 0 ? 'text-danger' : 'text-dark' ?>"><?= $money($creditDebt) ?></div>
            <div class="small text-muted"><?= count($creditCards) ?> tarjeta(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-solid fa-arrow-down me-1 text-success"></i> Ingresos del periodo</div>
            <div class="bm-kpi fw-bold text-success"><?= $money($periodIncome) ?></div>
            <div class="small text-muted"><?= esc($periodLabel) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-solid fa-arrow-up me-1 text-danger"></i> Gastos del periodo</div>
            <div class="bm-kpi fw-bold text-danger"><?= $money($periodExpense) ?></div>
            <div class="small <?= $net < 0 ? 'text-danger' : 'text-success' ?>">Neto: <?= ($net < 0 ? '-' : '+') . $money(abs($net)) ?></div>
        </div>
    </div>
</div>

<?php if (!empty($special)): ?>
<div class="row g-3 mb-3">
    <?php foreach ($special as $a): ?>
        <?php if ($a->interest): ?>
            <?php $cur = $a->interest['current']; $prev = $a->interest['previous']; ?>
            <div class="col-lg-5">
                <div class="border rounded bg-white h-100">
                    <div class="px-3 py-2 border-bottom fw-semibold d-flex justify-content-between">
                        <span><i class="fa-solid fa-percent me-1 text-success"></i> Interés · <?= esc($a->bankname) ?></span>
                        <span class="badge bg-success-subtle text-success-emphasis"><?= rtrim(rtrim(number_format((float) $a->interest_rate, 3), '0'), '.') ?>% anual</span>
                    </div>
                    <div class="p-3">
                        <div class="small text-muted mb-1">Mes en curso · <?= $monthName($cur['month']) ?></div>
                        <div class="d-flex justify-content-between">
                            <span>Acumulado al <?= date('d/m') ?></span><strong><?= $money($cur['accrued']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Estimado al cierre (<?= $fmtDate($cur['last']) ?>)</span><strong class="text-success"><?= $money($cur['projected']) ?></strong>
                        </div>
                        <div class="small text-muted">Si el saldo no cambia el resto del mes.</div>

                        <hr class="my-2">
                        <div class="small text-muted mb-1">Mes anterior · <?= $monthName($prev['month']) ?></div>
                        <div class="d-flex justify-content-between">
                            <span>Interés calculado</span><strong><?= $money($prev['projected']) ?></strong>
                        </div>
                        <?php if ($prev['registered'] !== null): ?>
                            <?php $diff = round($prev['registered'] - $prev['projected'], 2); ?>
                            <div class="d-flex justify-content-between">
                                <span><i class="fa-solid fa-check text-success"></i> Registrado</span><strong><?= $money($prev['registered']) ?></strong>
                            </div>
                            <?php if (abs($diff) >= 0.01): ?>
                                <div class="small text-muted">Diferencia con el cálculo: <?= ($diff > 0 ? '+' : '-') . $money(abs($diff)) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="d-flex justify-content-between mt-1">
                                <span class="badge bg-warning text-dark">Pendiente de registrar</span>
                                <?php if ($canCreate && $prev['projected'] > 0): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success bm-register-interest"
                                        data-account="account:<?= (int) $a->id ?>"
                                        data-amount="<?= number_format($prev['projected'], 2, '.', '') ?>"
                                        data-date="<?= esc($prev['last']) ?>"
                                        data-month="<?= esc($monthName($prev['month'])) ?>">
                                        <i class="fa-solid fa-plus"></i> Registrar interés
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-2 text-end">
                            <button type="button" class="btn btn-sm btn-link p-0 bm-interest-detail" data-account="<?= (int) $a->id ?>" data-month="<?= esc($cur['month']) ?>">
                                Ver cálculo día por día
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($a->goal): ?>
            <?php
            $goal     = (float) $a->goal_amount;
            $pct      = $goal > 0 ? max(0, min(100, $a->balance / $goal * 100)) : 0;
            $next     = null;
            foreach ($a->goal['milestones'] as $m) {
                if (!$m['reached']) { $next = $m; break; }
            }
            $canProject = (float) $a->contribution_amount > 0 || ((int) $a->earns_interest === 1 && (float) $a->interest_rate > 0);
            ?>
            <div class="col-lg-7">
                <div class="border rounded bg-white h-100">
                    <div class="px-3 py-2 border-bottom fw-semibold d-flex justify-content-between">
                        <span><i class="fa-solid fa-house me-1 text-primary"></i> Meta de ahorro · <?= esc($a->bankname) ?></span>
                        <a href="<?= base_url('bank-accounts/edit/' . $a->id) ?>" class="small fw-normal">Configurar</a>
                    </div>
                    <div class="p-3">
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <div>
                                <span class="fs-5 fw-bold"><?= $money($a->balance) ?></span>
                                <span class="text-muted">de <?= $money($goal) ?></span>
                            </div>
                            <span class="fw-semibold"><?= number_format($pct, 1) ?>%</span>
                        </div>
                        <div class="progress mb-2" style="height: 10px;">
                            <div class="progress-bar bg-primary" style="width: <?= $pct ?>%"></div>
                        </div>
                        <div class="small text-muted mb-2">
                            Aporte por quincena: <strong><?= $money($a->contribution_amount) ?></strong>
                            (días 15 y último de cada mes)<?= (int) $a->earns_interest === 1 ? ', más interés capitalizado cada mes' : '' ?>.
                            <?php if ($a->goal['pending'] > 0): ?>
                                Saldo actual de la cuenta. Falta registrar <?= $money($a->goal['pending']) ?> de interés (con él serían <?= $money($a->goal['start']) ?>); las fechas estimadas ya lo cuentan.
                            <?php endif; ?>
                        </div>

                        <?php if (!$canProject): ?>
                            <div class="alert alert-warning small py-2 mb-0">Configura el aporte por quincena para estimar las fechas.</div>
                        <?php else: ?>
                            <table class="table table-sm mb-0 align-middle">
                                <thead><tr><th>Meta</th><th>Fecha estimada</th><th class="text-end">Falta</th></tr></thead>
                                <tbody>
                                    <?php foreach ($a->goal['milestones'] as $m): ?>
                                        <tr class="<?= $m['reached'] ? 'text-success' : ($next && $m['amount'] == $next['amount'] ? 'fw-semibold' : '') ?>">
                                            <td><?= $money($m['amount']) ?></td>
                                            <?php if ($m['reached']): ?>
                                                <td><i class="fa-solid fa-circle-check"></i> Alcanzada</td>
                                                <td class="text-end">—</td>
                                            <?php elseif ($m['date']): ?>
                                                <td><?= $fmtDate($m['date']) ?></td>
                                                <td class="text-end text-nowrap"><?= $m['quincenas'] ?> quincena(s) · <?= number_format($m['months'], 1) ?> meses</td>
                                            <?php else: ?>
                                                <td colspan="2" class="text-muted">Más de 60 años con el aporte actual</td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="border rounded h-100 bg-white">
            <div class="px-3 py-2 border-bottom fw-semibold d-flex justify-content-between">
                <span><i class="fa-solid fa-building-columns me-1"></i> Cuentas bancarias y controles</span>
                <span class="text-muted small align-self-center">Clic en un nombre para filtrar el historial</span>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($accounts)): ?>
                    <div class="list-group-item text-muted">No hay cuentas bancarias registradas.</div>
                <?php endif; ?>
                <?php foreach ($accounts as $a): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <a href="#" class="fw-semibold text-decoration-none text-dark entity-filter-link" data-entity="account:<?= (int) $a->id ?>">
                                    <?= esc($a->bankname) ?> <span class="text-muted"><?= esc($last4($a->account_number)) ?></span>
                                </a>
                                <span class="badge bg-light text-secondary border ms-1"><?= esc(ucfirst((string) $a->type)) ?></span>
                                <?php if ((int) $a->earns_interest === 1): ?><span class="badge bg-success-subtle text-success-emphasis ms-1"><i class="fa-solid fa-percent"></i> Interés</span><?php endif; ?>
                                <?php if ((int) $a->is_active !== 1): ?><span class="badge bg-secondary ms-1">Inactiva</span><?php endif; ?>
                                <div>
                                    <?php foreach ($debitByAccount[$a->id] ?? [] as $dc): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle me-1 mt-1">
                                            <i class="fa-regular fa-credit-card"></i> <?= esc(ucwords((string) $dc->card_name)) ?> <?= esc($last4($dc->card_number)) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="text-end ms-2">
                                <div class="fw-bold text-nowrap <?= $a->balance < 0 ? 'text-danger' : 'text-dark' ?>"><?= $money($a->balance) ?></div>
                                <?php if ($canCreate): ?>
                                    <div class="btn-group btn-group-sm mt-1">
                                        <button type="button" class="btn btn-outline-secondary bm-manage-funds" data-account="<?= (int) $a->id ?>" title="Administrar controles">
                                            <i class="fa-solid fa-layer-group"></i> Controles
                                        </button>
                                        <?php if (!empty($a->funds)): ?>
                                            <button type="button" class="btn btn-outline-warning bm-open-reparto" data-account="<?= (int) $a->id ?>" title="Repartir entre controles">
                                                <i class="fa-solid fa-shuffle"></i> Repartir
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($a->funds)): ?>
                            <div class="mt-2 ps-3 border-start">
                                <?php foreach ($a->funds as $fu): ?>
                                    <div class="d-flex justify-content-between small py-1">
                                        <a href="#" class="text-decoration-none entity-filter-link" data-entity="fund:<?= (int) $fu->id ?>">
                                            <i class="fa-solid fa-folder text-warning me-1"></i><?= esc($fu->name) ?>
                                            <?php if ((int) $fu->is_active !== 1): ?><span class="badge bg-secondary">archivado</span><?php endif; ?>
                                        </a>
                                        <span class="fw-semibold <?= $fu->balance < 0 ? 'text-danger' : '' ?>"><?= $money($fu->balance) ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <div class="d-flex justify-content-between small py-1 text-muted border-top">
                                    <span><i class="fa-regular fa-folder me-1   "></i>Sin asignar</span>
                                    <span class="fw-semibold <?= $a->unassigned < 0 ? 'text-danger' : '' ?>"><?= $money($a->unassigned) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="border rounded bg-white mb-3">
            <div class="px-3 py-2 border-bottom fw-semibold"><i class="fa-regular fa-credit-card me-1"></i> Tarjetas de crédito</div>
            <div class="list-group list-group-flush">
                <?php if (empty($creditCards)): ?>
                    <div class="list-group-item text-muted">No hay tarjetas de crédito registradas.</div>
                <?php endif; ?>
                <?php foreach ($creditCards as $c): ?>
                    <a href="#" class="list-group-item list-group-item-action entity-filter-link" data-entity="card:<?= (int) $c->id ?>">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="fw-semibold"><?= esc(ucwords((string) $c->card_name)) ?> <span class="text-muted"><?= esc($last4($c->card_number)) ?></span></div>
                                <div class="small text-muted"><?= esc($c->bank_name) ?> · <?= esc(ucfirst((string) $c->card_class)) ?></div>
                            </div>
                            <div class="text-end ms-2">
                                <?php if ($c->balance < 0): ?>
                                    <div class="fw-bold text-danger text-nowrap"><?= $money(-$c->balance) ?></div>
                                    <div class="small text-muted">Deuda actual</div>
                                    <div class="small text-muted text-nowrap">Revolvente <?= $money($c->revolving ?? -$c->balance) ?></div>
                                    <?php if (($c->zero_rate ?? 0) > 0): ?><div class="small text-muted text-nowrap">+ Tasa cero <?= $money($c->zero_rate) ?></div><?php endif; ?>
                                <?php elseif ($c->balance > 0): ?>
                                    <div class="fw-bold text-success text-nowrap"><?= $money($c->balance) ?></div>
                                    <div class="small text-muted">Saldo a favor</div>
                                <?php else: ?>
                                    <div class="fw-bold text-nowrap"><?= $money(0) ?></div>
                                    <div class="small text-muted">Sin deuda</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($unlinked)): ?>
            <div class="alert alert-warning small mb-0">
                <i class="fa-solid fa-link-slash me-1"></i>
                Tarjetas de débito sin cuenta asociada:
                <?php foreach ($unlinked as $dc): ?>
                    <a href="<?= base_url('cards/edit/' . $dc->id) ?>" class="alert-link"><?= esc(ucwords((string) $dc->card_name)) ?></a><?= $dc !== end($unlinked) ? ',' : '.' ?>
                <?php endforeach; ?>
                Asócialas desde la edición de la tarjeta para poder usarlas en movimientos.
            </div>
        <?php endif; ?>
    </div>
</div>
