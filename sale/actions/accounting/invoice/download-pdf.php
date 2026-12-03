<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\accounting\invoice\SaleInvoice;

[$params, $providers] = eQual::announce([
    'description'   => 'Download pdf of given invoice.',
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the targeted invoice.',
            'min'           => 1,
            'required'      => true
        ],
        'mode' => [
            'type'          => 'string',
            'description'   => 'Mode in which document has to be rendered: grouped (default) or detailed.',
            'selection'     => ['grouped', 'detailed'],
            'default'       => 'grouped'
        ]
    ],
    'access'        => [
        'visibility'    => 'protected',
        'groups'        => ['sale.default.users']
    ],
    'response'      => [
        'accept-origin' => '*',
        'content-type'  => 'application/pdf'
    ],
    'providers'     => ['context']
]);

/**
 * @var \equal\php\Context $context
 */
['context' => $context] = $providers;

$invoice = SaleInvoice::id($params['id'])
    ->read(['id'])
    ->first();

if(empty($invoice)) {
    throw new Exception('invoice_unknown', EQ_ERROR_UNKNOWN_OBJECT);
}

$output = eQual::run('get', 'sale_accounting_invoice_SaleInvoice_render-pdf', [
    'id'   => $params['id'],
    'mode' => $params['mode']
]);

$context
    ->httpResponse()
    ->header('Content-Disposition', 'inline; filename="invoice.pdf"')
    ->body($output)
    ->send();
