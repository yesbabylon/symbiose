<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use sale\price\Price;
use sale\price\PriceList;

[$params, $providers] = eQual::announce([
    'description'   => 'Clone a price list and its related prices.',
    'params'        => [
        'id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'sale\price\PriceList',
            'description'       => 'Identifier of the price list to clone.',
            'required'          => true
        ],
        'name' => [
            'type'              => 'string',
            'description'       => 'The name of the price list to create.',
            'required'          => true,
            'default'           => function($id = null) {
                if($id < 1) {
                    return null;
                }

                $price_list = PriceList::id($id)
                    ->read(['name'])
                    ->first();

                return $price_list['name'] ?? null;
            }
        ],
        'date_from' => [
            'type'              => 'date',
            'description'       => 'The start date of the new price list.',
            'required'          => true,
            'default'           => function($id = null) {
                if($id < 1) {
                    return null;
                }

                $price_list = PriceList::id($id)
                    ->read(['date_from'])
                    ->first();

                return $price_list['date_from'] ?? null;
            }
        ],
        'date_to' => [
            'type'              => 'date',
            'description'       => 'The end date of the new price list.',
            'required'          => true,
            'default'           => function($id = null) {
                if($id < 1) {
                    return null;
                }

                $price_list = PriceList::id($id)
                    ->read(['date_to'])
                    ->first();

                return $price_list['date_to'] ?? null;
            }
        ]
    ],
    'access'        => [
        'visibility'    => 'protected',
        'groups'        => ['sale.default.users']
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

if($params['date_from'] >= $params['date_to']) {
    throw new Exception('invalid_date_range', EQ_ERROR_INVALID_PARAM);
}

$price_list = PriceList::id($params['id'])
    ->read([
        'price_list_category_id',
        'prices_ids' => [
            'price',
            'price_type',
            'calculation_method_id',
            'accounting_rule_id',
            'product_id',
            'has_period',
            'period'
        ]
    ])
    ->first();

if(!$price_list) {
    throw new Exception('unknown_price_list', EQ_ERROR_UNKNOWN_OBJECT);
}

$prices_to_clone = [];
foreach($price_list['prices_ids'] as $price) {
    if(is_null($price['product_id'])) {
        trigger_error(
            "APP::Skipping unusable price {$price['id']} while cloning price list {$params['id']}.",
            EQ_REPORT_WARNING
        );
        continue;
    }

    if(is_null($price['price'])) {
        trigger_error(
            "APP::Defaulting null price {$price['id']} to 0.0 while cloning price list {$params['id']}.",
            EQ_REPORT_WARNING
        );
    }

    $prices_to_clone[] = $price;
}

$clonePriceList = PriceList::create([
        'name'                      => $params['name'],
        'date_from'                 => $params['date_from'],
        'date_to'                   => $params['date_to'],
        'status'                    => 'pending',
        'price_list_category_id'    => $price_list['price_list_category_id']
    ])
    ->first();

foreach($prices_to_clone as $price) {
    try {
        Price::create([
            'price_list_id'          => $clonePriceList['id'],
            'price'                  => $price['price'] ?? 0.0,
            'price_type'             => $price['price_type'],
            'calculation_method_id'  => $price['calculation_method_id'],
            'accounting_rule_id'     => $price['accounting_rule_id'],
            'product_id'             => $price['product_id'],
            'has_period'             => $price['has_period'],
            'period'                 => $price['period']
        ]);
    }
    catch(Exception $e) {
        trigger_error(
            "ORM::Unable to clone price {$price['id']} for price list {$clonePriceList['id']}.",
            EQ_REPORT_DEBUG
        );
        throw new Exception('unexpected_error', EQ_ERROR_UNKNOWN);
    }
}

$context
    ->httpResponse()
    ->status(201)
    ->body(['id' => $clonePriceList['id']])
    ->send();
