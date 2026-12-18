<main class="wrap split auth account-auth <?=$login?'account-login':'account-register'?>">
<img src="/assets/images/shelter.webp" alt="View through a tent door" class="feature">
<section class="account-panel"><span class="eyebrow">PeakGear Rent</span>
<h1><?=$login?'Welcome back':'Create your account'?></h1>
<p class="account-intro"><?=$login?'Sign in to manage your rentals.':'Enter your details to start renting equipment.'?></p>
<p id="error" class="text-danger" role="alert"><?=esc($errors['form']??'')?></p>
<form <?=$login?'':'id="registration"'?> method="post" class="fields account-fields">
<?=csrf_field()?>
<?=view('includes/fields',['errors'=>$errors??session('errors'),'values'=>$values??[],'login'=>$login,'fields'=>$login?['email','password']:['fullname','email','phone','emergency','password','confirm']])?>
<?php if (!$login): ?><small class="account-password-hint">Use at least 8 characters.</small><?php endif ?>
<button class="btn btn-green account-submit" type="submit"><?=$login?'Sign in':'Create account'?></button>
</form>
<p class="account-switch"><?=$login?'New here? <a href="/register">Create an account</a>':'Already registered? <a href="/login">Log in</a>'?></p></section>
</main>
