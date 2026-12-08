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
                        <div class="col-12"><hr class="mt-1"></div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label d-block">Interés</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="earns_interest" name="earns_interest" value="1"
                                    <?= !empty($accounts->earns_interest) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="earns_interest">Esta cuenta genera intereses</label>
                            </div>
                            <div class="input-group mt-2" id="interestRateWrap">
                                <input type="number" step="0.001" min="0" class="form-control" id="interest_rate" name="interest_rate"
                                    value="<?= $accounts->interest_rate !== null ? rtrim(rtrim((string) $accounts->interest_rate, '0'), '.') : '' ?>" placeholder="Ej: 3.5">
                                <span class="input-group-text">% anual</span>
                            </div>
                            <div class="form-text">Se calcula a diario: saldo × tasa ÷ 365, y se capitaliza el último día del mes.</div>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="form-label d-block">Meta de ahorro <span class="text-muted small">(opcional)</span></label>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" min="0" class="form-control" name="goal_amount" value="<?= esc($accounts->goal_amount ?? '') ?>" placeholder="Meta: 80000">
                                    </div>
                                    <div class="form-text">Meta total</div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" min="0" class="form-control" name="goal_step" value="<?= esc($accounts->goal_step ?? '') ?>" placeholder="Cada: 10000">
                                    </div>
                                    <div class="form-text">Escalones intermedios</div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" min="0" class="form-control" name="contribution_amount" value="<?= esc($accounts->contribution_amount ?? '') ?>" placeholder="Aporte">
                                    </div>
                                    <div class="form-text">Aporte por quincena (días 15 y último)</div>
                                </div>
                            </div>
                        </div>
                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                const sw = document.getElementById('earns_interest');
                                const wrap = document.getElementById('interestRateWrap');
                                const sync = () => wrap.classList.toggle('d-none', !sw.checked);
                                sw.addEventListener('change', sync);
                                sync();
                            });
                        </script>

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