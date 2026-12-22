<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<style>
    .cc-kpi { font-size: 1.05rem; white-space: nowrap; }
    @media (min-width: 576px) { .cc-kpi { font-size: 1.25rem; } }
    @media (min-width: 992px) { .cc-kpi { font-size: 1.5rem; } }
    .min-w-0 { min-width: 0; }
    .cc-sheet .modal-content { border: 0; border-radius: 1.1rem; }
    .cc-sheet .form-select, .cc-sheet .form-control { height: auto; min-height: 48px; font-size: 1rem; line-height: 1.4; padding-top: .55rem; padding-bottom: .55rem; }
    .cc-sheet .form-select { padding-right: 2.25rem; }
    .cc-sheet .modal-footer { padding-bottom: calc(.75rem + env(safe-area-inset-bottom)); }
    .cc-amount { text-align: center; font-size: 2.4rem !important; font-weight: 700; min-height: 64px !important; }
    .cc-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
    .cc-chip { border: 1.5px solid #dee2e6; background: #fff; border-radius: 999px; padding: .35rem .9rem; font-size: .9rem; color: #495057; }
    .cc-chip.active { background: #343a40; border-color: #343a40; color: #fff; }
    .cc-plan-box { border: 1px dashed #adb5bd; border-radius: .75rem; padding: .75rem; background: #f8f9fa; }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex flex-wrap justify-content-between gap-2">
                <h4 class="header-title mb-0">CONTROL DE TARJETAS</h4>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('bank-movements') ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-list me-1"></i> Registros bancarios</a>
                    <a href="<?= base_url('cards') ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-credit-card me-1"></i> Tarjetas</a>
                </div>
            </div>
            <div class="card-body">
                <div id="panel"><?= view('card_control/_panel', ['cards' => $cards, 'totals' => $totals]) ?></div>
                <div class="small text-muted mt-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Cada <strong>gasto</strong> con la tarjeta se cuenta como gasto al momento de la compra. Cada <strong>pago</strong> sale de una cuenta (o de uno de sus controles) y baja la deuda de la tarjeta;
                    aparece en Registros bancarios como “Pago de tarjeta” y no se cuenta dos veces como gasto.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Registrar gasto -->
<div class="modal fade cc-sheet" id="buyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title"><i class="fa-solid fa-cart-plus text-danger me-2"></i>Gasto con tarjeta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small text-muted mb-1">Tarjeta</label>
                <select id="buyCard" class="form-select mb-3"></select>

                <div class="d-flex align-items-baseline justify-content-center gap-1 mb-2">
                    <span class="fs-2 fw-bold text-danger">$</span>
                    <input type="text" inputmode="decimal" id="buyAmount" class="form-control cc-amount text-danger" placeholder="0.00" style="max-width:240px">
                </div>

                <label class="form-label small text-muted mb-1">Categoría</label>
                <div class="cc-chips mb-2" id="buyChips"></div>
                <input type="text" id="buyCat" class="form-control mb-3 d-none" maxlength="80" placeholder="Escribe la nueva categoría">

                <label class="form-label small text-muted mb-1">¿En qué fue? (opcional)</label>
                <input type="text" id="buyConcept" class="form-control mb-3" maxlength="255" placeholder="Ej. Refrigeradora, supermercado…">

                <label class="form-label small text-muted mb-1">Fecha de la compra</label>
                <input type="date" id="buyDate" class="form-control mb-3">

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="buyPlanOn" style="width:2.6em;height:1.4em">
                    <label class="form-check-label ms-2" for="buyPlanOn">Pagar en cuotas <strong>tasa 0%</strong></label>
                </div>
                <div class="cc-plan-box d-none" id="buyPlanBox">
                    <label class="form-label small text-muted mb-1">Número de cuotas</label>
                    <div class="cc-chips mb-2" id="buyNChips">
                        <?php foreach ([3, 6, 9, 12, 18, 24, 36] as $n): ?><button type="button" class="cc-chip" data-n="<?= $n ?>"><?= $n ?></button><?php endforeach; ?>
                    </div>
                    <input type="number" id="buyN" class="form-control mb-2" min="2" max="72" placeholder="Otro número de cuotas">
                    <details class="mb-2">
                        <summary class="small text-muted">Es una compra anterior que ya llevo pagando</summary>
                        <label class="form-label small text-muted mb-1 mt-2">Cuotas que ya pagué</label>
                        <input type="number" id="buyPaid" class="form-control" min="0" value="0">
                        <div class="form-text">Usa la fecha original de la compra. Solo se registrará lo que todavía debes.</div>
                    </details>
                    <div class="small mb-2" id="buyPreview"></div>
                    <div id="buyCuotasWrap" class="d-none">
                        <div class="d-flex justify-content-between flex-wrap gap-1 mb-1">
                            <span class="form-label small text-muted mb-0">Monto de cada cuota (puedes ajustarlas)</span>
                            <span class="small">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="buyCuotasRep">Repetir la 1.ª</button> ·
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="buyCuotasUp">Redondear arriba</button> ·
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="buyCuotasEq">Iguales</button>
                            </span>
                        </div>
                        <div id="buyCuotas" style="max-height:280px;overflow-y:auto"></div>
                        <div class="small mt-1" id="buyCuotasSum"></div>
                    </div>
                </div>
                <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="buyError"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-danger btn-lg w-100" id="buySave">Guardar gasto</button>
                <button type="button" class="btn btn-link btn-sm text-decoration-none w-100" id="buySaveAgain">Guardar y registrar otro</button>
            </div>
        </div>
    </div>
</div>

<!-- Pagar tarjeta -->
<div class="modal fade cc-sheet" id="payModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title"><i class="fa-solid fa-money-bill-transfer text-success me-2"></i>Pagar tarjeta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small text-muted mb-1">Tarjeta a pagar</label>
                <select id="payCard" class="form-select mb-3"></select>

                <div class="d-flex align-items-baseline justify-content-center gap-1 mb-2">
                    <span class="fs-2 fw-bold text-success">$</span>
                    <input type="text" inputmode="decimal" id="payAmount" class="form-control cc-amount text-success" placeholder="0.00" style="max-width:240px">
                </div>
                <div class="cc-chips mb-3 justify-content-center">
                    <button type="button" class="cc-chip" id="payDueBtn">Pago del corte</button>
                    <button type="button" class="cc-chip" id="payDebtBtn">Toda la deuda</button>
                </div>

                <label class="form-label small text-muted mb-1">Pagar con dinero de</label>
                <select id="payAccount" class="form-select mb-2"></select>
                <div id="payFundWrap" class="d-none mb-2">
                    <div id="payFundOne">
                        <label class="form-label small text-muted mb-1">Control de esa cuenta</label>
                        <select id="payFund" class="form-select"></select>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill mt-2" id="paySplitBtn"><i class="fa-solid fa-shuffle me-1"></i> Repartir entre controles</button>
                    </div>
                    <div class="cc-plan-box d-none" id="paySplit">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="small fw-semibold"><i class="fa-solid fa-shuffle me-1"></i>Pagar con varios controles</span>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none p-0" id="paySplitClose">Quitar reparto</button>
                        </div>
                        <div id="paySplitRows"></div>
                        <div class="d-flex justify-content-between small pt-2 border-top">
                            <span>Sin asignar (lo que sobre)</span><strong id="paySplitRest">$0.00</strong>
                        </div>
                    </div>
                </div>
                <div class="small text-muted mb-3" id="payAvail"></div>

                <div class="row g-2">
                    <div class="col-12 col-sm-5">
                        <label class="form-label small text-muted mb-1">Fecha del pago</label>
                        <input type="date" id="payDate" class="form-control">
                    </div>
                    <div class="col-12 col-sm-7">
                        <label class="form-label small text-muted mb-1">Nota (opcional)</label>
                        <input type="text" id="payConcept" class="form-control" maxlength="255" placeholder="Ej. Pago de diciembre">
                    </div>
                </div>
                <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="payError"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-success btn-lg w-100" id="paySave">Registrar pago</button>
                <button type="button" class="btn btn-link btn-sm text-decoration-none w-100" id="paySaveAgain">Guardar y registrar otro</button>
            </div>
        </div>
    </div>
</div>

<!-- Corte y pago -->
<div class="modal fade cc-sheet" id="setModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title"><i class="fa-solid fa-gear me-2"></i><span id="setTitle">Corte y pago</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Día de corte</label>
                        <input type="number" id="setCut" class="form-control" min="1" max="31" placeholder="Ej. 15">
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Día límite de pago</label>
                        <input type="number" id="setPay" class="form-control" min="1" max="31" placeholder="Ej. 5">
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Límite de crédito (opcional)</label>
                        <input type="text" inputmode="decimal" id="setLimit" class="form-control" placeholder="0.00">
                    </div>
                </div>
                <div class="form-text mt-2">El día de pago se toma después del corte: si el corte es el 15 y el pago el 5, la fecha límite es el 5 del mes siguiente.</div>
                <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="setError"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-primary btn-lg w-100" id="setSave">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const urls = {
        panel:    '<?= base_url('card-control/panel') ?>',
        sources:  '<?= base_url('card-control/sources') ?>',
        purchase: '<?= base_url('card-control/purchase') ?>',
        payment:  '<?= base_url('card-control/payment') ?>',
        settings: '<?= base_url('card-control/settings') ?>',
        planDel:  '<?= base_url('card-control/plan-delete') ?>',
        opDel:    '<?= base_url('bank-movements/delete') ?>',
    };
    const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content;
    const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content;
    const headers = (extra = {}) => {
        const h = Object.assign({ 'X-Requested-With': 'XMLHttpRequest' }, extra);
        if (csrfHeader && csrfToken) h[csrfHeader] = csrfToken;
        return h;
    };
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const money = v => (Number(v) < 0 ? '-' : '') + '$' + Math.abs(Number(v || 0)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const num = v => { const n = parseFloat(String(v ?? '').replace(/,/g, '')); return isFinite(n) ? n : 0; };
    const pad2 = n => String(n).padStart(2, '0');
    const ymd = d => d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    const today = () => ymd(new Date());
    const fmt = s => { const [y, m, d] = s.split('-'); return d + '/' + m + '/' + y; };

    document.querySelectorAll('.modal').forEach(m => document.body.appendChild(m));

    let cards = [];
    let sources = <?= json_encode($sources, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    function readCards() {
        try { cards = JSON.parse($('ccData').textContent); } catch (e) { cards = []; }
    }
    function refresh() {
        return Promise.all([
            fetch(urls.panel, { headers: headers() }).then(r => r.text()),
            fetch(urls.sources, { headers: headers() }).then(r => r.json()).catch(() => null),
        ]).then(([html, src]) => {
            $('panel').innerHTML = html;
            if (src && src.sources) sources = src.sources;
            readCards();
        });
    }
    readCards();

    function post(url, body, json = true) {
        return fetch(url, {
            method: 'POST',
            headers: headers(json ? { 'Content-Type': 'application/json' } : { 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: json ? JSON.stringify(body) : new URLSearchParams(body)
        }).then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({})) }));
    }
    function toast(title) { Swal.fire({ toast: true, position: 'top', icon: 'success', title, timer: 1600, showConfirmButton: false }); }
    function showErr(id, msg) { const e = $(id); e.textContent = msg || ''; e.classList.toggle('d-none', !msg); }
    function cardOptions(selected) {
        return cards.map(c => '<option value="' + c.id + '"' + (String(c.id) === String(selected) ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('');
    }

    // ---------- Fechas de cuotas (misma regla que el servidor) ----------
    const dateOf = (day, y, m) => { const dim = new Date(y, m, 0).getDate(); return y + '-' + pad2(m) + '-' + pad2(Math.min(day, dim)); };
    function firstCutOnOrAfter(cutDay, date) {
        const [y, m] = date.split('-').map(Number);
        const cut = dateOf(cutDay, y, m);
        if (cut >= date) return cut;
        const t = new Date(y, m, 1);
        return dateOf(cutDay, t.getFullYear(), t.getMonth() + 1);
    }

    // ---------- Gasto ----------
    const buyModal = new bootstrap.Modal($('buyModal'));
    // ---- Cuotas a criterio ----
    // cuotaVals[i] = monto de la cuota (paid+1+i); cuotaManual[i] = el usuario la escribió a mano
    let cuotaVals = [], cuotaManual = [], cuotaKey = '';
    const r2 = v => Math.round((v + Number.EPSILON) * 100) / 100;
    function shiftCut(day, cut, n) { const [y, m] = cut.split('-').map(Number); const t = new Date(y, m - 1 + n, 1); return dateOf(day, t.getFullYear(), t.getMonth() + 1); }
    function nextDay(s) { const [y, m, d] = s.split('-').map(Number); return ymd(new Date(y, m - 1, d + 1)); }
    function planParams() {
        return { n: parseInt($('buyN').value, 10) || 0, total: num($('buyAmount').value), paid: Math.max(0, parseInt($('buyPaid').value, 10) || 0) };
    }
    function equalCuotas(total, n, count) {
        const each = r2(total / n);
        return Array.from({ length: count }, (_, i) => (count === n && i === count - 1) ? r2(total - each * (n - 1)) : each);
    }
    // La diferencia con el total la absorbe una sola cuota: la última que no se haya escrito a mano
    // (después de la editada; si no hay, la más cercana anterior). Las demás quedan como están.
    function redistribute(from) {
        const { total, paid } = planParams();
        if (paid > 0) return;   // con cuotas ya pagadas no hay un total fijo que cuadrar
        let target = -1;
        for (let i = cuotaVals.length - 1; i > from; i--) if (!cuotaManual[i]) { target = i; break; }
        if (target < 0) for (let i = from - 1; i >= 0; i--) if (!cuotaManual[i]) { target = i; break; }
        if (target < 0) return;
        const others = cuotaVals.reduce((a, v, i) => a + (i === target ? 0 : num(v)), 0);
        cuotaVals[target] = Math.max(0, r2(total - others)).toFixed(2);
    }
    function renderCuotas(keepFocus) {
        const { n, total, paid } = planParams();
        const card = cards.find(c => String(c.id) === $('buyCard').value);
        const wrap = $('buyCuotasWrap'), box = $('buyCuotas');
        if (n < 2 || total <= 0 || paid >= n || !card || !card.cut) { wrap.classList.add('d-none'); return; }
        wrap.classList.remove('d-none');
        const base = firstCutOnOrAfter(card.cut, $('buyDate').value || today());
        if (!keepFocus || box.children.length !== cuotaVals.length) {
            box.innerHTML = cuotaVals.map((v, i) => {
                const k = paid + 1 + i;
                return '<div class="d-flex gap-2 mb-1">' +
                    '<div class="small flex-grow-1" style="min-width:0"><strong>Cuota ' + k + '</strong><div class="text-muted cuota-when" data-i="' + i + '"></div></div>' +
                    '<div class="input-group input-group-sm" style="width:130px"><span class="input-group-text">$</span>' +
                    '<input type="text" inputmode="decimal" class="form-control cuota-amt" data-i="' + i + '"></div></div>';
            }).join('');
        }
        box.querySelectorAll('.cuota-amt').forEach(inp => { if (inp !== document.activeElement) inp.value = cuotaVals[inp.dataset.i]; });
        box.querySelectorAll('.cuota-when').forEach(d => {
            const k = paid + 1 + Number(d.dataset.i);
            d.textContent = 'Se aplica el ' + fmt(nextDay(shiftCut(card.cut, base, k - 1))) + ' · corte ' + fmt(shiftCut(card.cut, base, k));
        });
        const sum = r2(cuotaVals.reduce((a, v) => a + num(v), 0));
        const diff = r2(total - sum);
        $('buyCuotasSum').innerHTML = paid > 0
            ? 'Suma de las cuotas que faltan: <strong>' + money(sum) + '</strong>'
            : 'Suma: <strong>' + money(sum) + '</strong> de ' + money(total) + (Math.abs(diff) > 0.004
                ? ' · <span class="text-danger">' + (diff > 0 ? 'faltan ' : 'sobran ') + money(Math.abs(diff)) + '</span>'
                : ' · <span class="text-success">cuadra ✓</span>');
    }
    // Reinicia las cuotas a iguales cuando cambia monto, número o cuotas ya pagadas
    function syncCuotas(force) {
        const { n, total, paid } = planParams();
        const key = n + '|' + total + '|' + paid;
        if (n >= 2 && total > 0 && paid < n && (force || key !== cuotaKey)) {
            cuotaVals = equalCuotas(total, n, n - paid).map(v => v.toFixed(2));
            cuotaManual = cuotaVals.map(() => false);
            $('buyCuotas').innerHTML = '';
        }
        cuotaKey = key;
    }
    $('buyCuotas').addEventListener('input', e => {
        const inp = e.target.closest('.cuota-amt');
        if (!inp) return;
        let v = inp.value.replace(/[^\d.]/g, '');
        const p = v.split('.');
        if (p.length > 2) v = p[0] + '.' + p.slice(1).join('');
        if (p[1] !== undefined) v = p[0] + '.' + p[1].slice(0, 2);
        if (v !== inp.value) inp.value = v;
        const i = Number(inp.dataset.i);
        cuotaVals[i] = v; cuotaManual[i] = true;
        redistribute(i);
        renderCuotas(true);
    });
    $('buyCuotasEq').addEventListener('click', () => { syncCuotas(true); renderCuotas(); });
    // Misma cuota en todas y la última lleva la diferencia (27.92, 27.92, 27.92 y 27.88)
    $('buyCuotasRep').addEventListener('click', () => {
        const { total, paid } = planParams();
        if (!cuotaVals.length) return;
        const first = r2(num(cuotaVals[0]));
        const last = cuotaVals.length - 1;
        cuotaVals = cuotaVals.map((v, i) => i === last && paid === 0 ? v : first.toFixed(2));
        cuotaManual = cuotaVals.map((v, i) => i !== last);
        if (paid === 0) cuotaVals[last] = Math.max(0, r2(total - first * last)).toFixed(2);
        $('buyCuotas').innerHTML = '';
        renderCuotas();
    });
    // Como suelen hacerlo los bancos: cada cuota redondeada hacia arriba y la última lleva la diferencia
    $('buyCuotasUp').addEventListener('click', () => {
        const { n, total, paid } = planParams();
        if (n < 2 || total <= 0) return;
        const up = Math.ceil(total / n * 100 - 1e-9) / 100;
        const count = n - paid;
        cuotaVals = Array.from({ length: count }, (_, i) => (i === count - 1 && paid === 0 ? r2(total - up * (n - 1)) : up).toFixed(2));
        cuotaManual = cuotaVals.map(() => false);
        $('buyCuotas').innerHTML = '';
        renderCuotas();
    });

    function updatePreview() {
        const on = $('buyPlanOn').checked;
        $('buyPlanBox').classList.toggle('d-none', !on);
        const box = $('buyPreview');
        if (!on) { box.innerHTML = ''; $('buyCuotasWrap').classList.add('d-none'); return; }
        const { n, total, paid } = planParams();
        const card = cards.find(c => String(c.id) === $('buyCard').value);
        if (n < 2 || total <= 0) { box.innerHTML = '<span class="text-muted">Elige el monto y el número de cuotas.</span>'; $('buyCuotasWrap').classList.add('d-none'); return; }
        syncCuotas(false);
        let html = '<strong>' + n + ' cuotas de ' + money(total / n) + '</strong>';
        if (!card || !card.cut) {
            html += '<div class="text-danger">Esta tarjeta no tiene día de corte; configúralo primero con el botón “Corte y pago”.</div>';
        } else {
            const base = firstCutOnOrAfter(card.cut, $('buyDate').value || today());
            html += '<div class="text-muted">El siguiente corte es el ' + fmt(base) + ': la primera cuota se aplica el ' + fmt(nextDay(base)) +
                ' (medianoche) y se carga al estado de cuenta del corte del ' + fmt(shiftCut(card.cut, base, 1)) + '. No se paga sola: la pagas tú cuando pagues la tarjeta.</div>';
            if (paid > 0) html += '<div class="text-muted">Se registrará solo lo que falta (las ' + (n - paid) + ' cuotas de abajo).</div>';
        }
        box.innerHTML = html;
        renderCuotas();
    }
    function openBuy(cardId) {
        $('buyCard').innerHTML = cardOptions(cardId);
        $('buyAmount').value = ''; $('buyCat').value = ''; $('buyConcept').value = '';
        $('buyDate').value = today();
        $('buyPlanOn').checked = false; $('buyN').value = ''; $('buyPaid').value = 0;
        cuotaVals = []; cuotaManual = []; cuotaKey = ''; $('buyCuotas').innerHTML = '';
        document.querySelectorAll('#buyNChips .cc-chip').forEach(c => c.classList.remove('active'));
        $('buyCat').classList.add('d-none'); renderBuyChips();
        showErr('buyError', '');
        updatePreview();
        buyModal.show();
        setTimeout(() => $('buyAmount').focus(), 350);
    }
    // Categorías: chips dinámicos + "＋ Otra" para escribir una nueva; las nuevas quedan como chip al guardar
    let cats = <?= json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    function renderBuyChips() {
        const cur = $('buyCat').value.trim();
        const list = cats.slice();
        if (cur && !list.some(c => c.toLowerCase() === cur.toLowerCase())) list.unshift(cur);
        $('buyChips').innerHTML = list.map(c =>
            '<button type="button" class="cc-chip' + (c.toLowerCase() === cur.toLowerCase() ? ' active' : '') + '" data-cat="' + String(c).replace(/"/g, '&quot;') + '">' +
            String(c).replace(/[&<>]/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[m])) + '</button>'
        ).join('') + '<button type="button" class="cc-chip" data-other="1">＋ Otra</button>';
    }
    $('buyChips').addEventListener('click', e => {
        const ch = e.target.closest('.cc-chip');
        if (!ch) return;
        if (ch.dataset.other) {
            $('buyCat').classList.remove('d-none');
            $('buyCat').focus();
            return;
        }
        const same = $('buyCat').value.trim().toLowerCase() === ch.dataset.cat.toLowerCase();
        $('buyCat').value = same ? '' : ch.dataset.cat;
        if (same) $('buyCat').classList.add('d-none');
        renderBuyChips();
    });
    $('buyCat').addEventListener('input', () => {
        const cur = $('buyCat').value.trim().toLowerCase();
        $('buyChips').querySelectorAll('.cc-chip[data-cat]').forEach(c => c.classList.toggle('active', cur !== '' && c.dataset.cat.toLowerCase() === cur));
    });
    renderBuyChips();
    document.querySelectorAll('#buyNChips .cc-chip').forEach(ch => ch.addEventListener('click', () => {
        $('buyN').value = ch.dataset.n;
        document.querySelectorAll('#buyNChips .cc-chip').forEach(c => c.classList.toggle('active', c === ch));
        updatePreview();
    }));
    $('buyN').addEventListener('input', () => {
        document.querySelectorAll('#buyNChips .cc-chip').forEach(c => c.classList.toggle('active', c.dataset.n === $('buyN').value));
        updatePreview();
    });
    ['buyPlanOn', 'buyCard', 'buyDate', 'buyPaid'].forEach(id => $(id).addEventListener('change', updatePreview));
    $('buyAmount').addEventListener('input', updatePreview);

    function submitBuy(again) {
        const amount = num($('buyAmount').value);
        if (amount <= 0) { showErr('buyError', 'Escribe el monto del gasto.'); return; }
        const body = {
            card_id: $('buyCard').value, operation_date: $('buyDate').value || today(), amount,
            category: $('buyCat').value.trim(), concept: $('buyConcept').value.trim(),
        };
        if ($('buyPlanOn').checked) {
            const n = parseInt($('buyN').value, 10) || 0;
            if (n < 2) { showErr('buyError', 'Indica en cuántas cuotas se paga (mínimo 2).'); return; }
            const pp = planParams();
            const amounts = cuotaVals.map(v => num(v));
            if (amounts.length !== pp.n - pp.paid || amounts.some(v => v <= 0)) { showErr('buyError', 'Revisa el monto de cada cuota.'); return; }
            if (pp.paid === 0 && Math.abs(amounts.reduce((a, v) => a + v, 0) - amount) > 0.005) {
                showErr('buyError', 'Las cuotas no suman el monto del gasto. Ajústalas para que cuadren.'); return;
            }
            body.plan = { installments: n, paid_before: pp.paid, amounts };
        }
        showErr('buyError', '');
        const btns = [$('buySave'), $('buySaveAgain')];
        btns.forEach(b => b.disabled = true);
        const keepCard = $('buyCard').value, keepDate = $('buyDate').value;
        post(urls.purchase, body).then(({ ok, data }) => {
            if (!(ok && data.status === 'success')) { showErr('buyError', data.message || 'No se pudo guardar.'); return; }
            toast(data.message);
            // La categoría nueva queda disponible como chip para los siguientes gastos
            if (body.category && !cats.some(c => c.toLowerCase() === body.category.toLowerCase())) cats.unshift(body.category);
            if (!again) { buyModal.hide(); refresh(); return; }
            // Registrar otro: se conservan tarjeta y fecha; se limpia lo que cambia entre gastos
            refresh().then(() => {
                $('buyCard').innerHTML = cardOptions(keepCard);
                $('buyDate').value = keepDate;
                $('buyAmount').value = ''; $('buyCat').value = ''; $('buyConcept').value = '';
                $('buyPlanOn').checked = false; $('buyN').value = ''; $('buyPaid').value = 0;
                cuotaVals = []; cuotaManual = []; cuotaKey = ''; $('buyCuotas').innerHTML = '';
                document.querySelectorAll('#buyNChips .cc-chip').forEach(c => c.classList.remove('active'));
        $('buyCat').classList.add('d-none'); renderBuyChips();
                updatePreview();
                $('buyAmount').focus();
            });
        }).catch(() => showErr('buyError', 'Error de conexión.')).finally(() => { btns.forEach(b => b.disabled = false); });
    }
    $('buySave').addEventListener('click', () => submitBuy(false));
    $('buySaveAgain').addEventListener('click', () => submitBuy(true));

    // ---------- Pago ----------
    const payModal = new bootstrap.Modal($('payModal'));
    function payBalance() {
        const acc = sources.find(a => String(a.id) === $('payAccount').value);
        if (!acc) return null;
        if (!acc.funds.length) return { label: 'Saldo de la cuenta', value: acc.balance };
        const fid = $('payFund').value;
        if (fid) { const f = acc.funds.find(x => String(x.id) === fid); return f ? { label: 'Saldo del control', value: f.balance } : null; }
        return { label: 'Sin asignar', value: acc.unassigned };
    }
    let paySplitOn = false;
    const payAcc = () => sources.find(a => String(a.id) === $('payAccount').value);

    // Montos escritos por control; el resto sale de "Sin asignar"
    function payParts() {
        const parts = [];
        $('paySplitRows').querySelectorAll('.ps-amount').forEach(i => {
            const v = Math.round(num(i.value) * 100) / 100;
            if (v > 0) parts.push({ fund_id: i.dataset.fund, name: i.dataset.name, balance: num(i.dataset.balance), amount: v });
        });
        return parts;
    }
    function payRest() {
        return Math.round((num($('payAmount').value) - payParts().reduce((a, p) => a + p.amount, 0)) * 100) / 100;
    }
    // Todo lo que saldrá, por control (incluye "Sin asignar" con lo que sobre)
    function payOutflows() {
        if (!paySplitOn) return null;
        const list = payParts();
        const rest = payRest();
        const acc = payAcc();
        if (rest > 0.004 && acc) list.push({ fund_id: '', name: 'Sin asignar', balance: acc.unassigned, amount: rest });
        return list;
    }

    function renderPayAvail() {
        const box = $('payAvail');
        if (paySplitOn) {
            const rest = payRest();
            $('paySplitRest').textContent = money(Math.max(rest, 0));
            $('paySplitRest').classList.toggle('text-danger', rest < -0.004);
            const short = (payOutflows() || []).filter(o => o.amount - o.balance > 0.005);
            box.innerHTML = rest < -0.004
                ? '<span class="text-danger">El reparto supera el monto del pago en ' + money(-rest) + '.</span>'
                : short.map(o => '<div class="text-danger">' + esc(o.name) + ': saldo ' + money(o.balance) + ', salen ' + money(o.amount) + '</div>').join('');
            return;
        }
        const b = payBalance();
        box.innerHTML = b ? b.label + ': <strong class="' + (b.value < num($('payAmount').value) ? 'text-danger' : '') + '">' + money(b.value) + '</strong>' : '';
    }
    function renderPaySplitRows() {
        const acc = payAcc();
        const keep = {};
        $('paySplitRows').querySelectorAll('.ps-amount').forEach(i => { keep[i.dataset.fund] = i.value; });
        $('paySplitRows').innerHTML = (acc ? acc.funds : []).map(f =>
            '<div class="d-flex gap-2 mb-2">' +
                '<div class="flex-grow-1 text-truncate pt-2"><i class="fa-solid fa-folder text-warning me-1"></i>' + esc(f.name) +
                ' <span class="small text-muted">(' + money(f.balance) + ')</span></div>' +
                '<div class="input-group" style="width:150px"><span class="input-group-text">$</span>' +
                '<input type="text" inputmode="decimal" class="form-control ps-amount" placeholder="0.00" data-fund="' + f.id + '" data-name="' + esc(f.name) + '" data-balance="' + f.balance + '"></div>' +
            '</div>').join('');
        // Como propiedad (no atributo) para que no revivan montos viejos
        $('paySplitRows').querySelectorAll('.ps-amount').forEach(i => { i.value = keep[i.dataset.fund] || ''; });
    }
    function setPaySplit(on) {
        paySplitOn = on;
        $('paySplit').classList.toggle('d-none', !on);
        $('payFundOne').classList.toggle('d-none', on);
        if (on) renderPaySplitRows();
        renderPayAvail();
    }
    function renderPayFunds() {
        const acc = payAcc();
        const wrap = $('payFundWrap');
        paySplitOn = false;
        $('paySplit').classList.add('d-none');
        $('payFundOne').classList.remove('d-none');
        if (!acc || !acc.funds.length) { wrap.classList.add('d-none'); $('payFund').innerHTML = ''; }
        else {
            $('payFund').innerHTML = '<option value="">Sin asignar (' + money(acc.unassigned) + ')</option>' +
                acc.funds.map(f => '<option value="' + f.id + '">' + esc(f.name) + ' (' + money(f.balance) + ')</option>').join('');
            wrap.classList.remove('d-none');
        }
        renderPayAvail();
    }
    function setPayDefaults() {
        const c = cards.find(x => String(x.id) === $('payCard').value);
        $('payDueBtn').textContent = 'Pago del corte ' + money(c ? c.due : 0);
        $('payDueBtn').dataset.v = c ? c.due : 0;
        $('payDebtBtn').textContent = 'Toda la deuda ' + money(c ? c.debt : 0);
        $('payDebtBtn').dataset.v = c ? c.debt : 0;
    }
    function payAccountOptions() {
        return '<option value="">Seleccionar cuenta…</option>' + sources.map(a => '<option value="' + a.id + '">' + esc(a.label) + ' · ' + money(a.balance) + '</option>').join('');
    }
    function openPay(cardId) {
        $('payCard').innerHTML = cardOptions(cardId);
        $('payAccount').innerHTML = payAccountOptions();
        $('payFundWrap').classList.add('d-none');
        paySplitOn = false;
        $('paySplit').classList.add('d-none');
        $('payFundOne').classList.remove('d-none');
        $('paySplitRows').innerHTML = '';
        $('payDate').value = today(); $('payConcept').value = '';
        const c = cards.find(x => String(x.id) === String(cardId));
        $('payAmount').value = c && c.due > 0 ? c.due.toFixed(2) : '';
        setPayDefaults(); renderPayAvail(); showErr('payError', '');
        payModal.show();
    }
    $('payCard').addEventListener('change', () => {
        setPayDefaults();
        const c = cards.find(x => String(x.id) === $('payCard').value);
        $('payAmount').value = c && c.due > 0 ? c.due.toFixed(2) : '';
        renderPayAvail();
    });
    [$('payDueBtn'), $('payDebtBtn')].forEach(b => b.addEventListener('click', () => { $('payAmount').value = num(b.dataset.v) > 0 ? Number(b.dataset.v).toFixed(2) : ''; renderPayAvail(); }));
    $('payAccount').addEventListener('change', renderPayFunds);
    $('payFund').addEventListener('change', renderPayAvail);
    $('payAmount').addEventListener('input', renderPayAvail);
    $('paySplitBtn').addEventListener('click', () => setPaySplit(true));
    $('paySplitClose').addEventListener('click', () => setPaySplit(false));
    $('paySplitRows').addEventListener('input', e => {
        if (e.target.classList.contains('ps-amount')) {
            let v = e.target.value.replace(/[^\d.]/g, '');
            const p = v.split('.');
            if (p.length > 2) v = p[0] + '.' + p.slice(1).join('');
            if (p[1] !== undefined) v = p[0] + '.' + p[1].slice(0, 2);
            if (v !== e.target.value) e.target.value = v;
        }
        renderPayAvail();
    });

    function submitPay(again) {
        const amount = num($('payAmount').value);
        if (amount <= 0) { showErr('payError', 'Escribe el monto del pago.'); return; }
        if (!$('payAccount').value) { showErr('payError', 'Elige la cuenta desde la que pagas.'); return; }
        showErr('payError', '');

        const flows = payOutflows();
        if (paySplitOn) {
            if (payRest() < -0.004) { showErr('payError', 'El reparto supera el monto del pago.'); return; }
            if (!payParts().length) { showErr('payError', 'Escribe cuánto sale de cada control o quita el reparto.'); return; }
        }
        const body = {
            card_id: $('payCard').value, account_id: $('payAccount').value,
            operation_date: $('payDate').value || today(), amount, concept: $('payConcept').value.trim(),
        };
        if (paySplitOn) body.parts = flows.map(o => ({ fund_id: o.fund_id, amount: o.amount }));
        else body.fund_id = $('payFund').value;

        const send = () => {
            const btns = [$('paySave'), $('paySaveAgain')];
            btns.forEach(b => b.disabled = true);
            const keepAcc = $('payAccount').value, keepCard = $('payCard').value, keepDate = $('payDate').value;
            post(urls.payment, body).then(({ ok, data }) => {
                if (!(ok && data.status === 'success')) { showErr('payError', data.message || 'No se pudo guardar.'); return; }
                toast(data.message);
                if (!again) { payModal.hide(); refresh(); return; }
                // Registrar otro: se conservan tarjeta, cuenta y fecha; se limpia lo que cambia entre pagos
                refresh().then(() => {
                    $('payCard').innerHTML = cardOptions(keepCard);
                    $('payAccount').innerHTML = payAccountOptions();
                    $('payAccount').value = keepAcc;
                    $('payDate').value = keepDate;
                    $('payConcept').value = '';
                    $('payAmount').value = '';
                    renderPayFunds();
                    setPayDefaults();
                    renderPayAvail();
                    $('payAmount').focus();
                });
            }).catch(() => showErr('payError', 'Error de conexión.')).finally(() => { btns.forEach(b => b.disabled = false); });
        };

        const short = flows ? flows.filter(o => o.amount - o.balance > 0.005) : [];
        const b = flows ? null : payBalance();
        const lack = flows ? short.length > 0 : (b && amount - b.value > 0.005);
        if (lack) {
            const detail = flows
                ? short.map(o => o.name + ' tiene ' + money(o.balance) + ' y salen ' + money(o.amount)).join('; ')
                : b.label + ' es ' + money(b.value) + ' y vas a pagar ' + money(amount);
            Swal.fire({
                icon: 'warning', title: 'Saldo insuficiente',
                text: detail + '. ¿Registrarlo de todas formas?',
                showCancelButton: true, confirmButtonText: 'Sí, registrar', cancelButtonText: 'Revisar'
            }).then(r => { if (r.isConfirmed) send(); });
        } else { send(); }
    }
    $('paySave').addEventListener('click', () => submitPay(false));
    $('paySaveAgain').addEventListener('click', () => submitPay(true));

    // ---------- Corte y pago ----------
    const setModal = new bootstrap.Modal($('setModal'));
    let setCard = null;
    $('setSave').addEventListener('click', () => {
        const btn = $('setSave'); btn.disabled = true;
        post(urls.settings, { card_id: setCard, cut_day: $('setCut').value, pay_day: $('setPay').value, credit_limit: $('setLimit').value })
            .then(({ ok, data }) => {
                if (!(ok && data.status === 'success')) { showErr('setError', data.message || 'No se pudo guardar.'); return; }
                setModal.hide(); toast(data.message); refresh();
            }).catch(() => showErr('setError', 'Error de conexión.')).finally(() => { btn.disabled = false; });
    });

    // ---------- Eliminar ----------
    function confirmDelete(title, text, run) {
        Swal.fire({ icon: 'warning', title, text, showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' })
            .then(r => { if (r.isConfirmed) run(); });
    }
    const afterDelete = ({ data }) => {
        if (data.status === 'success') { toast(data.message); refresh(); }
        else Swal.fire({ icon: 'error', title: data.message || 'No se pudo eliminar' });
    };

    // ---------- Botones del panel (delegados: el panel se vuelve a dibujar) ----------
    document.addEventListener('click', e => {
        const t = e.target.closest('.cc-buy, .cc-pay, .cc-settings, .cc-plan-del, .cc-op-del');
        if (!t) return;
        e.preventDefault();
        if (t.classList.contains('cc-buy')) openBuy(t.dataset.card);
        else if (t.classList.contains('cc-pay')) openPay(t.dataset.card);
        else if (t.classList.contains('cc-settings')) {
            setCard = t.dataset.card;
            $('setTitle').textContent = 'Corte y pago · ' + t.dataset.name;
            $('setCut').value = t.dataset.cut || ''; $('setPay').value = t.dataset.pay || ''; $('setLimit').value = t.dataset.limit || '';
            showErr('setError', ''); setModal.show();
        } else if (t.classList.contains('cc-plan-del')) {
            const withOp = t.dataset.op === '1';
            confirmDelete('¿Eliminar este plan de cuotas?',
                withOp ? 'También se eliminará el gasto de la compra y la deuda de la tarjeta bajará.' : 'Solo se quita el plan; no hay gasto asociado.',
                () => post(urls.planDel, { id: t.dataset.id }, false).then(afterDelete));
        } else if (t.classList.contains('cc-op-del')) {
            confirmDelete('¿Eliminar movimiento #' + t.dataset.id + '?', 'Se recalcularán la deuda de la tarjeta y los saldos de las cuentas.',
                () => post(urls.opDel, { id: t.dataset.id }, false).then(afterDelete));
        }
    });
});
</script>

<?= $this->endSection() ?>
