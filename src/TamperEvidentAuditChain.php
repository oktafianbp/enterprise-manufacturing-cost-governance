<?php

declare(strict_types=1);

namespace ReferenceCostGovernance;

final class TamperEvidentAuditChain
{
    private const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /** @var list<array{seq: int, actor: string, action: string, request_id: string, payload_json: string, prev_hash: string, chain_hash: string}> */
    private array $records = [];

    public function append(string $actor, string $action, string $requestId, array $payload): array
    {
        ksort($payload);
        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $seq = count($this->records) + 1;
        $prevHash = $seq === 1 ? self::GENESIS_HASH : $this->records[$seq - 2]['chain_hash'];
        $chainHash = $this->computeHash($seq, $actor, $action, $requestId, $payloadJson, $prevHash);

        $entry = [
            'seq' => $seq,
            'actor' => $actor,
            'action' => $action,
            'request_id' => $requestId,
            'payload_json' => $payloadJson,
            'prev_hash' => $prevHash,
            'chain_hash' => $chainHash,
        ];
        $this->records[] = $entry;
        return $entry;
    }

    public function verifyIntegrity(): bool
    {
        $expectedPrev = self::GENESIS_HASH;
        foreach ($this->records as $entry) {
            if (!hash_equals($expectedPrev, $entry['prev_hash'])) {
                return false;
            }
            $recomputed = $this->computeHash(
                $entry['seq'],
                $entry['actor'],
                $entry['action'],
                $entry['request_id'],
                $entry['payload_json'],
                $entry['prev_hash']
            );
            if (!hash_equals($recomputed, $entry['chain_hash'])) {
                return false;
            }
            $expectedPrev = $entry['chain_hash'];
        }
        return true;
    }

    /**
     * Simulates unauthorized direct database row tampering for test verification only.
     */
    public function unsafeMutatePayloadForTest(int $index, string $forgedPayloadJson): void
    {
        $this->records[$index]['payload_json'] = $forgedPayloadJson;
    }

    private function computeHash(
        int $seq,
        string $actor,
        string $action,
        string $requestId,
        string $payloadJson,
        string $prevHash
    ): string {
        $canonical = implode('|', [$seq, $actor, $action, $requestId, $payloadJson, $prevHash]);
        return hash('sha256', $canonical);
    }
}
