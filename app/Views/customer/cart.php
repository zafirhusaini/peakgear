<main class="page-wrap">
    <span class="eyebrow">01 / Your selection</span><h1>Your rental cart</h1>
    <?php if (!$items): ?>
        <p>Your cart is empty.</p><a class="btn btn-green" href="/equipment">Browse equipment</a>
    <?php else: ?>
        <p>All items in your cart will share the same pickup and return dates.</p>
        <?php foreach ($items as $item): $id = (int) $item['id']; ?>
            <article data-equipment-id="<?= $id ?>" data-quantity="<?= (int) $item['quantity'] ?>" class="panel mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <input type="hidden" form="group-booking" name="selected[]" value="<?= $id ?>" data-cents="<?= (int) str_replace('.', '', $item['daily_rate']) ?>" data-units="<?=intval($item['quantity'])?>">
                    <img width="64" height="64" class="rounded" src="<?= esc(base_url(equipment_image($item))) ?>" alt="">
                    <span><strong><?= esc($item['name']) ?></strong><br><?= rm_currency($item['daily_rate']) ?> / day<br><small data-availability role="status">Checking availability…</small></span>
                </div>
                <input form="group-booking" type="hidden" name="quantities[<?= $id ?>]" value="<?= (int) $item['quantity'] ?>">
                <form method="post" action="/cart/<?= $id ?>" class="d-flex align-items-end gap-2 flex-wrap">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pickup" value="<?=$start?>">
                    <input type="hidden" name="due" value="<?=$end?>">
                    <label>Quantity<input class="form-control" style="width:6rem" type="number" min="1" max="999999999" name="quantity" required value="<?= (int) $item['quantity'] ?>"></label>
                    <button class="btn btn-outline-green">Update</button>
                    <button class="btn btn-outline-danger" name="quantity" value="0" formnovalidate>Remove</button>
                </form>
            </article>
        <?php endforeach ?>
        <form id="group-booking" data-availability-url="<?= esc(base_url('cart/availability'), 'attr') ?>" method="post" action="/checkout" class="panel" >
            <?= csrf_field() ?>
            <h2 class="h5">Rental dates for all items</h2>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <label>Pickup date<input class="form-control" type="date" name="pickup" min="<?= $today ?>" value="<?= esc($start) ?>" required></label>
                <label>Return date<input class="form-control" type="date" name="due" min="<?= $today ?>" value="<?= esc($end) ?>" required></label>
            </div>
            <p role="status" id="booking-estimate"></p>
            <button class="btn btn-green">Proceed to checkout</button>
            <button class="btn btn-outline-green" type="button" data-retry hidden>Retry availability</button>
        </form>
    <?php endif ?>
</main>
