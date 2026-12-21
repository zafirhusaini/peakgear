<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PaymentLedger extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('payment_due_at', 'rentals')) {
            $this->db->query('ALTER TABLE rentals ADD payment_due_at DATETIME NULL, ADD KEY payment_deadline (payment_due_at)');
        }
        $sql = file_get_contents(__DIR__.'/ledger.sql');
        if (!$sql) throw new \RuntimeException('Missing payment schema.');
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') $this->db->query($statement);
        }
    }

    public function down()
    {
        throw new \RuntimeException('Payment history must be retained. Use a forward migration.');
    }
}
