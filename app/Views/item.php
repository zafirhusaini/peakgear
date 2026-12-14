<main class="page-wrap equipment-detail">
    <a class="detail-back" href="/equipment"><i class="bi bi-arrow-left" aria-hidden="true"></i> Equipment catalogue</a>
    <article class="gear-detail">
        <div class="gear-image">
            <img src="<?= esc(base_url(equipment_image($item))) ?>" alt="<?= esc($item['name']) ?>">
        </div>
        <div class="gear-info">
            <span class="eyebrow"><?= esc($item['category']) ?></span>
            <h1><?= esc($item['name']) ?></h1>
            <p class="gear-description"><?= esc($item['description']) ?></p>
            <div class="gear-terms">
                <p><strong>RM <?= esc($item['daily_rate']) ?></strong> / day</p>
                <p class="gear-stock"><?= intval($available) ?> available today</p>
            </div>
            <?php if (session('role') === 'hiker'): ?>
                <form data-cart-add class="gear-order" method="post" action="/cart/<?= intval($item['id']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="from" value="detail">
                    <input type="hidden" name="action" value="add">
                    <label>Quantity<input class="form-control" type="number" name="quantity" min="1" value="1" required></label>
                    <button class="btn btn-green"><i class="bi bi-bag-plus" aria-hidden="true"></i> Add to cart</button>
                    <small class="w-100" role="status"></small>
                </form>
            <?php elseif (!session('uid')): ?>
                <a class="btn btn-green" href="/login">Log in to add to cart</a>
            <?php endif ?>
            <p class="gear-dates"><i class="bi bi-calendar3" aria-hidden="true"></i> Choose dates in your cart to check availability for your trip.</p>
        </div>
    </article>
</main>
