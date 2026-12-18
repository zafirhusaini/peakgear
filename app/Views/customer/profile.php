<main class="page-wrap guide"><a href="<?=session('role')==='admin'?'/management':'/dashboard'?>">← Dashboard</a>
<h1><?=esc($title)?></h1>
<form method="post" class="fields panel account-fields account-profile">
<?=csrf_field()?>
<?=view('includes/fields',['login'=>false,'fields'=>isset($values)?array_keys($values):['current','password','confirm'],'values'=>$values??[]])?>
<?php if (!isset($values)): ?><small>Use at least 8 characters.</small><?php endif ?>
<button class="btn btn-green">Save changes</button>
</form>
<?php if (isset($values)): ?><a class="btn btn-outline-green mt-3" href="/password">Change password</a><?php endif ?>
</main>
