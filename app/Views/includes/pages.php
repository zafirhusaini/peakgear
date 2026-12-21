<?php
$page = max(1,(int)$page);
$pages = max(1,(int)$pages);
$params = service('request')->getGet();
unset($params['dismiss']);
$url = static fn(int $n): string => '?'.http_build_query(['page'=>$n]+$params);
$numbers = array_unique(array_merge([1],range(max(1,$page-2),min($pages,$page+2)),[$pages]));
sort($numbers);
?>
<nav aria-label="Result pages" class="pg-pagination">
<div class="pg-page-info">Page <strong><?=$page?></strong> of <?=$pages?> <span>· Up to 25 per page</span></div>
<?php if ($pages>1): ?>
<div class="pg-page-controls">
<?php if ($page>1): ?><a href="<?=esc($url($page-1),'attr')?>" rel="prev" aria-label="Previous page">‹ <span>Previous</span></a><?php else: ?><span class="pg-disabled" aria-disabled="true">‹ <span>Previous</span></span><?php endif ?>
<?php $last=0; foreach($numbers as $n): ?>
<?php if($last && $n>$last+1): ?><span class="pg-ellipsis" aria-hidden="true">…</span><?php endif ?>
<?php if($n===$page): ?><span class="pg-current" aria-current="page"><?=$n?></span><?php else: ?><a class="pg-number" href="<?=esc($url($n),'attr')?>" aria-label="Page <?=$n?>"><?=$n?></a><?php endif ?>
<?php $last=$n; endforeach ?>
<?php if ($page<$pages): ?><a href="<?=esc($url($page+1),'attr')?>" rel="next" aria-label="Next page"><span>Next</span> ›</a><?php else: ?><span class="pg-disabled" aria-disabled="true"><span>Next</span> ›</span><?php endif ?>
</div><?php endif ?>
</nav>
<style>
.pg-pagination{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:14px 0;margin-top:12px;border-top:1px solid #dce2d9;font-size:.85rem;color:#52685b}
.pg-page-controls{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
.pg-page-controls>a,.pg-page-controls>span{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-width:38px;min-height:38px;padding:6px 10px;border:1px solid #dce2d9;border-radius:7px;text-decoration:none;color:#153c2e;background:#fff}
.pg-page-controls>a:hover{background:#edf3ed;border-color:#9fb5a5;text-decoration:none}
.pg-page-controls>a:focus-visible{outline:2px solid #245b40;outline-offset:2px}
.pg-page-controls>.pg-current{background:#153c2e;color:#fff;border-color:#153c2e;font-weight:700}
.pg-page-controls>.pg-disabled{color:#69776e;background:#f3f5f1}
.pg-page-controls>.pg-ellipsis{border:0;background:transparent;min-width:20px;padding:0}
@media(max-width:600px){.pg-pagination{justify-content:center}.pg-page-info{width:100%;text-align:center}.pg-page-controls{justify-content:center}.pg-page-controls>a,.pg-page-controls>span{min-height:44px;min-width:44px}}
</style>
