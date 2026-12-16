<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<?php $money = fn ($n) => '$' . number_format((float) $n, 2); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <h4 class="mb-0"><i class="fa-solid fa-receipt me-2"></i>Recibos</h4>
        <?php if (tienePermiso('crear_recibo')): ?><a href="/receipts/new" class="btn btn-success btn-sm"><i class="fa-solid fa-plus me-1"></i>Nuevo recibo</a><?php endif; ?>
    </div>

    <form class="row g-2 mb-3" method="get">
        <div class="col-6 col-md-2">
            <select name="year" class="form-select" onchange="this.form.submit()">
                <?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= (string) $y === $year ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
                <option value="all" <?= $year === 'all' ? 'selected' : '' ?>>Todos los años</option>
            </select>
        </div>
        <div class="col-6 col-md-6">
            <input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cliente, número o concepto">
        </div>
        <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Buscar</button></div>
    </form>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Total recibido</div><div class="fs-4 fw-bold text-success"><?= $money($kpi->total) ?></div></div></div></div>
        <div class="col-6 col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Recibos</div><div class="fs-4 fw-bold"><?= (int) $kpi->n ?></div></div></div></div>
        <div class="col-6 col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Clientes</div><div class="fs-4 fw-bold"><?= (int) $kpi->clients ?></div></div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Recibo</th><th>Fecha</th><th>Cliente</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($receipts as $r): $v = !empty($r->voided_at); ?>
                            <tr class="<?= $v ? 'text-decoration-line-through text-muted' : '' ?>" style="cursor:pointer" onclick="location.href='/receipts/<?= (int) $r->id ?>'">
                                <td><a href="/receipts/<?= (int) $r->id ?>"><?= esc(\App\Models\ReceiptModel::code($r)) ?></a><?= $v ? ' <span class="badge bg-danger">Anulado</span>' : '' ?></td>
                                <td><?= esc(date('d/m/Y', strtotime($r->receipt_date))) ?></td>
                                <td><?= esc($r->client_name) ?></td>
                                <td class="text-end"><?= $money($r->total) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$receipts): ?><tr><td colspan="4" class="text-center text-muted py-4">Sin recibos.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-transparent"><?= $pager->links() ?></div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Quién ha pagado</div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($byClient as $c): ?>
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <a href="?year=<?= esc($year) ?>&q=<?= urlencode($c->client_name) ?>" class="text-decoration-none"><?= esc($c->client_name) ?><div class="small text-muted"><?= (int) $c->n ?> recibo(s) · último <?= esc(date('d/m/Y', strtotime($c->last_date))) ?></div></a>
                            <b><?= $money($c->total) ?></b>
                        </li>
                    <?php endforeach; ?>
                    <?php if (!$byClient): ?><li class="list-group-item text-muted">Sin datos.</li><?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
