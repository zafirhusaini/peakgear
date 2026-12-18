<main class="page-wrap"><h1>Customers</h1><p>Find customers and view their rental history.</p>
<form class="filters"><label>Name or exact email<input class="form-control" name="q" maxlength="150" placeholder="Name or email" value="<?=esc(queryValue('q'))?>"></label><button class="btn btn-green">Search</button><a class="btn btn-outline-green" href="/management/customers">Reset</a></form>

<section class="panel">
<?=view('includes/table',['columns'=>['id','name','bookings','latest_booking'],'rows'=>$rows,'link'=>'/management/rentals?customer='])?>
</section><?=view('includes/pages',compact('page','pages'))?></main>
