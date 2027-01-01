<?php
namespace App\Libraries;

use InvalidArgumentException;

/** Read-only report definitions and a bounded, allowlisted SQL compiler. */
final class ReportEnquiry
{
    public const PAGE_SIZE = 25;
    public const EXPORT_LIMITS = ['pdf'=>1000, 'csv'=>20000];
    public const PERIODS = ['all'=>'All time','today'=>'Today','week'=>'This week','month'=>'This month','last_month'=>'Last month','year'=>'This year','custom'=>'Custom range'];
    public const OPERATORS = [
        'text'=>['eq'=>'Is','ne'=>'Is not','contains'=>'Contains','not_contains'=>'Does not contain','starts'=>'Starts with','ends'=>'Ends with','in'=>'Is one of','not_in'=>'Is not one of','null'=>'Is missing','present'=>'Is present'],
        'number'=>['eq'=>'Equals','ne'=>'Does not equal','gt'=>'Greater than','gte'=>'At least','lt'=>'Less than','lte'=>'At most','between'=>'Between','in'=>'Is one of','not_in'=>'Is not one of','null'=>'Is missing','present'=>'Is present'],
        'date'=>['eq'=>'On','ne'=>'Not on','gt'=>'After','gte'=>'On or after','lt'=>'Before','lte'=>'On or before','between'=>'Between','null'=>'Is missing','present'=>'Is present'],
    ];
    public const CALCULATIONS = ['count'=>'Count records','distinct'=>'Count unique values','sum'=>'Total','avg'=>'Average','min'=>'Minimum','max'=>'Maximum'];

    public static function definitions(): array
    {
        // Field types: t=text, n=number, m=money, d=date, x=datetime (day comparisons).
        $specs = [
            'rentals'=>['Rental report','rental_code customer_name pickup_date return_due_date status total_amount payment_status net_revenue',
                'id:n rental_code:t customer_name:t customer_email:t customer_phone:t pickup_date:d return_due_date:d rental_days:n total_amount:m status:t actual_pickup_date:x actual_return_date:x cancelled_at:x collected_by_name:t returned_by_name:t is_overdue:t user_id:n payment_due_at:x refund_status:t payment_status:t payment_environment:t payment_provider:t paid_at:x net_revenue:m collection_status:t remarks:t created_at:x'],
            'inventory'=>['Inventory report','item_code equipment_name category total_stock available_stock company_hold_stock damaged_stock equipment_status',
                'id:n item_code:t equipment_name:t category:t daily_rate:m total_stock:n available_stock:n company_hold_stock:n damaged_stock:n equipment_status:t booking_count:n rented_quantity:n'],
            'adjustments'=>['Stock adjustment report','created_at item_code equipment_name adjustment_type quantity reason admin_name',
                'id:n item_code:t equipment_name:t category:t admin_name:t adjustment_type:t quantity:n reason:t created_at:x'],
            'payments'=>['Payment report','transaction_reference rental_code customer_name amount payment_method payment_status paid_at environment',
                'id:n transaction_reference:t rental_code:t customer_name:t amount:m payment_method:t payment_status:t paid_at:x paid_month:t created_at:x environment:t provider:t net_revenue:m'],
            'items'=>['Rental item report','rental_code equipment_name category quantity daily_rate subtotal returned_qty damaged_qty status',
                'id:n rental_id:n equipment_id:n rental_code:t customer_name:t item_code:t equipment_name:t category:t pickup_date:d return_due_date:d rental_days:n quantity:n daily_rate:m subtotal:m returned_qty:n damaged_qty:n usable_returned_qty:n inspection_notes:t status:t created_at:x'],
            'customers'=>['Customer report','customer_name customer_email booking_count total_amount created_at',
                'id:n customer_name:t customer_email:t customer_phone:t booking_count:n total_amount:m created_at:x last_booking_date:d'],
            'refunds'=>['Refund report','reference transaction_reference rental_code customer_name refund_status refund_amount environment created_at',
                'id:n reference:t transaction_reference:t rental_code:t customer_name:t refund_status:t refund_amount:m current_mode_refund:m payment_method:t environment:t provider:t admin_name:t created_at:x updated_at:x'],
        ];
        $labels=['id'=>'Record ID','user_id'=>'Customer ID','rental_id'=>'Booking ID','equipment_id'=>'Equipment ID','total_amount'=>'Booking value (RM)','net_revenue'=>'Net revenue (current mode, RM)','amount'=>'Transaction amount (RM)','refund_amount'=>'Successful refund (all modes, RM)','current_mode_refund'=>'Successful refund (current mode, RM)','daily_rate'=>'Daily rate (RM)','subtotal'=>'Item value (RM)','paid_month'=>'Payment month','rental_days'=>'Rental duration (days)','returned_qty'=>'Returned quantity','damaged_qty'=>'Damaged quantity','usable_returned_qty'=>'Usable returned quantity','environment'=>'Payment environment','booking_count'=>'Booking count','rented_quantity'=>'Booked quantity'];
        $options=['category'=>['Camping Tents','Hiking Backpacks','Sleeping Equipment','Trekking Poles','Cooking Equipment','Lighting Equipment','Outdoor Accessories','Safety Equipment'],'payment_method'=>['card','fpx','grabpay'],'status'=>['confirmed','picked_up','returned','cancelled'],'payment_status'=>['unpaid','pending','paid','failed','refunded'],'refund_status'=>['pending','succeeded','failed'],'environment'=>['test','live'],'payment_environment'=>['test','live'],'provider'=>['stripe','simulated'],'payment_provider'=>['stripe','simulated'],'equipment_status'=>['Available','Unavailable','Inactive'],'adjustment_type'=>['stock_in','stock_out','company_hold','company_release','damaged','repaired'],'collection_status'=>['awaiting','collected','overdue','missed','returned','cancelled'],'is_overdue'=>['Yes','No']];
        $out=[];
        foreach ($specs as $key=>[$label,$defaults,$fields]) {
            $meta=[];
            foreach (explode(' ',$fields) as $part) {
                [$name,$kind]=explode(':',$part);
                $meta[$name]=['label'=>$labels[$name]??ucwords(str_replace('_',' ',$name)), 'type'=>match($kind){'n','m'=>'number','d','x'=>'date',default=>'text'},'kind'=>$kind,'options'=>$options[$name]??[]];
            }
            if ($key==='payments') $meta['payment_status']['options']=array_values(array_diff($options['payment_status'],['unpaid']));
            $out[$key]=['label'=>$label,'defaults'=>explode(' ',$defaults),'fields'=>$meta,'dates'=>array_keys(array_filter($meta,fn($m)=>$m['type']==='date'))];
        }
        return $out;
    }

    private static function source(string $type): string
    {
        // Mode predicates are application-owned constants, never supplied by the request.
        $mode=StripeCheckout::simulated()?"environment='test' AND provider='simulated'":"environment='live' AND provider='stripe'";
        $paymentMode=StripeCheckout::simulated()?"p.environment='test' AND p.provider='simulated'":"p.environment='live' AND p.provider='stripe'";
        return match($type) {
            'rentals'=>"SELECT r.id,r.rental_code,u.name customer_name,u.email customer_email,u.phone customer_phone,r.pickup_date,r.return_due_date,r.rental_days,r.total_amount,r.status,r.actual_pickup_date,r.actual_return_date,r.cancelled_at,
                collector.name collected_by_name,receiver.name returned_by_name,IF(r.status='picked_up' AND r.return_due_date<CURDATE(),'Yes','No') is_overdue,r.user_id,r.payment_due_at,
                f.status refund_status,COALESCE(p.status,'unpaid') payment_status,p.environment payment_environment,p.provider payment_provider,p.paid_at,COALESCE(tx.revenue,0.00) net_revenue,
                CASE WHEN r.status='confirmed' AND r.return_due_date<CURDATE() THEN 'missed' WHEN r.status='confirmed' THEN 'awaiting' WHEN r.status='picked_up' AND r.return_due_date<CURDATE() THEN 'overdue' WHEN r.status='picked_up' THEN 'collected' ELSE r.status END collection_status,r.remarks,r.created_at
                FROM rentals r JOIN users u ON u.id=r.user_id LEFT JOIN users collector ON collector.id=r.collected_by LEFT JOIN users receiver ON receiver.id=r.returned_by
                LEFT JOIN (SELECT rental_id,MAX(id) last_id,SUM(CASE WHEN status='paid' AND $mode THEN amount ELSE 0.00 END) revenue FROM payments GROUP BY rental_id) tx ON tx.rental_id=r.id
                LEFT JOIN payments p ON p.id=tx.last_id
                LEFT JOIN (SELECT payment_id,MAX(id) last_id FROM payment_refunds GROUP BY payment_id) fr ON fr.payment_id=p.id LEFT JOIN payment_refunds f ON f.id=fr.last_id",
            'adjustments'=>Reports::sourceSql('stock_adjustment_report'),
            'inventory'=> "SELECT e.id,e.item_code,e.name equipment_name,e.category,e.daily_rate,e.total_stock,e.company_hold_stock,e.damaged_stock,
                IF(e.is_active,GREATEST(0,CAST(e.total_stock AS SIGNED)-CAST(e.company_hold_stock AS SIGNED)-CAST(e.damaged_stock AS SIGNED)-COALESCE(a.reserved,0)),0) available_stock,
                CASE WHEN NOT e.is_active THEN 'Inactive' WHEN CAST(e.total_stock AS SIGNED)-CAST(e.company_hold_stock AS SIGNED)-CAST(e.damaged_stock AS SIGNED)-COALESCE(a.reserved,0)<=0 THEN 'Unavailable' ELSE 'Available' END equipment_status,
                COALESCE(a.booking_count,0) booking_count,COALESCE(a.rented_quantity,0) rented_quantity
                FROM equipment_items e LEFT JOIN (SELECT i.equipment_id,COUNT(DISTINCT r.id) booking_count,SUM(i.quantity) rented_quantity,
                SUM(CASE WHEN r.status='picked_up' OR (r.status='confirmed' AND CURDATE() BETWEEN r.pickup_date AND r.return_due_date) THEN i.quantity ELSE 0 END) reserved
                FROM rental_items i JOIN rentals r ON r.id=i.rental_id GROUP BY i.equipment_id) a ON a.equipment_id=e.id",
            'payments'=>"SELECT p.id,p.transaction_reference,r.rental_code,u.name customer_name,p.amount,p.payment_method,p.status payment_status,p.paid_at,DATE_FORMAT(p.paid_at,'%Y-%m') paid_month,p.created_at,p.environment,p.provider,
                CASE WHEN p.status='paid' AND $paymentMode THEN p.amount ELSE 0.00 END net_revenue
                FROM payments p JOIN rentals r ON r.id=p.rental_id JOIN users u ON u.id=r.user_id",
            'items'=>"SELECT i.id,i.rental_id,i.equipment_id,r.rental_code,u.name customer_name,e.item_code,e.name equipment_name,e.category,r.pickup_date,r.return_due_date,r.rental_days,
                i.quantity,i.daily_rate,i.subtotal,i.returned_qty,i.damaged_qty,CAST(i.returned_qty AS SIGNED)-CAST(i.damaged_qty AS SIGNED) usable_returned_qty,i.inspection_notes,r.status,i.created_at
                FROM rental_items i JOIN rentals r ON r.id=i.rental_id JOIN users u ON u.id=r.user_id JOIN equipment_items e ON e.id=i.equipment_id",
            'customers'=>"SELECT u.id,u.name customer_name,u.email customer_email,u.phone customer_phone,u.created_at,
                COALESCE(b.booking_count,0) booking_count,COALESCE(b.total_amount,0.00) total_amount,b.last_booking_date
                FROM users u LEFT JOIN (SELECT user_id,COUNT(*) booking_count,SUM(total_amount) total_amount,MAX(pickup_date) last_booking_date FROM rentals GROUP BY user_id) b ON b.user_id=u.id WHERE u.role='hiker'",
            'refunds'=>"SELECT f.id,f.reference,p.transaction_reference,r.rental_code,u.name customer_name,f.status refund_status,
                CASE WHEN f.status='succeeded' THEN p.amount ELSE 0.00 END refund_amount,CASE WHEN f.status='succeeded' AND $paymentMode THEN p.amount ELSE 0.00 END current_mode_refund,p.payment_method,p.environment,p.provider,a.name admin_name,f.created_at,f.updated_at
                FROM payment_refunds f JOIN payments p ON p.id=f.payment_id JOIN rentals r ON r.id=p.rental_id JOIN users u ON u.id=r.user_id LEFT JOIN users a ON a.id=f.administrator_id",
        };
    }

    private static function require(bool $ok, string $message): void
    {
        if (!$ok) throw new InvalidArgumentException($message);
    }
    private static function field(array $fields, mixed $key): string
    {
        self::require(is_string($key)&&isset($fields[$key]),'Choose a valid report field.');
        return $key;
    }
    private static function ident(string $key): string { return '`'.$key.'`'; }
    private static function day(mixed $v): string
    {
        self::require(is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)===1,'Enter a valid date.');
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        self::require($d && $d->format('Y-m-d')===$v && $v>='1000-01-01' && $v<'9999-12-31','Enter a valid date.');
        return $v;
    }
    private static function nextDay(string $v): string { return (new \DateTimeImmutable($v))->modify('+1 day')->format('Y-m-d'); }
    private static function value(array $meta, mixed $v): string
    {
        self::require(is_string($v)||is_int($v)||is_float($v),'Enter a valid comparison value.');
        $v=trim((string)$v);
        self::require($v!=='' && strlen($v)<=150,'Enter a value of up to 150 characters.');
        if ($meta['type']==='date') return self::day($v);
        if ($meta['type']==='number') self::require(preg_match('/^-?\d{1,14}(?:\.\d{1,6})?$/D',$v)===1,'Enter a valid number (up to six decimal places).');
        return $v;
    }
    private static function like(string $v): string { return str_replace(['!','%','_'],['!!','!%','!_'],$v); }

    private static function condition(array $fields, array $c, array &$bind): string
    {
        $key=self::field($fields,$c['field']??null); $meta=$fields[$key]; $col=self::ident($key); $op=$c['op']??null;
        self::require(is_string($op)&&isset(self::OPERATORS[$meta['type']][$op]),'Choose a valid comparison.');
        if ($op==='null'||$op==='present') return $col.($op==='null'?' IS NULL':' IS NOT NULL');
        $v=self::value($meta,$c['value']??null);
        if ($op==='in'||$op==='not_in') {
            $values=explode(',',$v); self::require(count($values)<=10,'Enter at most ten comma-separated values.');
            foreach ($values as $value) $bind[]=self::value($meta,$value);
            return $col.($op==='in'?' IN (':' NOT IN (').implode(',',array_fill(0,count($values),'?')).')';
        }
        if ($op==='between') {
            $end=self::value($meta,$c['end']??null);
            self::require($v<=$end,'The end value must not be less than the start value.');
            $bind[]=$v; $bind[]=$meta['type']==='date'?self::nextDay($end):$end;
            return $meta['type']==='date'?"($col >= ? AND $col < ?)":"$col BETWEEN ? AND ?";
        }
        if (in_array($op,['contains','not_contains','starts','ends'],true)) {
            $v=self::like($v); $bind[]=($op==='starts'?'':'%').$v.($op==='ends'?'':'%');
            return $col.($op==='not_contains'?' NOT LIKE ?':' LIKE ?')." ESCAPE '!'";
        }
        if ($meta['type']==='date') {
            if ($op==='eq'||$op==='ne') {
                $bind[]=$v; $bind[]=self::nextDay($v);
                return $op==='eq'?"($col >= ? AND $col < ?)":"($col < ? OR $col >= ?)";
            }
            if ($op==='gt'||$op==='lte') $v=self::nextDay($v);
            $bind[]=$v;
            return $col.(['gt'=>' >= ?','gte'=>' >= ?','lt'=>' < ?','lte'=>' < ?'][$op]);
        }
        $bind[]=$v;
        return $col.' '.['eq'=>'=','ne'=>'<>','gt'=>'>','gte'=>'>=','lt'=>'<','lte'=>'<='][$op].' ?';
    }

    private static function group(array $fields, mixed $group, array &$bind, int &$used, int $depth=0): string
    {
        self::require(is_array($group)&&$depth<=2&&in_array($group['match']??null,['all','any'],true)&&is_array($group['children']??null),'Choose a valid condition group.');
        $parts=[];
        foreach ($group['children'] as $child) {
            self::require(is_array($child)&&++$used<=18,'Use at most 18 conditions and groups.');
            $parts[]=isset($child['children'])?self::group($fields,$child,$bind,$used,$depth+1):self::condition($fields,$child,$bind);
        }
        self::require($depth===0||count($parts)>0,'Remove empty condition groups.');
        return $parts?'('.implode($group['match']==='all'?' AND ':' OR ',$parts).')':'1=1';
    }

    /** All returned SQL fragments come from fixed definitions; values remain bindings. */
    public static function compile(string $type, string $keyword, array $state): array
    {
        $defs=self::definitions(); self::require(isset($defs[$type]),'Choose a valid report.');
        $def=$defs[$type]; $fields=$def['fields']; $bind=[]; $where=[]; $active=0; $notes=[];
        self::require(strlen($keyword)<=150,'Search must be at most 150 characters.');
        if ($keyword!=='') {
            $parts=[];
            foreach ($fields as $k=>$m) if ($m['type']==='text') { $parts[]=self::ident($k)." LIKE ? ESCAPE '!'"; $bind[]='%'.self::like($keyword).'%'; }
            $where[]='('.implode(' OR ',$parts).')'; $notes[]='Keyword search';
        }
        $period=$state['period']??'all'; self::require(is_string($period)&&isset(self::PERIODS[$period]),'Choose a valid period.');
        if ($period!=='all') {
            $date=self::field($fields,$state['dateField']??null); self::require(in_array($date,$def['dates'],true),'Choose a reporting date.');
            $today=new \DateTimeImmutable('today');
            [$from,$until]=match($period) {
                'custom'=>[self::day($state['from']??null),self::day($state['until']??null)],
                'today'=>[$today->format('Y-m-d'),$today->format('Y-m-d')],
                'week'=>[$today->modify('monday this week')->format('Y-m-d'),$today->modify('sunday this week')->format('Y-m-d')],
                'month'=>[$today->format('Y-m-01'),$today->format('Y-m-t')],
                'last_month'=>[$today->modify('first day of last month')->format('Y-m-d'),$today->modify('last day of last month')->format('Y-m-d')],
                'year'=>[$today->format('Y-01-01'),$today->format('Y-12-31')],
            };
            self::require($from<=$until,'Choose dates in chronological order.');
            $col=self::ident($date); $where[]="$col >= ? AND $col < ?"; $bind[]=$from; $bind[]=self::nextDay($until); $active++; $notes[]=$fields[$date]['label'].': '.$from.' to '.$until;
        }
        $context=$state['context']??[];
        self::require(is_array($context)&&count($context)<=8,'Choose valid contextual filters.');
        foreach ($context as $key=>$value) {
            if ($value==='') continue;
            self::require(in_array($key,['status','category','payment_method','payment_status','refund_status','equipment_status','adjustment_type','customer_name','equipment_name','environment'],true),'Choose a valid filter.');
            $key=self::field($fields,$key);
            $where[]=self::condition($fields,['field'=>$key,'op'=>$fields[$key]['options']?'eq':'contains','value'=>$value],$bind);
            $active++; $notes[]=$fields[$key]['label'].' filter';
        }
        $used=0;
        if (isset($state['conditions'])) { $where[]=self::group($fields,$state['conditions'],$bind,$used); if($used){$active+=$used;$notes[]=$used.' custom conditions/groups';} }
        $base='SELECT * FROM ('.self::source($type).') AS report_source'.($where?' WHERE '.implode(' AND ',$where):'');
        $mode=$state['mode']??'rows'; self::require(in_array($mode,['rows','summary'],true),'Choose individual records or summary.');
        $columns=[]; $groupKeys=[]; $sortFields=$fields;
        if ($mode==='summary') {
            $active++; $notes[]='Grouped summary';
            $groups=$state['groups']??[]; $calcs=$state['calcs']??[];
            self::require(is_array($groups)&&count($groups)<=3&&is_array($calcs)&&count($calcs)>=1&&count($calcs)<=4,'Choose up to three groups and one to four calculations.');
            $select=[]; $sortFields=[];
            foreach ($groups as $key) {
                $key=self::field($fields,$key); self::require(!isset($columns[$key]),'Choose unique grouping fields.');
                $groupKeys[]=$key; $select[]=self::ident($key); $columns[$key]=$fields[$key];
            }
            // An average duration by category must count each booking/category once, not each item.
            $durationGrain=false;
            foreach ($calcs as $c) if ($type==='items'&&is_array($c)&&($c['field']??null)==='rental_days'&&($c['fn']??null)==='avg') $durationGrain=true;
            if ($durationGrain) {
                self::require($groups===['category']&&count($calcs)===1,'For average rental duration, group only by category and select that calculation on its own.');
                $base='SELECT DISTINCT rental_id, category, rental_days FROM ('.$base.') AS item_rows';
            }
            foreach (array_values($calcs) as $i=>$c) {
                self::require(is_array($c),'Choose a valid calculation.');
                $fn=$c['fn']??null; self::require(is_string($fn)&&isset(self::CALCULATIONS[$fn]),'Choose a valid calculation.');
                $key=$fn==='count'?null:self::field($fields,$c['field']??null);
                if (in_array($fn,['sum','avg'],true)) self::require($fields[$key]['type']==='number','Choose a numeric field for totals or averages.');
                if ($fn==='sum'&&$type==='items'&&$key==='rental_days') self::require(false,'Rental duration repeats across items; use the Rental report for total duration.');
                $expr=match($fn){'count'=>'COUNT(*)','distinct'=>'COUNT(DISTINCT '.self::ident($key).')',default=>strtoupper($fn).'('.self::ident($key).')'};
                $alias='calc_'.$i; $select[]=$expr.' AS '.self::ident($alias);
                $meta=$key===null||$fn==='distinct'?['type'=>'number','kind'=>'n']: $fields[$key];
                $meta['label']=self::CALCULATIONS[$fn].($key?' — '.$fields[$key]['label']:''); $columns[$alias]=$meta;
            }
            $sql='SELECT '.implode(',',$select).' FROM ('.$base.') AS filtered_rows'.($groupKeys?' GROUP BY '.implode(',',array_map(self::ident(...),$groupKeys)):'');
            $threshold=$state['threshold']??null;
            if ($threshold!==null) {
                self::require(is_array($threshold),'Choose a valid summary threshold.');
                $key=self::field($columns,$threshold['field']??null); self::require(str_starts_with($key,'calc_')&&$columns[$key]['type']==='number','Choose a numeric calculation for the threshold.');
                $sql.=' HAVING '.self::condition($columns,$threshold,$bind); $active++; $notes[]='Summary threshold';
            }
            $sortFields=$columns;
        } else {
            $chosen=$state['columns']??$def['defaults'];
            self::require(is_array($chosen)&&count($chosen)>=1&&count($chosen)<=20,'Choose one to twenty columns.');
            foreach ($chosen as $key) { $key=self::field($fields,$key); $columns[$key]=$fields[$key]; }
            if (array_keys($columns)!==$def['defaults']) {$active++;$notes[]='Custom columns';}
            // Keep source rows available for deterministic ordering even if ID is hidden.
            $sql=$base;
        }
        $orders=[]; $sort=$state['sort']??[];
        self::require(is_array($sort)&&count($sort)<=3,'Choose up to three sort fields.');
        foreach ($sort as $entry) {
            self::require(is_array($entry),'Choose a valid sorting rule.');
            $key=self::field($sortFields,$entry['field']??null); $dir=$entry['dir']??null;
            self::require(in_array($dir,['asc','desc'],true),'Choose a valid sort direction.');
            $orders[$key]=self::ident($key).' '.strtoupper($dir);
        }
        if ($sort) {$active++;$notes[]='Custom ordering';}
        foreach ($mode==='rows'?['id']:$groupKeys as $key) if (!isset($orders[$key])) $orders[$key]=self::ident($key).($mode==='rows'?' DESC':' ASC');
        $limit=$state['limit']??'';
        self::require($limit===''||$limit===null||(is_scalar($limit)&&preg_match('/^[1-9]\d{0,3}$/D',(string)$limit)&&((int)$limit)<=5000),'Enter a result limit between 1 and 5,000.');
        $limit=(int)$limit;
        if ($limit) {$active++;$notes[]='Limit: '.$limit;}
        return ['sql'=>$sql,'bind'=>$bind,'order'=>$orders?' ORDER BY '.implode(',',$orders):'','limit'=>$limit,'columns'=>$columns,'active'=>$active,'notes'=>$notes,'label'=>$def['label']];
    }
    public static function results(array $plan, int $page, ?string $format): array
    {
        $db=db_connect();
        $count=(int)$db->query('SELECT COUNT(*) AS n FROM ('.$plan['sql'].') AS counted',$plan['bind'])->getRow()->n;
        if ($plan['limit']) $count=min($count,$plan['limit']);
        $pages=max(1,(int)ceil($count/self::PAGE_SIZE)); $page=max(1,min($page,$pages));
        if ($format && $count>self::EXPORT_LIMITS[$format]) throw new InvalidArgumentException('Too many matching results for '.strtoupper($format).'. Narrow your search or set a result limit.');
        $offset=$format?0:($page-1)*self::PAGE_SIZE;
        $take=$format?self::EXPORT_LIMITS[$format]+1:min(self::PAGE_SIZE,max(0,$count-$offset));
        if ($plan['limit']) $take=min($take,max(0,$plan['limit']-$offset));
        $rows=[];
        if ($take>0) {
            $rows=$db->query('SELECT '.implode(',',array_map(self::ident(...),array_keys($plan['columns']))).' FROM ('.$plan['sql'].') AS projected'.$plan['order'].' LIMIT '.$take.' OFFSET '.$offset,$plan['bind'])->getResultArray();
        }
        if ($format && count($rows)>self::EXPORT_LIMITS[$format]) throw new InvalidArgumentException('The result set grew during export. Narrow your search.');
        if ($format) $count=count($rows);
        return compact('rows','count','pages','page');
    }
    public static function csvCell(mixed $value, array $meta): string
    {
        $value=(string)$value;
        return $meta['type']!=='number'&&preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/u',$value)?"'".$value:$value;
    }
    public static function display(mixed $value,array $meta): string
    {
        if ($value===null||$value==='') return '—';
        return $meta['kind']==='m'?'RM '.number_format((float)$value,2): (string)$value;
    }
}
