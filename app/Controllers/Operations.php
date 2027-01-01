<?php
namespace App\Controllers;

use App\Libraries\RentalService;
use DateTimeImmutable;

class Operations extends Site
{
    public function customers()
    {
        $query = db_connect()->table('users u')
            ->select('u.id,u.name,COUNT(r.id) AS bookings,MAX(r.created_at) AS latest_booking')
            ->join('rentals r','r.user_id=u.id','left')->where('u.role','hiker');
        if ($from = queryValue('from')) $query->where('u.created_at >=',$from.' 00:00:00');
        if ($until = queryValue('until')) $query->where('u.created_at <=',$until.' 23:59:59');
        if (($term = queryValue('q')) !== '') {
            $query->groupStart()->like('u.name',$term)->orWhere('u.email',$term)->groupEnd();
        }
        return $this->page('Customers','management/customers',
            resultPage(tableOrder($query->groupBy('u.id,u.name'),['name'=>'u.name','id'=>'u.id','bookings'=>'bookings','latest_booking'=>'latest_booking'],'u.name')->orderBy('u.id')));
    }

    public function condition()
    {
        $query = db_connect()->table('equipment_items e')
            ->select("e.id,e.name,e.total_stock,e.damaged_stock,e.company_hold_stock,
                SUM(CASE WHEN a.adjustment_type='damaged' THEN a.quantity ELSE 0 END) AS damage_recorded,
                SUM(CASE WHEN a.adjustment_type='repaired' THEN a.quantity ELSE 0 END) AS repairs_recorded", false)
            ->join('stock_adjustments a','a.equipment_id=e.id','left')
            ->groupBy('e.id');
        tableOrder($query,['name'=>'e.name','total_stock'=>'e.total_stock','damaged_stock'=>'e.damaged_stock','company_hold_stock'=>'e.company_hold_stock','damage_recorded'=>'damage_recorded','repairs_recorded'=>'repairs_recorded'],'e.damaged_stock','DESC')->orderBy('e.name')->orderBy('e.id');
        $category = queryValue('category') ?: 'all';
        if ($category !== 'all') $query->where('e.category',$category);
        if (queryValue('damaged')==='1' || queryValue('condition')==='damaged') $query->where('e.damaged_stock >',0);
        if (queryValue('condition')==='undamaged') $query->where('e.damaged_stock',0);
        if (queryValue('condition')==='held') $query->where('e.company_hold_stock >',0);
        return $this->page('Equipment condition','management/condition',compact('category')+resultPage($query,25));
    }

    public function calendar()
    {
        $db = db_connect();
        $gear = $db->table('equipment_items')->select('id,name,category,is_active,total_stock,company_hold_stock,damaged_stock')->orderBy('name')->orderBy('id')->get()->getResultArray();
        $categories = Shop::CATEGORIES;
        $category = queryValue('category');
        $selectedId = (int) queryValue('item');
        $byId = array_column($gear,null,'id');
        if ($category === '' && isset($byId[$selectedId])) $category = $byId[$selectedId]['category'];
        if ($category === '') $category = 'all';
        $matching = array_values(array_filter($gear, static fn($g) => $category === 'all' || $g['category'] === $category));
        if ($selectedId && (!isset($byId[$selectedId]) || $byId[$selectedId]['category'] !== $category)) {
            $selectedId = 0;
            session()->setFlashdata('notice','Select equipment from the chosen category.');
        }
        $count = count($matching);
        $pages = max(1,(int)ceil($count/25));
        $page = min($pages,max(1,(int)queryValue('page')));
        $items = array_slice($matching,($page-1)*25,25);
        $from = queryValue('from',date('Y-m-d'));
        if (!validDay($from) || $from < date('Y-m-d') || $from > '9999-11-30') {
            $from = date('Y-m-d');
        }
        $start = new DateTimeImmutable($from);
        $until = queryValue('until',$start->modify('+6 days')->format('Y-m-d'));
        if (!validDay($until) || $until < $from || $until > $start->modify('+30 days')->format('Y-m-d')) {
            $until = $start->modify('+6 days')->format('Y-m-d');
            session()->setFlashdata('notice','Select up to 31 consecutive days. Showing one week.');
        }
        $availability = [];
        foreach ($items as $item) {
            $days = [];
            $reservations = $db->query("SELECT r.id,r.rental_code,r.pickup_date,r.return_due_date,
                r.status,i.quantity FROM rentals r JOIN rental_items i ON i.rental_id=r.id
                WHERE i.equipment_id=? AND ((r.status='confirmed' AND r.pickup_date<=? AND r.return_due_date>=?)
                OR (r.status='picked_up' AND (r.return_due_date<CURDATE() OR r.return_due_date>=?)))
                ORDER BY r.pickup_date",[$item['id'],$until,$from,$from])->getResultArray();
            $service = new RentalService();
            for ($date=$start; ($day=$date->format('Y-m-d')) <= $until; $date=$date->modify('+1 day')) {
                $days[$day] = ['remaining'=>$service->available($item,$day,$day,$reservations),'events'=>[]];
                foreach ($reservations as $r) {
                    $late = $r['status']==='picked_up' && $r['return_due_date'] < date('Y-m-d');
                    if (!$late && ($day > $r['return_due_date'] || ($r['status']==='confirmed' && $day < $r['pickup_date']))) {
                        continue;
                    }
                    $label = $late ? 'Overdue' : ($r['status']==='picked_up' ? 'Out' : 'Reserved');
                    if ($r['pickup_date']===$day) {
                        $label .= ' · Pickup';
                    }
                    if ($r['return_due_date']===$day) {
                        $label .= ' · Return due';
                    }
                    $days[$day]['events'][] = $r + compact('label');
                }
            }
            $availability[$item['id']] = $days;
        }
        return $this->page('Availability calendar','management/calendar',compact('gear','categories','category','selectedId','items','from','until','availability','count','pages','page'));
    }

    public function utilisation($format = null)
    {
        $from = queryValue('from') ?: date('Y-m-01');
        $until = queryValue('until') ?: date('Y-m-d');
        if (!validDay($from) || !validDay($until) || $until < $from) {
            return $this->done('/management/utilisation','Select a valid pickup window.');
        }
        $db = db_connect();
        $lines = $db->table('rental_items ri')->select('ri.equipment_id, ri.quantity, r.actual_pickup_date')
            ->join('rentals r','ri.rental_id=r.id')->where('r.status !=','cancelled')
            ->where('r.pickup_date >=',$from)->where('r.pickup_date <=',$until);
        $query = $db->table('equipment_items e')->select("e.item_code,e.name,
            COALESCE(SUM(i.quantity),0) booked_units,
            COALESCE(SUM(IF(i.actual_pickup_date IS NOT NULL,i.quantity,0)),0) collected_units,
            COALESCE(ROUND(100*SUM(IF(i.actual_pickup_date IS NOT NULL,i.quantity,0))/NULLIF(SUM(i.quantity),0),1),0) collected_percent
            ",false)->join('('.$lines->getCompiledSelect().') i','e.id=i.equipment_id','left',false)
            ->groupBy('e.id');
        tableOrder($query,['item_code'=>'e.item_code','name'=>'e.name','booked_units'=>'booked_units','collected_units'=>'collected_units','collected_percent'=>'collected_percent'],'collected_units','DESC')->orderBy('e.name')->orderBy('e.id');
        $category = queryValue('category') ?: 'all';
        if ($category !== 'all') $query->where('e.category',$category);
        $results = resultPage($query,$format==='pdf'?500:25);
        $columns = ['item_code','name','booked_units','collected_units','collected_percent'];
        $summary = "Scheduled pickup $from through $until inclusive. Collection rate = units with a recorded pickup divided by booked units, excluding cancellations. Repeated rentals count separately. Zero when no bookings. This measures booking fulfilment, not time in use.";
        if ($format==='pdf') {
            if ($results['pages']>1) return $this->done('/management/utilisation','Narrow the search to 500 items or fewer.');
            return $this->pdf('Equipment utilisation',$columns,$results['rows'],$summary);
        }
        return $this->page('Equipment utilisation','management/utilisation',compact('category','from','until','columns','summary')+$results);
    }
}
