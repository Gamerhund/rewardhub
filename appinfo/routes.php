<?php

declare(strict_types=1);

return [
    'routes' => [
        [
            'name' => 'Rewards#getUserPoints',
            'url' => '/points',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#getUserActivities',
            'url' => '/activities',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#awardPoints',
            'url' => '/admin/award',
            'verb' => 'POST'
        ],
        [
            'name' => 'Rewards#deductPoints',
            'url' => '/admin/deduct',
            'verb' => 'POST'
        ],
        [
            'name' => 'Rewards#getLeaderboard',
            'url' => '/leaderboard',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#getRewards',
            'url' => '/rewards',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#redeemReward',
            'url' => '/redeem',
            'verb' => 'POST'
        ],
        [
            'name' => 'Rewards#spinWheel',
            'url' => '/wheel/spin',
            'verb' => 'POST'
        ],
        [
            'name' => 'Rewards#index',
            'url' => '/',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#widget',
            'url' => '/widget',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#admin',
            'url' => '/admin',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#getConfig',
            'url' => '/admin/config',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#setConfig',
            'url' => '/admin/config',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#getLevels',
            'url' => '/admin/levels',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#setLevels',
            'url' => '/admin/levels',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#getWheelPrizes',
            'url' => '/admin/wheel-prizes',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#addWheelPrize',
            'url' => '/admin/wheel-prizes',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#deleteWheelPrize',
            'url' => '/admin/wheel-prizes/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'Rewards#getWheelStatus',
            'url' => '/wheel/status',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#getUserSummary',
            'url' => '/summary',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#getSeasonalDesign',
            'url' => '/design/seasonal',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#getTrainings',
            'url' => '/trainings',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#joinTraining',
            'url' => '/trainings/{trainingId}/join',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#addLevel',
            'url' => '/admin/levels/add',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#deleteLevel',
            'url' => '/admin/levels/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'Admin#getTrainings',
            'url' => '/admin/trainings',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#createTraining',
            'url' => '/admin/trainings',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#completeTraining',
            'url' => '/admin/trainings/{id}/complete',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#deleteTraining',
            'url' => '/admin/trainings/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'Admin#addReward',
            'url' => '/admin/rewards',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#deleteReward',
            'url' => '/admin/rewards/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'Admin#getUsers',
            'url' => '/admin/users',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#toggleUserVisibility',
            'url' => '/admin/users/{uid}/toggle',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#getBadges',
            'url' => '/admin/badges',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#addBadge',
            'url' => '/admin/badges',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#deleteBadge',
            'url' => '/admin/badges/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'Admin#getRedemptions',
            'url' => '/admin/redemptions',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#getLanguage',
            'url' => '/language',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#setLanguage',
            'url' => '/language',
            'verb' => 'POST'
        ],
        [
            'name' => 'Rewards#getSeasonalEvents',
            'url' => '/seasonal/events',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#claimSeasonalEvent',
            'url' => '/seasonal/events/{eventId}/claim',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#getSeasonalEvents',
            'url' => '/admin/seasonal-events',
            'verb' => 'GET'
        ],
        [
            'name' => 'Admin#createSeasonalEvent',
            'url' => '/admin/seasonal-events',
            'verb' => 'POST'
        ],
        [
            'name' => 'Admin#deleteSeasonalEvent',
            'url' => '/admin/seasonal-events/{eventId}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'Admin#reviewSeasonalClaim',
            'url' => '/admin/seasonal-claims/{claimId}/review',
            'verb' => 'POST'
        ]
    ]
];
