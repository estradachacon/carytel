<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex">
                <h4 class="header-title mb-0">Editar nombre de cuenta bancaria: <?= esc($accounts->bankname) ?></h4>
            </div>

            <div class="card-body">
                <!-- 1. Formulario apuntando al método update -->
                <form action="<?= base_url('bank-accounts/update/' . $accounts->id) ?>" method="post">

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="bankname" class="form-label">Nombre de banco</label>
                            <input
                                type="text"
                                class="form-control"
                                id="bankname"
                                name="bankname"
                                value="<?= esc($accounts->bankname) ?>"
                                required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="holder_name" class="form-label">Titular de la cuenta</label>
                            <input type="text" class="form-control" id="holder_name" name="holder_name" maxlength="150"
                                value="<?= esc($accounts->holder_name ?? '') ?>" placeholder="Nombre completo del titular">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="account_number" class="form-label">Número de cuenta</label>
                            <input
                                type="text"
                                class="form-control"
                                id="account_number"
                                name="account_number"
                                value="<?= esc($accounts->account_number) ?>"
                                required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label for="type" class="form-label">Tipo de la Cuenta</label>
                            <select name="type" id="type" class="form-select" required>

                                <option value="" disabled
                                    <?= empty($accounts->type) ? 'selected' : '' ?>>
                                    Selecciona un tipo
                                </option>

                                <option value="ahorro"
                                    <?= strtolower((string) $accounts->type) == 'ahorro' ? 'selected' : '' ?>>
                                    Ahorro
                                </option>

                                <option value="corriente"
                                    <?= strtolower((string) $accounts->type) == 'corriente' ? 'selected' : '' ?>>
                                    Corriente
                                </option>

                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label for="is_active" class="form-label">Estado de la Cuenta</label>
                            <select name="is_active" id="is_active" class="form-select" required>

                                <option value="" disabled
                                    <?= empty($accounts->is_active) ? 'selected' : '' ?>>
                                    Selecciona un estado
                                </option>

                                <option value="1"
                                    <?= $accounts->is_active == '1' ? 'selected' : '' ?>>
                                    Activa
                                </option>

                                <option value="0"
                                    <?= $accounts->is_active == '0' ? 'selected' : '' ?>>
                                    Inactiva
                                </option>

                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label for="description" class="form-label">Descripción (Comentarios)</label>

                            <textarea
                                name="description"
                                id="description"
                                class="form-control"
                                rows="3"
                                maxlength="200"><?= esc($accounts->description) ?></textarea>

                            <div class="form-text text-muted">
                                Opcional. Puedes agregar comentarios o detalles sobre la cuenta (máximo 200 caracteres).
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

<?= $this->endSection() ?>