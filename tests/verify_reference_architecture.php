<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/CostConsolidationEngine.php';
require_once __DIR__ . '/../src/DivisionAccessPolicy.php';
require_once __DIR__ . '/../src/TamperEvidentAuditChain.php';

use ReferenceCostGovernance\CostConsolidationEngine;
use ReferenceCostGovernance\DivisionAccessPolicy;
use ReferenceCostGovernance\TamperEvidentAuditChain;

$assertions = 0;

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    global $assertions;
    $assertions++;
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n");
        exit(1);
    }
}

function assertThrowsCode(callable $fn, int $expectedCode, string $message): void
{
    global $assertions;
    $assertions++;
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e->getCode() === $expectedCode) {
            return;
        }
        fwrite(STDERR, "FAIL: {$message} (expected HTTP {$expectedCode}, got {$e->getCode()}: {$e->getMessage()})\n");
        exit(1);
    }
    fwrite(STDERR, "FAIL: {$message} (no exception thrown)\n");
    exit(1);
}

// 1. Deterministic fixed-point consolidation and monotonic Incoterms 2020 ladder
$engine = new CostConsolidationEngine();
$sampleBom = [
    ['code' => 'MAT-FRAME-01', 'unit_minor' => 250000, 'qty_per_unit' => 4, 'local_content_bps' => 6500],
    ['code' => 'MAT-CTRL-02', 'unit_minor' => 500000, 'qty_per_unit' => 2, 'local_content_bps' => 3500],
];

$quote = $engine->consolidate(
    bomItems: $sampleBom,
    fleetUnits: 12,
    laborMinorPerUnit: 400000,
    supportMinorTotal: 1200000,
    contingencyBps: 200,
    marginBps: 1500,
    taxBps: 1100,
    incoterm: 'DDP'
);

assertSameValue(28800000, $quote['subtotal_direct_minor'], 'Direct material + labor subtotal across 12 units');
assertSameValue(30000000, $quote['subtotal_production_minor'], 'Production subtotal A+B');
assertSameValue(576000, $quote['contingency_minor'], '2.00% contingency on direct subtotal');
assertSameValue(50.0, $quote['weighted_local_content_pct'], 'Weighted local content percentage');

$ladder = $quote['incoterms_ladder_minor'];
assertSameValue(true, $ladder['EXW'] < $ladder['FOB'], 'EXW strictly lower than FOB');
assertSameValue(true, $ladder['FOB'] < $ladder['CFR'], 'FOB strictly lower than CFR');
assertSameValue(true, $ladder['CFR'] < $ladder['CIF'], 'CFR strictly lower than CIF');
assertSameValue(true, $ladder['CIF'] < $ladder['DAP'], 'CIF strictly lower than DAP');
assertSameValue(true, $ladder['DAP'] < $ladder['DDP'], 'DAP strictly lower than DDP');

// 2. Segregation of Duties, division isolation, state locking, and optimistic concurrency
$policy = new DivisionAccessPolicy();
$policy->assertCanMutateModule('engineering', 'STAFF', 'engineering', DivisionAccessPolicy::STATE_DRAFT, 3, 3);
$assertions++;

assertThrowsCode(
    fn () => $policy->assertCanMutateModule('engineering', 'EXECUTIVE_APPROVER', 'engineering', DivisionAccessPolicy::STATE_DRAFT, 1, 1),
    403,
    'Executive approver blocked from mutating cost inputs'
);
assertThrowsCode(
    fn () => $policy->assertCanMutateModule('logistics', 'STAFF', 'engineering', DivisionAccessPolicy::STATE_DRAFT, 1, 1),
    403,
    'Cross-division mutation blocked'
);
assertThrowsCode(
    fn () => $policy->assertCanMutateModule('engineering', 'STAFF', 'engineering', DivisionAccessPolicy::STATE_UNDER_REVIEW, 1, 1),
    422,
    'Mutation blocked while bid is under executive review'
);
assertThrowsCode(
    fn () => $policy->assertCanMutateModule('engineering', 'STAFF', 'engineering', DivisionAccessPolicy::STATE_DRAFT, 2, 3),
    409,
    'Optimistic concurrency mismatch detected'
);
assertSameValue("'=SUM(A1:A9)", DivisionAccessPolicy::sanitizeSpreadsheetCell('=SUM(A1:A9)'), 'CSV formula neutralization');

// 3. SHA-256 tamper-evident audit hash chain
$audit = new TamperEvidentAuditChain();
$e1 = $audit->append('eng.lead', 'BOM_LOCKED', 'req-001', ['project' => 'SAMPLE-101', 'units' => 12]);
$e2 = $audit->append('comm.lead', 'QUOTE_SUBMITTED', 'req-002', ['project' => 'SAMPLE-101', 'fob_minor' => $quote['fob_quote_minor']]);
$e3 = $audit->append('exec.committee', 'TIER_APPROVED', 'req-003', ['project' => 'SAMPLE-101', 'stage' => 2]);

assertSameValue($e1['chain_hash'], $e2['prev_hash'], 'Event 2 links to Event 1 hash');
assertSameValue($e2['chain_hash'], $e3['prev_hash'], 'Event 3 links to Event 2 hash');
assertSameValue(true, $audit->verifyIntegrity(), 'Intact SHA-256 audit chain passes verification');

$audit->unsafeMutatePayloadForTest(1, '{"fob_minor":100,"project":"SAMPLE-101"}');
assertSameValue(false, $audit->verifyIntegrity(), 'Silent payload mutation breaks SHA-256 chain');

echo "PASS: All reference governance checks succeeded ({$assertions} assertions).\n";
