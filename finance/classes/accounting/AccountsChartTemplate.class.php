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
}
