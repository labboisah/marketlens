<?php

namespace App\Domain\Synchronization\Data;

readonly class SyncRecordResult
{
    /**
     * @param  array<string, mixed>  $record
     */
    public function __construct(
        public string $status,
        public array $record,
        public ?string $code = null,
        public ?string $message = null,
        public bool $retryable = false,
    ) {}

    public function toProtocolItem(): array
    {
        $item = [
            'record_uuid' => $this->record['record_uuid'] ?? null,
            'entity' => $this->record['entity'] ?? null,
            'version' => $this->record['version'] ?? null,
            'idempotency_key' => $this->record['idempotency_key'] ?? null,
        ];

        if ($this->status === 'accepted') {
            return [
                ...$item,
                'acknowledged_at' => now()->toISOString(),
            ];
        }

        return [
            ...$item,
            'code' => $this->code,
            'message' => $this->message,
            'retryable' => $this->retryable,
        ];
    }
}
