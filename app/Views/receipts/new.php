<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<style>
    .rc-card { max-width: 920px; margin: 0 auto; }
    .rc-card .form-control { height: auto; min-height: 44px; font-size: 1rem; line-height: 1.4; }
    .rc-line { display: grid; grid-template-columns: 90px 1fr 120px 120px 40px; gap: .5rem; margin-bottom: .5rem; align-items: end; }
    .rc-line .rc-sub { text-align: right; font-weight: 600; padding: .6rem .25rem; }
    .rc-head { font-size: .75rem; font-weight: 700; color: #6c757d; text-transform: uppercase; }
    .rc-total { border: 2px solid #212529; border-radius: .5rem; padding: .5rem 1rem; min-width: 220px; text-align: right; }
    .rc-total b { font-size: 1.6rem; }
    @media (max-width: 767.98px) {
        .rc-head { display: none; }
        .rc-line { grid-template-columns: 1fr 1fr; padding: .6rem; border: 1px solid #dee2e6; border-radius: .5rem; }
        .rc-line .rc-concept { grid-column: 1 / -1; order: -1; }
        .rc-line .rc-sub { text-align: left; }
        .rc-line .rc-del { justify-self: end; }
        .rc-line label.rc-lbl { display: block; font-size: .7rem; color: #6c757d; margin: 0; }
    }
    @media (min-width: 768px) { .rc-line label.rc-lbl { display: none; } }
</style>

<div class="container-fluid px-3 px-md-4 py-3">
    <div class="rc-card">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <h4 class="mb-0"><i class="fa-solid fa-receipt me-2"></i>Nuevo recibo</h4>
            <a href="/receipts" class="btn btn-outline-secondary btn-sm">Ver recibos</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Fecha</label>
                        <input type="date" id="rcDate" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">Nombre del cliente</label>
                        <input type="text" id="rcClient" class="form-control" list="rcClients" maxlength="150" autocomplete="off" placeholder="Nombre de quien paga">
                        <datalist id="rcClients">
                            <?php foreach ($clients as $c): ?><option value="<?= esc($c) ?>"><?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="rc-line rc-head"><div>Cant.</div><div>Concepto</div><div>Valor</div><div class="text-end">Sub. total</div><div></div></div>
                <div id="rcLines"></div>
                <button type="button" class="btn btn-outline-primary btn-sm mb-3" id="rcAdd"><i class="fa-solid fa-plus me-1"></i>Agregar línea</button>

                <div class="d-flex justify-content-end">
                    <div class="rc-total">Total <b id="rcTotal">$0.00</b></div>
                </div>
            </div>
            <div class="card-footer bg-transparent d-flex flex-wrap gap-2 justify-content-end">
                <button type="button" class="btn btn-outline-success" id="rcSaveAgain">Guardar y registrar otro</button>
                <button type="button" class="btn btn-success" id="rcSave">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content;
    const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content;
    const $lines = document.getElementById('rcLines');
    const money = n => '$' + (Math.round(n * 100) / 100).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

    function addLine(v) {
        v = v || {};
        const d = document.createElement('div');
        d.className = 'rc-line';
        d.innerHTML =
            '<div><label class="rc-lbl">Cant.</label><input type="number" class="form-control rc-q" min="0" step="any" value="' + (v.q ?? 1) + '"></div>' +
            '<div class="rc-concept"><label class="rc-lbl">Concepto</label><textarea class="form-control rc-c" rows="1" maxlength="255" placeholder="Concepto (Enter = nueva línea)" style="resize:vertical"></textarea></div>' +
            '<div><label class="rc-lbl">Valor</label><input type="number" class="form-control rc-p" min="0" step="0.01" placeholder="0.00"></div>' +
            '<div><label class="rc-lbl">Sub. total</label><div class="rc-sub">$0.00</div></div>' +
            '<div class="rc-del"><button type="button" class="btn btn-outline-danger btn-sm" title="Quitar"><i class="fa-solid fa-xmark"></i></button></div>';
        d.querySelector('.rc-del button').onclick = () => { if ($lines.children.length > 1) { d.remove(); calc(); } else { d.querySelectorAll('input').forEach(i => i.value = ''); d.querySelector('.rc-q').value = 1; calc(); } };
        d.addEventListener('input', calc);
        const ta = d.querySelector('.rc-c'); ta.addEventListener('input', () => { ta.style.height = 'auto'; ta.style.height = ta.scrollHeight + 2 + 'px'; });
        $lines.appendChild(d);
    }

    function calc() {
        let t = 0;
        $lines.querySelectorAll('.rc-line').forEach(l => {
            const s = Math.round((parseFloat(l.querySelector('.rc-q').value) || 0) * (parseFloat(l.querySelector('.rc-p').value) || 0) * 100) / 100;
            l.querySelector('.rc-sub').textContent = money(s);
            t += s;
        });
        document.getElementById('rcTotal').textContent = money(t);
    }

    function reset() {
        $lines.innerHTML = '';
        addLine();
        document.getElementById('rcClient').value = '';
        calc();
        document.getElementById('rcClient').focus();
    }

    async function save(again) {
        const items = [...$lines.querySelectorAll('.rc-line')].map(l => ({
            quantity: l.querySelector('.rc-q').value,
            concept: l.querySelector('.rc-c').value,
            unit_price: l.querySelector('.rc-p').value,
        }));
        const h = {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
        if (csrfHeader && csrfToken) h[csrfHeader] = csrfToken;
        const btns = document.querySelectorAll('#rcSave, #rcSaveAgain');
        btns.forEach(b => b.disabled = true);
        try {
            const r = await fetch('/receipts/create', {method: 'POST', headers: h, body: JSON.stringify({
                receipt_date: document.getElementById('rcDate').value,
                client_name: document.getElementById('rcClient').value,
                items,
            })});
            const j = await r.json();
            if (j.status !== 'success') { Swal.fire({icon: 'error', title: 'No se guardó', text: j.message || 'Error'}); return; }
            if (again) {
                Swal.fire({icon: 'success', title: j.message, timer: 1400, showConfirmButton: false});
                reset();
            } else {
                location.href = j.url;
            }
        } catch (e) {
            Swal.fire({icon: 'error', title: 'Error de conexión'});
        } finally {
            btns.forEach(b => b.disabled = false);
        }
    }

    document.getElementById('rcAdd').onclick = () => { addLine(); $lines.lastChild.querySelector('.rc-c').focus(); };
    document.getElementById('rcSave').onclick = () => save(false);
    document.getElementById('rcSaveAgain').onclick = () => save(true);
    addLine();
})();
</script>
<?= $this->endSection() ?>
