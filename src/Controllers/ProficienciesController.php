<?php
declare(strict_types=1);

namespace sdo\Controllers;

use sdo\Services\GameService;
use sdo\Services\AdvisorService;
use sdo\Services\ConfigService;
use sdo\Services\AuthService;
use sdo\Services\LogService;
use sdo\Repositories\Interfaces\DominionRepositoryInterface;
use Exception;

class ProficienciesController extends BaseController
{
    public function __construct(
        GameService $gameService,
        AdvisorService $advisorService,
        ConfigService $configService,
        AuthService $authService,
        private DominionRepositoryInterface $dominionRepository,
        private LogService $logService
    ) {
        parent::__construct($gameService, $advisorService, $configService, $authService);
    }

    public function index(): string
    {
        if (!$this->authService->isLoggedIn($_SESSION)) {
            $this->redirect('/login');
        }

        $dominion = $this->gameService->getDominionByUserId((int)$_SESSION['user_id']);
        if (!$dominion) {
            $this->redirect('/login?error=dominion_not_found');
        }

        return $this->render('proficiencies/index', [
            'title' => 'Commander Proficiencies',
            'level' => $dominion->getPlayerLevel(),
            'spent_points' => $dominion->getSpentProficiencyPoints(),
            'unspent_points' => $dominion->getUnspentProficiencyPoints(),
            'allocated' => [
                'charisma' => $dominion->proficiency_charisma ?? 0,
                'attack' => $dominion->proficiency_attack ?? 0,
                'defense' => $dominion->proficiency_defense ?? 0,
                'spy_offense' => $dominion->proficiency_spy_offense ?? 0,
                'spy_defense' => $dominion->proficiency_spy_defense ?? 0,
                'wealth' => $dominion->proficiency_wealth ?? 0
            ]
        ]);
    }

    public function allocate(): string
    {
        return $this->jsonResponse(function() {
            if (!$this->authService->isLoggedIn($_SESSION)) {
                throw new Exception("Unauthorized");
            }

            $dominion = $this->gameService->getDominionByUserId((int)$_SESSION['user_id']);
            if (!$dominion) {
                throw new Exception("Dominion not found.");
            }

            $charisma = (int)($_POST['charisma'] ?? 0);
            $attack = (int)($_POST['attack'] ?? 0);
            $defense = (int)($_POST['defense'] ?? 0);
            $spyOffense = (int)($_POST['spy_offense'] ?? 0);
            $spyDefense = (int)($_POST['spy_defense'] ?? 0);
            $wealth = (int)($_POST['wealth'] ?? 0);

            if ($charisma < 0 || $attack < 0 || $defense < 0 || $spyOffense < 0 || $spyDefense < 0 || $wealth < 0) {
                throw new Exception("Allocation points cannot be negative.");
            }

            if ($charisma < ($dominion->proficiency_charisma ?? 0) ||
                $attack < ($dominion->proficiency_attack ?? 0) ||
                $defense < ($dominion->proficiency_defense ?? 0) ||
                $spyOffense < ($dominion->proficiency_spy_offense ?? 0) ||
                $spyDefense < ($dominion->proficiency_spy_defense ?? 0) ||
                $wealth < ($dominion->proficiency_wealth ?? 0)
            ) {
                throw new Exception("Committed proficiency points cannot be reduced or reallocated.");
            }

            $totalRequested = $charisma + $attack + $defense + $spyOffense + $spyDefense + $wealth;
            $maxAllowed = $dominion->getPlayerLevel();

            if ($totalRequested > $maxAllowed) {
                throw new Exception("Insufficient proficiency points. Allocated: {$totalRequested}, Available: {$maxAllowed}.");
            }

            $this->dominionRepository->update($dominion->id, [
                'proficiency_charisma' => $charisma,
                'proficiency_attack' => $attack,
                'proficiency_defense' => $defense,
                'proficiency_spy_offense' => $spyOffense,
                'proficiency_spy_defense' => $spyDefense,
                'proficiency_wealth' => $wealth
            ]);

            $this->logService->log(
                $dominion->id,
                'proficiencies_allocate',
                "Commander allocated proficiency points: CHA $charisma, ATK $attack, DEF $defense, SO $spyOffense, SD $spyDefense, WEA $wealth.",
                0,
                [
                    'charisma' => $charisma,
                    'attack' => $attack,
                    'defense' => $defense,
                    'spy_offense' => $spyOffense,
                    'spy_defense' => $spyDefense,
                    'wealth' => $wealth
                ]
            );

            return [
                'success' => true,
                'message' => "Proficiency points successfully allocated."
            ];
        });
    }
}
