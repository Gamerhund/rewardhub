<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\RewardService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

class AdminController extends Controller {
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
			'wheel_cooldown_hours' => $this->rewardService->getConfig('wheel_cooldown_hours', '24')
		];
		return new DataResponse($config);
	}

	public function setConfig(string $key, string $value): DataResponse {
		if (!$this->checkAdmin()) {
			return new DataResponse(['error' => 'Keine Berechtigung'], 403);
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
		$this->rewardService->setLevels($levels);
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
}
