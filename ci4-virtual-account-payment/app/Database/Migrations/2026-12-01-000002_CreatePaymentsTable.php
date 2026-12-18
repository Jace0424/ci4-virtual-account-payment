<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id'         => ['type' => 'INT', 'unsigned' => true],
            'payment_key'      => ['type' => 'VARCHAR', 'constraint' => 64, 'comment' => '은행이 발급한 거래 키'],
            'bank_code'        => ['type' => 'VARCHAR', 'constraint' => 10],
            'bank_name'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'account_number'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'depositor_name'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'amount'           => ['type' => 'INT', 'unsigned' => true],
            'deposited_amount' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'refunded_amount'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'due_at'           => ['type' => 'DATETIME', 'comment' => '입금 기한'],
            'deposited_at'     => ['type' => 'DATETIME', 'null' => true],
            'cancelled_at'     => ['type' => 'DATETIME', 'null' => true],
            'version'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('payment_key');
        $this->forge->addKey('order_id');
        $this->forge->addKey(['status', 'due_at']); // 만료 배치 조회용
        $this->forge->addForeignKey('order_id', 'orders', 'id', '', 'CASCADE');
        $this->forge->createTable('payments');
    }

    public function down(): void
    {
        $this->forge->dropTable('payments');
    }
}
