<?php

declare(strict_types=1);

namespace ReferenceCostGovernance;

use InvalidArgumentException;

final class CostConsolidationEngine
{
    private const INCOTERM_ALLOWANCE_BPS = [
        'EXW' => 0,
        'FOB' => 350,
        'CFR' => 850,
        'CIF' => 950,
        'DAP' => 1200,
        'DDP' => 1500,
    ];

    /**
     * Consolidates dummy manufacturing unit costs using integer minor units
     * to prevent IEEE-754 floating-point drift across multi-unit bids.
     *
     * @param list<array{code: string, unit_minor: int, qty_per_unit: int, local_content_bps: int}> $bomItems
     * @return array<string, mixed>
     */
    public function consolidate(
        array $bomItems,
        int $fleetUnits,
        int $laborMinorPerUnit,
        int $supportMinorTotal,
        int $contingencyBps,
        int $marginBps,
        int $taxBps,
        string $incoterm
    ): array {
        if ($fleetUnits < 1 || $fleetUnits > 2000) {
            throw new InvalidArgumentException('Fleet units must be between 1 and 2000.');
        }
        if ($marginBps < 0 || $marginBps >= 9000) {
            throw new InvalidArgumentException('Margin basis points out of valid commercial corridor.');
        }
        if (!array_key_exists($incoterm, self::INCOTERM_ALLOWANCE_BPS)) {
            throw new InvalidArgumentException("Unsupported Incoterm: {$incoterm}");
        }

        $materialMinorPerUnit = 0;
        $weightedLocalNumerator = 0;

        foreach ($bomItems as $item) {
            $lineMinor = $item['unit_minor'] * $item['qty_per_unit'];
            $materialMinorPerUnit += $lineMinor;
            $weightedLocalNumerator += $lineMinor * $item['local_content_bps'];
        }

        $directMaterialTotal = $materialMinorPerUnit * $fleetUnits;
        $directLaborTotal = $laborMinorPerUnit * $fleetUnits;
        $subtotalDirectA = $directMaterialTotal + $directLaborTotal;
        $subtotalProductionAB = $subtotalDirectA + $supportMinorTotal;

        $contingencyMinor = intdiv($subtotalDirectA * $contingencyBps + 5000, 10000);
        $costBaseBeforeMargin = $subtotalProductionAB + $contingencyMinor;

        // Commercial price uses divisor (1 - margin) rather than simple markup.
        $baseQuoteFob = intdiv($costBaseBeforeMargin * 10000 + 5000, 10000 - $marginBps);

        $ladder = [];
        foreach (self::INCOTERM_ALLOWANCE_BPS as $term => $bps) {
            $logisticsDelta = intdiv($baseQuoteFob * $bps + 5000, 10000);
            $preTax = $baseQuoteFob + $logisticsDelta;
            $tax = ($term === 'DDP') ? intdiv($preTax * $taxBps + 5000, 10000) : 0;
            $ladder[$term] = $preTax + $tax;
        }

        $localContentBps = $materialMinorPerUnit > 0
            ? intdiv($weightedLocalNumerator, $materialMinorPerUnit)
            : 0;

        return [
            'fleet_units' => $fleetUnits,
            'subtotal_direct_minor' => $subtotalDirectA,
            'subtotal_production_minor' => $subtotalProductionAB,
            'contingency_minor' => $contingencyMinor,
            'fob_quote_minor' => $baseQuoteFob,
            'selected_incoterm' => $incoterm,
            'final_quote_minor' => $ladder[$incoterm],
            'unit_quote_minor' => intdiv($ladder[$incoterm], $fleetUnits),
            'weighted_local_content_pct' => round($localContentBps / 100, 2),
            'incoterms_ladder_minor' => $ladder,
        ];
    }
}
