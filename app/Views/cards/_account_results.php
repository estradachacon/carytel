<div class="d-none d-md-block">
    <?= view('cards/_account_table', [
        'cards' => $cards,
        'pager'   => $pager,
        'q'       => $q
    ]) ?>
</div>

<div class="d-block d-md-none">
    <?= view('cards/_account_cards', [
        'cards' => $cards,
        'pager'   => $pager,
        'q'       => $q
    ]) ?>
</div>
