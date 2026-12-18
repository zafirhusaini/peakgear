<?php

namespace App\Controllers;

class Office extends Site
{
    public function dashboard()
    {
        $db = db_connect();
        $summary = \App\Libraries\Reports::query('dashboard_summary')->get()->getRowArray();
        $period = queryValue('months');
        $months = $period === 'all' ? 'all' : (int)$period;
        if (!in_array($months, ['all',1,3,6,12,24,36], true)) {
            $months = 6;
        }
        $current = new \DateTimeImmutable('first day of this month');
        $earliest = $months === 'all' ? $db->table('rentals')->selectMin('created_at')->get()->getRow()->created_at : null;
        $first = $months === 'all' ? ($earliest ? new \DateTimeImmutable(substr($earliest,0,7).'-01') : $current) : $current->modify('-'.($months - 1).' months');
        $series = [];
        for ($month = $first; $month <= $current; $month = $month->modify('+1 month')) {
            $series[$month->format('Y-m')] = 0;
        }
        $counts = $db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') month, COUNT(*) n FROM rentals WHERE created_at >= ? GROUP BY month", [$first->format('Y-m-d')])->getResultArray();
        foreach ($counts as $row) {
            if (isset($series[$row['month']])) {
                $series[$row['month']] = (int)$row['n'];
            }
        }
        $recent = \App\Libraries\Reports::query('rental_report')->orderBy('id', 'DESC')->limit(5)->get()->getResultArray();
        // Demand can increase after collection becomes overdue or usable units are damaged.
        // In the future, demand can rise at a confirmed pickup boundary, or be high today.
        $shortages = $db->query("WITH dates AS (
            SELECT CURDATE() AS day UNION SELECT pickup_date FROM rentals
            WHERE status='confirmed' AND pickup_date>=CURDATE()
        ), demand AS (
            SELECT d.day, e.id, e.name, e.total_stock-e.company_hold_stock-e.damaged_stock usable,
                SUM(ri.quantity) reserved FROM dates d JOIN rentals r ON
                (r.status='confirmed' AND d.day BETWEEN r.pickup_date AND r.return_due_date)
                OR (r.status='picked_up' AND (r.return_due_date< CURDATE() OR d.day<=r.return_due_date))
            JOIN rental_items ri ON ri.rental_id=r.id JOIN equipment_items e ON e.id=ri.equipment_id
            GROUP BY d.day,e.id,e.name,e.total_stock,e.company_hold_stock,e.damaged_stock
        ) SELECT day,name,usable,reserved FROM demand WHERE reserved>usable ORDER BY day,name LIMIT 26")->getResultArray();
        $operations = $db->query("SELECT
            SUM(status='confirmed' AND pickup_date=CURDATE()) pickups,
            SUM(status='confirmed' AND return_due_date<CURDATE()) missed,
            SUM(status='picked_up' AND return_due_date=CURDATE()) returns_today,
            SUM(status='picked_up' AND return_due_date<CURDATE()) overdue,
            SUM(status='confirmed' AND pickup_date>CURDATE() AND pickup_date<=DATE_ADD(CURDATE(), INTERVAL 7 DAY)) upcoming
            FROM rentals")->getRowArray();
        $top = $db->query("SELECT e.name, SUM(i.quantity) AS units FROM rental_items i JOIN equipment_items e ON e.id=i.equipment_id JOIN rentals r ON r.id=i.rental_id WHERE r.status <> 'cancelled' GROUP BY e.id,e.name ORDER BY units DESC LIMIT 5")->getResultArray();
        $rented = $db->query("SELECT COALESCE(SUM(i.quantity),0) n FROM rental_items i JOIN rentals r ON r.id=i.rental_id WHERE r.status='picked_up'")->getRow()->n;
        return $this->page('Dashboard', 'management/dashboard', compact('summary', 'series', 'months', 'recent', 'shortages', 'operations', 'top', 'rented'));
    }
    public function reports($format = null)
    {
        $types = ['rentals' => ['rental_report','rental_code','customer_name','pickup_date','return_due_date','status','total_amount'],
            'inventory' => ['inventory_report','item_code','equipment_name','category','total_stock','available_stock','company_hold_stock','damaged_stock'],
            'adjustments' => ['stock_adjustment_report','created_at','item_code','equipment_name','adjustment_type','quantity','reason','admin_name']];
        $type = queryValue('type') ?? 'rentals';
        if (!isset($types[$type])) {
            $type = 'rentals';
        }
        $columns = $types[$type];
        $q = \App\Libraries\Reports::query(array_shift($columns));
        $filters = [];
        if (($search = queryValue('q')) !== '') {
            $q->groupStart();
            foreach ($columns as $col) {
                $q->orLike($col, $search);
            }$q->groupEnd();
            $filters[] = 'Search: '.$search;
        }
        if ($type==='adjustments' && queryValue('action')!=='') {
            $q->where('adjustment_type',queryValue('action'));
            $filters[] = queryValue('action');
        }
        if ($type !== 'inventory') {
            $date = $type === 'rentals' ? 'pickup_date' : 'DATE(created_at)';
            foreach (['from' => ' >=','until' => ' <='] as $key => $op) {
                if ($v = queryValue($key)) {
                    $q->where($date.$op, $v);
                    $filters[] = ucfirst($key).' '.$v;
                }
            }
        }
        $column = ['rentals'=>'total_amount','inventory'=>'total_stock','adjustments'=>'quantity'][$type];
        $sum = (clone $q)->selectSum($column,'amount')->get()->getRow()->amount ?? 0;
        $results = resultPage($q->orderBy('id','DESC'), $format==='pdf' ? 500 : 25);
        $summary = implode(' · ',array_merge($filters,[$results['count'].' records', match ($type) {
            'rentals'=>rm_currency($sum).' booking value including cancellations. No payments recorded.',
            'inventory'=>$sum.' units in physical inventory across matching items.',
            'adjustments'=>$sum.' units moved across all matching adjustments, counting both directions.',
        }]));
        if ($format === 'pdf') {
            if ($results['pages']>1) {
                return $this->done('/management/reports?type='.$type,'Narrow filters to 500 records or fewer for PDF export.');
            }
            return $this->pdf(ucfirst($type).' report',$columns,$results['rows'],$summary);
        }
        return $this->page('Reports','management/reports',compact('type','columns','summary')+$results);
    }
}
