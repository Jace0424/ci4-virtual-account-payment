<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 은행 웹훅 수신 이력.
 * event_id 에 유니크 키를 걸어, 은행이 같은 이벤트를 여러 번 보내도 한 번만 처리되게 합니다.
 */
class CreateWebhookEventsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'event_id'    => ['type' => 'VARCHAR', 'constraint' => 64],
            'event_type'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_key' => ['type' => 'VARCHAR', 'constraint' => 64],
            'payload'     => ['type' => 'TEXT'],
            'result'      => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'PROCESSED / IGNORED / AMOUNT_MISMATCH'],
            'message'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'received_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('event_id');
        $this->forge->addKey('payment_key');
        $this->forge->createTable('webhook_events');
    }

    public function down(): void
    {
        $this->forge->dropTable('webhook_events');
    }
}
