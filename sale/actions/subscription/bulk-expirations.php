<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\subscription\Subscription;

[$params, $providers] = eQual::announce([
    'description'   => 'Bulk update of expiration and subscription expiration check".',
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


$expired_conditions = [
    ['date_to', '<', date('Y-m-d', time())],
    ['is_expired', '=', false]
];

$upcoming_expiry_conditions = [
    ['date_to', '<', date('Y-m-d', strtotime('+30 days'))],
    ['has_upcoming_expiry', '=', false]
];

if (!empty($params['ids'])) {
    $expired_conditions[] = ['id', 'in', $params['ids']];
    $upcoming_expiry_conditions[] = ['id', 'in', $params['ids']];
}

$should_be_updated_ids = array_merge(
    Subscription::search($expired_conditions)->ids(),
    Subscription::search($upcoming_expiry_conditions)->ids()
);

eQual::run('do', 'sale_subscription_update-expirations', ['ids' => $should_be_updated_ids] );

$auto_renew_conditions = [
    ['date_to', '<', date('Y-m-d', time())],
    ['is_auto_renew', '=', true]
];

if (!empty($params['ids'])) {
    $auto_renew_conditions[] = ['id', 'in', $params['ids']];
}

$should_be_renewed_ids = Subscription::search($auto_renew_conditions)->ids();

foreach($should_be_renewed_ids as $subscription_id) {
    try {
        eQual::run('do', 'sale_subscription_renew', ['id' => $subscription_id]);
    }
    catch(Exception $e) {
        trigger_error("APP::Failed automatic renewal for subscription {$subscription_id}: ".$e->getMessage(), EQ_REPORT_WARNING);
    }
}

$should_have_alert_ids = array_unique(array_merge($should_be_updated_ids, $should_be_renewed_ids));

if(!empty($should_have_alert_ids)) {
    $should_have_alert_ids = Subscription::ids($should_have_alert_ids)->read(['id','has_upcoming_expiry','is_expired'])->get(true);

    foreach($should_have_alert_ids as $subscription_id) {
        eQual::run('do', 'sale_subscription_check-expiration', ['id' => $subscription_id]);
    }
}

$context
    ->httpResponse()
    ->status(204)
    ->send();
