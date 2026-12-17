<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/
namespace purchase\supplier;

use finance\accounting\Account;
use identity\IdentityFacetAbstract;

class Supplier extends IdentityFacetAbstract {

    public static function getName() {
        return 'Supplier';
    }

    public static function getDescription() {
        return "A supplier is a company from which the organisation buys goods and services.";
    }

    public static function getColumns() {

        return [

            'code' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'function'          => 'calcCode',
                'store'             => true,
                'description'       => 'Internal supplier code.',
                'help'              => 'Code is assigned automatically and cannot be changed.',
                'readonly'          => true
            ],

            'relationship' => [
                'type'              => 'string',
                'default'           => 'supplier',
                'description'       => 'Force relationship to Supplier.'
            ],

            'is_active' => [
                'type'              => 'boolean',
                'description'       => 'Whether the validated supplier can be used.',
                'default'           => false
            ],

            /**
             * Specific Supplier columns
             */

            'invoices_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'purchase\accounting\invoice\PurchaseInvoice',
                'foreign_field'     => 'supplier_id',
                'description'       => 'Purchase invoices from the supplier.'
            ],

            'status' => [
                'type'              => 'string',
                'description'       => 'Current validation status of the supplier.',
                'selection'         => [
                    'pending',
                    'validated'
                ],
                'default'           => 'pending'
            ]

        ];
    }

    protected static function calcCode($self): array {
        $result = [];

        foreach($self->ids() as $id) {
            $result[$id] = sprintf('%05d', $id);
        }

        return $result;
    }

    public static function getActions(): array {
        return array_merge(parent::getActions(), [
            'create_accounting_account' => [
                'description' => 'Create the accounting account linked to the supplier.',
                'policies'    => ['can_create_accounting_account'],
                'function'    => 'doCreateAccountingAccount'
            ]
        ]);
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'can_create_accounting_account' => [
                'description' => 'Ensure the supplier accounting account can be created.',
                'function'    => 'policyCanCreateAccountingAccount'
            ]
        ]);
    }

    public static function getWorkflow(): array {
        return [
            'pending' => [
                'description' => 'Supplier awaiting validation.',
                'icon'        => 'pending',
                'transitions' => [
                    'validate' => [
                        'description' => 'Validate the supplier and create its accounting account.',
                        'policies'    => ['can_create_accounting_account'],
                        'onbefore'    => 'onbeforeValidate',
                        'onafter'     => 'onafterValidate',
                        'status'      => 'validated'
                    ]
                ]
            ],
            'validated' => [
                'description' => 'Validated supplier ready for use.',
                'icon'        => 'check_circle',
                'transitions' => []
            ]
        ];
    }

    protected static function policyCanCreateAccountingAccount($self): array {
        $result = [];
        $self->read(['organization_id', 'code']);

        foreach($self as $id => $supplier) {
            if(!$supplier['organization_id']) {
                $result[$id]['missing_organization'] = 'An organization is required to validate the supplier.';
                continue;
            }

            $control_accounts = Account::search([
                    ['organization_id', '=', $supplier['organization_id']],
                    ['operation_assignment', '=', 'suppliers'],
                    ['is_control_account', '=', true]
                ])
                ->read(['code'])
                ->toArray();

            if(count($control_accounts) === 0) {
                $result[$id]['missing_control_account'] = 'A supplier control account is required to validate the supplier.';
                continue;
            }
            if(count($control_accounts) > 1) {
                $result[$id]['ambiguous_control_account'] = 'A single supplier control account is required to validate the supplier.';
                continue;
            }

            $control_account = reset($control_accounts);
            $code = $control_account['code'] . $supplier['code'];
            if(strlen($code) > 10) {
                $result[$id]['account_code_too_long'] = 'The generated supplier account code exceeds the supported length.';
                continue;
            }
            if(Account::search([
                ['organization_id', '=', $supplier['organization_id']],
                ['operation_assignment', '=', 'suppliers_supplier'],
                ['code', '=', $code]
            ])->count() > 0) {
                $result[$id]['account_code_conflict'] = 'The generated supplier account code is already in use.';
            }
        }

        return $result;
    }

    protected static function doCreateAccountingAccount($self): void {
        $self->read(['organization_id', 'name', 'code']);

        foreach($self as $id => $supplier) {
            $control_account = Account::search([
                    ['organization_id', '=', $supplier['organization_id']],
                    ['operation_assignment', '=', 'suppliers'],
                    ['is_control_account', '=', true]
                ])
                ->read(['accounts_chart_id', 'code', 'account_type'])
                ->first(true);

            $code = $control_account['code'] . $supplier['code'];
            if(Account::search([
                ['organization_id', '=', $supplier['organization_id']],
                ['operation_assignment', '=', 'suppliers_supplier'],
                ['code', '=', $code]
            ])->count() > 0) {
                continue;
            }

            Account::create([
                'accounts_chart_id'    => $control_account['accounts_chart_id'],
                'parent_account_id'    => $control_account['id'],
                'code'                 => $code,
                'description'          => $supplier['name'],
                'account_type'         => $control_account['account_type'],
                'is_control_account'   => false,
                'operation_assignment' => 'suppliers_supplier',
                'supplier_id'          => $id
            ]);
        }
    }

    protected static function onafterValidate($self): void {
        $self->update(['is_active' => true]);
    }

    protected static function onbeforeValidate($self): void {
        $self->do('create_accounting_account');
    }

    public function getUniques(): array {
        return [['identity_id']];
    }
}
