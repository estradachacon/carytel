<table class="table table-striped table-bordered table-hover" id="sellers-table">
    <thead>
        <tr>
            <th class="col-1">ID</th>
            <th class="col-2">Banco</th>
            <th class="col-3">Nombre de Tarjeta</th>
            <th class="col-2">Tipo</th>
            <th class="col-1">Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($cards)): ?>
            <?php foreach ($cards as $account): ?>
                <tr>
                    <td class="text-center fw-bold"><?= esc($account->id) ?></td>
                    <td><strong><?= esc($account->bank_name) ?></strong></td>
                    <td><strong><?= ucwords(esc($account->card_name)) ?></strong></td>
                    <td class="text-center justify-content-between"><strong><?= statusBadge($account->card_type) ?> <?= statusBadge($account->card_class) ?></strong>
                        <?php if (($account->card_type ?? '') === 'debito'): ?>
                            <div class="small mt-1 <?= !empty($account->account_bank) ? 'text-muted' : 'text-warning' ?>">
                                <i class="fa-solid fa-link"></i>
                                <?= !empty($account->account_bank) ? esc($account->account_bank) . ' ··' . esc(substr(preg_replace('/\D/', '', (string) $account->account_number), -4)) : 'Sin cuenta asociada' ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                            <a href="<?= base_url('cards/edit/' . $account->id) ?>" class="btn btn-sm btn-info">
                                <i class="fa-solid fa-edit"></i>
                            </a>
                            <?php
                            $puedeBorrar = false;
                            if (function_exists('tienePermiso')) {
                                try {
                                    $puedeBorrar = (bool) tienePermiso('eliminar_tarjeta');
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
                    <td colspan="7" class="text-center">No hay tarjetas registradas<?= !empty($q) ? ' para la búsqueda "' . esc($q) . '"' : '' ?></td>
                </tr>
            <?php endif; ?>
    </tbody>
</table>
<div class="mt-3 d-flex justify-content-end" id="pagination-links">
    <?= $pager->links('default', 'bitacora_pagination') ?>
</div>