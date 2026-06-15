<?php
declare(strict_types=1);

namespace sdo\Services;

use sdo\Models\Dominion;
use sdo\Repositories\Interfaces\DominionRepositoryInterface;
use sdo\Repositories\Interfaces\ManpowerRepositoryInterface;
use sdo\Repositories\Interfaces\DominionStructureRepositoryInterface;
use sdo\Repositories\Interfaces\DominionArmoryRepositoryInterface;
use sdo\Repositories\Interfaces\UnitRepositoryInterface;
use Illuminate\Support\Collection;

class TacticalService
{
    public function __construct(
        private DominionRepositoryInterface $dominionRepository,
        private ManpowerRepositoryInterface $manpowerRepository,
        private DominionStructureRepositoryInterface $dominionStructureRepository,
        private DominionArmoryRepositoryInterface $dominionArmoryRepository,
        private UnitRepositoryInterface $unitRepository
    ) {}

    public function calculateTacticalRatings(int $dominionId): array
    {
        $dom = $this->dominionRepository->findById($dominionId);
        if (!$dom) return [];
        
        $manpower = $this->manpowerRepository->getManpowerByDominion($dominionId);
        $manpowerMap = $manpower->mapWithKeys(fn($m) => [$m->unit->slug => $m->total_quantity]);

        // Attribute Multipliers (1% per point) + Proficiency Multipliers (1% per point)
        $strengthBonus = 1 + ($dom->strength_points * 0.01) + (($dom->proficiency_attack ?? 0) * 0.01);
        $constitutionBonus = 1 + ($dom->constitution_points * 0.01) + (($dom->proficiency_defense ?? 0) * 0.01);
        $dexterityBonus = 1 + ($dom->dexterity_points * 0.01) + (($dom->proficiency_spy_offense ?? 0) * 0.01);
        $charismaBonus = 1 + ($dom->charisma_points * 0.01) + (($dom->proficiency_spy_defense ?? 0) * 0.01);

        // Structural Multipliers
        $buffs = $this->dominionStructureRepository->sumMultipleStructureLevelBuffs($dominionId, [
            'off' => 'buff_offense',
            'def' => 'buff_defense'
        ]);

        $offenseMult = 1 + (($buffs['off'] ?? 0) / 100.0);
        $defenseMult = 1 + (($buffs['def'] ?? 0) / 100.0);

        $soldiers = (int)($manpowerMap['soldiers'] ?? 0);
        $guards = (int)($manpowerMap['guards'] ?? 0);
        $spies = (int)($manpowerMap['spies'] ?? 0);
        $sentries = (int)($manpowerMap['sentries'] ?? 0);

        // Load unit models for base stats
        $units = $this->unitRepository->all()->keyBy('slug');

        $soldierBaseOffense = $units['soldiers']?->power_offense ?? 10;
        $guardBaseDefense = $units['guards']?->power_defense ?? 10;
        
        // Espionage units fallback to 10 if database contains 0 or null
        $spyBaseOffense = isset($units['spies']) && $units['spies']->power_spy_offense > 0 
            ? $units['spies']->power_spy_offense 
            : 10;
        $sentryBaseDefense = isset($units['sentries']) && $units['sentries']->power_spy_defense > 0 
            ? $units['sentries']->power_spy_defense 
            : 10;

        // Fetch equipped armory items by unit type
        $soldiersEquipped = $this->dominionArmoryRepository->getEquippedItemsByType($dominionId, 'soldiers');
        $guardsEquipped = $this->dominionArmoryRepository->getEquippedItemsByType($dominionId, 'guards');
        $spiesEquipped = $this->dominionArmoryRepository->getEquippedItemsByType($dominionId, 'spies');
        $sentriesEquipped = $this->dominionArmoryRepository->getEquippedItemsByType($dominionId, 'sentries');

        // Apply 1:1 Unit-to-Item Math
        $soldiersBasePower = ($soldiers * $soldierBaseOffense) + $this->calculateGearBonus($soldiers, $soldiersEquipped, 'attack_bonus');
        $guardsBasePower = ($guards * $guardBaseDefense) + $this->calculateGearBonus($guards, $guardsEquipped, 'defense_bonus');
        $spyBasePower = ($spies * $spyBaseOffense) + $this->calculateGearBonus($spies, $spiesEquipped, 'attack_bonus');
        $sentryBasePower = ($sentries * $sentryBaseDefense) + $this->calculateGearBonus($sentries, $sentriesEquipped, 'defense_bonus');

        $offensePower = (int)floor($soldiersBasePower * $strengthBonus * $offenseMult);
        $defenseRating = (int)floor($guardsBasePower * $constitutionBonus * $defenseMult);
        $spyOffense = (int)floor($spyBasePower * $dexterityBonus * $offenseMult);
        $sentryDefense = (int)floor($sentryBasePower * $charismaBonus * $defenseMult);

        return [
            'offense' => $offensePower,
            'defense' => $defenseRating,
            'espionage' => $spyOffense,
            'sentry' => $sentryDefense,
            'army' => $manpowerMap->toArray()
        ];
    }

    public function getTacticalOverview(int $dominionId): array
    {
        $res = $this->calculateTacticalRatings($dominionId);
        $dom = $this->dominionRepository->findById($dominionId);
        if (!$dom) return [];

        $manpowerDetails = $this->manpowerRepository->getManpowerByDominion($dominionId)
            ->map(fn($m) => [
                'slug' => $m->unit->slug,
                'name' => $m->unit->name,
                'quantity' => (int)$m->total_quantity
            ])->toArray();

        return [
            'ratings' => [
                'offense' => $res['offense'],
                'defense' => $res['defense'],
                'espionage' => $res['espionage'],
                'sentry' => $res['sentry']
            ],
            'army' => $res['army'],
            'manpower' => $manpowerDetails,
            'foundation' => ['hp' => $dom->foundation_hp, 'max_hp' => $dom->foundation_max_hp]
        ];
    }

    private function calculateGearBonus(int $unitCount, Collection $equippedItems, string $bonusField): int
    {
        $totalBonus = 0;
        foreach ($equippedItems as $equippedItem) {
            $qty = (int)($equippedItem->quantity ?? 0);
            $bonusVal = (int)($equippedItem->item->$bonusField ?? 0);
            $effectiveQty = min($unitCount, $qty);
            $totalBonus += $effectiveQty * $bonusVal;
        }
        return $totalBonus;
    }
}
