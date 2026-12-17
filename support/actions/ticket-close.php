<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2021
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use support\Ticket;

[$params, $providers] = eQual::announce([
    'description'   => 'Close a ticket and mark it as \'closed\'.',
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the ticket to close (must be \'open\', \'in_progress\', or \'waiting\').',
            'required'      => true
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


$ticket = Ticket::id($params['id'])->read(['id', 'status'])->first();

if(!$ticket) {
    throw new Exception('unknown_ticket', EQ_ERROR_UNKNOWN);
}

if(!in_array($ticket['status'], ['open', 'in_progress', 'waiting'])) {
    throw new Exception('invalid_status', EQ_ERROR_INVALID_PARAM);
}

Ticket::id($params['id'])->update(['status' => 'closed']);

$context
    ->httpResponse()
    ->status(205)
    ->send();
