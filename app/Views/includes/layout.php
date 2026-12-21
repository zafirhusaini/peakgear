<?php
$requestPath = trim(service('uri')->getPath(), '/');
$basePath = trim(parse_url(base_url(), PHP_URL_PATH) ?: '', '/');
if ($requestPath === $basePath) $requestPath = '';
if ($basePath !== '' && str_starts_with($requestPath, $basePath.'/')) $requestPath = substr($requestPath, strlen($basePath)+1);
$admin = session('role') === 'admin' && ($requestPath === 'management' || str_starts_with($requestPath, 'management/'));
$brand='<img width="46" height="38" alt="" src="/assets/logo/peakgear-light.svg">PeakGear <span>Rent</span>';
?>
<!doctype html><html id="top" lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" href="/assets/logo/peakgear.svg"><title><?=esc($title)?> | PeakGear Rent</title>
<?php foreach(['vendor/bootstrap.min.css','vendor/bootstrap-icons.min.css','css/style.css',...($admin?['css/management.css']:[]),'css/localhost.css','css/peakgear.css',...($admin?['css/rental-operations.css','css/danger-zone.css']:[])] as $css): ?><link rel="stylesheet" href="<?=base_url('assets/'.$css)?>?v=<?=filemtime(FCPATH.'assets/'.$css)?>"><?php endforeach ?>
<script defer src="<?=base_url('assets/vendor/bootstrap.bundle.min.js')?>"></script><script defer src="<?=base_url('assets/js/site.js')?>?v=<?=filemtime(FCPATH.'assets/js/site.js')?>"></script>
<?php if ($template==='home'): ?><script defer src="<?=base_url('assets/js/home.js')?>?v=<?=filemtime(FCPATH.'assets/js/home.js')?>"></script><?php endif ?>
<noscript><style>
.menu,.dropdown-toggle,#toggle,.close-side{display:none!important}
.dropdown .dropdown-menu{display:flex;flex-wrap:wrap;position:static}
.bar,.actions,.topbar{flex-wrap:wrap}
.mast,.layout .topbar{position:static;height:auto}
@media(max-width:1050px){
  .mast #public-nav.collapse{display:flex;position:static;flex-wrap:wrap;order:3;gap:12px}
}
@media(max-width:800px){
  .office .layout{display:block}
  .office .layout .side{position:static;width:100%!important;height:auto}
  .side nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
  .side nav small{display:none}
}
</style></noscript>
</head>
<body class="<?=$admin?'office':'storefront'?>" data-page="<?=esc(basename($template))?>">
<?php if($admin): ?><div class="layout"><aside class="side" id="side"><a class="logo" href="/management"><img src="<?=esc(base_url('assets/logo/peakgear-light.svg'))?>" alt="" width="32" height="32"><span class="logo-text">PeakGear <span>Rent</span><small>Management</small></span></a><button type="button" class="close-side" aria-label="Close navigation"><i class="bi bi-x-lg"></i></button><nav aria-label="Management">
<?php
$section = explode('/', $requestPath)[1] ?? '';
if ($section === 'rentals' && queryValue('source') === 'collections') $section = 'collections';
$current = $section === '' ? '' : '/'.$section;


foreach ([['','Dashboard','OVERVIEW','grid-1x2'],['/equipment','Equipment','INVENTORY','box-seam'],['/collections','Pickup &amp; Return','OPERATIONS','arrow-left-right'],['/rentals','Booking Records','','clipboard-data'],['/payments','Payments','','credit-card'],
['/calendar','Availability','', 'calendar3'],
['/customers','Customers','','people'],

['/condition','Condition','','tools'],

['/utilisation','Utilisation','','bar-chart'],
['/reports','Reports','REPORTING','file-earmark-bar-graph']] as [$path,$name,$group,$icon]): ?>
<?php if ($group): ?><small><?=$group?></small><?php endif ?><a class="navitem <?=$current === $path ? 'active' : ''?>" <?=$current === $path ? 'aria-current="page"' : ''?> title="<?=$name?>" aria-label="<?=$name?>" href="/management<?=$path?>"><i class="bi bi-<?=$icon?>"></i><span class="label"><?=$name?></span></a><?php endforeach ?><div class="danger-nav-divider"></div><a class="navitem danger-nav <?=$current==='/danger-zone'?'active':''?>" <?=$current==='/danger-zone'?'aria-current="page"':''?> href="/management/danger-zone" title="Danger Zone"><i class="bi bi-shield-exclamation" aria-hidden="true"></i><span class="label">Danger Zone</span></a></nav></aside><div class="workspace"><header class="topbar"><div class="d-flex align-items-center gap-3"><button id="toggle" class="toggle" aria-label="Toggle management navigation" aria-controls="side" aria-expanded="true"><i class="bi bi-list"></i></button><span class="crumb"><a href="/management">Management</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <?=esc($title)?></span>
<span class="mobile-office">PeakGear Rent</span></div><div class="d-flex align-items-center gap-2">
<?php
$notificationDay = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
$pending = db_connect()->query("SELECT
    COALESCE(SUM(status='confirmed' AND pickup_date=?),0) AS pickups,
    COALESCE(SUM(status='picked_up' AND return_due_date=?),0) AS returns_today,
    COALESCE(SUM(status='picked_up' AND return_due_date<?),0) AS overdue,
    COALESCE(SUM(status='confirmed' AND return_due_date<?),0) AS missed
    FROM rentals", array_fill(0,4,$notificationDay))->getRowArray();
$notificationTotal = array_sum($pending);
$notificationLinks = [
    'pickups'=>["Today's pickups",['tab'=>'today','status'=>'awaiting','date'=>$notificationDay]],
    'returns_today'=>["Today's returns",['tab'=>'today','status'=>'collected','due'=>$notificationDay]],
    'overdue'=>['Overdue returns',['tab'=>'ongoing','status'=>'overdue']],
    'missed'=>['Missed collections',['tab'=>'upcoming','status'=>'missed']],
];
?>
<div class="dropdown rental-notifications">
<button type="button" class="rental-bell" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Rental notifications, <?=intval($notificationTotal)?> pending"><i class="bi bi-bell" aria-hidden="true"></i><?php if ($notificationTotal): ?> <span class="rental-bell-count"><?=intval($notificationTotal)?></span><?php endif ?></button>
<div class="dropdown-menu dropdown-menu-end rental-notification-menu">
<div class="rental-notification-heading"><div><h2>Notifications</h2><p><?=date('l, j M',strtotime($notificationDay))?> · Rental operations</p></div><span><?=intval($notificationTotal)?> pending</span></div>
<?php $noticeIcons=['pickups'=>'box-arrow-up-right','returns_today'=>'box-arrow-in-down','overdue'=>'exclamation-triangle','missed'=>'calendar-x']; $noticeDescriptions=['pickups'=>'Awaiting equipment collection','returns_today'=>'Equipment due back today','overdue'=>'Return date has passed','missed'=>'Collection period has ended']; ?>
<?php foreach ($notificationLinks as $key=>[$label,$params]): ?>
<a class="dropdown-item rental-notice rental-notice-<?=$key?>" href="<?=esc(base_url('management/collections').'?'.http_build_query($params))?>"><span class="rental-notice-icon"><i class="bi bi-<?=$noticeIcons[$key]?>" aria-hidden="true"></i></span><span class="rental-notice-copy"><strong><?=esc($label)?></strong><small><?=esc($noticeDescriptions[$key])?></small></span><span class="rental-notice-number"><?=intval($pending[$key])?></span></a>
<?php endforeach ?>
<a class="rental-notification-footer" href="<?=esc(base_url('management/collections'))?>">Open Pickup &amp; Return <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</div></div><?=view('includes/accountmenu')?></div></header>
<?php else: ?>
<header class="mast">
<div class="wrap bar">
<a class="brand" href="/"><?=$brand?></a>
<nav id="public-nav" class="collapse" aria-label="Website">
<?php foreach ([''=>'Home','equipment'=>'Equipment','how-it-works'=>'How It Works','about'=>'About','contact'=>'Contact'] as $path=>$name): ?>
<a <?=explode('/',$requestPath)[0]===$path?'aria-current="page"':''?> href="/<?=$path?>"><?=$name?></a>
<?php endforeach ?>
</nav>
<div class="actions">
<?php if (session('role')!=='admin'): ?>
<a class="bag" href="/cart"><span class="visually-hidden">Rental cart, units selected </span><i class="bi bi-bag" aria-hidden="true"></i><sup class="cart-count"><?=array_sum(session('cart')??[])?></sup></a>
<?php endif ?>
<?php if (session('uid')): ?><?=view('includes/accountmenu')?><?php else: ?>
<a class="login" href="/login">Log in</a><a class="btn btn-green signup" href="/register">Sign up</a>
<?php endif ?>
<button class="menu" data-bs-toggle="collapse" data-bs-target="#public-nav" aria-controls="public-nav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
</div></div></header>
<?php endif ?>
<?php $errorNotice=session()->getFlashdata('error'); $msg=$errorNotice ?? session()->getFlashdata('notice'); if($msg): ?><div class="alert <?=$errorNotice!==null?'alert-danger':'alert-success'?> mx-auto my-2 container" role="<?=$errorNotice!==null?'alert':'status'?>"><?=esc($msg)?></div><?php endif ?>
<?=view($template,$data+['title'=>$title])?>
<?php if ($admin): ?></div></div><?php else: ?>
<footer><div class="wrap foot">
<div><a class="brand" href="/"><?=$brand?></a><p>Outdoor equipment rental</p></div>
<div><strong>Explore</strong><a href="/equipment">Equipment</a><a href="/how-it-works">How it works</a><a href="/about">About us</a></div>
<div><strong>Help</strong><a href="/faq">FAQ</a><a href="/gear-guide">Gear guide</a><a href="/contact">Contact</a><a href="/rental-policy">Rental policy</a></div>
<div><strong>Information</strong><a href="/privacy">Privacy policy</a><a href="/terms">Terms &amp; conditions</a></div>
</div><div class="wrap foot-base"><small>© <?=date('Y')?> PeakGear Rent</small><a href="#top">Back to top <i class="bi bi-arrow-up" aria-hidden="true"></i></a></div></footer><?php endif ?>
<?php if (session('role') === 'hiker'): ?>
<dialog id="cart-popup" aria-labelledby="cart-popup-title">
    <h2 id="cart-popup-title" class="h4">Added to your cart</h2>
    <p data-cart-message></p>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-green" href="/cart">View cart</a>
        <form method="dialog"><button class="btn btn-outline-green">Continue shopping</button></form>
    </div>
</dialog>
<?php endif ?>
</body></html>
