<?php
namespace App\Controllers;

class DangerZone extends Site
{
    private const URL = 'management/danger-zone';
    private const SCOPES = ['bookings','inspections','hikers','equipment','demo','reset'];
    private function fail(string $message)
    {
        return redirect()->to(base_url(self::URL))->with('error',$message);
    }
    private function records($db, string $scope): array
    {
        if (in_array($scope,['bookings','inspections','demo','reset'],true)) {
            $sql = "SELECT id,rental_code AS label,status AS detail FROM rentals WHERE 1=1";
            if ($scope==='inspections') $sql .= " AND actual_pickup_date IS NOT NULL";
            if ($scope==='demo') $sql .= " AND rental_code REGEXP '^PGDEMO-[0-9]+$'";
        } elseif ($scope==='hikers') {
            $sql = "SELECT u.id,u.name AS label,u.email AS detail FROM users u WHERE u.role='hiker'";
        } elseif ($scope==='equipment') {
            $sql = "SELECT e.id,e.name AS label,e.item_code AS detail FROM equipment_items e";
        } else throw new \DomainException('Invalid record category.');
        return $db->query($sql.' ORDER BY id')->getResultArray();
    }
    private function plan($db, string $scope, array $ids): array
    {
        if (!in_array($scope,self::SCOPES,true)) throw new \DomainException('Invalid category.');
        // Fail closed if a payment subsystem is added later without a retention policy.
        $tables = $db->listTables();
        foreach ($tables as $table) {
            if (preg_match('/payment|transaction|invoice|refund/i',$table)) throw new \DomainException('Financial records detected. A retention policy is required before deletion.');
        }
        $available = array_map('strval',array_column($this->records($db,$scope),'id'));
        if ($scope==='demo') $ids=$available;
        $ids=array_values(array_unique($ids)); sort($ids,SORT_STRING);
        if ($scope!=='reset' && (!$ids || count($ids)>5000 || array_diff($ids,$available))) throw new \DomainException('No records selected, selection changed, or batch exceeds 5,000 records.');
        $keys=static function($builder): array {
            $result=array_map('strval',array_column($builder->select('id')->get()->getResultArray(),'id'));
            sort($result,SORT_STRING); return $result;
        };
        $rentals=[]; $users=[]; $equipment=[]; $adjustments=[];
        if ($scope==='reset') {
            $rentals=$keys($db->table('rentals'));
            $users=$keys($db->table('users')->where('role','hiker'));
            $equipment=$keys($db->table('equipment_items'));
            $adjustments=$keys($db->table('stock_adjustments'));
        } elseif ($scope==='hikers') {
            $users=$ids;
            $rentals=$keys($db->table('rentals')->groupStart()->whereIn('user_id',$ids)->orWhereIn('collected_by',$ids)->orWhereIn('returned_by',$ids)->groupEnd());
            $adjustments=$keys($db->table('stock_adjustments')->whereIn('admin_id',$ids));
        } elseif ($scope==='equipment') {
            $equipment=$ids;
            $rentals=array_values(array_unique(array_map('strval',array_column($db->table('rental_items')->select('rental_id')->whereIn('equipment_id',$ids)->get()->getResultArray(),'rental_id'))));
            sort($rentals,SORT_STRING);
            $adjustments=$keys($db->table('stock_adjustments')->whereIn('equipment_id',$ids));
        } else $rentals=$ids;
        $lines=$rentals?$keys($db->table('rental_items')->whereIn('rental_id',$rentals)):[];
        $plan=array_filter(['rental_items'=>$lines,'rentals'=>$rentals,'stock_adjustments'=>$adjustments,'equipment_items'=>$equipment,'users'=>$users]);
        if (!$plan) throw new \DomainException('No records to delete.');
        return $plan;
    }
    public function index()
    {
        $scope=queryValue('scope');
        if (!in_array($scope,['bookings','inspections','hikers','equipment'],true)) $scope='bookings';
        $db=db_connect(); $rows=$this->records($db,$scope);
        $q=mb_substr(queryValue('q'),0,150);
        if ($q!=='') $rows=array_values(array_filter($rows,static fn($r)=>mb_stripos($r['label'].' '.$r['detail'],$q)!==false));
        $count=count($rows); $page=max(1,min((int)ceil($count/25),max(1,(int)queryValue('page'))));
        $rows=array_slice($rows,($page-1)*25,25);
        $review=session('danger_review');
        if ($review && $review['expires']<time()) {session()->remove('danger_review'); $review=null;}
        return $this->page('Danger Zone','management/danger_zone',compact('scope','rows','q','count','page','review'));
    }
    public function preview()
    {
        session()->remove('danger_review');
        $scope=$this->request->getPost('scope');
        $ids=$this->request->getPost('selected')??[];
        if (!is_string($scope)||!is_array($ids)||count($ids)>5000) return $this->fail('Invalid selection.');
        foreach ($ids as $id) if (!is_string($id)||!preg_match('/^[1-9][0-9]{0,17}$/D',$id)) return $this->fail('Invalid record identifier.');
        try {
            $plan=$this->plan(db_connect(),$scope,$ids);
            session()->set('danger_review',['scope'=>$scope,'ids'=>$ids,'plan'=>$plan,'token'=>bin2hex(random_bytes(32)),'expires'=>time()+300,'actor'=>(string)session('uid')]);
            return redirect()->to(base_url(self::URL).'?scope='.$scope);
        } catch (\DomainException $e) {return $this->fail($e->getMessage());}
        catch (\Throwable $e) {return $this->fail('Unable to prepare deletion. No records changed.');}
    }
    private function audit(array $entry): void
    {
        $line=json_encode(['time'=>gmdate('c')]+$entry,JSON_THROW_ON_ERROR)."\n";
        if (file_put_contents(WRITEPATH.'logs/danger-zone-audit.jsonl',$line,FILE_APPEND|LOCK_EX)!==strlen($line)) throw new \RuntimeException('Audit unavailable.');
    }
    public function delete()
    {
        $review=session('danger_review'); session()->remove('danger_review');
        $token=$this->request->getPost('token'); $password=$this->request->getPost('password');
        if (!$review||$review['expires']<time()||$review['actor']!==(string)session('uid')||!is_string($token)||!hash_equals($review['token'],$token)||$this->request->getPost('confirm')!=='DELETE') return $this->fail('Confirmation expired or incorrect. Review the records again.');
        if (!service('throttler')->check('danger_'.hash('sha256',(string)session('uid')),5,60)) return $this->fail('Too many attempts. Wait one minute.');
        $db=db_connect(); $actor=$db->table('users')->where(['id'=>session('uid'),'role'=>'admin'])->get()->getRowArray();
        if (!$actor||!is_string($password)||strlen($password)>72||!password_verify($password,$actor['password'])) return $this->fail('Administrator password is incorrect.');
        $event=['actor'=>(string)$actor['id'],'operation'=>$review['scope'],'request'=>hash('sha256',$token),'records'=>$review['plan']];
        $started=false; $committed=false;
        try {
            $db->query('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            if (!$db->transException(true)->transBegin()) throw new \RuntimeException();
            $started=true;
            // Match the rental service lock order; FK checks remain enabled.
            $db->query('SELECT id FROM equipment_items ORDER BY id FOR UPDATE')->getResultArray();
            $db->query('SELECT id FROM rentals ORDER BY id FOR UPDATE')->getResultArray();
            $db->query('SELECT id FROM users ORDER BY id FOR UPDATE')->getResultArray();
            $plan=$this->plan($db,$review['scope'],$review['ids']);
            if ($plan!==$review['plan']) throw new \DomainException('Records changed. Review the updated selection.');
            $this->audit($event+['outcome'=>'intent']);
            foreach ($plan as $table=>$ids) {
                if (!$ids) continue;
                if (!$db->table($table)->whereIn('id',$ids)->delete()||$db->affectedRows()!==count($ids)) throw new \RuntimeException();
            }
            if (!$db->transStatus()||!$db->transCommit()) throw new \RuntimeException();
            $committed=true;
            $this->audit($event+['outcome'=>'committed']);
            return redirect()->to(base_url(self::URL))->with('notice',array_sum(array_map('count',$plan)).' records permanently deleted.');
        } catch (\Throwable $e) {
            if ($started&&!$committed) $db->transRollback();
            try {$this->audit($event+['outcome'=>$committed?'committed_audit_warning':'failed']);} catch (\Throwable $ignored) {}
            return $this->fail($committed?'Deletion committed, but audit completion could not be written. Contact the system administrator.':($e instanceof \DomainException?$e->getMessage():'Deletion could not be confirmed. Refresh and check records before retrying.'));
        }
    }
}
