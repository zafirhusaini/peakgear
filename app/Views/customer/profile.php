<?php $adminPassword = session("role")==="admin" && !isset($values); ?>
<main class="page-wrap guide <?=$adminPassword?'admin-password-page':''?>"><?php if ($adminPassword): ?><div class="admin-password-inner"><a class="page-back" href="/management">← Back to dashboard</a>
<h1><?=esc($title)?></h1>
<?php else: ?>
<a class="page-back" href="/bookings">← My bookings</a>
<header class="review-heading"><span class="eyebrow">Hiker account</span><h1><?=esc($title)?></h1></header>
<?php endif ?>
<?php if ($adminPassword): ?><p class="admin-password-intro">Update your password to keep your account secure.</p><?php endif ?>
<form method="post" class="fields panel account-fields account-profile">
<?=csrf_field()?>
<?=view('includes/fields',['login'=>false,'fields'=>isset($values)?array_keys($values):['current','password','confirm'],'values'=>$values??[]])?>

<button type="submit" class="btn btn-green">Save changes</button>
</form>
<?php if (isset($values)): ?><a class="btn btn-outline-green mt-3" href="/password">Change password</a><?php endif ?>
<?php if ($adminPassword): ?></div><?php endif ?>
</main>

<?php if ($adminPassword): ?>
<style>
.admin-password-page .admin-password-inner{width:100%;max-width:560px;margin-inline:auto}.admin-password-page .account-profile{box-sizing:border-box;margin-inline:auto}.admin-password-page .admin-password-inner h1{margin-top:0}

.admin-password-page .admin-password-intro{color:#61736a;margin:0 0 20px}.admin-password-page .account-profile{max-width:560px;width:100%;padding:24px;gap:16px}.admin-password-page .account-field{min-width:0}.admin-password-page .account-input .form-control{min-height:44px}.admin-password-page .account-input button{min-width:64px}.admin-password-page .account-profile>.btn{min-height:44px;margin-top:4px}.admin-password-page .admin-password-inner>a:first-child{display:inline-block;margin-bottom:14px}.admin-password-page .account-field small:empty{display:none!important}
</style>
<script>
(()=>{const f=document.querySelector('.admin-password-page form'),p=f.elements.password,c=f.elements.confirm;function check(){const error=c.value&&c.value!==p.value?'Passwords do not match.':'';c.setCustomValidity(error);document.getElementById('confirm-error').textContent=error;c.setAttribute('aria-invalid',error?'true':'false');}p.addEventListener('input',check);c.addEventListener('input',check);for(const key of ['current','password','confirm']){const el=f.elements[key];el.placeholder=({current:'Enter current password',password:'Enter new password',confirm:'Re-enter new password'})[key];}})();
</script>
<?php endif ?>
