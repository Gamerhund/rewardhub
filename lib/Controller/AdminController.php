<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\RewardService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

class AdminController extends Controller {
	private const SEASONAL_THEMES = ['spring', 'summer', 'autumn', 'winter', 'easter', 'halloween', 'christmas', 'silvester', 'newyear'];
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

	private const MAX_POINTS = 1000000;

	/** Getrimmter Text oder null, wenn leer oder zu lang. */
	private function cleanText(string $value, int $maxLength): ?string {
		$value = trim($value);
		if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
			return null;
		}
		return $value;
	}

	private function invalid(string $message): DataResponse {
		return new DataResponse(['error' => $message], 400);
	}

	private function checkAdmin(): bool {
		$user = $this->userSession->getUser();
		return $user !== null && $this->rewardService->isAdmin($user->getUID());
	}

	public function getConfig(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$config = [
			'leaderboard_enabled' => $this->rewardService->getConfig('leaderboard_enabled', '1'),
			'wheel_enabled' => $this->rewardService->getConfig('wheel_enabled', '1'),
			'wheel_min_points' => $this->rewardService->getConfig('wheel_min_points', '100'),
			'wheel_cooldown_hours' => $this->rewardService->getConfig('wheel_cooldown_hours', '24'),
			'seasonal_design_enabled' => $this->rewardService->getConfig('seasonal_design_enabled', '1'),
			// Bonus-Aufgaben sind standardmäßig aus und werden in der Administration eingeschaltet.
			'bonus_enabled' => $this->rewardService->getConfig('bonus_enabled', '0'),
			'seasonal_themes' => $this->rewardService->getSeasonalThemes()
		];
		return new DataResponse($config);
	}

	public function setConfig(string $key, string $value): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		if ($key === 'seasonal_themes') {
			$submittedThemes = json_decode($value, true);
			if (!is_array($submittedThemes)) {
				return new DataResponse(['error' => 'Ungültige saisonale Design-Einstellungen'], 400);
			}
			$themes = [];
			foreach (self::SEASONAL_THEMES as $theme) {
				$enabled = $submittedThemes[$theme] ?? true;
				if (!is_bool($enabled) && !in_array($enabled, [0, 1, '0', '1'], true)) {
					return new DataResponse(['error' => 'Ungültiger Wert für Design-Thema: ' . $theme], 400);
				}
				$themes[$theme] = in_array($enabled, [true, 1, '1'], true);
			}
			$value = json_encode($themes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
		}

		$booleanKeys = ['leaderboard_enabled', 'wheel_enabled', 'seasonal_design_enabled', 'bonus_enabled'];
		$numberKeys = ['wheel_min_points', 'wheel_cooldown_hours'];
		if (!in_array($key, array_merge($booleanKeys, $numberKeys, ['seasonal_themes']), true)) {
			return new DataResponse(['error' => 'Unbekannte Einstellung'], 400);
		}
		if (in_array($key, $booleanKeys, true) && !in_array($value, ['0', '1'], true)) {
			return new DataResponse(['error' => 'Ungültiger Einstellungswert'], 400);
		}
		if (in_array($key, $numberKeys, true) && (!ctype_digit($value) || (int)$value > 1000000)) {
			return new DataResponse(['error' => 'Ungültiger Zahlenwert'], 400);
		}
		$this->rewardService->setConfig($key, $value);
		return new DataResponse(['success' => true]);
	}

	public function getLevels(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse(['levels' => $this->rewardService->getLevels()]);
	}

	public function setLevels(array $levels): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$clean = [];
		foreach ($levels as $level) {
			if (!is_array($level)) {
				return $this->invalid('Ungültige Rangliste');
			}
			$name = $this->cleanText((string)($level['name'] ?? ''), 64);
			$minPoints = filter_var($level['min_points'] ?? null, FILTER_VALIDATE_INT);
			$order = filter_var($level['order'] ?? null, FILTER_VALIDATE_INT);
			if ($name === null || $minPoints === false || $minPoints < 0 || $minPoints > self::MAX_POINTS || $order === false) {
				return $this->invalid('Jeder Rang braucht einen Namen (max. 64 Zeichen) und gültige Punkte');
			}
			$clean[] = ['name' => $name, 'min_points' => $minPoints, 'order' => $order];
		}
		$this->rewardService->setLevels($clean);
		return new DataResponse(['success' => true]);
	}

	public function getWheelPrizes(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse(['prizes' => $this->rewardService->getWheelPrizes()]);
	}

	public function addWheelPrize(string $name, int $points, int $weight): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$name = $this->cleanText($name, 200);
		if ($name === null || $points < 0 || $points > self::MAX_POINTS || $weight < 1 || $weight > 1000) {
			return $this->invalid('Preis braucht einen Namen (max. 200 Zeichen), Punkte ab 0 und ein Gewicht von 1 bis 1000');
		}
		$this->rewardService->addWheelPrize($name, $points, $weight);
		return new DataResponse(['success' => true]);
	}

	public function deleteWheelPrize(int $id): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$this->rewardService->deleteWheelPrize($id);
		return new DataResponse(['success' => true]);
	}

	public function addReward(int $points, string $reward): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$reward = $this->cleanText($reward, 200);
		if ($reward === null || $points < 1 || $points > self::MAX_POINTS) {
			return $this->invalid('Belohnung braucht einen Namen (max. 200 Zeichen) und mindestens 1 Punkt');
		}
		$this->rewardService->addReward($points, $reward);
		return new DataResponse(['success' => true]);
	}

	public function deleteReward(int $id): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$this->rewardService->deleteReward($id);
		return new DataResponse(['success' => true]);
	}

	public function addLevel(string $name, int $minPoints, int $order): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$name = $this->cleanText($name, 64);
		if ($name === null || $minPoints < 0 || $minPoints > self::MAX_POINTS) {
			return $this->invalid('Rang braucht einen Namen (max. 64 Zeichen) und Punkte ab 0');
		}
		$this->rewardService->addLevel($name, $minPoints, $order);
		return new DataResponse(['success' => true]);
	}

	public function deleteLevel(int $id): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$this->rewardService->deleteLevel($id);
		return new DataResponse(['success' => true]);
	}

	public function createTraining(string $title, int $points, int $maxParticipants, string $distribution, ?string $calendarEventId = null): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$title = $this->cleanText($title, 200);
		if ($title === null || $points < 1 || $points > self::MAX_POINTS || $maxParticipants < 1 || $maxParticipants > 10000
			|| !in_array($distribution, ['equal', 'first_only', 'top_three'], true)
			|| ($calendarEventId !== null && mb_strlen($calendarEventId, 'UTF-8') > 255)) {
			return $this->invalid('Schulung: Titel (max. 200 Zeichen), Punkte ab 1, Teilnehmer ab 1 und eine gültige Verteilung angeben');
		}
		$user = $this->userSession->getUser();
		$id = $this->rewardService->createTraining($title, $points, $maxParticipants, $distribution, $user->getUID(), $calendarEventId);
		return new DataResponse(['success' => true, 'id' => $id]);
	}

	public function getTrainings(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse(['trainings' => $this->rewardService->getTrainings()]);
	}

	public function completeTraining(int $id): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$user = $this->userSession->getUser();
		$result = $this->rewardService->completeTraining($id, $user->getUID());
		return new DataResponse($result);
	}

	public function deleteTraining(int $id): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$this->rewardService->deleteTraining($id);
		return new DataResponse(['success' => true]);
	}

	public function getUsers(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse(['users' => $this->rewardService->getAllUsersWithStats()]);
	}

	public function toggleUserVisibility(string $uid): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		if (!$this->rewardService->userExists($uid)) {
			return $this->invalid('Benutzer nicht gefunden');
		}
		$this->rewardService->toggleUserVisibility($uid);
		return new DataResponse(['success' => true]);
	}

	public function getBadges(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse(['badges' => $this->rewardService->getBadgeDefinitions()]);
	}

	public function addBadge(string $name, string $description, string $conditionType, int $threshold, ?string $reasonFilter = null): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$name = $this->cleanText($name, 128);
		$description = trim($description);
		if ($name === null || mb_strlen($description, 'UTF-8') > 255
			|| !in_array($conditionType, ['points_total', 'activity_count', 'reason_count'], true)
			|| $threshold < 1 || $threshold > self::MAX_POINTS) {
			return $this->invalid('Abzeichen: Name (max. 128 Zeichen), gültige Bedingung und Schwellenwert ab 1 angeben');
		}
		if ($conditionType === 'reason_count') {
			$reasonFilter = $this->cleanText((string)$reasonFilter, 255);
			if ($reasonFilter === null) {
				return $this->invalid('Für „bestimmter Grund“ muss ein Suchtext angegeben werden');
			}
		} else {
			$reasonFilter = null;
		}
		$this->rewardService->addBadge($name, $description, $conditionType, $threshold, $reasonFilter);
		return new DataResponse(['success' => true]);
	}

	public function deleteBadge(int $id): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$this->rewardService->deleteBadge($id);
		return new DataResponse(['success' => true]);
	}

	public function getRedemptions(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse(['redemptions' => $this->rewardService->getRecentRedemptions()]);
	}

	public function getSeasonalEvents(): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		return new DataResponse([
			'events' => $this->rewardService->getSeasonalEventsForAdmin(),
			'claims' => $this->rewardService->getPendingSeasonalClaims()
		]);
	}

	public function createSeasonalEvent(string $season, string $title, int $points, ?string $description = null, int $doorNumber = 0): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$user = $this->userSession->getUser();
		$result = $this->rewardService->createSeasonalEvent($season, $doorNumber, $title, $description ?? '', $points, $user->getUID());
		return new DataResponse($result, $result['success'] ? 200 : 400);
	}

	public function deleteSeasonalEvent(int $eventId): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		$result = $this->rewardService->deleteSeasonalEvent($eventId);
		return new DataResponse($result, $result['success'] ? 200 : 400);
	}

	public function reviewSeasonalClaim(int $claimId, string $decision): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
		}
		if (!in_array($decision, ['approve', 'reject'], true)) {
			return new DataResponse(['error' => 'Ungültige Prüfentscheidung'], 400);
		}
		$user = $this->userSession->getUser();
		$result = $this->rewardService->reviewSeasonalClaim($claimId, $decision === 'approve', $user->getUID());
		return new DataResponse($result, $result['success'] ? 200 : 400);
	}
}
