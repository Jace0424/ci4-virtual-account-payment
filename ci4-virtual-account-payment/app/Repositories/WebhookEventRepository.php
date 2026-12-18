<?php

declare(strict_types=1);

namespace App\Repositories;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class WebhookEventRepository
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * event_id 유니크 키를 이용해 "처음 보는 이벤트일 때만" 저장합니다.
     * INSERT IGNORE(MySQL) / INSERT OR IGNORE(SQLite) 라서 동시에 같은 이벤트가 와도 한 건만 들어갑니다.
     *
     * @return bool 새로 저장했으면 true, 이미 처리한 이벤트면 false
     */
    public function insertIfAbsent(string $eventId, string $eventType, string $paymentKey, string $payload): bool
    {
        $this->db->table('webhook_events')->ignore(true)->insert([
            'event_id'    => $eventId,
            'event_type'  => $eventType,
            'payment_key' => $paymentKey,
            'payload'     => $payload,
            'result'      => 'PROCESSING',
            'received_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->db->affectedRows() === 1;
    }

    public function markResult(string $eventId, string $result, ?string $message = null): void
    {
        $this->db->table('webhook_events')
            ->where('event_id', $eventId)
            ->update(['result' => $result, 'message' => $message]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEventId(string $eventId): ?array
    {
        return $this->db->table('webhook_events')->where('event_id', $eventId)->get()->getRowArray();
    }
}
