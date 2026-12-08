<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use finance\accounting\AccountsChart;

[$params, $providers] = eQual::announce([
    'description'   => 'Populate an empty organization chart of accounts from an installed reusable template.',
    'params'        => [
        'id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'finance\accounting\AccountsChart',
            'description'       => 'Empty organization chart to populate.',
            'required'          => true
        ],
        'accounts_chart_template_id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'finance\accounting\AccountsChartTemplate',
            'description'       => 'Installed reusable template to import.',
            'domain'            => ['organization_id', '=', null],
            'required'          => true
        ]
    ],
    'access'        => [
        'visibility'    => 'protected'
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

$accounts_chart = AccountsChart::id($params['id'])->read(['id']);
if($accounts_chart->count() !== 1) {
    throw new Exception('unknown_accounts_chart', EQ_ERROR_UNKNOWN_OBJECT);
}

$accounts_chart
    ->update(['accounts_chart_template_id' => $params['accounts_chart_template_id']])
    ->do('import_accounts');

$context
    ->httpResponse()
    ->status(201)
    ->send();
