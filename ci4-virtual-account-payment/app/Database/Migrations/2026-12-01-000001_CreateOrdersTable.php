<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrdersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_no'      => ['type' => 'VARCHAR', 'constraint' => 32],
            'customer_name' => ['type' => 'VARCHAR', 'constraint' => 50],
            'product_name'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'amount'        => ['type' => 'INT', 'unsigned' => true, 'comment' => '결제 금액(원)'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'version'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'comment' => '낙관적 잠금 버전'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('order_no');
        $this->forge->addKey('status');
        $this->forge->createTable('orders');
    }

    public function down(): void
    {
        $this->forge->dropTable('orders');
    }
}
