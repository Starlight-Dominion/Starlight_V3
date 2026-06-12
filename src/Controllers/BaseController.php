<?php
declare(strict_types=1);

namespace sdo\Controllers;

use sdo\Infrastructure\Csrf;
use sdo\Services\GameService;
use sdo\Services\AdvisorService;
use sdo\Services\ConfigService;
use sdo\Services\AuthService;
use sdo\ViewModels\GameStateViewModel;
use sdo\Exceptions\ValidationException;

abstract class BaseController
{
    protected GameService $gameService;
    protected AdvisorService $advisorService;
    protected ConfigService $configService;
    protected AuthService $authService;

    public function __construct(
        GameService $gameService,
        AdvisorService $advisorService,
        ConfigService $configService,
        AuthService $authService
    ) {
        $this->gameService = $gameService;
        $this->advisorService = $advisorService;
        $this->configService = $configService;
        $this->authService = $authService;
    }

    protected function render(string $component, array $pageData = []): string
    {
        $userData = null;

        if (isset($_SESSION['user_id'])) {
            $dominion = $this->gameService->getDominionByUserId((int)$_SESSION['user_id']);
            if ($dominion) {
                // Ensure alliance data is fresh and loaded
                $dominion->user->load(['alliance', 'allianceRole']);

                // Calculate remaining stasis time for held citizens
                $heldRemaining = 0;
                if ($dominion->last_untrained) {
                    $cooldownEnd = (clone $dominion->last_untrained)->modify('+1 hour');
                    $now = new \DateTime();
                    if ($now < $cooldownEnd) {
                        $heldRemaining = max(0, $cooldownEnd->getTimestamp() - $now->getTimestamp());
                    }
                }

                $advice = $this->advisorService->getContextualAdviceFromDominion($dominion);
                $vm = new GameStateViewModel(
                    $dominion,
                    $this->gameService,
                    $advice,
                    $_SESSION['username'] ?? 'Unknown Commander',
                    $_SESSION['advisor_history'] ?? []
                );

                $userData = [
                    'username' => $vm->username,
                    'kingdomName' => $vm->kingdomName,
                    'raceName' => $vm->raceName,
                    'level' => $vm->level,
                    'xpProgress' => $vm->xpProgress,
                    'advice' => $vm->advice,
                    'realmTime' => $vm->realmTime,
                    'secondsToNextTick' => $vm->secondsToNextTick,
                    'income_per_tick' => $this->gameService->getTotalIncome($dominion->id),
                    'citizen_growth_rate' => $this->gameService->getTotalCitizenGrowth($dominion->id),
                    'is_admin' => $this->authService->isAdmin($dominion->user),
                    'has_recruitment_available' => $this->gameService->hasAvailableRecruitment($dominion->id),
                    'dominion' => $dominion->toArray(),
                    'avatar_path' => $dominion->user->avatar_path,
                    'held_citizens_stasis_remaining' => $heldRemaining,
                    'alliance' => $dominion->user->alliance ? [
                        'id' => $dominion->user->alliance->id,
                        'name' => $dominion->user->alliance->name,
                        'tag' => $dominion->user->alliance->tag,
                        'is_leader' => ($dominion->user->id === $dominion->user->alliance->leader_id),
                        'can_manage' => (bool)($dominion->user->allianceRole?->can_invite || $dominion->user->allianceRole?->can_kick || $dominion->user->allianceRole?->can_manage_roles)
                    ] : null,
                    'advisorHistory' => $vm->advisorHistory
                ];
            }
        }

        $state = [
            'component' => $component,
            'props' => array_merge($pageData, [
                'dominion_news' => $this->configService->get('dominion_news', ''),
                'ai_advisor_pulse_enabled' => (bool)$this->configService->get('ai_advisor_pulse_enabled', '1'),
            ]),
            'user' => $userData,
            'csrf' => Csrf::getToken(),
            'global_broadcast' => $this->configService->get('global_broadcast', ''),
            'is_impersonating' => isset($_SESSION['impersonator_id'])
        ];

        if ($this->isJsonRequest()) {
            header('Content-Type: application/json');
            return json_encode($state);
        }

        ob_start();
        extract(['state' => $state]);
        require __DIR__ . "/../Views/app.php";
        return ob_get_clean();
    }

    protected function jsonResponse(callable $action): string
    {
        header('Content-Type: application/json');
        try {
            $res = $action();
            return json_encode($res);
        } catch (ValidationException $e) {
            return json_encode([
                'success' => false, 
                'message' => 'Validation error.',
                'errors' => $e->getErrors()
            ]);
        } catch (\Throwable $e) {
            return json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    private function isJsonRequest(): bool
    {
        return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') 
            || (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
