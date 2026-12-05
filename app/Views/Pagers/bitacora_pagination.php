<?php
/**
 * @var \CodeIgniter\Pager\PagerRenderer $pager
 */
$pager->setSurroundCount(2);
// CORRECCIÓN: Usamos el método correcto para el total de páginas
$currentPage = $pager->getCurrentPageNumber();
$totalPages = $pager->getPageCount();

// MEJORA: Calculamos la URL de la página anterior y siguiente a partir de los
// enlaces numéricos (hasPrevious()/getPrevious() saltan bloques de páginas,
// no van a la página inmediatamente anterior/siguiente).
$previousUri = null;
$nextUri = null;
foreach ($pager->links() as $link) {
    if ((int) $link['title'] === $currentPage - 1) {
        $previousUri = $link['uri'];
    }
    if ((int) $link['title'] === $currentPage + 1) {
        $nextUri = $link['uri'];
    }
}
?>

<!-- MEJORA GRÁFICA: Estilo minimalista. Cambia --pager-active para usar el color de tu marca -->
<style>
    .custom-pager {
        --pager-text: #6b7280;
        --pager-hover: #f3f4f6;
        --pager-active: #111827;
        --pager-disabled: #d1d5db;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .5rem;
        margin: 1.5rem 0;
    }
    .custom-pager .pagination {
        gap: .25rem;
    }
    .custom-pager .page-link {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 2.25rem;
        height: 2.25rem;
        padding: 0 .6rem;
        border: none;
        border-radius: .375rem !important;
        background: transparent;
        color: var(--pager-text);
        font-size: .875rem;
        font-weight: 500;
        transition: background-color .15s ease, color .15s ease;
    }
    .custom-pager .page-link:hover {
        background: var(--pager-hover);
        color: var(--pager-active);
    }
    .custom-pager .page-link:focus {
        box-shadow: none;
        outline: 2px solid var(--pager-active);
        outline-offset: 1px;
    }
    .custom-pager .page-item.active .page-link {
        background: var(--pager-active);
        color: #fff;
    }
    .custom-pager .page-item.disabled .page-link {
        background: transparent;
        color: var(--pager-disabled);
    }
    .custom-pager .pager-info {
        color: var(--pager-text);
        font-size: .8rem;
    }
</style>

<div class="custom-pager">
    <nav aria-label="<?= lang('Pager.pageNavigation') ?>">
        <ul class="pagination justify-content-center flex-wrap m-0">

            <!-- Enlace 'Inicio' (<<) y 'Anterior' (<) -->
            <?php if ($currentPage > 1 && $previousUri !== null) : ?>
                <li class="page-item">
                    <a class="page-link" href="<?= $pager->getFirst() ?>" aria-label="<?= lang('Pager.first') ?>">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?= $previousUri ?>" aria-label="<?= lang('Pager.previous') ?>">
                        <span aria-hidden="true">&lsaquo;</span>
                    </a>
                </li>
            <?php else : ?>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">&laquo;</span>
                </li>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">&lsaquo;</span>
                </li>
            <?php endif ?>

            <!-- MEJORA: Puntos suspensivos si hay páginas ocultas al inicio -->
            <?php if ($pager->hasPrevious()) : ?>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">&hellip;</span>
                </li>
            <?php endif ?>

            <!-- Enlaces Numéricos -->
            <?php foreach ($pager->links() as $link) : ?>
                <?php if ($link['active']) : ?>
                    <!-- MEJORA: La página actual no es un enlace y se anuncia a lectores de pantalla -->
                    <li class="page-item active" aria-current="page">
                        <span class="page-link"><?= $link['title'] ?></span>
                    </li>
                <?php else : ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= $link['uri'] ?>">
                            <?= $link['title'] ?>
                        </a>
                    </li>
                <?php endif ?>
            <?php endforeach ?>

            <!-- MEJORA: Puntos suspensivos si hay páginas ocultas al final -->
            <?php if ($pager->hasNext()) : ?>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">&hellip;</span>
                </li>
            <?php endif ?>

            <!-- Enlace 'Siguiente' (>) y 'Fin' (>>) -->
            <?php if ($currentPage < $totalPages && $nextUri !== null) : ?>
                <li class="page-item">
                    <a class="page-link" href="<?= $nextUri ?>" aria-label="<?= lang('Pager.next') ?>">
                        <span aria-hidden="true">&rsaquo;</span>
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?= $pager->getLast() ?>" aria-label="<?= lang('Pager.last') ?>">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            <?php else : ?>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">&rsaquo;</span>
                </li>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">&raquo;</span>
                </li>
            <?php endif ?>
        </ul>
    </nav>

    <div class="pager-info">
        Página <?= esc($currentPage) ?> de <?= esc($totalPages) ?>
    </div>
</div>
