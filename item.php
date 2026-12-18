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
                <p><strong><?= rm_currency($item['daily_rate']) ?></strong> / day</p>
                <p class="gear-stock"><?= intval($available) ?> available today</p>
            </div>
            <?php if (session('role') === 'hiker' || !session('uid')): ?>
                <?php $guest = !session('uid'); ?>
                <form class="gear-order" <?= $guest ? '' : 'data-cart-add' ?> method="<?= $guest ? 'get' : 'post' ?>" action="<?= $guest ? '/login' : '/cart/'.intval($item['id']) ?>">
                    <?php if ($guest): ?>
                        <input type="hidden" name="item" value="<?= intval($item['id']) ?>">
                    <?php else: ?>
                        <?= csrf_field() ?>
                        <input type="hidden" name="from" value="detail">
                        <input type="hidden" name="action" value="add">
                    <?php endif ?>
                    <label>Quantity<input class="form-control" type="number" name="quantity" min="1" value="<?= (int) ($quantity ?? 1) ?>" required></label>
                    <button class="btn btn-green"><i class="bi bi-bag-plus" aria-hidden="true"></i> Add to cart</button>
                    <small class="w-100" role="status"></small>
                </form>
            <?php endif ?>
            <p class="gear-dates"><i class="bi bi-calendar3" aria-hidden="true"></i> Choose dates in your cart to check availability for your trip.</p>
        </div>
    </article>
</main>
