<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

use core\Lang;

class AccountsChart extends AccountsChartAbstract {

    public static function getModelTable(): string {
        return 'finance_accounting_accountschart';
    }

    public static function getColumns(): array {
        return [
            'organization_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Organization owning the chart of accounts.',
                'required'       => true,
                'ondelete'       => 'cascade'
            ],

            'accounts_chart_template_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AccountsChartTemplate',
                'description'    => 'Reusable template used to populate the chart of accounts.',
                'ondelete'       => 'null'
            ],

            'accounts_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\Account',
                'foreign_field'  => 'accounts_chart_id',
                'description'    => 'Accounts belonging to the chart.',
                'domain'         => ['organization_id', '=', 'object.organization_id'],
                'ondetach'       => 'delete'
            ]
        ];
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'accounts_importable' => [
                'description' => 'Ensure a template can populate the selected chart.',
                'function'    => 'policyAccountsImportable'
            ]
        ]);
    }

    public static function getActions() {
        return array_merge(parent::getActions(), [
            'import_accounts' => [
                'description' => 'Populate an empty chart of accounts from a reusable template.',
                'policies'    => ['accounts_importable'],
                'function'    => 'doImportAccounts'
            ]
        ]);
    }

    protected static function policyAccountsImportable($self): array {
        $result = [];
        $template_ids = [];
        $templates = [];

        $self->read(['organization_id', 'accounts_chart_template_id', 'accounts_ids']);
        foreach($self as $accounts_chart) {
            if($accounts_chart['accounts_chart_template_id']) {
                $template_ids[] = (int) $accounts_chart['accounts_chart_template_id'];
            }
        }

        if(count($template_ids) > 0) {
            $template_ids = array_values(array_unique($template_ids));
            $template_collection = AccountsChartTemplate::ids($template_ids)
                ->read(['organization_id', 'accounts_ids']);

            foreach($template_collection as $template_id => $template) {
                $templates[$template_id] = $template;
            }
        }

        foreach($self as $id => $accountsChart) {
            $template_id = (int) $accountsChart['accounts_chart_template_id'];
            $template = $templates[$template_id] ?? null;

            if(!$accountsChart['organization_id']) {
                $result[$id]['missing_organization'] = 'An organization chart requires an organization.';
            }
            if(count($accountsChart['accounts_ids']) > 0) {
                $result[$id]['chart_not_empty'] = 'Accounts can only be imported into an empty chart.';
            }
            if(!$template) {
                $result[$id]['missing_template'] = 'A valid chart template is required.';
            }
            elseif($template['organization_id']) {
                $result[$id]['invalid_template'] = 'The source chart must be a reusable template.';
            }
            elseif(count($template['accounts_ids']) === 0) {
                $result[$id]['empty_template'] = 'The selected chart template does not contain accounts.';
            }
        }

        return $result;
    }

    protected static function doImportAccounts($self, $lang): void {
        $self->read(['accounts_chart_template_id']);
        $languages = Lang::search()->read(['code']);

        foreach($self as $id => $accountsChart) {
            $template_accounts = AccountTemplate::search(
                    [['accounts_chart_id', '=', (int) $accountsChart['accounts_chart_template_id']]],
                    ['sort' => ['code' => 'asc']]
                )
                ->read([
                    'code',
                    'description',
                    'parent_account_id',
                    'account_type',
                    'is_control_account',
                    'operation_assignment',
                    'is_visible'
                ], $lang);

            $account_ids_map = [];

            foreach($template_accounts as $template_account_id => $template_account) {
                $account = Account::create([
                        'accounts_chart_id'    => $id,
                        'code'                 => $template_account['code'],
                        'description'          => $template_account['description'],
                        'account_type'         => $template_account['account_type'],
                        'is_control_account'   => $template_account['is_control_account'],
                        'operation_assignment' => $template_account['operation_assignment'],
                        'is_visible'           => $template_account['is_visible']
                    ], $lang)
                    ->first();

                $account_ids_map[$template_account_id] = $account['id'];
            }

            foreach($template_accounts as $template_account_id => $template_account) {
                $parent_template_id = $template_account['parent_account_id'];
                if($parent_template_id && isset($account_ids_map[$parent_template_id])) {
                    Account::id($account_ids_map[$template_account_id])
                        ->update(['parent_account_id' => $account_ids_map[$parent_template_id]]);
                }
            }

            foreach($languages as $language) {
                if($language['code'] === $lang) {
                    continue;
                }

                $translated_accounts = AccountTemplate::ids(array_keys($account_ids_map))
                    ->read(['description'], $language['code']);

                foreach($translated_accounts as $template_account_id => $template_account) {
                    if(!isset($account_ids_map[$template_account_id], $template_account['description'])) {
                        continue;
                    }

                    Account::id($account_ids_map[$template_account_id])
                        ->update([
                            'description' => $template_account['description'],
                            'name'        => null
                        ], $language['code']);
                }
            }
        }
    }
}
