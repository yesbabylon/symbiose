<?php
/*
    Developed by Yesbabylon - https://yesbabylon.com
    (c) 2025-2026 Yesbabylon SA
    Licensed under the GNU AGPL v3 License - https://www.gnu.org/licenses/agpl-3.0.html
*/

use communication\email\Mailbox;
use equal\auth\JWT;
use equal\http\HttpRequest;

[$params, $providers] = eQual::announce([
    'description'   => 'Handle the callback from Google Gmail OAuth.',
    'help'          => 'This public endpoint is called by Google after the user grants access to Gmail.',
    'params'        => [
        'code' => [
            'type'      => 'string',
            'usage'     => 'text/plain:3000',
            'required'  => true
        ],
        'state' => [
            'type'      => 'string',
            'required'  => true
        ]
    ],
    'access'        => [
        'visibility' => 'public'
    ],
    'response'      => [
        'content-type'  => 'text/html',
        'charset'       => 'utf-8',
        'accept-origin' => '*'
    ],
    'constants'     => ['BACKEND_URL'],
    'providers'     => ['context']
]);

/**
 * @var \equal\php\Context $context
 */
['context' => $context] = $providers;

$backend_host = parse_url(constant('BACKEND_URL'), PHP_URL_HOST);
$state_url = parse_url($params['state']);

if(
    $state_url === false
    || !isset($state_url['host'])
    || strcasecmp($backend_host, $state_url['host']) !== 0
) {
    throw new Exception('invalid_oauth_state', EQ_ERROR_INVALID_PARAM);
}

$state_query = [];
parse_str($state_url['query'] ?? '', $state_query);
$mailbox_id = (int) ($state_query['mailbox_id'] ?? 0);

if($mailbox_id <= 0) {
    throw new Exception('invalid_oauth_state', EQ_ERROR_INVALID_PARAM);
}

$mailbox = Mailbox::id($mailbox_id)
    ->read([
        'email',
        'status',
        'auth_type',
        'oauth_provider',
        'oauth_client_id',
        'oauth_client_secret'
    ])
    ->first();

if(!$mailbox) {
    throw new Exception('unknown_mailbox', EQ_ERROR_INVALID_PARAM);
}

if(
    $mailbox['status'] !== 'pending'
    || $mailbox['auth_type'] !== 'oauth'
    || $mailbox['oauth_provider'] !== 'google-gmail'
) {
    throw new Exception('invalid_oauth_mailbox', EQ_ERROR_INVALID_PARAM);
}

if(empty($mailbox['oauth_client_id']) || empty($mailbox['oauth_client_secret'])) {
    throw new Exception('missing_oauth_credentials', EQ_ERROR_INVALID_CONFIG);
}

$redirect_uri = rtrim(constant('BACKEND_URL'), '/') . '/oauth/google/gmail';

$oauth_request = new HttpRequest('POST https://oauth2.googleapis.com/token');
$response = $oauth_request
    ->header('Content-Type', 'application/x-www-form-urlencoded')
    ->setBody([
        'grant_type'    => 'authorization_code',
        'code'          => $params['code'],
        'redirect_uri'  => $redirect_uri,
        'client_id'     => $mailbox['oauth_client_id'],
        'client_secret' => $mailbox['oauth_client_secret']
    ])
    ->send();

$data = $response->body();
$status = $response->getStatusCode();

if($status < 200 || $status >= 300) {
    trigger_error("APP::Google OAuth token exchange failed with HTTP status {$status}.", EQ_REPORT_ERROR);
    throw new Exception('oauth_token_exchange_failed', EQ_ERROR_UNKNOWN);
}

if(
    !is_array($data)
    || empty($data['access_token'])
    || empty($data['refresh_token'])
    || empty($data['expires_in'])
    || empty($data['id_token'])
) {
    trigger_error('APP::Google OAuth token exchange returned an incomplete response.', EQ_REPORT_ERROR);
    throw new Exception('unexpected_oauth_response', EQ_ERROR_UNKNOWN);
}

try {
    $identity_jwt = JWT::decode($data['id_token']);
}
catch(Throwable $e) {
    trigger_error('APP::Unable to decode the Google OAuth identity token.', EQ_REPORT_ERROR);
    throw new Exception('unexpected_oauth_response', EQ_ERROR_UNKNOWN);
}

$email = $identity_jwt['payload']['email'] ?? null;

if(!$email || strcasecmp($mailbox['email'], $email) !== 0) {
    throw new Exception('unexpected_oauth_response', EQ_ERROR_UNKNOWN);
}

eQual::run('do', 'communication_email_Mailbox_validate', [
    'email'                 => $email,
    'provider'              => 'google-gmail',
    'access_token'          => $data['access_token'],
    'refresh_token'         => $data['refresh_token'],
    'access_token_expiry'   => time() + (int) $data['expires_in'],
    'refresh_token_expiry'  => time() + (int) ($data['refresh_token_expires_in'] ?? (365 * 86400))
]);

$context
    ->httpResponse()
    ->status(200)
    ->header('Content-Type', 'text/html; charset=utf-8')
    ->body('<script>window.close();</script>')
    ->send();
