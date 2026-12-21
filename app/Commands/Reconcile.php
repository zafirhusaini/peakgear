<?php
namespace App\Commands;

use App\Libraries\PaymentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Reconcile extends BaseCommand
{
    protected $group = 'PeakGear';
    protected $name = 'peakgear:payments';
    protected $description = 'Release expired reservations and reconcile unresolved transactions.';

    public function run(array $params)
    {
        $db = db_connect();
        $db->query("SET SESSION time_zone = '+08:00'");
        PaymentService::releaseExpired();
        $service = new PaymentService();
        if ($service->gateway->mode==='off') {
            CLI::error('Payments are disabled. Only expired holds were released.');
            return EXIT_ERROR;
        }
        $rows = $db->query("SELECT p.id,p.status FROM payments p
            LEFT JOIN payment_refunds f ON f.active_payment=p.id
            WHERE p.environment=? AND (p.status='pending' OR f.status='pending')
            ORDER BY p.checked_at,p.id LIMIT 100",[$service->gateway->mode])->getResultArray();
        $failed = 0;
        foreach ($rows as $row) {
            try {
                if ($row['status']==='pending') $service->sync($row['id']);
                else $service->syncRefund($row['id']);
            } catch (\Throwable $e) {
                CLI::error('Check payment #'.$row['id'].' with the provider.');
                $failed++;
            }
        }
        CLI::write(count($rows).' checked, '.$failed.' unresolved errors.');
        return $failed ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
