<?php

declare(strict_types=1);

namespace ReferenceCostGovernance;

use RuntimeException;

final class DivisionAccessPolicy
{
    public const STATE_DRAFT = 'DRAFT';
    public const STATE_REVISION = 'REVISION_REQUESTED';
    public const STATE_UNDER_REVIEW = 'UNDER_REVIEW';
    public const STATE_APPROVED = 'APPROVED';

    private const EDITABLE_STATES = [
        self::STATE_DRAFT,
        self::STATE_REVISION,
    ];

    public function assertCanMutateModule(
        string $actorDivision,
        string $actorRole,
        string $targetModule,
        string $projectState,
        int $expectedVersion,
        int $actualVersion
    ): void {
        if ($actorRole === 'EXECUTIVE_APPROVER') {
            throw new RuntimeException('FORBIDDEN_SOD: Approvers have read-only visibility on operational cost modules.', 403);
        }

        if ($actorDivision !== $targetModule) {
            throw new RuntimeException("FORBIDDEN_DIVISION_BOUNDARY: {$actorDivision} cannot mutate {$targetModule}.", 403);
        }

        if (!in_array($projectState, self::EDITABLE_STATES, true)) {
            throw new RuntimeException("PROJECT_LOCKED_UNDER_APPROVAL: Cannot mutate cost inputs while state is {$projectState}.", 422);
        }

        if ($expectedVersion !== $actualVersion) {
            throw new RuntimeException('CONCURRENT_MODIFICATION_CONFLICT: Stale revision timestamp detected.', 409);
        }
    }

    public static function sanitizeSpreadsheetCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
