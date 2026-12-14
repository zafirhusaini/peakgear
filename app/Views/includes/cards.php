<div class="row g-4"><?php foreach($items as $item): ?><article class="col-md-6 col-lg-4"><div class="panel h-100 p-0 overflow-hidden"><a href="/equipment/<?=intval($item['id'])?>"><img loading="lazy" class="product-photo" src="<?=esc(base_url(equipment_image($item)))?>" alt="<?=esc($item['name'])?>"></a><div class="p-4"><span class="eyebrow"><?=esc($item['category'])?></span><h3 class="h5 mt-2"><a href="/equipment/<?=intval($item['id'])?>"><?=esc($item['name'])?></a></h3><p><?=esc($item['description'])?></p><strong>RM <?=esc($item['daily_rate'])?> / day</strong><a class="d-block mt-3" href="/equipment/<?=intval($item['id'])?>">View rental details <span aria-hidden="true">→</span></a>
<?php if (session('role') === 'hiker'): ?>
<form data-cart-add class="mt-3" method="post" action="/cart/<?= intval($item['id']) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="quantity" value="1">
    <button class="btn btn-green"><i class="bi bi-bag-plus" aria-hidden="true"></i> Add to cart</button>
    <small class="d-block" role="status"></small>
</form>
<?php endif ?>
</div></div></article><?php endforeach; if(!$items): ?><p>No equipment matches your selection.</p><?php endif ?></div>
