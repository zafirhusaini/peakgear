<?php

namespace App\Controllers;

class Office extends Site
{
    public function dashboard()
    {
        $db = db_connect();
        $summary = \App\Libraries\Reports::query('dashboard_summary')->get()->getRowArray();
        $simulated = \App\Libraries\StripeCheckout::simulated();
        $summary['revenue_simulated'] = $simulated;
        $summary['net_revenue'] = $db->query("SELECT COALESCE(SUM(amount),0) AS net FROM payments WHERE status='paid' AND environment=? AND provider=?", $simulated ? ['test','simulated'] : ['live','stripe'])->getRow()->net;
        $year = queryValue('year') ?? '';
        $period = queryValue('period') ?? 'all'; $month = queryValue('month') ?? '';
        $from = $until = '';
        $category = queryValue('category') ?? ''; $status = queryValue('status') ?? '';
        $years = array_column($db->query("SELECT DISTINCT YEAR(pickup_date) AS yr FROM rentals ORDER BY yr DESC")->getResultArray(),'yr');
        $categories = array_column($db->table('equipment_items')->distinct()->select('category')->orderBy('category')->get()->getResultArray(),'category');
        if (!in_array($category,$categories,true)) $category='';
        if (!in_array($status,['confirmed','picked_up','returned','cancelled'],true)) $status='';
        if (!in_array($period,['all','year','month'],true)) $period='all';
        $error='';
        if ($period !== 'all') {
            if (!in_array((int)$year,array_map('intval',$years),true) || !preg_match('/^\\d{4}$/D',$year)) $year=(string)($years[0]??date('Y'));
            if ($period==='month') {
                if (!preg_match('/^(0[1-9]|1[0-2])$/D',$month)) $month=date('m');
                $from=$year.'-'.$month.'-01';
                $until=date('Y-m-t',strtotime($from));
            } else { $from=$year.'-01-01'; $until=$year.'-12-31'; }
        }
        if ($period==='all') $year='';
        if ($period!=='month') $month='';
        $q=\App\Libraries\Reports::query('rental_report');
        if ($error) $q->where('1=0',null,false);
        elseif ($from && $until) $q->where('pickup_date >=',$from)->where('pickup_date <=',$until);
        if ($status) $q->where('status',$status);
        if ($category) {
            $ids=$db->table('rental_items ri')->select('ri.rental_id')->join('equipment_items e','e.id=ri.equipment_id')->where('e.category',$category);
            $q->whereIn('id',$ids);
        }
        $performance=(clone $q)->select('COUNT(*) AS bookings, COALESCE(SUM(net_revenue),0) AS revenue, COALESCE(AVG(total_amount),0) AS average_value',false)->get()->getRowArray();
        $statusCounts=['confirmed'=>0,'picked_up'=>0,'returned'=>0,'cancelled'=>0];
        foreach ((clone $q)->select('status, COUNT(*) AS n',false)->groupBy('status')->get()->getResultArray() as $row) $statusCounts[$row['status']]=(int)$row['n'];
        $performance['completed']=$statusCounts['returned'];
        $series=[]; $revenueSeries=[];
        $bucket=$period==='month'?'%Y-%m-%d':'%Y-%m';
        foreach ((clone $q)->select("DATE_FORMAT(pickup_date,'$bucket') AS month, COUNT(*) AS n, SUM(net_revenue) AS revenue",false)->groupBy('month')->orderBy('month')->get()->getResultArray() as $row) {
            $series[$row['month']]=(int)$row['n']; $revenueSeries[$row['month']]=(float)$row['revenue'];
        }
        $filteredIds=(clone $q)->select('id');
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
        $topQuery=$db->table('rental_items i')->select('e.name, SUM(i.quantity) AS units',false)->join('equipment_items e','e.id=i.equipment_id')->join('rentals r','r.id=i.rental_id')->where('r.status !=','cancelled')->whereIn('r.id',$filteredIds);
        if ($category) $topQuery->where('e.category',$category);
        $top=$topQuery->groupBy('e.id,e.name')->orderBy('units','DESC')->limit(5)->get()->getResultArray();
        $rented = $db->query("SELECT COALESCE(SUM(i.quantity),0) n FROM rental_items i JOIN rentals r ON r.id=i.rental_id WHERE r.status='picked_up'")->getRow()->n;
        return $this->page('Dashboard', 'management/dashboard', compact('summary', 'series', 'revenueSeries', 'performance', 'statusCounts', 'period', 'month', 'year', 'years', 'from', 'until', 'category', 'categories', 'status', 'error', 'recent', 'shortages', 'operations', 'top', 'rented'));
    }
    public function reports($format = null)
    {
        $service = \App\Libraries\ReportEnquiry::class;
        $definitions = $service::definitions();
        $type = $this->request->getGet('type') ?? 'rentals';
        $keyword = $this->request->getGet('q') ?? '';
        $raw = $this->request->getGet('enquiry') ?? '';
        $error = ''; $state = []; $plan = null;
        $results = ['rows'=>[], 'count'=>0, 'pages'=>1, 'page'=>1];
        $this->response->setHeader('Cache-Control','private, no-store')->setHeader('Referrer-Policy','no-referrer');
        try {
            if (!is_string($type) || !isset($definitions[$type]) || !is_string($keyword) || !is_string($raw) || strlen($raw)>6000) {
                throw new \InvalidArgumentException('Choose a valid report and use fewer search conditions.');
            }
            $state = $raw==='' ? [] : json_decode($raw,true,16,JSON_THROW_ON_ERROR);
            if (!is_array($state)) throw new \InvalidArgumentException('Invalid advanced search. Reset and try again.');
            $plan = $service::compile($type,trim($keyword),$state);
            $requestedPage = $this->request->getGet('page');
            $page = is_string($requestedPage)&&ctype_digit($requestedPage) ? max(1,(int)$requestedPage) : 1;
            if ($format==='pdf' && count($plan['columns'])>10) throw new \InvalidArgumentException('Choose at most ten columns for PDF, or download CSV for a wider table.');
            $results = $service::results($plan,$page,$format);
            if ($format && !$results['count']) throw new \InvalidArgumentException('No matching records to export.');
            if ($format) return $this->exportEnquiry($format,$plan,$results);
        } catch (\InvalidArgumentException $e) {
            $error=$e->getMessage();
        } catch (\JsonException $e) {
            $error='Invalid advanced search. Reset and try again.';
        } catch (\Throwable $e) {
            log_message('error','Reports query or export failed: {class}',['class'=>get_class($e)]);
            $error='The report could not be generated. Try narrowing your search or try again later.';
        }
        if ($format) return $this->response->setStatusCode(422)->setContentType('text/plain')->setBody($error);
        if (!is_string($type)||!isset($definitions[$type])) $type='rentals';
        if (!is_string($keyword)||strlen($keyword)>150) $keyword='';
        $params=['type'=>$type,'q'=>$keyword,'enquiry'=>is_string($raw)&&strlen($raw)<=6000?$raw:''];
        $columns=$plan['columns']??array_intersect_key($definitions[$type]['fields'],array_flip($definitions[$type]['defaults']));
        $active=$plan['active']??0;
        return $this->page('Reports','management/reports',compact('definitions','type','keyword','state','params','columns','active','error')+$results);
    }

    private function exportEnquiry(string $format,array $plan,array $results)
    {
        $service=\App\Libraries\ReportEnquiry::class;
        $columns=$plan['columns']; $rows=$results['rows']; $title=$plan['label'];
        $filename='PeakGear_'.str_replace(' ','_',ucwords($title)).'_'.date('Y-m-d');
        if ($format==='csv') {
            $stream=fopen('php://temp','w+');
            fwrite($stream,"\xEF\xBB\xBF");
            fputcsv($stream,array_column($columns,'label'),',','"','');
            foreach ($rows as $row) {
                $cells=[];
                foreach ($columns as $key=>$meta) $cells[]=$service::csvCell($row[$key]??null,$meta);
                fputcsv($stream,$cells,',','"','');
            }
            rewind($stream); $csv=stream_get_contents($stream); fclose($stream);
            return $this->response->download($filename.'.csv',$csv)->setContentType('text/csv','UTF-8')->setHeader('Cache-Control','private, no-store');
        }
        $size=0;
        foreach ($rows as $row) foreach ($row as $value) $size+=strlen((string)$value);
        if ($size>350000) throw new \InvalidArgumentException('This PDF contains too much text. Narrow the search, remove long-text columns or download CSV.');
        $notes=$plan['notes'];
        $notes[]=\App\Libraries\StripeCheckout::simulated()?'Revenue mode: simulated test data (not proof of payment)':'Revenue mode: live Stripe';
        $administrator=(string)session('name');
        $timestamp=date('Y-m-d H:i').' MYT';
        $pdf=new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'isPhpEnabled'=>false]);
        $pdf->loadHtml(view('management/report_pdf',compact('title','columns','rows','notes','administrator','timestamp')));
        $pdf->setPaper('A4',count($columns)>5?'landscape':'portrait');
        $pdf->render();
        $pdf->getCanvas()->page_text(32,20,'PeakGear Rent  |  {PAGE_NUM} / {PAGE_COUNT}',null,9);
        return $this->response->download($filename.'.pdf',$pdf->output())->setHeader('Cache-Control','private, no-store');
    }
}
