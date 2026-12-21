<main class="peak-home">
<div class="home-portal-track"><section class="hero home-portal" aria-labelledby="home-title">
<picture><source media="(max-width:760px)" srcset="<?=esc(base_url('assets/images/dusk-mobile.webp'))?>"><img fetchpriority="high" src="/assets/images/dusk.webp" alt="A lantern glows inside a tent beside the lake at dusk"></picture>
<div class="home-portal-panel home-portal-left" aria-hidden="true"></div><div class="home-portal-panel home-portal-right" aria-hidden="true"></div>
<div class="wrap home-hero-copy">
<div class="eyebrow">Outdoor equipment rental</div>
<h1 id="home-title"><span class="home-title-line">Go further.</span><span class="home-title-line">Carry less<span class="home-accent">.</span></span></h1>
<p>Rent camping and hiking gear for your next adventure, from a day on the trail to a weekend under the stars.</p>
<div class="home-hero-actions"><a class="btn gold" href="/equipment">Explore equipment <i class="bi bi-arrow-right" aria-hidden="true"></i></a><a class="home-hero-guide" href="/how-it-works">How it works <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>
</div>
<a class="home-scroll-link" href="#trip-finder">Plan your trip <i class="bi bi-arrow-down" aria-hidden="true"></i></a></section></div>
<div class="wrap home-main">
<form id="trip-finder" class="finder" action="/equipment" data-dates>
<div><strong>Plan your trip</strong><span>Check gear for your dates</span></div>
<?=view('includes/dates',compact('start','end'))?>
<button class="btn btn-green"><i class="bi bi-search"></i> Find gear</button>
</form>
<section class="block home-categories">
<span class="eyebrow">01 / Explore the collection</span><div class="headline"><h2>Gear for every adventure.</h2><a href="/equipment">View all gear <i class="bi bi-arrow-right"></i></a></div>
<div class="categories">
<?php foreach (\App\Controllers\Shop::CATEGORIES as $i=>$cat): ?>
<a href="/equipment?category=<?=rawurlencode($cat)?>"><img loading="lazy" width="450" height="340" src="/assets/images/<?= ['tent','packs','sleep','poles','cook','light','chair','safety'][$i] ?>.webp" alt=""><span><?=esc($cat)?> <i class="bi bi-arrow-up-right"></i></span></a>
<?php endforeach ?>
</div></section>
<?php if ($items): ?>
<section class="block home-featured" aria-labelledby="featured-heading">
    <header class="home-feature-copy">
        <div>
            <span class="eyebrow">02 / On the packing list</span>
            <h2 id="featured-heading">Pack for the journey.</h2>
            <p>Find the right gear for your route, group and dates.</p>
        </div>
        <a class="btn btn-green" href="/equipment">Explore all equipment <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </header>
    <div class="home-deck-area">
        <div class="home-deck" role="group" aria-label="Featured equipment">
            <?=view('includes/cards', compact('items'))?>
        </div>
        <div class="home-deck-controls" hidden>
            <button type="button" class="btn btn-outline-green" data-deck-prev aria-label="Previous equipment"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
            <span data-deck-status role="status"></span>
            <button type="button" class="btn btn-outline-green" data-deck-next aria-label="Next equipment"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        </div>
        <p class="deck-hint" hidden>Swipe or use the arrow keys to browse</p>
    </div>
</section>
<?php endif ?>
</div>
<section class="band block" id="how"><div class="wrap">
<span class="eyebrow">03 / Simple by nature</span><h2>From plan to trail.</h2>
<div class="row g-4">
<?php foreach (['Choose your dates'=>'See how many units are available for the entire trip before adding gear to your cart.',
'Reserve your gear'=>'Review your equipment and total. Pay to confirm, then save your rental slip.',
'Collect and return'=>'Bring your booking reference for collection. Return the full kit by the due date for inspection.'] as $heading=>$copy): ?>
<div class="col-md-4 home-step"><h3><?=esc($heading)?></h3><p><?=esc($copy)?></p></div>
<?php endforeach ?>
</div><a href="/how-it-works">Read the rental guide →</a></div></section>
<section class="block wrap split home-statement" id="about">
<img class="feature" loading="lazy" alt="A forest campsite viewed from inside a tent" src="/assets/images/shelter.webp">
<div><span class="eyebrow">Why rent?</span><h2>More nights outside.<br>Less gear in storage.</h2>
<p>Pack a small tent for a solo escape or make room for friends on the next trip. Renting lets you change your setup without buying and storing a second kit.</p>
<a class="btn btn-green" href="/equipment">Build your kit →</a></div>
</section>
<section class="wrap block home-faq">
<div class="headline"><h2>Before you set out</h2><a href="/faq">All questions →</a></div>
<details><summary>How long is a weekend rental?</summary>Friday to Sunday reserves three calendar dates and costs two days. A same-day trip costs one day.</details>
<details><summary>Does my cart reserve stock?</summary>Checkout holds equipment for one hour. Pay before the deadline to confirm your booking.</details>
<details><summary>What should I bring?</summary>Choose gear for your route, weather and group size. <a href="/gear-guide">Use the packing guide</a>.</details>
</section><section class="home-close"><div class="wrap"><div><span class="eyebrow">Your next adventure</span><h2>Ready to get outside?</h2><p>Choose your dates. Find your gear. Make the most of the outdoors.</p></div><a class="btn gold" href="/equipment">Explore equipment <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div><div class="wrap home-endmark" aria-hidden="true">PeakGear<span> Rent.</span></div></section></main>
