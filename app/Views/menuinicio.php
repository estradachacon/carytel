<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<?php
$money = fn ($v) => ($v < 0 ? '-' : '') . '$' . number_format(abs((float) $v), 2);
$fmtDate = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '';
?>

<div class="dash-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-0 text-start" style="color:#0f172a">Hola, <?= esc(session('user_name')) ?> 👋</h1>
        <div class="text-muted small"><?= $finance ? 'Así van tus cuentas hoy, ' . date('d/m/Y') : 'Selecciona una opción del menú lateral para comenzar.' ?></div>
    </div>
</div>

<?php if ($finance): ?>
<style>
    .dash-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; text-align:left; color:#0f172a; }
    .dash-between { display:flex; align-items:center; justify-content:space-between !important; width:100%; gap:.5rem; }
    .dash-head { text-align:left; color:#0f172a; }
    .dash-kpi { color:inherit; font-size:clamp(1.15rem, 4.6vw, 1.7rem); font-weight:800; line-height:1.15; letter-spacing:-.3px; word-break:break-word; }
    .dash-kpi-label { font-size:.78rem; color:#64748b; font-weight:600; }
    .dash-ico { width:34px; height:34px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; color:#fff; font-size:.85rem; flex-shrink:0; }
    .dash-act { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.35rem; padding:.9rem .5rem; border-radius:14px; color:#fff !important; text-decoration:none !important; font-weight:700; font-size:.88rem; text-align:center; transition:transform .15s ease, box-shadow .15s ease; }
    .dash-act i { font-size:1.25rem; }
    .dash-act:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(0,0,0,.18); }
    .dash-chart { position:relative; height:240px; }
    .dash-chart-sm { position:relative; height:220px; }
    .dash-title { font-weight:700; font-size:.95rem; }
    .dash-bar { height:10px; border-radius:6px; background:#e2e8f0; overflow:hidden; }
    .dash-bar > span { display:block; height:100%; background:linear-gradient(90deg,#1a56db,#0ea5e9); border-radius:6px; }
    .dash-row { display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.55rem 0; border-bottom:1px solid #f1f5f9; }
    .dash-row:last-child { border-bottom:0; }
    .dash-empty { color:#94a3b8; font-size:.85rem; text-align:center; padding:2.5rem 1rem; }
</style>

<!-- Acciones rápidas -->
<div class="row g-2 mb-3">
    <?php if ($finance['canCreate']): ?>
        <div class="col-4 col-md-3 col-xl-2">
            <a href="<?= base_url('bank-movements?nuevo=gasto') ?>" class="dash-act" style="background:linear-gradient(135deg,#dc3545,#f0657a)">
                <i class="fa-solid fa-arrow-up"></i> Gasto
            </a>
        </div>
        <div class="col-4 col-md-3 col-xl-2">
            <a href="<?= base_url('bank-movements?nuevo=ingreso') ?>" class="dash-act" style="background:linear-gradient(135deg,#198754,#34c38f)">
                <i class="fa-solid fa-arrow-down"></i> Ingreso
            </a>
        </div>
        <div class="col-4 col-md-3 col-xl-2">
            <a href="<?= base_url('bank-movements?nuevo=transferencia') ?>" class="dash-act" style="background:linear-gradient(135deg,#1a56db,#0ea5e9)">
                <i class="fa-solid fa-right-left"></i> Transferir
            </a>
        </div>
    <?php endif; ?>
    <div class="col-12 col-md-3 col-xl-2">
        <a href="<?= base_url('bank-movements') ?>" class="dash-act flex-md-column flex-row" style="background:#0f172a">
            <i class="fa-solid fa-list-check"></i> Ver mis registros
        </a>
    </div>
</div>

<!-- Interés pendiente -->
<?php foreach ($finance['pendingInterest'] as $pi): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
        <span><i class="fa-solid fa-percent me-1"></i> Interés de <strong><?= esc($pi['month']) ?></strong> en <?= esc($pi['account']) ?>: <strong><?= $money($pi['amount']) ?></strong> pendiente de registrar.</span>
        <a href="<?= base_url('bank-movements') ?>" class="btn btn-sm btn-warning">Registrarlo</a>
    </div>
<?php endforeach; ?>

<!-- Valores rápidos -->
<?php
$net = $finance['monthIn'] - $finance['monthOut'];
$diffOut = $finance['monthOut'] - $finance['prevOut'];
?>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="dash-card p-3 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="dash-ico" style="background:#1a56db"><i class="fa-solid fa-building-columns"></i></span>
                <span class="dash-kpi-label">Saldo en cuentas</span>
            </div>
            <div class="dash-kpi <?= $finance['total'] < 0 ? 'text-danger' : '' ?>"><?= $money($finance['total']) ?></div>
            <div class="small text-muted"><?= (int) $finance['accountCount'] ?> cuenta(s)</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="dash-card p-3 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="dash-ico" style="background:#198754"><i class="fa-solid fa-arrow-down"></i></span>
                <span class="dash-kpi-label">Ingresos de <?= esc($finance['monthLabel']) ?></span>
            </div>
            <div class="dash-kpi text-success"><?= $money($finance['monthIn']) ?></div>
            <div class="small <?= $net < 0 ? 'text-danger' : 'text-success' ?>">Neto del mes: <?= ($net < 0 ? '-' : '+') . $money(abs($net)) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="dash-card p-3 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="dash-ico" style="background:#dc3545"><i class="fa-solid fa-arrow-up"></i></span>
                <span class="dash-kpi-label">Gastos de <?= esc($finance['monthLabel']) ?></span>
            </div>
            <div class="dash-kpi text-danger"><?= $money($finance['monthOut']) ?></div>
            <div class="small text-muted">
                <?php if ($finance['prevOut'] > 0): ?>
                    <?= $diffOut > 0 ? '▲' : '▼' ?> <?= $money(abs($diffOut)) ?> vs mes anterior
                <?php else: ?>Sin gastos el mes anterior<?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="dash-card p-3 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="dash-ico" style="background:#f59e0b"><i class="fa-regular fa-credit-card"></i></span>
                <span class="dash-kpi-label">Deuda en tarjetas</span>
            </div>
            <div class="dash-kpi <?= $finance['debt'] > 0 ? 'text-danger' : '' ?>"><?= $money($finance['debt']) ?></div>
            <div class="small text-muted"><?= (int) $finance['creditCards'] ?> tarjeta(s) de crédito</div>
        </div>
    </div>
</div>

<!-- Gráficas -->
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="dash-card p-3 h-100">
            <div class="dash-title mb-2">Ingresos vs gastos · últimos 6 meses</div>
            <div class="dash-chart"><canvas id="chMonths"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="dash-card p-3 h-100">
            <div class="dash-title mb-2">En qué gasté en <?= esc($finance['monthLabel']) ?></div>
            <?php if ($finance['categories']): ?>
                <div class="dash-chart"><canvas id="chCats"></canvas></div>
            <?php else: ?>
                <div class="dash-empty"><i class="fa-regular fa-face-smile fa-2x d-block mb-2"></i>Aún no hay gastos este mes.</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="dash-card p-3 h-100">
            <div class="dash-title mb-2">Saldo por cuenta</div>
            <?php if ($finance['accounts']): ?>
                <div class="dash-chart-sm" style="height:<?= max(150, 46 * count($finance['accounts'])) ?>px"><canvas id="chAccounts"></canvas></div>
            <?php else: ?>
                <div class="dash-empty">No hay cuentas registradas.</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="dash-card p-3 h-100">
            <div class="dash-title mb-2">Mi dinero por control</div>
            <?php if ($finance['fundSlices']): ?>
                <div class="dash-chart-sm"><canvas id="chFunds"></canvas></div>
            <?php else: ?>
                <div class="dash-empty">Crea controles dentro de una cuenta para ver cómo se reparte tu dinero.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- Metas -->
    <?php foreach ($finance['goals'] as $g): ?>
        <div class="col-lg-6">
            <div class="dash-card p-3 h-100">
                <div class="dash-between mb-2">
                    <span class="dash-title"><i class="fa-solid fa-house me-1 text-primary"></i> Meta · <?= esc($g['account']) ?></span>
                    <span class="badge bg-primary-subtle text-primary-emphasis"><?= $g['pct'] ?>%</span>
                </div>
                <div class="dash-bar mb-2"><span style="width:<?= $g['pct'] ?>%"></span></div>
                <div class="d-flex justify-content-between small">
                    <span><?= $money($g['balance']) ?></span><span class="text-muted">de <?= $money($g['goal']) ?></span>
                </div>
                <?php if ($g['next']): ?>
                    <div class="small mt-2">
                        Siguiente escalón <strong><?= $money($g['next']['amount']) ?></strong>:
                        <?= $g['next']['date'] ? 'aprox. ' . $fmtDate($g['next']['date']) : 'sin proyección (revisa el aporte de la cuenta)' ?>
                    </div>
                <?php else: ?>
                    <div class="small mt-2 text-success"><i class="fa-solid fa-trophy"></i> ¡Meta alcanzada!</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Últimos movimientos -->
    <div class="col-lg-<?= count($finance['goals']) ? '6' : '12' ?>">
        <div class="dash-card p-3 h-100">
            <div class="dash-between mb-1">
                <span class="dash-title">Últimos movimientos</span>
                <a href="<?= base_url('bank-movements') ?>" class="small">Ver todos</a>
            </div>
            <?php if ($finance['recent']): ?>
                <?php
                $kinds = [
                    'gasto'         => ['Gasto', '#dc3545', 'fa-arrow-up', '-'],
                    'ingreso'       => ['Ingreso', '#198754', 'fa-arrow-down', '+'],
                    'transferencia' => ['Transferencia', '#1a56db', 'fa-right-left', ''],
                    'multiple'      => ['Recorrido', '#6f42c1', 'fa-route', ''],
                    'reparto'       => ['Reparto', '#0ea5e9', 'fa-shuffle', ''],
                ];
                foreach ($finance['recent'] as $r):
                    $k = $kinds[$r->kind] ?? ['Movimiento', '#64748b', 'fa-circle', ''];
                    $label = trim((string) $r->description) !== '' ? $r->description : ($r->category ?: $k[0]);
                ?>
                    <div class="dash-row">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="dash-ico" style="background:<?= $k[1] ?>"><i class="fa-solid <?= $k[2] ?>"></i></span>
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate" style="max-width:48vw"><?= esc($label) ?></div>
                                <div class="small text-muted"><?= $fmtDate($r->operation_date) ?> · <?= $k[0] ?></div>
                            </div>
                        </div>
                        <strong style="color:<?= $k[1] ?>"><?= $k[3] . $money($r->total_amount) ?></strong>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="dash-empty">Todavía no has registrado movimientos.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) return;
    const D = <?= json_encode([
        'series'   => $finance['series'],
        'cats'     => $finance['categories'],
        'funds'    => $finance['fundSlices'],
        'accounts' => array_map(fn ($a) => ['label' => $a->bankname, 'value' => (float) $a->balance], $finance['accounts']),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    const fmt = v => '$' + Number(v).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const palette = ['#1a56db', '#0ea5e9', '#8b5cf6', '#10b981', '#f59e0b', '#ec4899', '#64748b'];
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.maintainAspectRatio = false;
    const tip = { callbacks: { label: c => ' ' + (c.dataset.label ? c.dataset.label + ': ' : c.label + ': ') + fmt(c.parsed.y ?? c.parsed.x ?? c.parsed) } };

    new Chart(document.getElementById('chMonths'), {
        type: 'bar',
        data: { labels: D.series.labels, datasets: [
            { label: 'Ingresos', data: D.series.income, backgroundColor: '#198754', borderRadius: 6 },
            { label: 'Gastos', data: D.series.expense, backgroundColor: '#dc3545', borderRadius: 6 }
        ]},
        options: { plugins: { legend: { position: 'bottom' }, tooltip: tip },
                   scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + Number(v).toLocaleString('en-US') } }, x: { grid: { display: false } } } }
    });

    const donut = (id, items) => {
        const el = document.getElementById(id);
        if (!el || !items.length) return;
        new Chart(el, {
            type: 'doughnut',
            data: { labels: items.map(i => i.label), datasets: [{ data: items.map(i => i.value), backgroundColor: items.map((_, i) => palette[i % palette.length]), borderWidth: 2 }] },
            options: { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } }, tooltip: tip } }
        });
    };
    donut('chCats', D.cats);
    donut('chFunds', D.funds);

    const acc = document.getElementById('chAccounts');
    if (acc && D.accounts.length) {
        new Chart(acc, {
            type: 'bar',
            data: { labels: D.accounts.map(a => a.label), datasets: [{ data: D.accounts.map(a => a.value),
                    backgroundColor: D.accounts.map(a => a.value < 0 ? '#dc3545' : '#1a56db'), borderRadius: 6 }] },
            options: { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: tip },
                       scales: { x: { beginAtZero: true, ticks: { callback: v => '$' + Number(v).toLocaleString('en-US') } }, y: { grid: { display: false }, ticks: { callback: function (v) { const l = String(this.getLabelForValue(v)); return l.length > 16 ? l.slice(0, 15) + '…' : l; } } } } }
        });
    }
})();
</script>
<?php else: ?>
<div class="dash-card p-4 text-muted">Selecciona una opción del menú lateral para comenzar.</div>
<style>.dash-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px}</style>
<?php endif; ?>

<?= $this->endSection() ?>
