<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use finance\accounting\AccountsChart;

[$params, $providers] = eQual::announce([
    'description'   => 'Populate an empty organization chart of accounts from a reusable template.',
    'params'        => [
        'id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'finance\accounting\AccountsChart',
            'description'       => 'Empty organization chart to populate.',
            'required'          => true
        ],
        'chart_template_id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'finance\accounting\AccountsChartTemplate',
            'description'       => 'Reusable template to import.',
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

AccountsChart::id($params['id'])
    ->do('import_accounts', ['chart_template_id' => $params['chart_template_id']]);

$context
    ->httpResponse()
    ->status(201)
    ->send();
