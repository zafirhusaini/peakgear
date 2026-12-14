<main class="page-wrap">
    <h1>Your rental cart</h1>
    <?php if (!$items): ?>
        <p>Your cart is empty.</p><a class="btn btn-green" href="/equipment">Browse equipment</a>
    <?php else: ?>
        <p>Select equipment for one booking. Items with different rental dates can stay in your cart.</p>
        <?php foreach ($items as $item): $id = (int) $item['id']; ?>
            <article class="panel mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <label class="d-flex align-items-center gap-3">
                    <input class="form-check-input" type="checkbox" form="group-booking" name="selected[]" value="<?= $id ?>" data-cents="<?= (int) str_replace('.', '', $item['daily_rate']) * $item['quantity'] ?>">
                    <img width="64" height="64" class="rounded" src="<?= esc(base_url(equipment_image($item))) ?>" alt="">
                    <span><strong><?= esc($item['name']) ?></strong><br>RM <?= esc($item['daily_rate']) ?> / day</span>
                </label>
                <input form="group-booking" type="hidden" name="quantities[<?= $id ?>]" value="<?= (int) $item['quantity'] ?>">
                <form method="post" action="/cart/<?= $id ?>" class="d-flex align-items-end gap-2 flex-wrap">
                    <?= csrf_field() ?>
                    <label>Quantity<input class="form-control" style="width:6rem" type="number" min="1" name="quantity" required value="<?= (int) $item['quantity'] ?>"></label>
                    <button class="btn btn-outline-green">Update</button>
                    <button class="btn btn-outline-danger" name="quantity" value="0" formnovalidate>Remove</button>
                </form>
            </article>
        <?php endforeach ?>
        <form id="group-booking" method="post" action="/checkout" class="panel" data-confirm="Book the selected equipment for these dates?">
            <?= csrf_field() ?>
            <h2 class="h5">Dates for selected equipment</h2>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <label>Pickup date<input class="form-control" type="date" name="pickup" min="<?= $today ?>" value="<?= esc($items[0]['start']) ?>" required></label>
                <label>Return date<input class="form-control" type="date" name="due" min="<?= $today ?>" value="<?= esc($items[0]['end']) ?>" required></label>
            </div>
            <p role="status" id="booking-estimate"></p>
            <button class="btn btn-green">Book selected equipment</button>
        </form>
    <?php endif ?>
</main>
