<main class="page-wrap">
    <h1>Your rental cart</h1>
    <?php if (!$items): ?>
        <p>Your cart is empty.</p>
        <a class="btn btn-green" href="/equipment">Browse equipment</a>
    <?php else: ?>
        <p>Choose dates and confirm each item separately. Each confirmed item gets its own booking reference.</p>
        <?php foreach ($items as $item): ?>
            <article class="panel mb-3">
                <h2 class="h5"><?= esc($item['name']) ?></h2>
                <p>RM <?= esc($item['daily_rate']) ?> / day</p>
                <form method="post" action="/cart/<?= intval($item['id']) ?>" class="filters">
                    <?= csrf_field() ?>
                    <label>Pickup date<input class="form-control" type="date" required name="pickup" min="<?= $today ?>" value="<?= esc($item['start']) ?>"></label>
                    <label>Return date<input class="form-control" type="date" required name="due" min="<?= $today ?>" value="<?= esc($item['end']) ?>"></label>
                    <label>Quantity<input class="form-control" type="number" required name="quantity" min="1" value="<?= intval($item['quantity']) ?>"></label>
                    <button class="btn btn-outline-green">Update preview</button>
                </form>
                <p>Reviewed dates: <?= esc($item['start']) ?> to <?= esc($item['end']) ?> · <?= intval($item['days']) ?> billing day(s) · <?= intval($item['available']) ?> available</p>
                <p><strong><?= intval($item['quantity']) ?> unit(s) · Total <?= $item['subtotal'] === 'Over limit' ? 'over limit' : 'RM '.esc($item['subtotal']) ?></strong></p>
                <div class="d-flex flex-wrap gap-2">
                    <form method="post" action="/checkout" data-confirm="Confirm this item for the reviewed dates?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="equipment_id" value="<?= intval($item['id']) ?>">
                        <input type="hidden" name="quantity" value="<?= intval($item['quantity']) ?>">
                        <input type="hidden" name="pickup" value="<?= esc($item['start']) ?>">
                        <input type="hidden" name="due" value="<?= esc($item['end']) ?>">
                        <button class="btn btn-green" data-book-item <?= (!$item['is_active'] || $item['quantity'] > $item['available'] || $item['subtotal'] === 'Over limit') ? 'disabled' : '' ?>>Confirm this booking</button>
                    </form>
                    <form method="post" action="/cart/<?= intval($item['id']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="quantity" value="0">
                        <button class="btn btn-outline-danger">Remove item</button>
                    </form>
                </div>
            </article>
        <?php endforeach ?>
    <?php endif ?>
</main>
