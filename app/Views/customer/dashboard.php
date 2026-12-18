<main class="page-wrap">
<div class="welcome"><span class="eyebrow">My dashboard</span><h1>Hello, <?=esc(session('name'))?></h1></div>
<div class="d-flex flex-wrap gap-2 mb-4">
<a href="/equipment" class="btn btn-green">Find gear</a><a href="/cart" class="btn btn-outline-green">Cart</a>
<a href="/bookings" class="btn btn-outline-green">My bookings</a>
<a href="/profile" class="btn btn-outline-green">My profile</a></div>
<?php foreach (['Active rentals'=>$active,'Upcoming collections'=>$upcoming,'Recent bookings'=>$recent] as $heading=>$entries): ?>
<section class="panel"><h2 class="h4"><?=esc($heading)?></h2>
<?php if ($heading==='Active rentals' && count($entries)===4): ?><a href="/bookings?status=picked_up">View all active rentals →</a><?php endif ?>
<?=view('includes/rentals',['entries'=>$entries])?>
</section>
<?php endforeach ?></main>
