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
            'name' => 'Points#awardPoints',
            'url' => '/admin/award',
            'verb' => 'POST'
        ],
        [
            'name' => 'Points#deductPoints',
            'url' => '/admin/deduct',
            'verb' => 'POST'
        ],
        [
            'name' => 'Rewards#getLeaderboard',
            'url' => '/leaderboard',
            'verb' => 'GET'
        ],
        [
            'name' => 'Rewards#setLeaderboardVisibility',
            'url' => '/leaderboard/visibility',
            'verb' => 'POST'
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
            'name' => 'Page#index',
            'url' => '/',
            'verb' => 'GET'
        ],
        [
            'name' => 'Page#widget',
            'url' => '/widget',
            'verb' => 'GET'
        ],
        [
            'name' => 'Page#admin',
            'url' => '/admin',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminSettings#getConfig',
            'url' => '/admin/config',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminSettings#setConfig',
            'url' => '/admin/config',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminSettings#getLevels',
            'url' => '/admin/levels',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminSettings#setLevels',
            'url' => '/admin/levels',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminShop#getWheelPrizes',
            'url' => '/admin/wheel-prizes',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminShop#addWheelPrize',
            'url' => '/admin/wheel-prizes',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminShop#deleteWheelPrize',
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
            'name' => 'Page#getSeasonalDesign',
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
            'name' => 'AdminSettings#addLevel',
            'url' => '/admin/levels/add',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminSettings#deleteLevel',
            'url' => '/admin/levels/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'AdminEvents#getTrainings',
            'url' => '/admin/trainings',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminEvents#createTraining',
            'url' => '/admin/trainings',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminEvents#completeTraining',
            'url' => '/admin/trainings/{id}/complete',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminEvents#deleteTraining',
            'url' => '/admin/trainings/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'AdminShop#addReward',
            'url' => '/admin/rewards',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminShop#deleteReward',
            'url' => '/admin/rewards/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'AdminSettings#getUsers',
            'url' => '/admin/users',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminSettings#toggleUserVisibility',
            'url' => '/admin/users/{uid}/toggle',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminShop#getBadges',
            'url' => '/admin/badges',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminShop#addBadge',
            'url' => '/admin/badges',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminShop#deleteBadge',
            'url' => '/admin/badges/{id}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'AdminShop#getRedemptions',
            'url' => '/admin/redemptions',
            'verb' => 'GET'
        ],
        [
            'name' => 'Page#getLanguage',
            'url' => '/language',
            'verb' => 'GET'
        ],
        [
            'name' => 'Page#setLanguage',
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
            'name' => 'AdminEvents#getSeasonalEvents',
            'url' => '/admin/seasonal-events',
            'verb' => 'GET'
        ],
        [
            'name' => 'AdminEvents#createSeasonalEvent',
            'url' => '/admin/seasonal-events',
            'verb' => 'POST'
        ],
        [
            'name' => 'AdminEvents#deleteSeasonalEvent',
            'url' => '/admin/seasonal-events/{eventId}',
            'verb' => 'DELETE'
        ],
        [
            'name' => 'AdminEvents#reviewSeasonalClaim',
            'url' => '/admin/seasonal-claims/{claimId}/review',
            'verb' => 'POST'
        ]
    ]
];
