<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\subscription\Subscription;

[$params, $providers] = eQual::announce([
    'description'   => 'Update subscriptions expiration columns.',
    'params'        => [
        'ids' => [
            'type'          => 'array',
            'description'   => 'List of Subscription identifiers the check against emptiness.'
        ]
    ],
    'response'      => [
        'content-type'  => 'application/json',
        'charset'       => 'utf-8',
        'accept-origin' => '*'
    ],
    'providers'     => ['context']
]);

/**
 * @var \equal\php\Context $context
 */
['context' => $context] = $providers;

$should_be_expired_ids  = [];
$should_be_upcoming_expiry_ids = [];

if($params['ids']){
    $should_be_expired_ids = Subscription::search([
            ['id', 'in', $params['ids']],
            ['date_to', '<', date('Y-m-d', time())],
            ['is_expired', '=', false]
        ])
        ->ids();

    $should_be_upcoming_expiry_ids = Subscription::search([
            ['id', 'in', $params['ids']],
            ['date_to', '<', date('Y-m-d', strtotime('+30 days'))],
            ['has_upcoming_expiry', '=', false]
        ])
        ->ids();
}


if(!empty($should_be_expired_ids)) {
    Subscription::ids($should_be_expired_ids)
        ->update(['is_expired' => null]);
}

if(!empty($should_be_upcoming_expiry_ids)) {
    Subscription::ids($should_be_upcoming_expiry_ids)
        ->update(['has_upcoming_expiry' => null]);
}

$context
    ->httpResponse()
    ->status(204)
    ->send();
