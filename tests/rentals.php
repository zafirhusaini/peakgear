<?php
// Only run on a disposable local copy imported from database/peakgear.sql.
use App\Libraries\RentalService;

define('FCPATH', dirname(__DIR__) . '/public/');
define('ENVIRONMENT', 'production');
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
date_default_timezone_set('Asia/Kuala_Lumpur');
$config = config('Database')->default;
if ($config['hostname'] !== '127.0.0.1' || $config['database'] !== 'pgr_v3_test' || getenv('PGR_ISOLATED') !== 'yes') {
    exit("Requires PGR_ISOLATED=yes and dedicated local pgr_v3_test database.\n");
}
$db = db_connect();
require __DIR__.'/stripe_fixture.php';
$service = new RentalService();
$payments = new \App\Libraries\PaymentService();
function settle($rental): void
{
    global $payments, $user, $db;
    $id = $payments->start($rental,$user,'card');
    check($payments->start($rental,$user,'card')===$id, 'duplicate attempt reuses payment');
    file_put_contents(WRITEPATH.'cache/payment-fixture','paid');
    try {
        $payments->sync($id);
    } finally {
        unlink(WRITEPATH.'cache/payment-fixture');
    }
    check($db->table('payments')->where(['id'=>$id,'status'=>'paid','environment'=>'test'])->countAllResults()===1,'verified payment');
    reject(fn () => $payments->start($rental,$user,'card'));
}
function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "PASS $message\n";
}
function reject(callable $action): void
{
    try {
        $action();
    } catch (DomainException $e) {
        echo 'Rejected as expected: '.$e->getMessage()."\n";
        return;
    }
    throw new RuntimeException('Expected rejection');
}
$tag = bin2hex(random_bytes(6));
foreach (['hiker','admin'] as $role) {
    $db->table('users')->insert(['name'=>'Test','email'=>"$tag.$role@example.invalid",'role'=>$role,'password'=>'!']);
    $actors[$role] = $db->insertID();
}
$user = $actors['hiker'];
$admin = $actors['admin'];
$db->table('equipment_items')->insert(['item_code'=>$tag,'category'=>'Camping Tents','name'=>'Test gear','total_stock'=>4,'daily_rate'=>'1.23']);
$id = $db->insertID();
$item = fn () => $db->table('equipment_items')->where('id', $id)->get()->getRowArray();
$today = date('Y-m-d');
$next = date('Y-m-d', strtotime('+1 day'));
$end = date('Y-m-d', strtotime('+3 days'));
$book = fn ($a,$b,$n) => $service->run('book', [$user,$a,$b,[['equipment_id'=>$id,'quantity'=>$n]]]);
$r = $book($today,$today,3);
$line = $db->table('rentals')->where('id',$r)->get()->getRowArray();
check($line['rental_days']==1 && $line['total_amount']==='3.69','same-day charge');
$future = $book($next,$end,2);
check($db->table('rentals')->where('id',$future)->get()->getRow()->total_amount==='4.92','two charged days');
check($service->available($item(),$today,$end)===1,'peak of disjoint bookings');
reject(fn () => $book($end,$end,3));
reject(fn () => $book($next,$today,1));
check($db->table('rentals')->where('user_id',$user)->countAllResults()===2,'rollback');
reject(fn () => $service->run('collect',[$future,$admin]));
$service->run('cancel',[$future,$user]);
$service->run('adjust',[$id,$admin,'company_hold',1,'test']);
reject(fn () => $service->run('adjust',[$id,$admin,'company_hold',1,'test']));
reject(fn () => $service->run('collect',[$r,$admin]));
settle($r);
$service->run('collect',[$r,$admin]);
reject(fn () => $service->run('cancel',[$r,$user]));
$db->table('rentals')->where('id',$r)->update(['pickup_date'=>'2020-01-01','return_due_date'=>'2020-01-02']);
check($service->available($item(),$next,$end)===0,'overdue units and holds');
reject(fn () => $service->run('inspect',[$r,$admin,[$id=>['damaged_qty'=>4]]]));
$service->run('inspect',[$r,$admin,[$id=>['damaged_qty'=>1]]]);
check($service->available($item(),$today,$end)===2,'damage after return');
$service->run('adjust',[$id,$admin,'repaired',1,'test']);
check($service->available($item(),$today,$end)===3,'repair');
$db->table('equipment_items')->where('id',$id)->update(['is_active'=>0]);
reject(fn () => $book($today,$today,1));
reject(fn () => $service->run('inspect',[$r,$admin,[$id=>['damaged_qty'=>0]]]));
reject(fn () => $service->run('cancel',[$future,$user]));
check(!validDay('2027-02-29') && validDay('2028-02-29'),'strict leap dates');
$db->table('equipment_items')->where('id',$id)->update(['is_active'=>1]);
$exact = $book($today,$next,3);
check($service->available($item(),$next,$next) === 0, 'exact remaining stock including due date');
reject(fn () => $service->run('collect',[$exact,$admin]));
settle($exact);
$service->run('collect',[$exact,$admin]);
reject(fn () => $service->run('collect',[$exact,$admin]));
reject(fn () => $service->run('inspect',[$exact,$admin,[]]));
reject(fn () => $service->run('inspect',[$exact,$admin,[$id+1=>['damaged_qty'=>1]]]));
check($db->table('rentals')->where('id',$exact)->get()->getRow()->status==='picked_up','failed inspection preserves collection');
$service->run('inspect',[$exact,$admin,[$id=>['damaged_qty'=>0]]]);
check($service->available($item(),$today,$next)===3,'returned lines release stock');
$db->table('equipment_items')->where('id',$id)->update(['is_active'=>0]);

// A grouped checkout and its retry share one immutable, server-generated review.
$db->table('equipment_items')->where('id',$id)->update(['is_active'=>1]);
$db->table('equipment_items')->insert(['item_code'=>$tag.'B','category'=>'Camping Tents',
    'name'=>'Second item','total_stock'=>2,'daily_rate'=>'0.09']);
$second = $db->insertID();
$kit = [
    ['equipment_id'=>$second,'quantity'=>2,'rate'=>'0.09'],
    ['equipment_id'=>$id,'quantity'=>1,'rate'=>'1.23'],
];
$review = bin2hex(random_bytes(24));
$confirm = fn () => $service->run('book', [$user,$today,$end,$kit,$review]);
$group = $confirm();
check((int) $confirm() === (int) $group, 'same review resolves to the original booking');
$totals = $db->query('SELECT COUNT(*) n, SUM(i.subtotal) amount, r.total_amount
    FROM rental_items i JOIN rentals r ON r.id=i.rental_id WHERE r.id=? GROUP BY r.id', [$group])->getRowArray();
check($totals['n']==2 && $totals['amount']==='4.23' && $totals['total_amount']==='4.23', 'MYR group total equals both lines');
$db->table('equipment_items')->where('id',$second)->update(['daily_rate'=>'10.00']);
check($db->table('rental_items')->where(['rental_id'=>$group,'equipment_id'=>$second])->get()->getRow()->daily_rate==='0.09', 'historical rate retained');
reject(fn () => $service->run('staff_cancel',[$group,$admin,['reason'=>'   ']]));
reject(fn () => $service->run('staff_cancel',[$group,$user,['reason'=>'invalid role']]));
reject(fn () => $service->run('collect',[$group,$admin]));
settle($group);
$service->run('collect',[$group,$admin]);
reject(fn () => $service->run('staff_cancel',[$group,$admin,['reason'=>'already out']]));
reject(fn () => $service->run('inspect',[$group,$admin,[$second=>['damaged_qty'=>1],$id=>['damaged_qty'=>2]]]));
check($db->table('rental_items')->where('rental_id',$group)->where('returned_qty >',0)->countAllResults()===0
    && !$db->table('stock_adjustments')->where('equipment_id',$second)->countAllResults(), 'failed return rolls back the entire kit and audit');
$service->run('inspect',[$group,$admin,[$second=>['damaged_qty'=>1],$id=>['damaged_qty'=>0]]]);
$record = $db->table('rentals')->where('id',$group)->get()->getRowArray();
check($record['returned_by']==$admin && $record['collected_by']==$admin && $record['actual_pickup_date']
    && $record['actual_return_date'] && $record['status']==='returned', 'staff and timestamps on both transitions');
$move = fn ($type, $n=1, $reason='Pilot') => $service->run('adjust',[$second,$admin,$type,$n,$reason]);
reject(fn () => $move('stock_out',2));
reject(fn () => $move('stock_in',1,'  '));
reject(fn () => $move('stock_in',0));
reject(fn () => $move('repaired',2));
foreach (['repaired','company_hold','company_release','stock_in','stock_out','damaged','repaired'] as $type) $move($type);
reject(fn () => $move('company_release'));
$balance = $db->table('equipment_items')->where('id',$second)->get()->getRowArray();
check($balance['total_stock']==2 && !$balance['company_hold_stock'] && !$balance['damaged_stock']
    && $db->table('stock_adjustments')->where(['equipment_id'=>$second,'admin_id'=>$admin])->countAllResults()===8, 'six adjustment types reconcile with damage audit');
$before = $db->table('rentals')->countAllResults();
foreach ([0, -1, 1.5, '2', 999999999] as $quantity) reject(fn () => $book($today,$today,$quantity));
foreach (['2020-01-01','2029-02-29','not-a-date'] as $bad) reject(fn () => $book($bad,$end,1));
reject(fn () => $service->run('book',[$user,$today,$end,[$kit[1],$kit[1]]]));
reject(fn () => $service->run('book',[$user,$today,$end,array_reverse($kit)]));
check($db->table('rentals')->countAllResults()===$before, 'invalid lines and stale second rate leave no bookings');
$cancel = $book($today,$end,3);
$service->run('staff_cancel',[$cancel,$admin,['reason'=>'Missed pickup']]);
$closed = $db->table('rentals')->where('id',$cancel)->get()->getRowArray();
check($closed['cancelled_at'] && str_contains($closed['remarks'], 'staff #'.$admin.' ')
    && str_contains($closed['remarks'],'Missed pickup') && $service->available($item(),$today,$end)===3, 'staff cancellation audit and released stock');
reject(fn () => $service->run('staff_cancel',[$cancel,$admin,['reason'=>'duplicate']]));
// New unpaid holds release inventory, even if the provider confirms after expiry.
$hold = $book($today,$end,3);
check($service->available($item(),$today,$end)===0,'unpaid hold reserves inventory');
reject(fn () => $payments->start($hold,$admin,'card'));
reject(fn () => $payments->start($hold,$user,'unsupported'));
$pending = $payments->start($hold,$user,'grabpay');
$db->query('UPDATE rentals SET payment_due_at=NOW()-INTERVAL 1 SECOND WHERE id=?',[$hold]);
\App\Libraries\PaymentService::releaseExpired();
check($service->available($item(),$today,$end)===3,'expired hold releases inventory');
file_put_contents(WRITEPATH.'cache/payment-fixture','paid');
try {
    $payments->sync($pending);
} finally {
    unlink(WRITEPATH.'cache/payment-fixture');
}
$report = fn()=>\App\Libraries\Reports::query('rental_report')->where('id',$hold)->get()->getRowArray();
check($report()['status']==='cancelled' && $report()['payment_status']==='paid'
    && $report()['net_revenue']==0,'late settlement cannot reopen expired rentals or count test revenue');
reject(fn () => $payments->refund($pending,$user));
$payments->refund($pending,$admin);
reject(fn () => $payments->refund($pending,$admin));
check($report()['payment_status']==='refunded','full refund recorded once');
$source = $db->table('payments')->where('id',$pending)->get()->getRowArray();
try {
    $db->table('payments')->insert(['rental_id'=>$hold,'amount'=>$source['amount'],'environment'=>'test',
        'provider'=>'stripe','payment_method'=>'card','transaction_reference'=>bin2hex(random_bytes(12))]);
    throw new RuntimeException('Duplicate was accepted');
} catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
    check(str_contains($e->getMessage(),'uq_active_payment'),'database blocks a second active payment after refund');
}
try {
    $db->table('payments')->where('id',$pending)->delete();
    throw new RuntimeException('Payment deleted despite refund');
} catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
    check(str_contains($e->getMessage(),'refund_payment'),'financial history cannot be orphaned');
}
// Test revenue arithmetic only inside a rolled-back synthetic transaction.
$db->transBegin();
try {
    $db->table('payments')->where('id',$pending)->update(['environment'=>'live','status'=>'paid']);
    check($report()['net_revenue']===$source['amount'],'settled live amount included');
    $db->table('payments')->where('id',$pending)->update(['status'=>'refunded']);
    check($report()['net_revenue']==0,'refunded live amount excluded');
} finally {
    $db->transRollback();
}
putenv('PAYMENTS_MODE=live');
check(!(new \App\Libraries\StripeCheckout())->methods(),'production credentials required, no live payments on localhost');
putenv('PAYMENTS_MODE=test');
putenv('STRIPE_WEBHOOK_SECRET=');
check(!(new \App\Libraries\StripeCheckout())->methods(),'missing signing secret disables checkout');
$db->table('equipment_items')->whereIn('id',[$id,$second])->update(['is_active'=>0]);
check(\App\Libraries\Reports::query('inventory_report')->where('id',$second)->get()->getRow()->available_stock==0,
    'inactive inventory reports zero bookable units');
