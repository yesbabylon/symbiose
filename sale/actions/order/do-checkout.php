<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\accounting\invoice\SaleInvoice;
use sale\order\Order;

[$params, $providers] = eQual::announce([
    'description'   => "Sets order as checked out.",
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the order on which to perform the checkout.',
            'min'           => 1,
            'required'      => true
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
    'providers'     => ['context', 'auth']
]);

/**
 * @var \equal\php\Context $context
 */
['context' => $context] = $providers;


$order = Order::id($params['id'])->read(['id'])->first(true);

if(!$order) {
    throw new Exception("unknown_order", EQ_ERROR_UNKNOWN_OBJECT);
}

$balance_invoice = SaleInvoice::search([['order_id', '=', $order['id']], ['is_downpayment', '=', false], ['invoice_type', '=', 'invoice'], ['status', '=', 'posted']])->read(['id'])->first(true);

if($balance_invoice) {
    throw new Exception("emitted_balance_invoice", EQ_ERROR_INVALID_PARAM);
}

Order::id($order['id'])->update(['status' => 'checkedout']);

$context
    ->httpResponse()
    ->status(204)
    ->send();
