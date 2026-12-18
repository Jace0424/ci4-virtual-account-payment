<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * API 멱등성 키 저장소.
 * (idempotency_key, scope) 유니크 키로 같은 요청이 동시에 두 번 처리되는 것을 막고,
 * 처리 결과를 저장해 재시도 시 같은 응답을 돌려줍니다.
 */
class CreateIdempotencyKeysTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'idempotency_key' => ['type' => 'VARCHAR', 'constraint' => 100],
            'scope'           => ['type' => 'VARCHAR', 'constraint' => 150, 'comment' => 'HTTP 메서드 + 경로'],
            'request_hash'    => ['type' => 'CHAR', 'constraint' => 64],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'PROCESSING / COMPLETED'],
            'response_code'   => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'response_body'   => ['type' => 'TEXT', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['idempotency_key', 'scope']);
        $this->forge->createTable('idempotency_keys');
    }

    public function down(): void
    {
        $this->forge->dropTable('idempotency_keys');
    }
}
