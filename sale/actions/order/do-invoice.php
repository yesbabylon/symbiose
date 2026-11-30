<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\accounting\invoice\SaleInvoice;
use sale\order\Order;
use sale\pay\Funding;

[$params, $providers] = eQual::announce([
    'description'   => "Generates the proforma for the balance invoice for a order.",
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the order for which the invoice has to be generated.',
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
    'providers'     => ['context']
]);

/**
 * @var \equal\php\Context $context
 */
['context' => $context] = $providers;


$order = Order::id($params['id'])
                  ->read(['id', 'status', 'order_lines_ids', 'customer_id','customer_identity_id'])
                  ->first(true);

if(!$order) {
    throw new Exception("unknown_order", EQ_ERROR_UNKNOWN_OBJECT);
}

if($order['status'] != 'checkedout') {
    throw new Exception("incompatible_status", EQ_ERROR_INVALID_PARAM);
}


$deposit_invoices = SaleInvoice::search([
                        ['order_id', '=', $order['id']],
                        ['is_downpayment', '=', true]
                ])
                ->read(['status'])
                ->get(true);

foreach($deposit_invoices as $deposit_invoice) {
    if($deposit_invoice['status'] == 'proforma') {
        throw new Exception("non_emitted_deposit_invoice", EQ_ERROR_INVALID_PARAM);
    }
}

Funding::search([ ['paid_amount', '=', 0], ['order_id', '=', $params['id']]])->delete(true);

eQual::run('do', 'sale_order_invoice_generate', ['id' => $order['id']]);

Order::id($order['id'])->update(['status' => 'invoiced']);

$context
    ->httpResponse()
    ->status(204)
    ->send();
