<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use core\setting\Setting;
use sale\order\Order;

[$params, $providers] = eQual::announce([
    'description'   => "Update the status of given order to 'option'.",
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the targeted order.',
            'min'           => 1,
            'required'      => true
        ],
        'no_expiry' => [
            'type'          => 'boolean',
            'description'   => 'The option will remain active without time limit.',
            'default'       => false
        ],
        'days_expiry' => [
            'type'          => 'integer',
            'description'   => 'The number of days for the option to expire.',
            'default'       => Setting::get_value('sale', 'order', 'option.validity', 10)
        ]
    ],
    'access'        => [
        'visibility'    => 'protected',
        'groups'        => ['order.default.user']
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

$order = Order::id($params['id'])
    ->read([
        'id',
        'status',
        'date_expiry',
        'is_noexpiry'
    ])
    ->first(true);

if(!$order) {
    throw new Exception("unknown_order", EQ_ERROR_UNKNOWN_OBJECT);
}

if($order['status'] != 'quote') {
    throw new Exception("incompatible_status", EQ_ERROR_INVALID_PARAM);
}

$days_expiry = $params['days_expiry'];

if($params['no_expiry']) {
    Order::id($order['id'])->update(['is_noexpiry' => true]);
}
else {
    Order::id($params['id'])
        ->update([
            'is_noexpiry' => false,
            'date_expiry' => strtotime(' +' . $days_expiry . ' days')
        ]);
}

Order::id($params['id'])->update(['status' => 'option']);

$context
    ->httpResponse()
    ->status(204)
    ->send();
