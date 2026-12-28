<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=esc($heading)?> | PeakGear Rent</title>
    <link rel="stylesheet" href="<?=esc(base_url('assets/css/style.css'))?>">
    <style>
        body { display:grid; min-height:100svh; margin:0; place-items:center; }
        main { width:min(86%,38rem); padding-block:36px; }
        .eyebrow { margin:36px 0 16px; }
        p { color:var(--muted); font-size:1.1rem; line-height:1.65; }
        nav { display:flex; flex-wrap:wrap; gap:10px; margin-top:28px; }
        .btn { display:inline-flex; align-items:center; box-sizing:border-box; text-decoration:none; }
    </style>
</head>
<body>
<main>
    <a class="brand" href="<?=esc(base_url())?>">
        <img src="<?=esc(base_url('assets/logo/peakgear.svg'))?>" width="42" height="32" alt="">
        PeakGear <span>Rent</span>
    </a>
    <span class="eyebrow">Error <?=intval($status)?></span>
    <h1><?=esc($heading)?></h1>
    <p><?=nl2br(esc($help))?></p>
    <nav aria-label="Continue browsing">
        <a class="btn btn-green" href="<?=esc(base_url())?>">Return home</a>
        <a class="btn btn-outline-green" href="<?=esc(base_url('equipment'))?>">Find equipment</a>
    </nav>
</main>
</body>
</html>
