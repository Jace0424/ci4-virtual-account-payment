<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRefundsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'payment_id'            => ['type' => 'INT', 'unsigned' => true],
            'refund_no'             => ['type' => 'VARCHAR', 'constraint' => 32],
            'bank_refund_id'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'amount'                => ['type' => 'INT', 'unsigned' => true],
            'reason'                => ['type' => 'VARCHAR', 'constraint' => 200],
            'refund_bank_code'      => ['type' => 'VARCHAR', 'constraint' => 10],
            'refund_account_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => '마스킹하여 저장'],
            'refund_holder'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('refund_no');
        $this->forge->addKey('payment_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', '', 'CASCADE');
        $this->forge->createTable('refunds');
    }

    public function down(): void
    {
        $this->forge->dropTable('refunds');
    }
}
