<?php
// Standalone compiler regression checks: php tests/report_enquiry_test.php
namespace App\Libraries {
    final class StripeCheckout { public static bool $test=true; public static function simulated(): bool { return self::$test; } }
}
namespace {
    require __DIR__.'/../app/Libraries/Reports.php';
    require __DIR__.'/../app/Libraries/ReportEnquiry.php';
    use App\Libraries\ReportEnquiry as R;
    use App\Libraries\StripeCheckout;
    function check(bool $ok,string $label): void {
        if (!$ok) throw new \RuntimeException('FAIL: '.$label);
        echo "PASS: $label\n";
    }
    function filters(array $conditions,string $match='all'): array { return ['conditions'=>['match'=>$match,'children'=>$conditions]]; }
    function c(string $field,string $op,string $value=''): array { return compact('field','op','value'); }
    function rejects(callable $f,string $label): void {
        try { $f(); } catch (\InvalidArgumentException $e) { check(true,$label);return; }
        check(false,$label);
    }
    foreach (R::definitions() as $type=>$meta) {
        $p=R::compile($type,'',[]);
        check(array_keys($p['columns'])===$meta['defaults'] && str_contains($p['order'],'id'),$type.' defaults / stable ordering');
    }
    $p=R::compile('rentals','',filters([c('status','eq','returned'),c('total_amount','gt','100')]));
    check($p['bind']===['returned','100']&&str_contains($p['sql'],'AND')&&str_contains($p['sql'],'`total_amount` > ?'),'Returned rental value > RM100');
    $p=R::compile('rentals','',['period'=>'custom','dateField'=>'pickup_date','from'=>'2027-01-01','until'=>'2027-01-31']);
    check($p['bind']===['2027-01-01','2027-02-01'],'Inclusive date range');
    $p=R::compile('rentals','',filters([c('payment_status','eq','unpaid'),c('payment_status','eq','failed')],'any'));
    check($p['bind']===['unpaid','failed']&&str_contains($p['sql'],'`payment_status` = ? OR `payment_status` = ?'),'Unpaid or failed');
    $p=R::compile('inventory','',filters([c('available_stock','lt','5')]));
    check($p['bind']===['5']&&str_contains($p['sql'],'GREATEST'),'Computed availability');
    $summary=['mode'=>'summary','groups'=>['item_code','equipment_name'],'calcs'=>[['fn'=>'sum','field'=>'quantity']],'sort'=>[['field'=>'calc_0','dir'=>'desc']],'limit'=>'5'];
    $p=R::compile('items','',$summary);
    check($p['limit']===5&&str_contains($p['sql'],'SUM(`quantity`)')&&str_contains($p['order'],'`calc_0` DESC'),'Top five rented equipment');
    $p=R::compile('rentals','',['mode'=>'summary','groups'=>['user_id','customer_name'],'calcs'=>[['fn'=>'count']],'threshold'=>c('calc_0','gt','3')]);
    check(str_contains($p['sql'],'HAVING `calc_0` > ?')&&$p['bind']===['3'],'Customers with more than three bookings');
    $p=R::compile('payments','',['mode'=>'summary','groups'=>['paid_month'],'calcs'=>[['fn'=>'sum','field'=>'net_revenue']]]);
    check(str_contains($p['sql'],"p.environment='test' AND p.provider='simulated'")&&str_contains($p['sql'],"DATE_FORMAT(p.paid_at,'%Y-%m')"),'Simulated monthly net revenue');
    StripeCheckout::$test=false;
    $p=R::compile('payments','',[]);
    check(str_contains($p['sql'],"p.environment='live' AND p.provider='stripe'"),'Live mode revenue');
    $p=R::compile('inventory','',filters([c('booking_count','eq','0')]));
    check(str_contains($p['sql'],'LEFT JOIN')&&$p['bind']===['0'],'Never rented equipment');
    $p=R::compile('customers','',filters([c('booking_count','eq','0')]));
    check(str_contains($p['sql'],"u.role='hiker'")&&$p['bind']===['0'],'Hikers without bookings');
    $p=R::compile('items','',['mode'=>'summary','groups'=>['category'],'calcs'=>[['fn'=>'avg','field'=>'rental_days']]]);
    check(str_contains($p['sql'],'DISTINCT rental_id, category, rental_days')&&str_contains($p['sql'],'AVG(`rental_days`)'),'Duration uses booking/category grain');
    $p=R::compile('items','',['mode'=>'summary','groups'=>['equipment_id'],'calcs'=>[['fn'=>'sum','field'=>'damaged_qty']],'sort'=>[['field'=>'calc_0','dir'=>'desc']]]);
    check(str_contains($p['sql'],'SUM(`damaged_qty`)')&&str_contains($p['order'],'DESC'),'Highest damage quantity');
    $payload="' OR 1=1 --";
    $p=R::compile('rentals','',filters([c('customer_name','eq',$payload),['match'=>'any','children'=>[c('status','eq','returned'),c('status','eq','cancelled')]]]));
    check(!str_contains($p['sql'],$payload)&&$p['bind'][0]===$payload&&str_contains($p['sql'],'OR'),'Nested groups and bound injection payload');
    rejects(fn()=>R::compile('rentals','',filters([c('password','eq','x')])),'Credential field rejected');
    rejects(fn()=>R::compile('rentals','',['sort'=>[['field'=>'id; DROP TABLE users','dir'=>'asc']]]),'Identifier injection rejected');
    rejects(fn()=>R::compile('rentals','',['period'=>'custom','dateField'=>'pickup_date','from'=>'2027-02-30','until'=>'2027-03-01']),'Invalid date rejected');
    rejects(fn()=>R::compile('inventory','',['period'=>'today','dateField'=>'created_at']),'Inventory period rejected');
    rejects(fn()=>R::compile('rentals','',filters([c('total_amount','gt','10 OR 1=1')])),'Invalid numeric value rejected');
    rejects(fn()=>R::compile('items','',['mode'=>'summary','groups'=>['category'],'calcs'=>[['fn'=>'avg','field'=>'rental_days'],['fn'=>'sum','field'=>'quantity']]]),'Mixed summary grain rejected');
    check(R::csvCell('=1+1',['type'=>'text'])==="'=1+1"&&R::csvCell('-10.00',['type'=>'number'])==='-10.00','CSV formula safety and numeric fidelity');
}
