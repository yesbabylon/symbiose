<?php
use learn\UserAccess;


[$params, $providers] = eQual::announce([
    'description'   => "Checks if current user has a license for a given program.",
    'params'        => [
        'id' => [
            'type'          => 'integer',
            'description'   => 'Pack identifier (id field).',
            'required'      => true
        ]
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

/*
    Retrieve current user id
*/

if(!isset($_COOKIE["wp_lms_user"]) || !is_numeric($_COOKIE["wp_lms_user"])) {
    throw new Exception('unknown_user', EQ_ERROR_NOT_ALLOWED);
}

$user_id = (int) $_COOKIE["wp_lms_user"];

if($user_id <= 0) {
    throw new Exception('unknown_user', EQ_ERROR_NOT_ALLOWED);
}

/*
    Check if user is granted access
*/

UserAccess::create(['course_id' => $params['id'], 'user_id' => $user_id])->read(['code']);


$context
    ->httpResponse()
    ->status(204)
    ->send();
