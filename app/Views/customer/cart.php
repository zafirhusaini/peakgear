<main class="page-wrap rental-flow cart-page">
    <a class="page-back" href="<?=esc(base_url('equipment'))?>">← Back to equipment</a>
    <nav class="review-progress" aria-label="Booking progress"><span aria-current="step">1. Cart</span><span>2. Review booking</span><span>3. Confirmation</span></nav>
    <header class="review-heading"><h1>Your rental cart</h1><p>All items in your cart will share the same pickup and return dates.</p></header>
    <?php if (!$items): ?>
        <section class="panel cart-empty">
            <i class="bi bi-bag" aria-hidden="true"></i>
            <h2>Your cart is empty</h2>
            <p>Choose equipment for your trip to see your rental total here.</p>
            <a class="btn btn-green" href="/equipment">Browse equipment →</a>
        </section>
    <?php else: ?>
        <div class="review-grid cart-grid"><section class="cart-items" aria-label="Rental equipment">
        <?php foreach ($items as $item): $id = (int) $item['id']; ?>
            <article data-equipment-id="<?= $id ?>" data-quantity="<?= (int) $item['quantity'] ?>" class="panel mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <input type="hidden" form="group-booking" name="selected[]" value="<?= $id ?>" data-cents="<?= (int) str_replace('.', '', $item['daily_rate']) ?>" data-units="<?=intval($item['quantity'])?>">
                    <img width="64" height="64" class="rounded" src="<?= esc(base_url(equipment_image($item))) ?>" alt="">
                    <span><strong><?= esc($item['name']) ?></strong><br><?= rm_currency($item['daily_rate']) ?> / day<br><small data-availability role="status">Checking availability…</small></span>
                </div>
                <input form="group-booking" type="hidden" name="quantities[<?= $id ?>]" value="<?= (int) $item['quantity'] ?>">
                <form method="post" action="/cart/<?= $id ?>" class="cart-quantity-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pickup" value="<?=$start?>">
                    <input type="hidden" name="due" value="<?=$end?>">
                    <div><label for="qty-<?=$id?>">Quantity</label><div class="cart-stepper"><button type="button" data-step="-1" aria-label="Decrease quantity of <?=esc($item['name'],'attr')?>" hidden>−</button><input id="qty-<?=$id?>" class="form-control" type="number" min="1" max="999999999" name="quantity" required value="<?= (int) $item['quantity'] ?>"><button type="button" data-step="1" aria-label="Increase quantity of <?=esc($item['name'],'attr')?>" hidden>+</button></div></div>
                    <button class="btn btn-outline-green" data-manual>Update</button>
                    <button class="btn btn-outline-danger" name="quantity" value="0" formnovalidate>Remove</button>
                <small class="cart-item-message" role="status"></small>
                </form>
            </article>
        <?php endforeach ?>
        </section>
        <form id="group-booking" data-availability-url="<?= esc(base_url('cart/availability'), 'attr') ?>" method="post" action="/checkout" class="panel" >
            <?= csrf_field() ?>
            <h2 class="h5">Rental dates for all items</h2>
            <div class="cart-dates mb-3">
                <label>Pickup date<input class="form-control" type="date" aria-describedby="pickup-error" name="pickup" min="<?= $today ?>" value="<?= esc($start) ?>" required><small id="pickup-error" class="cart-error" aria-live="polite"></small></label>
                <label>Return date<input class="form-control" type="date" aria-describedby="due-error" name="due" min="<?= esc($start) ?>" value="<?= esc($end) ?>" required><small id="due-error" class="cart-error" aria-live="polite"></small></label>
            </div>
            <div class="cart-total"><small>Estimated rental total</small><p role="status" id="booking-estimate"></p></div>
            <button class="btn btn-green">Review booking</button>
            <button class="btn btn-outline-green" type="button" data-retry hidden>Retry availability</button>
        </form></div>
    <?php endif ?>
</main>
