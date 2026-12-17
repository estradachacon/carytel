<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<?php
$canCreate = tienePermiso('crear_clientes_favoritos');
$canEdit   = tienePermiso('editar_clientes_favoritos');
$canDelete = tienePermiso('eliminar_clientes_favoritos');
?>
<div class="container-fluid px-3 px-md-4 py-3" style="max-width: 760px">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <h4 class="mb-0 me-auto"><i class="fa-solid fa-star me-2 text-warning"></i>Clientes favoritos</h4>
        <a href="<?= base_url('favorite-clients/export') ?>" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-csv"></i> Exportar CSV</a>
        <?php if ($canCreate): ?>
            <button type="button" class="btn btn-sm btn-outline-primary" id="fcImportBtn"><i class="fa-solid fa-file-import"></i> Importar CSV</button>
            <input type="file" id="fcImportFile" class="d-none" accept=".csv,text/csv">
        <?php endif; ?>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if ($canCreate): ?>
                <form id="fcForm" class="input-group mb-3" autocomplete="off">
                    <input type="text" id="fcName" class="form-control" maxlength="150" placeholder="Nombre del cliente institucional" required>
                    <button class="btn btn-success" type="submit"><i class="fa-solid fa-plus"></i> Agregar</button>
                </form>
            <?php endif; ?>

            <input type="search" id="fcSearch" class="form-control form-control-sm mb-2" placeholder="Buscar…">

            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Nombre</th><th style="width:110px" class="text-center">Acciones</th></tr></thead>
                <tbody id="fcBody">
                <?php foreach ($clients as $c): ?>
                    <tr data-id="<?= (int) $c->id ?>">
                        <td class="fc-name"><?= esc($c->name) ?></td>
                        <td class="text-center text-nowrap">
                            <?php if ($canEdit): ?><button class="btn btn-sm btn-primary fc-edit" title="Modificar"><i class="fa-solid fa-pen"></i></button><?php endif; ?>
                            <?php if ($canDelete): ?><button class="btn btn-sm btn-danger fc-del" title="Eliminar"><i class="fa-solid fa-trash"></i></button><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div id="fcEmpty" class="text-center text-muted py-4 <?= empty($clients) ? '' : 'd-none' ?>">Aún no hay clientes favoritos.</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlSave = '<?= base_url('favorite-clients/save') ?>';
    const urlDel  = '<?= base_url('favorite-clients/delete') ?>';
    const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content;
    const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content;
    const body = document.getElementById('fcBody');

    function post(url, data) {
        const h = { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' };
        if (csrfHeader && csrfToken) h[csrfHeader] = csrfToken;
        return fetch(url, { method: 'POST', headers: h, body: new URLSearchParams(data) }).then(r => r.json());
    }
    const fail = d => Swal.fire({ icon: 'error', title: 'Error', text: d.message || 'No se pudo completar.' });
    const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const canEdit = <?= $canEdit ? 'true' : 'false' ?>, canDelete = <?= $canDelete ? 'true' : 'false' ?>;
    const emptyMsg = document.getElementById('fcEmpty');
    const input = document.getElementById('fcName');

    function refreshEmpty() {
        emptyMsg.classList.toggle('d-none', body.querySelector('tr:not(.d-none)') !== null);
    }

    function rowHtml(id, name) {
        return '<tr data-id="' + id + '"><td class="fc-name">' + esc(name) + '</td><td class="text-center text-nowrap">' +
            (canEdit ? '<button class="btn btn-sm btn-primary fc-edit" title="Modificar"><i class="fa-solid fa-pen"></i></button> ' : '') +
            (canDelete ? '<button class="btn btn-sm btn-danger fc-del" title="Eliminar"><i class="fa-solid fa-trash"></i></button>' : '') +
            '</td></tr>';
    }

    // Inserta en orden alfabético
    function insertRow(id, name) {
        const tmp = document.createElement('tbody');
        tmp.innerHTML = rowHtml(id, name);
        const tr = tmp.firstElementChild;
        const rows = Array.from(body.querySelectorAll('tr'));
        const next = rows.find(r => r.querySelector('.fc-name').textContent.localeCompare(name, 'es', { sensitivity: 'base' }) > 0);
        body.insertBefore(tr, next || null);
        tr.classList.add('table-success');
        setTimeout(() => tr.classList.remove('table-success'), 1500);
        tr.scrollIntoView({ block: 'nearest' });
        refreshEmpty();
    }

    let adding = false;
    document.getElementById('fcForm')?.addEventListener('submit', e => {
        e.preventDefault();
        if (adding || !input.value.trim()) return;
        adding = true;
        post(urlSave, { name: input.value })
            .then(d => {
                if (d.status !== 'success') return fail(d).then(() => input.focus());
                insertRow(d.id, d.name);
                input.value = '';
                input.focus();
            })
            .catch(() => fail({}))
            .finally(() => { adding = false; });
    });

    document.getElementById('fcSearch').addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        body.querySelectorAll('tr').forEach(tr => {
            tr.classList.toggle('d-none', !tr.querySelector('.fc-name').textContent.toLowerCase().includes(q));
        });
        refreshEmpty();
    });

    body.addEventListener('click', e => {
        const tr = e.target.closest('tr');
        if (!tr) return;
        const id = tr.dataset.id, name = tr.querySelector('.fc-name').textContent;
        if (e.target.closest('.fc-edit')) {
            Swal.fire({ title: 'Modificar cliente', input: 'text', inputValue: name, inputAttributes: { maxlength: 150 },
                showCancelButton: true, confirmButtonText: 'Guardar', cancelButtonText: 'Cancelar' })
            .then(r => {
                if (!r.isConfirmed) return;
                post(urlSave, { id, name: r.value }).then(d => {
                    if (d.status !== 'success') return fail(d);
                    tr.remove();
                    insertRow(id, d.name);
                });
            });
        } else if (e.target.closest('.fc-del')) {
            Swal.fire({ title: '¿Eliminar "' + name + '"?', icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#d33', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' })
            .then(r => {
                if (!r.isConfirmed) return;
                post(urlDel, { id }).then(d => {
                    if (d.status !== 'success') return fail(d);
                    tr.remove();
                    refreshEmpty();
                });
            });
        }
    });

    // Importar favoritos desde un CSV (una columna con el nombre)
    const impBtn = document.getElementById('fcImportBtn'), impFile = document.getElementById('fcImportFile');
    if (impBtn) {
        impBtn.addEventListener('click', () => impFile.click());
        impFile.addEventListener('change', () => {
            const file = impFile.files[0];
            if (!file) return;
            const fd = new FormData();
            fd.append('file', file);
            const h = { 'X-Requested-With': 'XMLHttpRequest' };
            if (csrfHeader && csrfToken) h[csrfHeader] = csrfToken;
            Swal.fire({ title: 'Importando…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            fetch('<?= base_url('favorite-clients/import') ?>', { method: 'POST', headers: h, body: fd })
                .then(r => r.json().then(d => ({ ok: r.ok, d })))
                .then(({ ok, d }) => {
                    if (!ok || d.status !== 'success') throw new Error(d.message || 'No se pudo importar.');
                    return Swal.fire({ icon: 'success', title: 'Importación lista',
                        text: d.added + ' agregado(s), ' + d.skipped + ' repetido(s) omitido(s).' }).then(() => location.reload());
                })
                .catch(err => Swal.fire({ icon: 'error', title: 'Error', text: err.message }))
                .finally(() => { impFile.value = ''; });
        });
    }

    input?.focus();});
</script>
<?= $this->endSection() ?>
