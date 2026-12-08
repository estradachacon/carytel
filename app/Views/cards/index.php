<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h4 class="header-title">Listado de Tarjetas</h4>
                <?php if (tienePermiso('crear_tarjeta')): ?>
                    <button class="btn btn-warning btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#newCardModal">
                        <i class="fa-solid fa-plus"></i> Registrar nueva tarjeta
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <!-- Modo Escritorio -->
                <div class="row mb-3 justify-content-between">
                    <div class="col-md-6">
                        <label for="searchInput">Buscar tarjeta</label>
                        <div class="input-group">
                            <input type="text" id="searchInput" class="form-control" placeholder="Nombre de banco, numero de tarjeta o ID"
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
                        <?= $this->include('cards/_account_table') ?>
                    </div>

                    <!-- Modo Movil -->
                    <div class="d-block d-md-none" id="mobile-container">
                        <?= $this->include('cards/_account_cards') ?>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="newCardModal" tabindex="-1" aria-labelledby="newCardModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="newCardModalLabel">
                    Registrar Nueva Tarjeta
                </h5>

                <!-- ✅ BS5 -->
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form id="newCardForm">
                <div class="modal-body">

                    <div class="row">
                        <div class="mb-3 col-md-6">
                            <label class="form-label">Clase de tarjeta</label>
                            <select name="card_class" id="card_class" class="form-control form-select mb-1" required>
                                <option value="">Seleccionar clase</option>
                                <option value="visa">Visa</option>
                                <option value="mastercard">Mastercard</option>
                            </select>
                        </div>

                        <div class="mb-3 col-md-6">
                            <label class="form-label">Propietario</label>
                            <input type="text" class="form-control text-uppercase" name="propietary" required>
                        </div>
                    </div>

                    <!-- Datos bancarios -->
                    <div class="mb-3">
                        <label class="form-label">Nombre del Banco</label>
                        <input type="text" class="form-control text-uppercase" name="bank_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nombre de la tarjeta</label>
                        <input type="text" class="form-control text-uppercase" name="card_name" required>
                    </div>

                    <!-- Numero de cuenta -->
                    <div class="mb-3">
                        <label class="form-label">Numero de Tarjeta</label>
                        <input type="text"
                            id="card_number"
                            name="card_number"
                            class="form-control"
                            placeholder="Ej: 1234 5678 9101 1121"
                            maxlength="19"
                            inputmode="numeric"
                            autocomplete="cc-number"
                            required>
                    </div>

                    <script>
                        document.getElementById('card_number').addEventListener('input', function(e) {
                            let digits = e.target.value.replace(/\D/g, '').slice(0, 16);
                            let formatted = digits.replace(/(.{4})/g, '$1 ').trim();
                            e.target.value = formatted;
                        });
                    </script>

                    <div class="form-row">
                        <div class="form-group col-md-4 mb-2">
                            <label for="card_type">Tipo de Tarjeta</label>
                            <select name="card_type" id="card_type" class="form-control" required>
                                <option value="">Escoger</option>
                                <option value="credito">Crédito</option>
                                <option value="debito">Débito</option>
                            </select>
                        </div>

                        <div class="form-group col-md-4 mb-2">
                            <label for="card_valid">Vencimiento</label>
                            <input type="text"
                                id="card_valid"
                                name="card_valid"
                                class="form-control"
                                placeholder="MM/AA"
                                maxlength="5"
                                inputmode="numeric">
                        </div>

                        <div class="form-group col-md-4 mb-2">
                            <label for="card_sec">Sec</label>
                            <input type="text"
                                id="card_sec"
                                name="card_sec"
                                class="form-control"
                                placeholder="Ej: 123"
                                maxlength="3"
                                inputmode="numeric"
                                autocomplete="cc-csc">
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="linkedAccountWrap">
                        <label class="form-label" for="bank_account_id">Cuenta bancaria asociada</label>
                        <select name="bank_account_id" id="bank_account_id" class="form-select">
                            <option value="">Sin asociar</option>
                            <?php foreach (($bankAccounts ?? []) as $ba): ?>
                                    <option value="<?= (int) $ba->id ?>"><?= esc($ba->bankname) ?> ··<?= esc(substr(preg_replace('/\D/', '', (string) $ba->account_number), -4)) ?> (<?= esc(ucfirst((string) $ba->type)) ?>)</option>
                                <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Los movimientos hechos con esta tarjeta de débito afectarán el saldo de esta cuenta.</small>
                    </div>

                    <script>
                        document.getElementById('card_type').addEventListener('change', function() {
                            const isDebit = this.value === 'debito';
                            document.getElementById('linkedAccountWrap').classList.toggle('d-none', !isDebit);
                            if (!isDebit) document.getElementById('bank_account_id').value = '';
                        });
                        document.getElementById('card_valid').addEventListener('input', function(e) {
                            let digits = e.target.value.replace(/\D/g, '').slice(0, 4);

                            if (digits.length >= 3) {
                                e.target.value = digits.slice(0, 2) + '/' + digits.slice(2);
                            } else {
                                e.target.value = digits;
                            }
                        });
                    </script>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-check"></i> Crear Tarjeta
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                </div>
            </form>

        </div>
    </div>
</div>
<script>
    const cardSearchUrl = "<?= base_url('cards-list') ?>";

    $(document).ready(function() {
        $('#newCardForm').on('submit', function(e) {
            e.preventDefault();

            const $form = $(this);
            const $submitBtn = $form.find('button[type="submit"]');
            const formData = new FormData(this);

            // Normalizar bank_name a mayúsculas antes de enviar
            const bankNameInput = $form.find('input[name="bank_name"]');
            if (bankNameInput.length) {
                formData.set('bank_name', bankNameInput.val().trim().toUpperCase());
            }

            $.ajax({
                url: '<?= base_url('cards/create') ?>',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                beforeSend: function() {
                    $submitBtn.prop('disabled', true);
                },
                success: function(response) {

                    if (response.status === 'success' || response.ok) {
                        const modalEl = document.getElementById('newCardModal');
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
                            if (typeof window.refreshCardsTable === 'function') {
                                window.refreshCardsTable(1);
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
                error: function(xhr) {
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
                complete: function() {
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
        const baseUrl = '<?= base_url('cards/searchAjax') ?>';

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

                fetch("<?= base_url('cards/delete') ?>", {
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

        window.refreshCardsTable = function(page = 1) {
            const currentQuery = document.getElementById('searchInput')?.value.trim() || '';
            loadResults(currentQuery, page);
        };
    });
</script>

<?= $this->endSection() ?>