<?php
/*
    Developed by Yesbabylon - https://yesbabylon.com
    (c) 2025-2026 Yesbabylon SA
    Licensed under the GNU AGPL v3 License - https://www.gnu.org/licenses/agpl-3.0.html
*/

use communication\email\Mailbox;
use equal\http\HttpRequest;

[$params, $providers] = eQual::announce([
    'description'   => "Refresh the Outlook access token of a given Mailbox.",
    'params'        => [
        'id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'communication\email\Mailbox',
            'required'          => true
        ]
    ],
    'access'        => [
        'visibility'    => 'public'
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


/* ---------------------------------------------------------
    VALIDATION
--------------------------------------------------------- */

if (!isset($params['id'])) {
    throw new Exception("missing_id", EQ_ERROR_INVALID_PARAM);
}

$mailbox = Mailbox::id($params['id'])
    ->read([
        'status',
        'auth_type',
        'oauth_provider',
        'oauth_client_id',
        'oauth_client_secret',
        'refresh_token'
    ])
    ->first();

if (!$mailbox) {
    throw new Exception("unknown_mailbox", EQ_ERROR_INVALID_PARAM);
}

if ($mailbox['status'] !== 'validated') {
    throw new Exception("non_validated_mailbox", EQ_ERROR_INVALID_PARAM);
}

if ($mailbox['auth_type'] !== 'oauth') {
    throw new Exception("non_oauth_mailbox", EQ_ERROR_INVALID_PARAM);
}

if($mailbox['oauth_provider'] !== 'microsoft-outlook') {
    throw new Exception("invalid_oauth_provider", EQ_ERROR_INVALID_PARAM);
}

if(empty($mailbox['oauth_client_id']) || empty($mailbox['oauth_client_secret'])) {
    throw new Exception("missing_oauth_credentials", EQ_ERROR_INVALID_CONFIG);
}

if(empty($mailbox['refresh_token'])) {
    throw new Exception("missing_refresh_token", EQ_ERROR_INVALID_PARAM);
}


/* ---------------------------------------------------------
    REFRESH TOKEN REQUEST (Microsoft Graph OAuth2)
--------------------------------------------------------- */

/**
 * IMPORTANT :
 * The refresh token MUST be sent to the SAME endpoint
 * it was issued from. Since your token was issued via
 * `/common/oauth2/v2.0/token`, we MUST also refresh via /common.
 */
$tokenUrl = "https://login.microsoftonline.com/common/oauth2/v2.0/token";

$body = [
    'grant_type'    => 'refresh_token',
    'client_id'     => $mailbox['oauth_client_id'],
    'client_secret' => $mailbox['oauth_client_secret'],
    'refresh_token' => $mailbox['refresh_token'],

    // Microsoft requires scope even for refresh
    'scope'         => 'openid profile email offline_access User.Read Mail.Send Mail.ReadWrite IMAP.AccessAsUser.All'
];

$oauthRequest = new HttpRequest("POST $tokenUrl");

$response = $oauthRequest
    ->header('Content-Type', 'application/x-www-form-urlencoded')
    ->setBody($body)
    ->send();

$data = $response->body();
$status = $response->getStatusCode();

if ($status < 200 || $status >= 300) {
    trigger_error("APP::Outlook OAuth refresh failed: " . json_encode($data), EQ_REPORT_ERROR);
    throw new Exception("refresh_token_failed", EQ_ERROR_INVALID_PARAM);
}

if(empty($data['access_token']) || empty($data['expires_in'])) {
    trigger_error("APP::Outlook OAuth refresh returned an incomplete response: " . json_encode($data), EQ_REPORT_ERROR);
    throw new Exception("invalid_oauth_response", EQ_ERROR_INVALID_PARAM);
}


/* ---------------------------------------------------------
    UPDATE TOKENS IN DATABASE
--------------------------------------------------------- */

$updates = [
    'access_token'        => $data['access_token'],
    'access_token_expiry' => time() + $data['expires_in'],
];

/*
 * Microsoft normally rotates the refresh token on each successful use.
 * Keep the current token only if the response does not include a replacement.
 */
if(!empty($data['refresh_token'])) {
    $updates['refresh_token'] = $data['refresh_token'];
    $updates['refresh_token_expiry'] = time() + ($data['refresh_token_expires_in'] ?? (90 * 86400));
}

Mailbox::id($mailbox['id'])->update($updates);


/* ---------------------------------------------------------
    RESPONSE
--------------------------------------------------------- */

$context
    ->httpResponse()
    ->status(204)
    ->send();
