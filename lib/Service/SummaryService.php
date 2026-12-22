<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

class SummaryService {
    public function __construct(
        private LedgerService $ledger,
        private BadgeService $badges,
        private PointsService $points,
        private ShopService $shop,
        private WheelService $wheel,
    ) {
    }

    public function getPersonalSummary(string $userId): array {
        $points = $this->ledger->getUserPoints($userId);
        $levelInfo = $this->points->getUserLevel($points);
        $badges = $this->badges->getUserBadges($userId);
        $activities = $this->ledger->getUserActivities($userId, 10);

        $lastReceived = null;
        foreach ($activities as $act) {
            if ($act['points'] > 0) {
                $lastReceived = $act;
                break;
            }
        }

        $leaderboard = $this->points->getLeaderboard($userId);
        $userRank = null;
        foreach ($leaderboard as $entry) {
            if ($entry['self']) {
                $userRank = $entry['rank'];
                break;
            }
        }

        return [
            'points' => $points,
            'level' => $levelInfo['name'],
            'level_order' => $levelInfo['order'],
            'next_goal' => $this->points->getNextGoal($points),
            'badges' => $badges,
            'rank' => $userRank,
            'leaderboard_hidden' => $this->points->isOptedOut($userId),
            'last_received' => $lastReceived,
            'activities' => $activities,
            'rewards' => $this->shop->getRewards(),
            'wheel_status' => $this->wheel->getWheelStatus($userId)
        ];
    }
}
