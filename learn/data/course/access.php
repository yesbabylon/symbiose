<?php
use learn\UserAccess;


[$params, $providers] = eQual::announce([
    'description'   => "Checks if current user has a license for a given program.",
    'params'        => [
        'course_id' => [
            'type'          => 'integer',
            'description'   => 'Course identifier (id field).',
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

// check that the user is granted to access target module
$access = UserAccess::search([ ['course_id', '=', $params['course_id']], ['user_id', '=', $user_id] ])->ids();
if(!$access || !count($access)) {
    throw new Exception('missing_license', EQ_ERROR_NOT_ALLOWED);
}


$context
    ->httpResponse()
    ->status(204)
    ->send();
