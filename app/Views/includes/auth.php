<main class="wrap split auth account-auth <?=$login?'account-login':'account-register'?>">
<?php if ($login): ?><div class="login-visual"><img src="<?=esc(base_url('assets/images/shelter.webp'))?>" alt="" class="feature"><div class="login-visual-copy"><strong>Your next adventure starts here.</strong><p>Rent outdoor equipment with ease.</p></div></div><?php else: ?><img src="/assets/images/shelter.webp" alt="View through a tent door" class="feature"><?php endif ?>
<section class="account-panel"><span class="eyebrow">PeakGear Rent</span>
<h1><?=$login?'Welcome back':'Create your account'?></h1>
<p class="account-intro"><?=$login?'Sign in to your account to book equipment and manage your rentals.':'Enter your details to start renting equipment.'?></p>
<p id="error" class="text-danger" role="alert"><?=esc($errors['form']??'')?></p>
<form <?=$login?'id="login-form"':'id="registration"'?> method="post" class="fields account-fields">
<?=csrf_field()?>
<?=view('includes/fields',['errors'=>$errors??session('errors'),'values'=>$values??[],'login'=>$login,'fields'=>$login?['email','password']:['fullname','email','phone','emergency','password','confirm']])?>

<button class="btn btn-green account-submit" type="submit"><?=$login?'Sign in':'Create account'?></button>
</form>
<p class="account-switch"><?=$login?'New to PeakGear? <a href="/register">Create an account</a>':'Already registered? <a href="/login">Log in</a>'?></p></section>
</main>
