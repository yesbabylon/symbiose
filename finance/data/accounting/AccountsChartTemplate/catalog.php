<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

[$params, $providers] = eQual::announce([
    'description'   => 'List the codes of packaged account chart templates.',
    'access'        => [
        'visibility' => 'protected',
        'groups'     => ['admins']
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

$files = glob(EQ_BASEDIR . '/packages/finance/init/data/account-chart-templates/*.json') ?: [];

$result = array_map(
    static fn(string $file): string => basename($file, '.json'),
    $files
);

sort($result, SORT_STRING);

$context
    ->httpResponse()
    ->body($result)
    ->send();
