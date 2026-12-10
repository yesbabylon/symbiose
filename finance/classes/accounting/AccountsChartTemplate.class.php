<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

class AccountsChartTemplate extends AccountsChartAbstract {

    public static function getModelTable(): string {
        return 'finance_accounting_accountschart';
    }

    public static function getColumns(): array {
        return [
            'catalog_code' => [
                'type'        => 'string',
                'usage'       => 'text/plain:64',
                'description' => 'Stable identifier of the packaged catalog definition.',
                'readonly'    => true
            ],

            'country_code' => [
                'type'        => 'string',
                'usage'       => 'text/plain:2',
                'description' => 'ISO 3166-1 alpha-2 country code of the catalog definition.',
                'readonly'    => true
            ],

            'profile' => [
                'type'        => 'string',
                'description' => 'Business profile targeted by the catalog definition.',
                'selection'   => [
                    'standard',
                    'nonprofit',
                    'generic'
                ],
                'readonly'    => true
            ],

            'source_version' => [
                'type'        => 'string',
                'usage'       => 'text/plain:32',
                'description' => 'Version of the installed catalog definition.',
                'readonly'    => true
            ],

            'source_checksum' => [
                'type'        => 'string',
                'usage'       => 'text/plain:64',
                'description' => 'SHA-256 checksum of the installed catalog definition.',
                'readonly'    => true,
                'visible'     => false
            ],

            'organization_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Templates are not owned by an organization.',
                'default'        => null,
                'readonly'       => true
            ],

            'accounts_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\AccountTemplate',
                'foreign_field'  => 'accounts_chart_id',
                'description'    => 'Account templates belonging to the chart template.',
                'domain'         => ['organization_id', '=', null],
                'ondetach'       => 'delete'
            ]
        ];
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'can_remove' => [
                'description' => 'Check whether the account chart template can be removed.',
                'function'    => 'policyCanRemove'
            ]
        ]);
    }

    public static function getActions(): array {
        return array_merge(parent::getActions(), [
            'remove' => [
                'description' => 'Remove the account chart template.',
                'policies'    => ['can_remove'],
                'function'    => 'doRemove'
            ]
        ]);
    }

    protected static function policyCanRemove($self): array {
        return [];
    }

    protected static function doRemove($self) {
        $self->delete(true);
    }

    public function getUniques(): array {
        return [
            ['catalog_code']
        ];
    }
}
