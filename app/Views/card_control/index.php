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
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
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
                <div class="cc-chips mb-2" id="buyChips">
                    <?php foreach ($categories as $cat): ?><button type="button" class="cc-chip" data-cat="<?= esc($cat) ?>"><?= esc($cat) ?></button><?php endforeach; ?>
                </div>
                <input type="text" id="buyCat" class="form-control mb-3" maxlength="80" placeholder="Otra categoría…">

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
                    <div class="small" id="buyPreview"></div>
                </div>
                <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="buyError"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-danger btn-lg w-100" id="buySave">Guardar gasto</button>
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
                    <label class="form-label small text-muted mb-1">Control de esa cuenta</label>
                    <select id="payFund" class="form-select"></select>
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
    function updatePreview() {
        const on = $('buyPlanOn').checked;
        $('buyPlanBox').classList.toggle('d-none', !on);
        const box = $('buyPreview');
        if (!on) { box.innerHTML = ''; return; }
        const n = parseInt($('buyN').value, 10) || 0;
        const total = num($('buyAmount').value);
        const paid = Math.max(0, parseInt($('buyPaid').value, 10) || 0);
        const card = cards.find(c => String(c.id) === $('buyCard').value);
        if (n < 2 || total <= 0) { box.innerHTML = '<span class="text-muted">Elige el monto y el número de cuotas.</span>'; return; }
        let html = '<strong>' + n + ' cuotas de ' + money(total / n) + '</strong>';
        if (!card || !card.cut) {
            html += '<div class="text-danger">Esta tarjeta no tiene día de corte; configúralo primero con el botón “Corte y pago”.</div>';
        } else {
            const first = firstCutOnOrAfter(card.cut, $('buyDate').value || today());
            html += '<div class="text-muted">La primera cuota se cobra en el corte del ' + fmt(first) + '.</div>';
            if (paid > 0) html += '<div class="text-muted">Se registrará solo lo que falta: ' + money(total / n * (n - paid)) + '.</div>';
        }
        box.innerHTML = html;
    }
    function openBuy(cardId) {
        $('buyCard').innerHTML = cardOptions(cardId);
        $('buyAmount').value = ''; $('buyCat').value = ''; $('buyConcept').value = '';
        $('buyDate').value = today();
        $('buyPlanOn').checked = false; $('buyN').value = ''; $('buyPaid').value = 0;
        document.querySelectorAll('#buyChips .cc-chip, #buyNChips .cc-chip').forEach(c => c.classList.remove('active'));
        showErr('buyError', '');
        updatePreview();
        buyModal.show();
        setTimeout(() => $('buyAmount').focus(), 350);
    }
    document.querySelectorAll('#buyChips .cc-chip').forEach(ch => ch.addEventListener('click', () => {
        const was = ch.classList.contains('active');
        document.querySelectorAll('#buyChips .cc-chip').forEach(c => c.classList.remove('active'));
        if (!was) { ch.classList.add('active'); $('buyCat').value = ch.dataset.cat; } else { $('buyCat').value = ''; }
    }));
    $('buyCat').addEventListener('input', () => document.querySelectorAll('#buyChips .cc-chip').forEach(c => c.classList.toggle('active', c.dataset.cat === $('buyCat').value.trim())));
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

    $('buySave').addEventListener('click', () => {
        const amount = num($('buyAmount').value);
        if (amount <= 0) { showErr('buyError', 'Escribe el monto del gasto.'); return; }
        const body = {
            card_id: $('buyCard').value, operation_date: $('buyDate').value || today(), amount,
            category: $('buyCat').value.trim(), concept: $('buyConcept').value.trim(),
        };
        if ($('buyPlanOn').checked) {
            const n = parseInt($('buyN').value, 10) || 0;
            if (n < 2) { showErr('buyError', 'Indica en cuántas cuotas se paga (mínimo 2).'); return; }
            body.plan = { installments: n, paid_before: parseInt($('buyPaid').value, 10) || 0 };
        }
        const btn = $('buySave'); btn.disabled = true;
        post(urls.purchase, body).then(({ ok, data }) => {
            if (!(ok && data.status === 'success')) { showErr('buyError', data.message || 'No se pudo guardar.'); return; }
            buyModal.hide(); toast(data.message); refresh();
        }).catch(() => showErr('buyError', 'Error de conexión.')).finally(() => { btn.disabled = false; });
    });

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
    function renderPayAvail() {
        const b = payBalance();
        $('payAvail').innerHTML = b ? b.label + ': <strong class="' + (b.value < num($('payAmount').value) ? 'text-danger' : '') + '">' + money(b.value) + '</strong>' : '';
    }
    function renderPayFunds() {
        const acc = sources.find(a => String(a.id) === $('payAccount').value);
        const wrap = $('payFundWrap');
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
    function openPay(cardId) {
        $('payCard').innerHTML = cardOptions(cardId);
        $('payAccount').innerHTML = '<option value="">Seleccionar cuenta…</option>' + sources.map(a => '<option value="' + a.id + '">' + esc(a.label) + ' · ' + money(a.balance) + '</option>').join('');
        $('payFundWrap').classList.add('d-none');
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

    $('paySave').addEventListener('click', () => {
        const amount = num($('payAmount').value);
        if (amount <= 0) { showErr('payError', 'Escribe el monto del pago.'); return; }
        if (!$('payAccount').value) { showErr('payError', 'Elige la cuenta desde la que pagas.'); return; }
        const send = () => {
            const btn = $('paySave'); btn.disabled = true;
            post(urls.payment, {
                card_id: $('payCard').value, account_id: $('payAccount').value, fund_id: $('payFund').value,
                operation_date: $('payDate').value || today(), amount, concept: $('payConcept').value.trim(),
            }).then(({ ok, data }) => {
                if (!(ok && data.status === 'success')) { showErr('payError', data.message || 'No se pudo guardar.'); return; }
                payModal.hide(); toast(data.message); refresh();
            }).catch(() => showErr('payError', 'Error de conexión.')).finally(() => { btn.disabled = false; });
        };
        const b = payBalance();
        if (b && amount - b.value > 0.005) {
            Swal.fire({
                icon: 'warning', title: 'Saldo insuficiente',
                text: b.label + ' es ' + money(b.value) + ' y vas a pagar ' + money(amount) + '. ¿Registrarlo de todas formas?',
                showCancelButton: true, confirmButtonText: 'Sí, registrar', cancelButtonText: 'Revisar'
            }).then(r => { if (r.isConfirmed) send(); });
        } else { send(); }
    });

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
