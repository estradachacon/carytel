<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<style>
    .xl-drop { border: 2px dashed #9aa3ab; border-radius: .75rem; padding: 1.6rem 1rem; text-align: center; background: #f8fafc; cursor: pointer; transition: .15s; }
    .xl-drop.over { border-color: #198754; background: #e9f7ef; }
    .xl-drop .fa-file-excel { font-size: 2.2rem; color: #198754; }
    #xClientList { max-height: 40vh; overflow-y: auto; overflow-x: hidden; }
    @media (max-width: 575.98px) { #xClientList { max-height: calc(100vh - 300px); } }
    #xClientList table { table-layout: fixed; width: 100%; margin: 0; }
    #xClientList thead th { position: sticky; top: 0; z-index: 1; background: #eef1f4; font-size: .78rem; font-weight: 600; padding: .3rem .5rem; border-bottom: 1px solid #c8ccd0; }
    #xClientList td { padding: .3rem .5rem; vertical-align: middle; border-bottom: 1px solid #e9ecef; }
    #xClientList .row-c:hover td { background: #f1f4f7; }
    #xClientList .c-n { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #xClientList .c-n label { cursor: pointer; margin: 0; }
    /* El check se dibuja siempre dentro de su celda, sin depender de estilos del tema */
    #xClientList input.x-chk { position: static !important; float: none !important; margin: 0 !important; opacity: 1 !important;
        width: 1.1rem; height: 1.1rem; -webkit-appearance: checkbox; appearance: auto; cursor: pointer; display: inline-block; vertical-align: middle; }
</style>
<div class="container-fluid px-3 px-md-4 py-3" style="max-width: 1000px">
    <h4 class="mb-3"><i class="fa-solid fa-file-excel me-2 text-success"></i>Reporte de Excel</h4>

    <div class="card shadow-sm">
        <div class="card-body">
            <div id="xDrop" class="xl-drop mb-3" tabindex="0">
                <i class="fa-solid fa-file-excel d-block mb-2"></i>
                <div class="fw-semibold" id="xDropText">Arrastra aquí el reporte de Excel o haz clic para elegirlo</div>
                <div class="small text-muted">Solo archivos .xlsx</div>
                <input type="file" id="xFile" class="d-none" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
            </div>

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="xRename" checked>
                <label class="form-check-label fw-semibold" for="xRename">Renombrar archivo al descargar</label>
            </div>

            <div id="xOptions" class="ps-4 mb-3">
                <?php $i = 0; foreach ($prefixes as $key => $label): $i++; ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="prefix" id="xp<?= $i ?>" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>">
                        <label class="form-check-label" for="xp<?= $i ?>"><?= esc($label) ?> + <span class="text-muted">nombre original</span></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-light border rounded p-2 mb-3 small">
                <span class="text-muted">Se descargará como:</span>
                <strong id="xPreview" class="ms-1">—</strong>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <label class="fw-semibold mb-0" for="xSummary">Hoja "Resumen" (entregas en proceso)</label>
                <select id="xSummary" class="form-select form-select-sm" style="width:auto">
                    <option value="0">No incluir</option>
                    <option value="1">Incluir en el reporte</option>
                </select>
            </div>

            <button type="button" class="btn btn-success" id="xBtn" disabled><i class="fa-solid fa-table-list me-1"></i> Elegir clientes y procesar</button>
        </div>
    </div>
</div>

<div class="container-fluid px-3 px-md-4 pb-4" style="max-width: 1000px">
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <span class="fw-bold me-auto">ENTREGAS EN PROCESO, SIN ORDEN DE COMPRA</span>
            <a href="<?= base_url('delivery-notes/export') ?>" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-csv"></i> Exportar CSV</a>
            <button type="button" class="btn btn-sm btn-outline-primary" id="nImportBtn"><i class="fa-solid fa-file-import"></i> Importar CSV</button>
            <input type="file" id="nImportFile" class="d-none" accept=".csv,text/csv">
        </div>
        <div class="card-body">
            <form id="nForm" class="row g-2 mb-3" autocomplete="off">
                <input type="hidden" id="nId">
                <div class="col-12 col-md-4"><input type="text" id="nDesc" class="form-control form-control-sm" maxlength="255" placeholder="Descripción"></div>
                <div class="col-6 col-md-2"><input type="text" id="nNum" class="form-control form-control-sm" maxlength="30" placeholder="N° nota de envío"></div>
                <div class="col-6 col-md-2"><input type="date" id="nDate" class="form-control form-control-sm" title="Fecha de emisión"></div>
                <div class="col-6 col-md-2"><input type="text" id="nTotal" class="form-control form-control-sm" inputmode="decimal" placeholder="Total"></div>
                <div class="col-6 col-md-2"><input type="text" id="nObs" class="form-control form-control-sm" maxlength="255" placeholder="Observación"></div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-success" id="nSave"><i class="fa-solid fa-plus"></i> Agregar</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="nCancel">Cancelar edición</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Descripción</th><th>Nota de envío</th><th class="text-end">Total</th><th>Observación</th><th style="width:90px" class="text-center">Acciones</th></tr>
                    </thead>
                    <tbody id="nBody"></tbody>
                    <tfoot><tr class="fw-bold"><td colspan="2" class="text-end">Total pendiente</td><td class="text-end" id="nSum">$0.00</td><td colspan="2"></td></tr></tfoot>
                </table>
            </div>
            <div id="nEmpty" class="text-center text-muted py-3 d-none">No hay entregas en proceso.</div>
        </div>
    </div>
</div>

<!-- Clientes encontrados en el archivo -->
<div class="modal fade" id="xModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-star text-warning me-2"></i>Clientes institucionales</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Se encontraron <strong id="xCount">0</strong> clientes. Los marcados irán en <strong>Ventas institucionales</strong>;
                    los demás, en <strong>Ventas privadas</strong>. Los favoritos ya vienen marcados (<i class="fa-solid fa-star text-warning"></i>).
                </p>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <input type="search" id="xSearch" class="form-control form-control-sm" style="max-width:260px" placeholder="Buscar cliente…">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="xAll">Marcar visibles</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="xNone">Desmarcar visibles</button>
                    <button type="button" class="btn btn-sm btn-outline-warning" id="xFavs"><i class="fa-solid fa-star"></i> Solo favoritos</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="xRefreshFavs" title="Volver a consultar la lista de favoritos"><i class="fa-solid fa-rotate"></i> Actualizar favoritos</button>
                    <span class="ms-auto small align-self-center">Seleccionados: <strong id="xSel">0</strong></span>
                </div>
                <div id="xClientList" class="border rounded"></div>
                <div id="xWarn" class="alert alert-warning py-2 small mt-2 mb-0 d-none"></div>

                <!-- Nombre del archivo (misma selección que en la página) -->
                <div class="border rounded p-2 mt-3" id="xmName">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="xmRename">
                            <label class="form-check-label fw-semibold" for="xmRename">Renombrar archivo</label>
                        </div>
                        <div id="xmOptions" class="d-flex flex-wrap gap-3">
                            <?php $j = 0; foreach ($prefixes as $key => $label): $j++; ?>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="mprefix" id="xmp<?= $j ?>" value="<?= esc($key) ?>">
                                    <label class="form-check-label" for="xmp<?= $j ?>"><?= esc($label) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="small mt-2"><span class="text-muted">Se descargará como:</span> <strong id="xmPreview">—</strong></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="xProcess"><i class="fa-solid fa-download me-1"></i> Procesar y descargar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const canFav = <?= tienePermiso('crear_clientes_favoritos') ? 'true' : 'false' ?>;
    const urls = { favorites: '<?= base_url('excel-reports/favorites') ?>', favSave: '<?= base_url('favorite-clients/save') ?>', analyze: '<?= base_url('excel-reports/analyze') ?>', process: '<?= base_url('excel-reports/process') ?>' };
    const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content;
    const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content;
    const $ = id => document.getElementById(id);
    const fileEl = $('xFile'), drop = $('xDrop'), renameEl = $('xRename'), optsEl = $('xOptions'), prevEl = $('xPreview'), btn = $('xBtn');
    const radios = () => Array.from(document.querySelectorAll('input[name="prefix"]'));
    const money = n => '$' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    document.querySelectorAll('.modal').forEach(m => document.body.appendChild(m));
    const modal = new bootstrap.Modal($('xModal'));

    let fileName = '', token = '', clients = [], selected = new Set(), busy = false;

    function headers() {
        const h = { 'X-Requested-With': 'XMLHttpRequest' };
        if (csrfHeader && csrfToken) h[csrfHeader] = csrfToken;
        return h;
    }
    const baseName = () => fileName.replace(/\.xlsx$/i, '');
    const nameReady = () => !renameEl.checked || radios().some(r => r.checked);

    function updateName() {
        const rename = renameEl.checked;
        optsEl.classList.toggle('opacity-50', !rename);
        radios().forEach(r => r.disabled = !rename);
        const chosen = radios().find(r => r.checked);
        let text = '—';
        if (fileName) {
            if (!rename) text = baseName() + '.xlsx';
            else text = chosen ? chosen.dataset.label + ' ' + baseName() + '.xlsx' : 'Elige una opción de nombre';
        }
        prevEl.textContent = text;
        btn.disabled = !token || busy;

        // Copia el estado al modal
        $('xmRename').checked = rename;
        $('xmOptions').classList.toggle('opacity-50', !rename);
        document.querySelectorAll('input[name="mprefix"]').forEach(m => {
            m.disabled = !rename;
            m.checked = !!chosen && m.value === chosen.value;
        });
        $('xmPreview').textContent = text;
        $('xmName').classList.toggle('border-danger', rename && !chosen && !!fileName && $('xmName').dataset.warn === '1');
    }

    // ---------- Cargar y analizar ----------
    function loadFile(file) {
        if (!file) return;
        if (!/\.xlsx$/i.test(file.name)) {
            Swal.fire({ icon: 'warning', title: 'Archivo no válido', text: 'Solo se aceptan archivos .xlsx.' });
            return;
        }
        fileName = file.name; token = ''; clients = []; selected = new Set();
        $('xDropText').textContent = file.name;
        updateName();

        busy = true;
        Swal.fire({ title: 'Leyendo el archivo…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const fd = new FormData();
        fd.append('file', file);
        fetch(urls.analyze, { method: 'POST', headers: headers(), body: fd })
            .then(r => r.json().then(d => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                if (!ok || d.status !== 'success') throw new Error(d.message || 'No se pudo leer el archivo.');
                token = d.token; clients = d.clients;
                selected = new Set(clients.filter(c => c.favorite).map(c => c.key));
                Swal.close();
                openModal(d.skipped);
            })
            .catch(err => {
                $('xDropText').textContent = 'Arrastra aquí el reporte de Excel o haz clic para elegirlo';
                fileName = '';
                Swal.fire({ icon: 'error', title: 'Error', text: err.message });
            })
            .finally(() => { busy = false; updateName(); });
    }

    drop.addEventListener('click', () => fileEl.click());
    drop.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileEl.click(); } });
    fileEl.addEventListener('change', () => { loadFile(fileEl.files[0]); fileEl.value = ''; });
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', e => loadFile(e.dataTransfer.files[0]));
    // Soltar el archivo fuera de la zona no debe abrirlo en el navegador
    ['dragover', 'drop'].forEach(ev => window.addEventListener(ev, e => e.preventDefault()));

    renameEl.addEventListener('change', updateName);
    // Cambios hechos desde el modal se llevan a los controles de la página
    $('xmRename').addEventListener('change', e => { renameEl.checked = e.target.checked; updateName(); });
    document.querySelectorAll('input[name="mprefix"]').forEach(m => m.addEventListener('change', () => {
        const target = radios().find(r => r.value === m.value);
        if (target) target.checked = true;
        $('xmName').dataset.warn = '0';
        updateName();
    }));
    optsEl.addEventListener('change', updateName);
    btn.addEventListener('click', () => openModal(0));

    // ---------- Modal de clientes ----------
    function openModal(skipped) {
        $('xCount').textContent = clients.length;
        const warn = $('xWarn');
        warn.classList.toggle('d-none', !skipped);
        if (skipped) warn.textContent = skipped + ' fila(s) se omitieron porque no tienen una fecha válida.';
        $('xSearch').value = '';
        renderList();
        modal.show();
    }

    function rowHtml(c, i, hide) {
        return '<tr class="row-c' + (hide ? ' d-none' : '') + '" data-i="' + i + '">' +
            '<td style="width:38px" class="text-center"><input type="checkbox" class="x-chk" id="xc' + i + '"' + (selected.has(c.key) ? ' checked' : '') + '></td>' +
            '<td class="c-n" title="' + esc(c.name) + '"><label for="xc' + i + '">' +
            (c.favorite ? '<i class="fa-solid fa-star text-warning me-1" title="Es favorito"></i>' : '') + esc(c.name) + '</label></td>' +
            '<td class="text-end text-muted small" style="width:64px">' + c.docs + '</td>' +
            '<td class="text-end text-muted small text-nowrap" style="width:110px">' + money(c.total) + '</td>' +
            '<td class="text-end" style="width:104px">' +
            (!c.favorite && canFav ? '<button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 x-fav" title="Guardar en favoritos"><i class="fa-regular fa-star"></i> Favorito</button>' : '') +
            '</td></tr>';
    }
    function renderList() {
        const q = $('xSearch').value.trim().toLowerCase();
        const rows = clients.map((c, i) => rowHtml(c, i, q && !c.name.toLowerCase().includes(q))).join('');
        $('xClientList').innerHTML = rows
            ? '<table><colgroup><col style="width:40px"><col><col style="width:60px"><col style="width:105px"><col style="width:108px"></colgroup><thead><tr><th></th><th>Cliente</th><th class="text-end">Docs.</th><th class="text-end">Venta</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>'
            : '<div class="p-3 text-center text-muted">No se encontraron clientes.</div>';
        updateSel();
    }
    function updateSel() { $('xSel').textContent = selected.size; }

    $('xClientList').addEventListener('change', e => {
        const row = e.target.closest('.row-c');
        if (!row) return;
        const key = clients[row.dataset.i].key;
        e.target.checked ? selected.add(key) : selected.delete(key);
        updateSel();
    });
    // Guardar un cliente nuevo en favoritos, directo y sin preguntas
    $('xClientList').addEventListener('click', e => {
        const b = e.target.closest('.x-fav');
        if (!b) return;
        const row = b.closest('.row-c'), c = clients[row.dataset.i];
        b.disabled = true;
        b.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
        fetch(urls.favSave, { method: 'POST', headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded' }, headers()), body: new URLSearchParams({ name: c.name }) })
            .then(r => r.json())
            .then(d => {
                if (d.status !== 'success') throw new Error(d.message || 'No se pudo guardar.');
                c.favorite = true;
                selected.add(c.key);
                row.outerHTML = rowHtml(c, row.dataset.i, false);
                updateSel();
            })
            .catch(err => {
                b.disabled = false;
                b.innerHTML = '<i class="fa-regular fa-star"></i> Favorito';
                Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: err.message, showConfirmButton: false, timer: 3000 });
            });
    });
    // Reconsultar la lista de favoritos (por si se agregaron o quitaron en otra pestaña)
    $('xRefreshFavs').addEventListener('click', () => {
        const b = $('xRefreshFavs');
        b.disabled = true;
        b.querySelector('i').classList.add('fa-spin');
        fetch(urls.favorites + '?_=' + Date.now(), { headers: headers(), cache: 'no-store' })
            .then(r => r.json())
            .then(d => {
                if (d.status !== 'success') throw new Error(d.message || 'No se pudo consultar.');
                const favs = new Set(d.keys);
                let added = 0, removed = 0;
                clients.forEach(c => {
                    const now = favs.has(c.key);
                    if (now && !c.favorite) { selected.add(c.key); added++; }
                    if (!now && c.favorite) { selected.delete(c.key); removed++; }
                    c.favorite = now;
                });
                renderList();
                const msg = added || removed ? ('Favoritos actualizados: +' + added + ' / -' + removed) : 'Los favoritos ya estaban al día';
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg, showConfirmButton: false, timer: 2500 });
            })
            .catch(err => Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: err.message, showConfirmButton: false, timer: 3000 }))
            .finally(() => { b.disabled = false; b.querySelector('i').classList.remove('fa-spin'); });
    });
    $('xSearch').addEventListener('input', renderList);
    const visible = () => Array.from($('xClientList').querySelectorAll('.row-c:not(.d-none)')).map(r => clients[r.dataset.i].key);
    $('xAll').addEventListener('click', () => { visible().forEach(k => selected.add(k)); renderList(); });
    $('xNone').addEventListener('click', () => { visible().forEach(k => selected.delete(k)); renderList(); });
    $('xFavs').addEventListener('click', () => { selected = new Set(clients.filter(c => c.favorite).map(c => c.key)); renderList(); });

    // ---------- Procesar y descargar ----------
    $('xProcess').addEventListener('click', () => {
        if (!nameReady()) {
            // Se queda en el modal: basta con elegir una opción de nombre aquí mismo
            $('xmName').dataset.warn = '1';
            updateName();
            $('xmName').scrollIntoView({ block: 'nearest' });
            Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Elige cómo nombrar el archivo', showConfirmButton: false, timer: 2500 });
            return;
        }
        const fd = new FormData();
        fd.append('token', token);
        fd.append('rename', renameEl.checked ? '1' : '0');
        const chosen = radios().find(r => r.checked);
        if (renameEl.checked && chosen) fd.append('prefix', chosen.value);
        fd.append('selected', JSON.stringify(Array.from(selected)));
        fd.append('include_summary', $('xSummary').value);

        const pbtn = $('xProcess');
        pbtn.disabled = true;
        fetch(urls.process, { method: 'POST', headers: headers(), body: fd })
            .then(async r => {
                if (!r.ok) {
                    const d = await r.json().catch(() => ({}));
                    throw new Error(d.message || 'No se pudo generar el reporte.');
                }
                const name = decodeURIComponent(r.headers.get('X-File-Name') || 'reporte.xlsx');
                return r.blob().then(blob => ({ blob, name }));
            })
            .then(({ blob, name }) => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = name;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(a.href), 2000);
                modal.hide();
            })
            .catch(err => Swal.fire({ icon: 'error', title: 'Error', text: err.message }))
            .finally(() => { pbtn.disabled = false; });
    });

    // ---------- Entregas en proceso (notas de envío pendientes) ----------
    const nUrls = { save: '<?= base_url('delivery-notes/save') ?>', del: '<?= base_url('delivery-notes/delete') ?>' };
    let notes = <?= json_encode($notes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const today = () => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
    const nf = { id: $('nId'), desc: $('nDesc'), num: $('nNum'), date: $('nDate'), total: $('nTotal'), obs: $('nObs') };
    const nPost = data => fetch(data.__del ? nUrls.del : nUrls.save, {
        method: 'POST',
        headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded' }, headers()),
        body: new URLSearchParams(Object.fromEntries(Object.entries(data).filter(([k]) => k !== '__del')))
    }).then(r => r.json().then(d => ({ ok: r.ok, d })));

    function renderNotes() {
        notes.sort((a, b) => (a.issue_date + String(a.id).padStart(9, '0')).localeCompare(b.issue_date + String(b.id).padStart(9, '0')));
        $('nBody').innerHTML = notes.map(n =>
            '<tr data-id="' + n.id + '"><td>' + esc(n.description) + '</td><td class="text-nowrap">' + esc(n.label) + '</td>' +
            '<td class="text-end text-nowrap">' + money(n.total) + '</td><td>' + esc(n.observation) + '</td>' +
            '<td class="text-center text-nowrap"><button type="button" class="btn btn-sm btn-primary n-edit" title="Modificar"><i class="fa-solid fa-pen"></i></button> ' +
            '<button type="button" class="btn btn-sm btn-danger n-del" title="Eliminar"><i class="fa-solid fa-trash"></i></button></td></tr>').join('');
        $('nSum').textContent = money(notes.reduce((a, n) => a + n.total, 0));
        $('nEmpty').classList.toggle('d-none', notes.length > 0);
    }

    function resetNoteForm() {
        nf.id.value = ''; nf.desc.value = ''; nf.num.value = ''; nf.total.value = ''; nf.obs.value = '';
        nf.date.value = today();
        $('nSave').innerHTML = '<i class="fa-solid fa-plus"></i> Agregar';
        $('nCancel').classList.add('d-none');
        nf.desc.focus();
    }

    $('nForm').addEventListener('submit', e => {
        e.preventDefault();
        const btnSave = $('nSave');
        btnSave.disabled = true;
        nPost({ id: nf.id.value, description: nf.desc.value, note_number: nf.num.value, issue_date: nf.date.value, total: nf.total.value, observation: nf.obs.value })
            .then(({ ok, d }) => {
                if (!ok || d.status !== 'success') throw new Error(d.message || 'No se pudo guardar.');
                const i = notes.findIndex(n => n.id === d.note.id);
                if (i >= 0) notes[i] = d.note; else notes.push(d.note);
                renderNotes();
                resetNoteForm();
            })
            .catch(err => Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: err.message, showConfirmButton: false, timer: 3000 }))
            .finally(() => { btnSave.disabled = false; });
    });
    $('nCancel').addEventListener('click', resetNoteForm);

    $('nBody').addEventListener('click', e => {
        const tr = e.target.closest('tr');
        if (!tr) return;
        const n = notes.find(x => x.id === Number(tr.dataset.id));
        if (!n) return;
        if (e.target.closest('.n-edit')) {
            nf.id.value = n.id; nf.desc.value = n.description; nf.num.value = n.note_number; nf.date.value = n.issue_date;
            nf.total.value = n.total; nf.obs.value = n.observation;
            $('nSave').innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Guardar cambios';
            $('nCancel').classList.remove('d-none');
            nf.desc.focus();
        } else if (e.target.closest('.n-del')) {
            Swal.fire({ title: '¿Eliminar la nota ' + n.label + '?', icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#d33', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' })
            .then(r => {
                if (!r.isConfirmed) return;
                nPost({ __del: 1, id: n.id }).then(({ ok, d }) => {
                    if (!ok || d.status !== 'success') return Swal.fire({ icon: 'error', title: 'Error', text: d.message || 'No se pudo eliminar.' });
                    notes = notes.filter(x => x.id !== n.id);
                    if (nf.id.value === String(n.id)) resetNoteForm();
                    renderNotes();
                });
            });
        }
    });
    nf.total.addEventListener('input', () => { nf.total.value = nf.total.value.replace(/[^\d.,]/g, ''); });

    // Importar notas de envío desde un CSV: Descripción, Nota de envío, Fecha de emisión, Total, Observación
    $('nImportBtn').addEventListener('click', () => $('nImportFile').click());
    $('nImportFile').addEventListener('change', () => {
        const file = $('nImportFile').files[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('file', file);
        Swal.fire({ title: 'Importando…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        fetch('<?= base_url('delivery-notes/import') ?>', { method: 'POST', headers: headers(), body: fd })
            .then(r => r.json().then(d => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                if (!ok || d.status !== 'success') throw new Error(d.message || 'No se pudo importar.');
                notes = d.notes;
                renderNotes();
                const extra = d.errors && d.errors.length ? '<br><small class="text-danger">' + d.errors.map(esc).join('<br>') + '</small>' : '';
                return Swal.fire({ icon: d.added ? 'success' : 'info', title: 'Importación lista',
                    html: d.added + ' agregada(s), ' + d.skipped + ' omitida(s) (repetidas o con datos no válidos).' + extra });
            })
            .catch(err => Swal.fire({ icon: 'error', title: 'Error', text: err.message }))
            .finally(() => { $('nImportFile').value = ''; });
    });

    renderNotes();
    nf.date.value = today();

    updateName();
});
</script>
<?= $this->endSection() ?>
