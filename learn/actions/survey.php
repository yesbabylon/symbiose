<?php

use core\Mail;
use equal\email\EmailMessage;
use equal\html\HtmlTemplate;
use learn\Course;

// announce script and fetch parameters values
[$params, $providers] = eQual::announce([
    'description'   => "Send an invite to satisfaction survey.",
    'params'        => [
        'course_id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the pack the user just finished.',
            'required'      => true
        ],
        'user_id' => [
            'type'          => 'integer',
            'description'   => 'Identifier of the user to invite.',
            'required'      => true
        ]
    ],
    'response'      => [
        'content-type'  => 'application/json',
        'charset'       => 'utf-8',
        'accept-origin' => '*'
    ],
    'constants'     => ['ROOT_APP_URL'],
    'providers'     => ['context', 'orm', 'auth']
]);

/**
 * @var \equal\php\Context                  $context
 * @var \equal\orm\ObjectManager            $orm
 * @var \equal\auth\AuthenticationManager   $auth
 */
['context' => $context, 'orm' => $orm, 'auth' => $auth] = $providers;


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

$pack = Course::ids($params['course_id'])->read(['title'])->first();
$user = [];

$users = [];

$db = $orm->getDb();
$res = $db->getRecords(['wp_users'], ['user_email'], NULL, [ [ ['ID', '=', $user_id] ] ], 'ID', [], 0, 1);
while ($row = $db->fetchArray($res)) {
    $users[] = $row;
}

if(count($users) > 0) {
    $user = array_pop($users);
}

try {
    // subject of the email should be defined in the template, as a <var> tag holding a 'title' attribute
    $subject = '';
    // read template according to user requested language
    $file = "packages/learn/views/mail_survey_invite.html";
    if(!($html = @file_get_contents($file))) {
        throw new Exception("missing_template", EQ_ERROR_INVALID_CONFIG);
    }

    // define template `var` nodes parsing callbacks
    $template = new HtmlTemplate($html, [
        'subject'		=>	function ($params, $attributes) use (&$subject) {
                                $subject = $attributes['title'];
                                return '';
                            },
        'pack_name'		=>	function ($params, $attributes) {
                                return $params['pack']['title'];
                            },
        'survey_url'	=>	function ($params, $attributes) {
                                $url = constant('ROOT_APP_URL')."/survey";
                                return "<a href=\"$url\">{$attributes['title']}</a>";
                            },
        'origin'        =>  function ($params, $attributes) {
                                return constant('EMAIL_SMTP_ACCOUNT_DISPLAYNAME');
                            },
        'abuse'         =>  function($params, $attributes) {
                                return "<a href=\"mailto:".constant('EMAIL_SMTP_ABUSE_EMAIL')."\">".constant('EMAIL_SMTP_ABUSE_EMAIL')."</a>";
                            }
        ],
        [
            'pack'  => $pack
        ]
    );

    // parse template as html
    $body = $template->getHtml();

    // switch to root user
    $auth->su();

    $message = new EmailMessage();
    $message
        ->setTo($user['user_email'])
        ->setSubject($subject)
        ->setContentType('text/html')
        ->setBody($body);

    Mail::queue($message);
}
catch(Exception $e) {
    // for security reasons, in case of error no details are relayed to client
    trigger_error("ORM::{$e->getMessage()}", EQ_REPORT_ERROR);
}

$context
    ->httpResponse()
    ->send();
