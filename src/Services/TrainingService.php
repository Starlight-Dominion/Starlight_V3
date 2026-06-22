<?php
declare(strict_types=1);

namespace sdo\Services;

use sdo\Models\Dominion;
use sdo\Repositories\Interfaces\DominionRepositoryInterface;
use sdo\Repositories\Interfaces\UnitRepositoryInterface;
use sdo\Repositories\Interfaces\ManpowerRepositoryInterface;
use sdo\Infrastructure\TransactionManager;
use sdo\Services\LogService;
use Exception;

class TrainingService
{
    public function __construct(
        private DominionRepositoryInterface $dominionRepository,
        private UnitRepositoryInterface $unitRepository,
        private ManpowerRepositoryInterface $manpowerRepository,
        private TransactionManager $transactionManager,
        private LogService $logService
    ) {}

    public function getUnitConfig(): array
    {
        return $this->unitRepository->all()->keyBy('slug')->toArray();
    }

    /**
     * Train multiple unit types or a single unit type atomically.
     */
    public function train(int $dominionId, array|string|int $units, ?int $quantity = null): array
    {
        $normalizedUnits = [];

        if (is_array($units)) {
            $normalizedUnits = $units;
        } else {
            // Backward compatibility for single unit call: train($dominionId, $slugOrId, $quantity)
            $qty = $quantity ?? 0;
            if ($qty > 0) {
                if (is_int($units)) {
                    $unit = $this->unitRepository->findById($units);
                    if ($unit) {
                        $normalizedUnits[$unit->slug] = $qty;
                    }
                } else {
                    $normalizedUnits[(string)$units] = $qty;
                }
            }
        }

        if (empty($normalizedUnits)) {
            return ['success' => false, 'message' => 'No units specified for training.'];
        }

        return $this->transactionManager->transaction(function() use ($dominionId, $normalizedUnits) {
            $dom = $this->dominionRepository->lockForUpdate($dominionId);
            if (!$dom) {
                throw new Exception("Dominion not found.");
            }

            $totalCreditsCost = 0;
            $totalCitizensCost = 0;
            $updates = [];
            $logParts = [];

            foreach ($normalizedUnits as $slug => $qty) {
                if ($qty <= 0) {
                    continue;
                }

                $unit = $this->unitRepository->findBySlug((string)$slug);
                if (!$unit) {
                    throw new Exception("Unit type '{$slug}' not found.");
                }

                $cost = $unit->cost_credits * $qty;
                $citizens = $unit->cost_citizens * $qty;

                $totalCreditsCost += $cost;
                $totalCitizensCost += $citizens;

                $updates[] = [
                    'unit_id' => (int)$unit->id,
                    'quantity' => $qty,
                    'name' => $unit->name,
                    'slug' => $unit->slug
                ];

                $logParts[] = "{$qty} {$unit->name}";
            }

            if (empty($updates)) {
                return ['success' => false, 'message' => 'No units to mobilize.'];
            }

            if ($dom->credits < $totalCreditsCost || $dom->citizens < $totalCitizensCost) {
                throw new Exception("Insufficient resources for mobilization.");
            }

            // Deduct resources
            $this->dominionRepository->update($dominionId, [
                'credits' => $dom->credits - $totalCreditsCost,
                'citizens' => $dom->citizens - $totalCitizensCost
            ]);

            // Update quantities in manpower repository
            foreach ($updates as $update) {
                $this->manpowerRepository->updateQuantity($dominionId, $update['unit_id'], $update['quantity']);
            }

            // Log activity
            $description = "Commander enlisted " . implode(', ', $logParts) . ".";
            $this->logService->log(
                $dominionId,
                'training_enlist',
                $description,
                $totalCreditsCost,
                ['units' => $normalizedUnits]
            );

            return [
                'success' => true,
                'message' => "Successfully enlisted: " . implode(', ', $logParts) . "."
            ];
        });
    }
}
