<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use infra\service\Subscription;

[$params, $providers] = eQual::announce([
    'description'   => 'Verify the columns expiration of the subscription.',
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'ID of the subscription.',
            'required'      => true
        ]
    ],
    'response'      => [
        'content-type'  => 'application/json',
        'charset'       => 'utf-8',
        'accept-origin' => '*'
    ],
    'providers'     => ['context', 'dispatch']
]);

/**
 * @var \equal\php\Context          $context
 * @var \equal\dispatch\Dispatcher  $dispatch
 */
['context' => $context, 'dispatch' => $dispatch] = $providers;

$subscription = Subscription::id($params['id'])
    ->read([
        'id',
        'is_expired',
        'has_upcoming_expiry',
    ])
    ->first(true);

$result = [];
$httpResponse = $context->httpResponse()->status(200);

if ($subscription){
    if($subscription['is_expired'] || $subscription['has_upcoming_expiry']) {
        $result = $subscription['id'];
        $dispatch->dispatch('infra.subscription.check.expiration', 'infra\service\Subscription', $subscription['id'], 'important', 'infra_service_check-expiration', ['id' => $params['id']], [], null, null);
        $httpResponse->status(eq_error_http(EQ_ERROR_NOT_ALLOWED));
    }
    else {
        $dispatch->cancel('infra.subscription.check.expiration', 'infra\service\Subscription', $subscription['id']);
    }
}


$httpResponse->body($result)
             ->send();
