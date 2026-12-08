<table class="table table-striped table-bordered table-hover" id="sellers-table">
    <thead>
        <tr>
            <th class="col-1">ID</th>
            <th class="col-4">Nombre del banco</th>
            <th class="col-4">Numero de cuenta</th>
            <th class="col-1">Tipo de cuenta</th>
            <th class="col-1">Estado</th>
            <th class="col-1">Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($accounts)): ?>
            <?php foreach ($accounts as $account): ?>
                <tr>
                    <td class="text-center fw-bold"><?= esc($account->id) ?></td>
                    <td><strong><?= esc($account->bankname) ?></strong>
                        <?php if (!empty($account->holder_name)): ?><div class="small text-muted"><?= esc($account->holder_name) ?></div><?php endif; ?>
                    </td>
                    <td><strong><?= esc($account->account_number) ?></strong></td>
                    <td class="text-center"><strong><?= statusBadge($account->type) ?></strong></td>
                    <td class="text-center">
                        <?= statusBadge($account->is_active ? 'Activo' : 'Inactivo') ?>
                    </td>
                    <td class="text-center text-nowrap">
                            <?php
                            $copyText = implode("\n", array_filter([
                                trim((string) $account->bankname),
                                trim((string) ($account->holder_name ?? '')),
                                strtolower((string) $account->type) === 'corriente' ? 'Cuenta Corriente' : 'Cuenta de Ahorro',
                                trim((string) $account->account_number),
                            ], 'strlen'));
                            ?>
                            <button type="button" class="btn btn-sm btn-secondary copy-account-btn" data-copy="<?= esc($copyText, 'attr') ?>" title="Copiar datos de la cuenta">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                            <a href="<?= base_url('bank-accounts/edit/' . $account->id) ?>" class="btn btn-sm btn-info">
                                <i class="fa-solid fa-edit"></i>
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
                                <button class="btn btn-sm btn-danger delete-btn" data-id="<?= $account->id ?>">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            <?php endif; ?>
                    </td>

                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">No hay Cuentas registradas<?= !empty($q) ? ' para la búsqueda "' . esc($q) . '"' : '' ?></td>
                </tr>
            <?php endif; ?>
    </tbody>
</table>
<div class="mt-3 d-flex justify-content-end" id="pagination-links">
    <?= $pager->links('default', 'bitacora_pagination') ?>
</div>