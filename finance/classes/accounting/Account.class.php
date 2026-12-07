<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

class Account extends AccountAbstract {

    public static function getModelTable(): string {
        return 'finance_accounting_account';
    }

    public static function getColumns(): array {
        return [
            'organization_id' => [
                'type'           => 'computed',
                'result_type'    => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Organization inherited from the account chart.',
                'relation'       => ['account_chart_id' => 'organization_id'],
                'store'          => true,
                'instant'        => true,
                'readonly'       => true
            ],

            'parent_account_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\Account',
                'description'    => 'Nearest parent account in the chart hierarchy.',
                'domain'         => ['account_chart_id', '=', 'object.account_chart_id'],
                'ondelete'       => 'null'
            ],

            'children_accounts_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\Account',
                'foreign_field'  => 'parent_account_id',
                'description'    => 'Direct child accounts in the chart hierarchy.'
            ],

            'account_chart_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AccountsChart',
                'description'    => 'Chart of accounts containing the account.',
                'domain'         => ['organization_id', '<>', null],
                'dependents'     => ['organization_id'],
                'required'       => true,
                'ondelete'       => 'cascade'
            ],

            'analytic_section_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AnalyticSection',
                'description'    => 'Related analytic section, if any.',
                'ondelete'       => 'null'
            ]
        ];
    }
}
