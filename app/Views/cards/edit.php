<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex">
                <h4 class="header-title mb-0">Editar Tarjeta: <?= esc($accounts->card_name) ?></h4>
            </div>

            <div class="card-body">
                <!-- 1. Formulario apuntando al método update -->
                <form action="<?= base_url('cards/update/' . $accounts->id) ?>" method="post">

                    <div class="row">
                        <div class="col-md-2 mb-2">
                            <label for="card_class" class="form-label">Clase de tarjeta</label>
                            <select name="card_class" id="card_class" class="form-select" required>

                                <option value="" disabled
                                    <?= empty($accounts->card_class) ? 'selected' : '' ?>>
                                    Selecciona un tipo
                                </option>

                                <option value="visa"
                                    <?= $accounts->card_class == 'visa' ? 'selected' : '' ?>>
                                    Visa
                                </option>

                                <option value="mastercard"
                                    <?= $accounts->card_class == 'mastercard' ? 'selected' : '' ?>>
                                    Mastercard
                                </option>

                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="bankname" class="form-label">Nombre de banco</label>
                            <input
                                type="text"
                                class="form-control"
                                id="bankname"
                                name="bankname"
                                value="<?= esc($accounts->bank_name) ?>"
                                required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="account_number" class="form-label">Número de Tarjeta</label>
                            <input
                                type="text"
                                class="form-control"
                                id="account_number"
                                name="account_number"
                                value="<?= esc($accounts->card_number) ?>"
                                required>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label for="card_type" class="form-label">Tipo de Tarjeta</label>
                            <select name="card_type" id="card_type" class="form-select" required>

                                <option value="" disabled
                                    <?= empty($accounts->card_type) ? 'selected' : '' ?>>
                                    Selecciona un tipo
                                </option>

                                <option value="credito"
                                    <?= $accounts->card_type == 'credito' ? 'selected' : '' ?>>
                                    Crédito
                                </option>

                                <option value="debito"
                                    <?= $accounts->card_type == 'debito' ? 'selected' : '' ?>>
                                    Débito
                                </option>

                            </select>
                        </div>
                        <div class="col-md-4 mb-3 <?= $accounts->card_type === 'debito' ? '' : 'd-none' ?>" id="linkedAccountWrap">
                            <label for="bank_account_id" class="form-label">Cuenta bancaria asociada</label>
                            <select name="bank_account_id" id="bank_account_id" class="form-select">
                                <option value="">Sin asociar</option>
                                <?php foreach (($bankAccounts ?? []) as $ba): ?>
                                    <option value="<?= (int) $ba->id ?>" <?= (int) ($accounts->bank_account_id ?? 0) === (int) $ba->id ? 'selected' : '' ?>>
                                        <?= esc($ba->bankname) ?> ··<?= esc(substr(preg_replace('/\D/', '', (string) $ba->account_number), -4)) ?> (<?= esc(ucfirst((string) $ba->type)) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Sus movimientos afectan el saldo de esta cuenta.</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="propietary" class="form-label">Propietario</label>
                            <input
                                type="text"
                                class="form-control"
                                id="propietary"
                                name="propietary"
                                value="<?= esc($accounts->propietary) ?>"
                                required>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-3 mb-2">
                                <label for="card_valid">Vencimiento</label>
                                <div class="input-group">
                                    <input type="text"
                                        id="card_valid"
                                        name="card_valid"
                                        class="form-control"
                                        placeholder="••/••"
                                        maxlength="5"
                                        inputmode="numeric"
                                        autocomplete="off">
                                    <div class="input-group-append">
                                        <button type="button"
                                            class="btn btn-outline-secondary btn-unlock-secret"
                                            data-field="card_valid"
                                            title="Ver vencimiento">
                                            <i class="fa-solid fa-key"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group col-md-3 mb-2">
                                <label for="card_sec">Sec</label>
                                <div class="input-group">
                                    <input type="text"
                                        id="card_sec"
                                        name="card_sec"
                                        class="form-control"
                                        placeholder="•••"
                                        maxlength="3"
                                        inputmode="numeric"
                                        autocomplete="cc-csc">
                                    <div class="input-group-append">
                                        <button type="button"
                                            class="btn btn-outline-secondary btn-unlock-secret"
                                            data-field="card_sec"
                                            title="Ver código de seguridad">
                                            <i class="fa-solid fa-key"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-success">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('card_type').addEventListener('change', function() {
            const isDebit = this.value === 'debito';
            document.getElementById('linkedAccountWrap').classList.toggle('d-none', !isDebit);
            if (!isDebit) document.getElementById('bank_account_id').value = '';
        });

        const cardId = <?= (int) $accounts->id ?>;
        const revealUrl = "<?= base_url('cards/revealSecret') ?>/" + cardId;
        let csrfName = "<?= csrf_token() ?>";
        let csrfHash = "<?= csrf_hash() ?>";

        document.querySelectorAll('.btn-unlock-secret').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const field = this.dataset.field;
                const input = this.closest('.input-group').querySelector('input');

                Swal.fire({
                    title: 'Clave requerida',
                    text: 'Ingresa la clave para consultar este dato:',
                    input: 'password',
                    inputPlaceholder: 'Escribe la clave',
                    showCancelButton: true,
                    confirmButtonText: 'Consultar',
                    cancelButtonText: 'Cancelar',
                    showLoaderOnConfirm: true,
                    preConfirm: function(secretKey) {
                        if (!secretKey) {
                            Swal.showValidationMessage('Debes ingresar una clave.');
                            return false;
                        }

                        const body = new URLSearchParams({
                            field: field,
                            secret_key: secretKey,
                            [csrfName]: csrfHash
                        });

                        return fetch(revealUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                body: body
                            })
                            .then(async function(res) {
                                const data = await res.json();
                                if (data.csrfHash) {
                                    csrfHash = data.csrfHash;
                                }
                                if (!res.ok || data.status !== 'success') {
                                    throw new Error(data.message || 'No se pudo validar la clave.');
                                }
                                return data;
                            })
                            .catch(function(err) {
                                Swal.showValidationMessage(err.message);
                            });
                    },
                    allowOutsideClick: function() {
                        return !Swal.isLoading();
                    }
                }).then(function(result) {
                    if (result.isConfirmed && result.value) {
                        input.value = result.value.value;
                        input.focus();
                    }
                });
            });
        });
    });
</script>
<?= $this->endSection() ?>