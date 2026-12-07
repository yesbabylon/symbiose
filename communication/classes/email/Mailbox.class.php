<?php
/*
    Developed by Yesbabylon - https://yesbabylon.com
    (c) 2025-2026 Yesbabylon SA
    Licensed under the GNU AGPL v3 License - https://www.gnu.org/licenses/agpl-3.0.html
*/
namespace communication\email;

use core\security\CredentialType;
use equal\orm\Model;

class Mailbox extends Model {

    protected const MAP_PROVIDER_CLIENT_KEYS = [
        'google-gmail'      => [
            'id'     => 'GOOGLE_OAUTH_CLIENT_ID',
            'secret' => 'GOOGLE_OAUTH_CLIENT_SECRET'
        ],
        'microsoft-outlook' => [
            'id'     => 'MICROSOFT_OAUTH_CLIENT_ID',
            'secret' => 'MICROSOFT_OAUTH_CLIENT_SECRET'
        ]
    ];

    public static function getColumns() {
        return [

            'name' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'relation'          => ['email'],
                'store'             => true
            ],

            'can_send' => [
                'type'              => 'boolean',
                'default'           => false,
                'description'       => 'Indicates whether the mailbox can be used to send emails.',
            ],

            'can_receive' => [
                'type'              => 'boolean',
                'default'           => false,
                'description'       => 'Indicates whether the mailbox can receive and import emails.',
            ],

            'email' => [
                'type'              => 'string',
                'usage'             => 'email',
                'description'       => 'Email address the Mailbox relates to.',
                'required'          => true,
                'unique'            => true,
                'dependents'        => ['name']
            ],

            'signature' => [
                'type'              => 'string',
                'usage'             => 'text/html',
                'description'       => 'Mailbox signature to append to communications.',
                'multilang'         => true
            ],

            'login' => [
                'type'              => 'string',
                'visible'           => ['auth_type', '=', 'basic']
            ],

            'password' => [
                'type'              => 'string',
                'usage'             => 'secret/password',
                'visible'           => ['auth_type', '=', 'basic']
            ],

            'imap_server' => [
                'type'              => 'string',
                'description'       => 'IMAP server hostname.',
                'visible'           => ['auth_type', '=', 'basic']
            ],

            'imap_port' => [
                'type'              => 'integer',
                'default'           => 993,
                'description'       => 'IMAP server port.',
                'visible'           => ['auth_type', '=', 'basic']
            ],

            'smtp_server' => [
                'type'              => 'string',
                'description'       => 'SMTP server hostname for outgoing emails.',
                'visible'           => ['auth_type', '=', 'basic']
            ],

            'smtp_port' => [
                'type'              => 'integer',
                'default'           => 587,
                'description'       => 'SMTP server port for outgoing emails.',
                'visible'           => ['auth_type', '=', 'basic']
            ],

            'auth_type' => [
                'type'              => 'string',
                'selection'         => ['basic', 'oauth'],
                'default'           => 'basic',
                'description'       => 'Authentication type.'
            ],

            'oauth_provider' => [
                'type'              => 'string',
                'selection'         => [
                    'google-gmail',
                    'microsoft-outlook'
                ],
                'description'       => 'OAuth provider.',
                'visible'           => ['auth_type', '=', 'oauth'],
                'dependents'        => ['provider_credential_type_id']
            ],

            'provider_credential_type_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'core\security\CredentialType',
                'description'       => 'Credential type matching the OAuth provider.',
                'function'          => 'calcProviderCredentialTypeId',
                'store'             => true,
                'instant'           => true,
                'readonly'          => true
            ],

            'provider_credential_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'core\security\Credential',
                'description'       => 'OAuth provider credentials.',
                'domain'            => [
                    ['credential_type_id', '=', 'object.provider_credential_type_id']
                ]
            ],

            'oauth_client_id' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'description'       => '',
                'function'          => 'calcOAuthClientId',
                'store'             => false,
                'visible'           => ['auth_type', '=', 'oauth'],
                'readonly'          => true
            ],

            'oauth_client_secret' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'usage'             => 'secret',
                'description'       => 'OAuth client secret extracted from the provider credentials.',
                'function'          => 'calcOAuthClientSecret',
                'store'             => false,
                'visible'           => ['auth_type', '=', 'oauth'],
                'readonly'          => true
            ],

            'access_token' => [
                'type'              => 'string',
                'usage'             => 'secret/token',
                'description'       => 'OAuth2 access token (if applicable).',
                'visible'           => ['auth_type', '=', 'oauth']
            ],

            'refresh_token' => [
                'type'              => 'string',
                'usage'             => 'secret/token',
                'description'       => 'OAuth2 refresh token (if applicable).',
                'visible'           => ['auth_type', '=', 'oauth']
            ],

            'access_token_expiry' => [
                'type'              => 'datetime',
                'description'       => 'Token expiration date/time.',
                'visible'           => ['auth_type', '=', 'oauth']
            ],

            'refresh_token_expiry' => [
                'type'              => 'datetime',
                'description'       => 'Token expiration date/time.',
                'visible'           => ['auth_type', '=', 'oauth']
            ],

            'date_last_sync' => [
                'type'              => 'datetime',
                'description'       => 'Time of the last emails fetch.',
                'default'           => fn() => (time() - 86400)
            ],

            'emails_ids' => [
                'type'              => 'one2many',
                'description'       => "All email messaged of the Mailbox.",
                'foreign_object'    => 'communication\email\Email',
                'foreign_field'     => 'mailbox_id'
            ],

            'incoming_emails_ids' => [
                'type'              => 'one2many',
                'description'       => "The email received in the Mailbox.",
                'foreign_object'    => 'communication\email\Email',
                'foreign_field'     => 'mailbox_id',
                'domain'            => [
                    'direction', '=', 'incoming'
                ]
            ],

            'outgoing_emails_ids' => [
                'type'              => 'one2many',
                'description'       => "The email sent with the Mailbox.",
                'foreign_object'    => 'communication\email\Email',
                'foreign_field'     => 'mailbox_id',
                'domain'            => [
                    'direction', '=', 'outgoing'
                ]
            ],

            'status' => [
                'type'              => 'string',
                'selection'         => [
                    'pending',
                    'validated'
                ],
                'default'           => 'pending',
                'description'       => 'Status of the mailbox.'
            ]

        ];
    }

    protected static function calcProviderCredentialTypeId($self): array {
        $result = [];
        $self->read(['oauth_provider']);

        foreach($self as $id => $mailbox) {
            if(!$mailbox['oauth_provider']) {
                continue;
            }
            $credentialType = CredentialType::search([
                    ['code', '=', $mailbox['oauth_provider']]
                ])
                ->first();

            $result[$id] = $credentialType['id'] ?? null;
        }

        return $result;
    }

    protected static function calcOAuthClientId($self): array {
        $result = [];
        $self->read([
            'oauth_provider',
            'provider_credential_id' => ['secret']
        ]);

        foreach($self as $id => $mailbox) {
            $credential_key = self::MAP_PROVIDER_CLIENT_KEYS[$mailbox['oauth_provider']]['id'] ?? null;
            if($credential_key === null || !$mailbox['provider_credential_id']) {
                continue;
            }

            $credentials = json_decode($mailbox['provider_credential_id']['secret'] ?? '', true);
            if(is_array($credentials)) {
                $result[$id] = $credentials[$credential_key] ?? null;
            }
        }

        return $result;
    }

    protected static function calcOAuthClientSecret($self): array {
        $result = [];
        $self->read([
            'oauth_provider',
            'provider_credential_id' => ['secret']
        ]);

        foreach($self as $id => $mailbox) {
            $credential_key = self::MAP_PROVIDER_CLIENT_KEYS[$mailbox['oauth_provider']]['secret'] ?? null;
            if($credential_key === null || !$mailbox['provider_credential_id']) {
                continue;
            }

            $credentials = json_decode($mailbox['provider_credential_id']['secret'] ?? '', true);
            if(is_array($credentials)) {
                $result[$id] = $credentials[$credential_key] ?? null;
            }
        }

        return $result;
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'can_remove' => [
                'description' => 'Checks that the mailbox has no pending outgoing emails.',
                'function'    => 'policyCanRemove'
            ]
        ]);
    }

    public static function getActions(): array {
        return array_merge(parent::getActions(), [
            'remove' => [
                'description' => 'Remove the mailbox.',
                'policies'    => ['can_remove'],
                'function'    => 'doRemove'
            ]
        ]);
    }

    protected static function policyCanRemove($self): array {
        $result = [];

        $pending_emails = Email::search([
                ['mailbox_id', 'in', $self->ids()],
                ['direction', '=', 'outgoing'],
                ['status', '=', 'pending']
            ])
            ->read(['mailbox_id']);

        foreach($pending_emails as $email) {
            $result[$email['mailbox_id']] = [
                'pending_outgoing_emails' => 'The mailbox cannot be removed while outgoing emails are pending.'
            ];
        }

        return $result;
    }

    protected static function doRemove($self) {
        $self->delete(true);
    }

}
