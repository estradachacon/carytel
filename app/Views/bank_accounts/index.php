<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h4 class="header-title">Listado de Cuentas bancarias</h4>
                <?php if (tienePermiso('crear_cuenta_bancaria')): ?>
                    <button class="btn btn-warning btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#newAccountModal">
                        <i class="fa-solid fa-plus"></i> Crear nueva cuenta
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <!-- Modo Escritorio -->
                <div class="row mb-3 justify-content-between">
                    <div class="col-md-6">
                        <label for="searchInput">Buscar cuenta</label>
                        <div class="input-group">
                            <input type="text" id="searchInput" class="form-control" placeholder="Nombre de banco, numero de cuenta o ID"
                                value="<?= esc($q ?? '') ?>">
                            <div class="input-group-append">
                                <span class="input-group-text" id="loading-spinner" style="display: none;">
                                    <i class="fa fa-spinner fa-spin"></i>
                                </span>
                                <button class="btn btn-secondary" id="clearSearchBtn" style="display: none;">
                                    <i class="fa fa-times"></i> Limpiar
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="d-flex justify-content-end align-items-center mt-4">
                            <label for="perPageSelect" class="mr-2 mb-0">Resultados:</label>
                            <select id="perPageSelect" class="form-control form-control-sm" style="width: 80px;">
                                <option value="5" <?= ($perPage == 5) ? 'selected' : '' ?>>5</option>
                                <option value="10" <?= ($perPage == 10) ? 'selected' : '' ?>>10</option>
                                <option value="20" <?= ($perPage == 20) ? 'selected' : '' ?>>20</option>
                                <option value="50" <?= ($perPage == 50) ? 'selected' : '' ?>>50</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div id="table-container">
                    <!-- Modo Escritorio -->
                    <div class="d-none d-md-block" id="desktop-container">
                        <?= $this->include('bank_accounts/_account_table') ?>
                    </div>

                    <!-- Modo Movil -->
                    <div class="d-block d-md-none" id="mobile-container">
                        <?= $this->include('bank_accounts/_account_cards') ?>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="newAccountModal" tabindex="-1" aria-labelledby="newAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="newAccountModalLabel">
                    Crear Nueva Cuenta
                </h5>

                <!-- ✅ BS5 -->
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form id="newAccountForm">
                <div class="modal-body">

                    <!-- Datos bancarios -->
                    <div class="mb-3">
                        <label class="form-label">Nombre del Banco</label>
                        <input type="text" class="form-control text-uppercase" name="bank_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Titular de la cuenta</label>
                        <input type="text" class="form-control" name="holder_name" maxlength="150" placeholder="Nombre completo del titular" required>
                    </div>

                    <!-- Numero de cuenta -->
                    <div class="mb-3">
                        <label class="form-label">Numero de Cuenta</label>
                        <input type="text" class="form-control" name="account_number" placeholder="Ej: 1234567890" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tipo de Cuenta</label>
                        <select name="account_type" id="account_type" class="form-select" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="ahorro">Ahorro</option>
                            <option value="corriente">Corriente</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text-area" class="form-control" name="description" placeholder="Ej: Cuenta de ahorro" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-check"></i> Crear Cuenta
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
<script>
    // Copiar datos de la cuenta (funciona también en http, donde navigator.clipboard no existe)
    function copyAccountText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy') ? resolve() : reject();
            } catch (e) {
                reject(e);
            } finally {
                document.body.removeChild(ta);
            }
        });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.copy-account-btn');
        if (!btn) return;
        e.preventDefault();
        const text = btn.dataset.copy;
        copyAccountText(text).then(function () {
            Swal.fire({
                toast: true, position: 'top-end', icon: 'success',
                title: 'Datos copiados', timer: 1500, showConfirmButton: false
            });
        }).catch(function () {
            Swal.fire({ icon: 'info', title: 'Copia manual', html: '<pre class="text-start mb-0">' + $('<div>').text(text).html() + '</pre>' });
        });
    });

    const accountSearchUrl = "<?= base_url('accounts-list') ?>";

    $(document).ready(function () {
    $('#newAccountForm').on('submit', function (e) {
        e.preventDefault();

        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const formData = new FormData(this);

        // Si tienes CSRF habilitado en CodeIgniter 4, toma los nombres/valores desde meta o inputs ocultos
        const csrfName = $('meta[name="csrf-name"]').attr('content');
        const csrfHash = $('meta[name="csrf-hash"]').attr('content');
        if (csrfName && csrfHash) {
            formData.append(csrfName, csrfHash);
        }

        // Normalizar bank_name a mayúsculas antes de enviar
        const bankNameInput = $form.find('input[name="bank_name"]');
        if (bankNameInput.length) {
            formData.set('bank_name', bankNameInput.val().trim().toUpperCase());
        }

        $.ajax({
            url: '<?= base_url('bank-accounts/create') ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function () {
                $submitBtn.prop('disabled', true);
            },
            success: function (response) {

                if (response.status === 'success' || response.ok) {
                    const modalEl = document.getElementById('newAccountModal');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }

                    $form[0].reset();

                    Swal.fire({
                        icon: 'success',
                        title: 'Guardado',
                        text: response.message || 'Cuenta bancaria creada correctamente.',
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        if (typeof window.refreshAccountsTable === 'function') {
                            window.refreshAccountsTable(1);
                        } else {
                            window.location.reload();
                        }
                    });

                    // Si usas DataTables, recarga aquí: tabla.ajax.reload(null, false);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Atención',
                        text: response.message || 'No se pudo guardar la cuenta.'
                    });
                }
            },
            error: function (xhr) {
                let msg = 'Ocurrió un error al comunicarse con el servidor.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg
                });
            },
            complete: function () {
                $submitBtn.prop('disabled', false);
            }
        });
    });
});
    
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const tableContainer = document.getElementById('table-container');
        const loadingSpinner = document.getElementById('loading-spinner');
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        const perPageSelect = document.getElementById('perPageSelect');
        const baseUrl = '<?= base_url('bank-accounts/searchAjax') ?>';

        let searchTimeout;

        function loadResults(query = '', page = 1) {
            const perPage = perPageSelect.value;
            const url = `${baseUrl}?q=${encodeURIComponent(query)}&page=${page}&perPage=${perPage}`;

            loadingSpinner.style.display = 'inline-block';

            fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.text())
                .then(html => {
                    tableContainer.innerHTML = html;
                    loadingSpinner.style.display = 'none';
                    updateClearButton(query);
                    rebindEvents();
                })
                .catch(() => {
                    loadingSpinner.style.display = 'none';
                    tableContainer.innerHTML =
                        '<div class="alert alert-danger">Error al cargar los datos.</div>';
                });
        }
        perPageSelect.addEventListener('change', () => {
            loadResults(searchInput.value.trim(), 1);
        });

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();

            searchTimeout = setTimeout(() => {
                loadResults(query, 1);
            }, 300);
        });

        clearSearchBtn.addEventListener('click', function() {
            searchInput.value = '';
            loadResults('', 1);
            updateClearButton('');
        });

        function updateClearButton(query) {
            clearSearchBtn.style.display = query.length ? 'inline-block' : 'none';
        }

        function rebindEvents() {

            document.querySelectorAll('#pagination-links a').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = new URL(this.href);
                    const page = url.searchParams.get('page') || 1;
                    loadResults(searchInput.value.trim(), page);
                });
            });

            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.onclick = handleDelete;
            });
            document.querySelectorAll('.toggle-details').forEach(btn => {
                btn.onclick = function() {
                    const details = this.closest('.card').querySelector('.details');
                    details.classList.toggle('d-none');
                    this.textContent = details.classList.contains('d-none') ?
                        'Ver' :
                        'Ocultar';
                };
            });
        }

        function handleDelete() {
            const id = this.dataset.id;

            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Esta acción no se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(result => {
                if (!result.isConfirmed) return;

                fetch("<?= base_url('bank-accounts/delete') ?>", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams({
                            id
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        Swal.fire({
                            icon: data.status,
                            title: data.status === 'success' ? 'Éxito' : 'Error',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        });

                        if (data.status === 'success') {
                            loadResults(searchInput.value.trim());
                        }
                    });
            });
        }

        rebindEvents();
        updateClearButton(searchInput.value.trim());
       
        window.refreshAccountsTable = function (page = 1) {
            const currentQuery = document.getElementById('searchInput')?.value.trim() || '';
            loadResults(currentQuery, page);
        };
    });
</script>

<?= $this->endSection() ?>