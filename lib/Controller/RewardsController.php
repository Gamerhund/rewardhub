<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\RewardService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Nutzer-Endpunkte. Ohne #[NoAdminRequired] lässt Nextcloud nur Admins zu – normale
 * Mitarbeiter bekämen bei jedem Aufruf 403. Admin-Aktionen prüfen isAdmin() selbst.
 */
class RewardsController extends Controller {
	private RewardService $rewardService;
	private IUserSession $userSession;

	public function __construct(
		IRequest $request,
		RewardService $rewardService,
		IUserSession $userSession
	) {
		parent::__construct('rewardhub', $request);
		$this->rewardService = $rewardService;
		$this->userSession = $userSession;
	}

	#[NoAdminRequired]
	public function getUserPoints(): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$userId = $user->getUID();
		$points = $this->rewardService->getUserPoints($userId);
		$badges = $this->rewardService->getUserBadges($userId);
		$levelInfo = $this->rewardService->getUserLevel($points);

		return new DataResponse([
			'points' => $points,
			'level' => $levelInfo['name'],
			'level_order' => $levelInfo['order'],
			'badges' => $badges,
			'nextGoal' => $this->rewardService->getNextGoal($points)
		]);
	}

	#[NoAdminRequired]
	public function getUserActivities(): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$activities = $this->rewardService->getUserActivities($user->getUID());
		return new DataResponse(['activities' => $activities]);
	}

	public function awardPoints(string $userId, int $points, string $reason, ?string $comment = null): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		if (!$this->rewardService->isAdmin($user->getUID())) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}

		$error = $this->validateAward($userId, $points, $reason, $comment);
		if ($error !== null) {
			return new DataResponse(['error' => $error], 400);
		}
		$this->rewardService->awardPoints($userId, $points, trim($reason), $user->getUID(), $comment);
		return new DataResponse(['success' => true]);
	}

	public function deductPoints(string $userId, int $points, string $reason, ?string $comment = null): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		if (!$this->rewardService->isAdmin($user->getUID())) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}

		$error = $this->validateAward($userId, $points, $reason, $comment);
		if ($error !== null) {
			return new DataResponse(['error' => $error], 400);
		}
		$this->rewardService->awardPoints($userId, -$points, trim($reason), $user->getUID(), $comment);
		return new DataResponse(['success' => true]);
	}

	private function bonusEnabled(): bool {
		return $this->rewardService->getConfig('bonus_enabled', '0') === '1';
	}

	private function validateAward(string $userId, int $points, string $reason, ?string $comment): ?string {
		if (!$this->rewardService->userExists($userId)) {
			return 'Benutzer nicht gefunden';
		}
		if ($points < 1 || $points > 1000000) {
			return 'Punkte müssen zwischen 1 und 1.000.000 liegen';
		}
		$reason = trim($reason);
		if ($reason === '' || mb_strlen($reason, 'UTF-8') > 255) {
			return 'Grund fehlt oder ist länger als 255 Zeichen';
		}
		if ($comment !== null && mb_strlen($comment, 'UTF-8') > 2000) {
			return 'Kommentar ist länger als 2000 Zeichen';
		}
		return null;
	}

	#[NoAdminRequired]
	public function getLeaderboard(): DataResponse {
		// Admin-Schalter "Rangliste anzeigen" (Allgemeine Einstellungen)
		if ($this->rewardService->getConfig('leaderboard_enabled', '1') !== '1') {
			return new DataResponse(['enabled' => false, 'leaderboard' => []]);
		}
		$leaderboard = $this->rewardService->getLeaderboard();
		return new DataResponse(['enabled' => true, 'leaderboard' => $leaderboard]);
	}

	#[NoAdminRequired]
	public function getRewards(): DataResponse {
		$rewards = $this->rewardService->getRewards();
		return new DataResponse(['rewards' => $rewards]);
	}

	#[NoAdminRequired]
	public function redeemReward(int $rewardId): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$result = $this->rewardService->redeemReward($user->getUID(), $rewardId);
		if ($result['success']) {
			return new DataResponse($result);
		} else {
			return new DataResponse($result, 400);
		}
	}

	#[NoAdminRequired]
	public function getWheelStatus(): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$status = $this->rewardService->getWheelStatus($user->getUID());
		return new DataResponse($status);
	}

	#[NoAdminRequired]
	public function spinWheel(?string $token = null): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$result = $this->rewardService->spinWheel($user->getUID(), $token);
		return new DataResponse($result);
	}

	#[NoAdminRequired]
	public function getUserSummary(): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$summary = $this->rewardService->getPersonalSummary($user->getUID());
		return new DataResponse($summary);
	}

	#[NoAdminRequired]
	public function getSeasonalDesign(): DataResponse {
		return new DataResponse([
			'enabled' => $this->rewardService->getConfig('seasonal_design_enabled', '1') === '1',
			'themes' => $this->rewardService->getSeasonalThemes()
		]);
	}

	#[NoAdminRequired]
	public function getSeasonalEvents(): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}
		// Bonus ist standardmäßig aus (Administration → Allgemeine Einstellungen).
		if (!$this->bonusEnabled()) {
			return new DataResponse(['enabled' => false, 'events' => []]);
		}
		return new DataResponse(['enabled' => true, 'events' => $this->rewardService->getSeasonalEventsForUser($user->getUID())]);
	}

	#[NoAdminRequired]
	public function claimSeasonalEvent(int $eventId): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}
		if (!$this->bonusEnabled()) {
			return new DataResponse(['success' => false, 'error' => 'Bonus ist derzeit ausgeschaltet'], 400);
		}
		$result = $this->rewardService->claimSeasonalEvent($eventId, $user->getUID());
		return new DataResponse($result, $result['success'] ? 200 : 400);
	}

	#[NoAdminRequired]
	public function getTrainings(): DataResponse {
		$trainings = $this->rewardService->getTrainings('open');
		return new DataResponse(['trainings' => $trainings]);
	}

	#[NoAdminRequired]
	public function joinTraining(int $trainingId): DataResponse {
		$user = $this->userSession->getUser();
		if (!$user) {
			return new DataResponse(['error' => 'Nicht eingeloggt'], 401);
		}

		$result = $this->rewardService->joinTraining($trainingId, $user->getUID());
		if ($result['success']) {
			return new DataResponse($result);
		}
		return new DataResponse($result, 400);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse {
		return new TemplateResponse($this->appName, 'index');
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function widget(): TemplateResponse {
		return new TemplateResponse($this->appName, 'widget');
	}

	#[NoCSRFRequired]
	public function admin(): TemplateResponse {
		return new TemplateResponse($this->appName, 'admin');
	}
}
