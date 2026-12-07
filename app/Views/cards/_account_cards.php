<?php if (!empty($cards)): ?>

    <div class="list-group list-group-flush shadow-sm rounded border">

        <?php foreach ($cards as $account): ?>
            <div class="list-group-item py-3">

                <!-- HEADER -->
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="mb-1 fw-bold text-dark">
                            Tarjeta No.: 
                        </h6>
                        <strong><?= esc($account->card_number) ?></strong>
                        <br>
                        <small class="text-muted">
                            <?= esc($account->bank_name) ?>
                            <?= esc($account->card_class) ?>
                        </small>
                    </div>
                </div>

                <!-- INFO -->
                <div class="d-flex justify-content-between mt-2">
                    <div>
                        <span class="badge badge-secondary">
                            <?= esc($account->card_type) ?>
                        </span>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="d-flex justify-content-end mt-3 gap-2">
                    <?php if ($account->id != 1): ?>
                        <a href="<?= base_url('bank-accounts/edit/' . $account->id) ?>"
                            class="btn btn-sm btn-outline-info">
                            <i class="fa-solid fa-edit"></i> Editar
                        </a>

                        <?php
                        $puedeBorrar = false;
                        if (function_exists('tienePermiso')) {
                            try {
                                $puedeBorrar = (bool) tienePermiso('eliminar_cuenta_bancaria');
                            } catch (\Throwable $e) {
                                $puedeBorrar = false;
                            }
                        }
                        ?>
                        <?php if ($puedeBorrar): ?>
                            <button class="btn btn-sm btn-outline-danger delete-btn"
                                data-id="<?= $account->id ?>">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge badge-info">
                            No editable
                        </span>
                    <?php endif; ?>
                </div>

            </div>
        <?php endforeach; ?>

    </div>

    <div class="mt-3">
        <?= $pager->links('default', 'bitacora_pagination') ?>
    </div>

<?php else: ?>
    <div class="alert alert-light text-center border">
        No hay cuentas registradas<?= !empty($q) ? ' para la búsqueda "' . esc($q) . '"' : '' ?>
    </div>
<?php endif; ?>