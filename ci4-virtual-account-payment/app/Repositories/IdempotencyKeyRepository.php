<?php

declare(strict_types=1);

namespace App\Repositories;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class IdempotencyKeyRepository
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * (key, scope) 를 선점합니다. 유니크 키 덕분에 동시에 두 요청이 와도 하나만 성공합니다.
     *
     * @return bool 선점에 성공하면 true
     */
    public function reserve(string $key, string $scope, string $requestHash): bool
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('idempotency_keys')->ignore(true)->insert([
            'idempotency_key' => $key,
            'scope'           => $scope,
            'request_hash'    => $requestHash,
            'status'          => 'PROCESSING',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return $this->db->affectedRows() === 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $key, string $scope): ?array
    {
        return $this->db->table('idempotency_keys')
            ->where('idempotency_key', $key)
            ->where('scope', $scope)
            ->get()
            ->getRowArray();
    }

    public function complete(string $key, string $scope, int $statusCode, string $body): void
    {
        $this->db->table('idempotency_keys')
            ->where('idempotency_key', $key)
            ->where('scope', $scope)
            ->update([
                'status'        => 'COMPLETED',
                'response_code' => $statusCode,
                'response_body' => $body,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
    }

    public function release(string $key, string $scope): void
    {
        $this->db->table('idempotency_keys')
            ->where('idempotency_key', $key)
            ->where('scope', $scope)
            ->delete();
    }
}
