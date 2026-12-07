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
        return 'finance_accounting_account_chart';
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

    protected static function policyAccountsImportable($self, $values): array {
        $result = [];
        $template_id = (int) ($values['chart_template_id'] ?? 0);
        $template = null;
        $template_hierarchy_valid = true;

        if($template_id > 0) {
            $template = AccountsChartTemplate::id($template_id)
                ->read(['organization_id', 'accounts_ids'])
                ->first();

            if($template && count($template['accounts_ids']) > 0) {
                $template_account_ids = array_fill_keys($template['accounts_ids'], true);
                $template_accounts = AccountTemplate::ids($template['accounts_ids'])
                    ->read(['parent_account_id']);

                foreach($template_accounts as $template_account) {
                    if(
                        $template_account['parent_account_id']
                        && !isset($template_account_ids[$template_account['parent_account_id']])
                    ) {
                        $template_hierarchy_valid = false;
                        break;
                    }
                }
            }
        }

        $self->read(['organization_id', 'accounts_ids']);
        foreach($self as $id => $account_chart) {
            if(!$account_chart['organization_id']) {
                $result[$id]['missing_organization'] = 'An organization chart requires an organization.';
            }
            if(count($account_chart['accounts_ids']) > 0) {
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
            elseif(!$template_hierarchy_valid) {
                $result[$id]['invalid_template_hierarchy'] = 'Every parent account must belong to the selected template.';
            }
        }

        return $result;
    }

    protected static function doImportAccounts($self, $values, $lang): void {
        $template_accounts = AccountTemplate::search(
                [['accounts_chart_id', '=', (int) $values['chart_template_id']]],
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

        $languages = Lang::search()->read(['code']);

        foreach($self as $chart_id => $account_chart) {
            $account_ids_map = [];

            foreach($template_accounts as $template_account_id => $template_account) {
                $account = Account::create([
                        'accounts_chart_id'     => $chart_id,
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
