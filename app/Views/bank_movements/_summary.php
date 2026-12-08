<?php
/**
 * Saldos de cuentas / tarjetas e indicadores del periodo filtrado.
 * @var array $accounts, $creditCards, $debitCards, $filters
 */
$money = fn ($v) => '$' . number_format((float) $v, 2);
$last4 = function ($n) {
    $d = preg_replace('/\D/', '', (string) $n);
    return $d !== '' ? '··' . substr($d, -4) : '';
};
$fmtDate = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '';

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
$net = $periodIncome - $periodExpense;
?>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-solid fa-building-columns me-1"></i> Saldo en cuentas</div>
            <div class="fs-4 fw-bold <?= $totalAccounts < 0 ? 'text-danger' : 'text-dark' ?>"><?= $money($totalAccounts) ?></div>
            <div class="small text-muted"><?= count($accounts) ?> cuenta(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-regular fa-credit-card me-1"></i> Deuda en tarjetas de crédito</div>
            <div class="fs-4 fw-bold <?= $creditDebt > 0 ? 'text-danger' : 'text-dark' ?>"><?= $money($creditDebt) ?></div>
            <div class="small text-muted"><?= count($creditCards) ?> tarjeta(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-solid fa-arrow-down me-1 text-success"></i> Ingresos del periodo</div>
            <div class="fs-4 fw-bold text-success"><?= $money($periodIncome) ?></div>
            <div class="small text-muted"><?= esc($periodLabel) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="border rounded p-3 h-100 bg-white">
            <div class="text-muted small"><i class="fa-solid fa-arrow-up me-1 text-danger"></i> Gastos del periodo</div>
            <div class="fs-4 fw-bold text-danger"><?= $money($periodExpense) ?></div>
            <div class="small <?= $net < 0 ? 'text-danger' : 'text-success' ?>">Neto: <?= ($net < 0 ? '-' : '+') . $money(abs($net)) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="border rounded h-100 bg-white">
            <div class="px-3 py-2 border-bottom fw-semibold d-flex justify-content-between">
                <span><i class="fa-solid fa-building-columns me-1"></i> Cuentas bancarias</span>
                <span class="text-muted small align-self-center">Clic para filtrar el historial</span>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($accounts)): ?>
                    <div class="list-group-item text-muted">No hay cuentas bancarias registradas.</div>
                <?php endif; ?>
                <?php foreach ($accounts as $a): ?>
                    <a href="#" class="list-group-item list-group-item-action entity-filter-link" data-entity="account:<?= (int) $a->id ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-semibold">
                                    <?= esc($a->bankname) ?> <span class="text-muted"><?= esc($last4($a->account_number)) ?></span>
                                    <span class="badge bg-light text-secondary border ms-1"><?= esc(ucfirst((string) $a->type)) ?></span>
                                    <?php if ((int) $a->is_active !== 1): ?><span class="badge bg-secondary ms-1">Inactiva</span><?php endif; ?>
                                </div>
                                <?php foreach ($debitByAccount[$a->id] ?? [] as $dc): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle me-1 mt-1">
                                        <i class="fa-regular fa-credit-card"></i> <?= esc(ucwords((string) $dc->card_name)) ?> <?= esc($last4($dc->card_number)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                            <div class="fw-bold text-nowrap ms-2 <?= $a->balance < 0 ? 'text-danger' : 'text-dark' ?>"><?= $money($a->balance) ?></div>
                        </div>
                    </a>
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
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold"><?= esc(ucwords((string) $c->card_name)) ?> <span class="text-muted"><?= esc($last4($c->card_number)) ?></span></div>
                                <div class="small text-muted"><?= esc($c->bank_name) ?> · <?= esc(ucfirst((string) $c->card_class)) ?></div>
                            </div>
                            <div class="text-end ms-2">
                                <?php if ($c->balance < 0): ?>
                                    <div class="fw-bold text-danger text-nowrap"><?= $money(-$c->balance) ?></div>
                                    <div class="small text-muted">Deuda</div>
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
