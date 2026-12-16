<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<?php
$voided = !empty($receipt->voided_at);
$money  = fn ($n) => '$' . number_format((float) $n, 2);
$canVoid = tienePermiso('anular_recibo') && !$voided;
?>
<style>
    .rc-paper { max-width: 800px; margin: 0 auto; background: #fff; border: 1px solid #ced4da; padding: 2rem; position: relative; }
    .rc-paper h2 { font-weight: 800; letter-spacing: .03em; }
    .rc-paper table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
    .rc-paper th, .rc-paper td { border: 1px solid #212529; padding: .4rem .6rem; }
    .rc-paper th { background: #f1f3f5; text-transform: uppercase; font-size: .8rem; }
    .rc-box { border: 2px solid #212529; padding: .5rem 1rem; min-width: 220px; text-align: right; font-weight: 700; font-size: 1.3rem; }
    .rc-void { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-20deg); font-size: 4rem; font-weight: 800; color: rgba(220,53,69,.35); border: 6px solid rgba(220,53,69,.35); padding: 0 1.5rem; pointer-events: none; }
    @media (max-width: 575.98px) { .rc-paper { padding: 1rem; } .rc-void { font-size: 2.5rem; } }
    @media print {
        #layoutSidenav_nav, .sb-topnav, nav.sb-topnav, footer, .no-print, #sbBackdrop { display: none !important; }
        #layoutSidenav_content { margin: 0 !important; padding: 0 !important; }
        .rc-paper { border: 0; max-width: none; }
    }
</style>

<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3 no-print">
        <a href="/receipts" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Recibos</a>
        <div class="d-flex gap-2">
            <?php if (tienePermiso('crear_recibo')): ?><a href="/receipts/new" class="btn btn-outline-success btn-sm">Nuevo recibo</a><?php endif; ?>
            <?php if (tienePermiso('editar_recibo')): ?><a href="/receipts/<?= (int) $receipt->id ?>/edit" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-pen me-1"></i>Editar</a><?php endif; ?>
            <?php if ($canVoid): ?><button class="btn btn-outline-danger btn-sm" id="rcVoid">Anular</button><?php endif; ?>
            <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Imprimir</button>
        </div>
    </div>

    <div class="rc-paper">
        <?php if ($voided): ?><div class="rc-void">ANULADO</div><?php endif; ?>
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <h2 class="mb-0">RECIBO # <?= esc(\App\Models\ReceiptModel::code($receipt)) ?></h2>
        </div>
        <p class="mt-3 mb-1"><b>FECHA:</b> <?= esc(\App\Models\ReceiptModel::longDate($receipt->receipt_date)) ?></p>
        <p class="mb-3"><b>NOMBRE:</b> <?= esc($receipt->client_name) ?></p>
        <p>Yo, <?= esc($issuer) ?>. Recibo la cantidad de <b><?= $money($receipt->total) ?></b> en concepto de:</p>

        <table>
            <thead><tr><th>Cant.</th><th>Concepto</th><th class="text-end">Valor</th><th class="text-end">Sub. total</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= rtrim(rtrim(number_format((float) $it->quantity, 2, '.', ''), '0'), '.') ?></td>
                    <td><?= nl2br(esc($it->concept)) ?></td>
                    <td class="text-end"><?= $money($it->unit_price) ?></td>
                    <td class="text-end"><?= $money($it->subtotal) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="d-flex justify-content-end"><div class="rc-box">TOTAL <?= $money($receipt->total) ?></div></div>
        <?php if ($voided): ?>
            <p class="text-danger mt-3 mb-0 small">Anulado el <?= esc(date('d/m/Y H:i', strtotime($receipt->voided_at))) ?><?= $receipt->void_reason ? ': ' . esc($receipt->void_reason) : '' ?></p>
        <?php endif; ?>
    </div>
</div>

<?php if ($canVoid): ?>
<script>
document.getElementById('rcVoid').onclick = async () => {
    const r = await Swal.fire({title: 'Anular recibo', input: 'text', inputLabel: 'Motivo (opcional)', showCancelButton: true, confirmButtonText: 'Anular', confirmButtonColor: '#dc3545', cancelButtonText: 'Cancelar'});
    if (!r.isConfirmed) return;
    const h = {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
    const ch = document.querySelector('meta[name="csrf-header"]')?.content, ct = document.querySelector('meta[name="csrf-token"]')?.content;
    if (ch && ct) h[ch] = ct;
    const j = await (await fetch('/receipts/void', {method: 'POST', headers: h, body: JSON.stringify({id: <?= (int) $receipt->id ?>, reason: r.value || ''})})).json();
    if (j.status === 'success') location.reload(); else Swal.fire({icon: 'error', title: j.message});
};
</script>
<?php endif; ?>
<?= $this->endSection() ?>
