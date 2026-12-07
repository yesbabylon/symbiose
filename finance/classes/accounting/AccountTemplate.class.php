<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

class AccountTemplate extends AccountAbstract {

    public static function getModelTable(): string {
        return 'finance_accounting_account';
    }

    public static function getColumns(): array {
        return [
            'organization_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Organization inherited from the template chart; always empty.',
                'default'        => null,
                'readonly'       => true
            ],

            'parent_account_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AccountTemplate',
                'description'    => 'Nearest parent account template in the hierarchy.',
                'domain'         => ['accounts_chart_id', '=', 'object.accounts_chart_id'],
                'ondelete'       => 'null'
            ],

            'children_accounts_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\AccountTemplate',
                'foreign_field'  => 'parent_account_id',
                'description'    => 'Direct child account templates in the hierarchy.'
            ],

            'accounts_chart_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AccountsChartTemplate',
                'description'    => 'Template chart containing the account template.',
                'domain'         => ['organization_id', '=', null],
                'required'       => true,
                'ondelete'       => 'cascade'
            ]
        ];
    }
}
