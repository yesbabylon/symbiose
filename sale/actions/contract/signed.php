<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2021
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\contract\Contract;
use sale\order\Order;

[$params, $providers] = eQual::announce([
    'description'   => "Mark a contract as signed (signed version has been received).",
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the targeted contract.',
            'min'           => 1,
            'required'      => true
        ]
    ],
    'access'        => [
        'visibility'    => 'public',                    // 'public' (default) or 'private' (can be invoked by CLI only)
        'groups'        => ['booking.default.user'],    // list of groups ids or names granted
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

// read contract object
$contract = Contract::id($params['id'])
                  ->read(['id', 'name', 'status','order_id', 'valid_until'])
                  ->first(true);

if(!$contract) {
    throw new Exception("unknown_contract", EQ_ERROR_UNKNOWN_OBJECT);
}

if($contract['valid_until'] < time()) {
    throw new Exception("outdated_contract", EQ_ERROR_NOT_ALLOWED);
}

if($contract['status'] != 'sent') {
    throw new Exception("invalid_status", EQ_ERROR_NOT_ALLOWED);
}

// Update booking status
Contract::id($params['id'])->update(['status' => 'signed']);
if($contract['order_id']){
    Order::updateStatusFromFundings((array) $contract['order_id']);
}

// #todo - check if required payment have been paid in the meantime

$context
    ->httpResponse()
    ->status(204)
    ->send();
