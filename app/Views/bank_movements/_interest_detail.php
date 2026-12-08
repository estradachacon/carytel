<?php
/**
 * Interés de un mes día por día.
 * @var object $account
 * @var string $label
 * @var array  $calc   resultado de SavingsCalculator::month()
 */
$money     = fn ($v, $dec = 2) => '$' . number_format((float) $v, $dec);
$meses     = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$ym        = $calc['month'];
$prevYm    = date('Y-m', strtotime($ym . '-01 -1 month'));
$nextYm    = date('Y-m', strtotime($ym . '-01 +1 month'));
$rate      = rtrim(rtrim(number_format($calc['rate'], 3), '0'), '.');
$running   = 0.0;
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <button type="button" class="btn btn-sm btn-outline-secondary bm-interest-nav" data-account="<?= (int) $account->id ?>" data-month="<?= $prevYm ?>">
        <i class="fa-solid fa-chevron-left"></i>
    </button>
    <div class="text-center">
        <div class="fw-semibold"><?= ucfirst($meses[(int) substr($ym, 5, 2)]) . ' ' . substr($ym, 0, 4) ?></div>
        <div class="small text-muted"><?= esc($label) ?> · <?= $rate ?>% anual · saldo × <?= $rate ?>% ÷ 365</div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary bm-interest-nav" data-account="<?= (int) $account->id ?>" data-month="<?= $nextYm ?>">
        <i class="fa-solid fa-chevron-right"></i>
    </button>
</div>

<div class="row g-2 mb-2 small">
    <div class="col-4"><div class="border rounded p-2"><div class="text-muted">Acumulado a hoy</div><strong><?= $money($calc['accrued']) ?></strong></div></div>
    <div class="col-4"><div class="border rounded p-2"><div class="text-muted"><?= $calc['closed'] ? 'Total del mes' : 'Estimado al cierre' ?></div><strong class="text-success"><?= $money($calc['projected']) ?></strong></div></div>
    <div class="col-4"><div class="border rounded p-2"><div class="text-muted">Registrado</div><strong><?= $calc['registered'] !== null ? $money($calc['registered']) : '—' ?></strong></div></div>
</div>

<div class="table-responsive" style="max-height: 55vh;">
    <table class="table table-sm table-striped mb-0">
        <thead class="table-light" style="position: sticky; top: 0;">
            <tr><th>Día</th><th class="text-end">Saldo al cierre</th><th class="text-end">Interés del día</th><th class="text-end">Acumulado</th></tr>
        </thead>
        <tbody>
            <?php foreach ($calc['days'] as $d): ?>
                <?php $running += $d['interest']; ?>
                <tr class="<?= $d['future'] ? 'text-muted fst-italic' : '' ?>">
                    <td><?= date('d/m', strtotime($d['date'])) ?><?= $d['future'] ? ' <small>(estimado)</small>' : '' ?></td>
                    <td class="text-end"><?= $money($d['balance']) ?></td>
                    <td class="text-end"><?= $money($d['interest'], 4) ?></td>
                    <td class="text-end"><?= $money($running, 4) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="small text-muted mt-2">
    El interés se acumula sin redondear y se redondea al total del mes. Se capitaliza con fecha <?= date('d/m/Y', strtotime($calc['last'])) ?>.
    Registra la capitalización como ingreso con categoría "Intereses" para que el cálculo la reconozca.
</div>
