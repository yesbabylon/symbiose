<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/
namespace sale\customer;

use finance\accounting\Account;
use identity\IdentityFacetAbstract;

class Customer extends IdentityFacetAbstract {

    public static function getName() {
        return 'Customer';
    }

    public static function getDescription() {
        return "A customer is a partner with whom the company carries out commercial sales operations.";
    }

    public static function getColumns() {

        return [

            'code' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'function'          => 'calcCode',
                'store'             => true,
                'description'       => 'Internal customer code.',
                'help'              => 'Code is assigned automatically and cannot be changed.',
                'readonly'          => true
            ],

            'rate_class_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\customer\RateClass',
                'description'       => "Rate class that applies to the customer.",
                'help'              => "The fare (rate) class allows for the automatic assignment of a price list or price calculation for the customer.",
                'default'           => 1,
                'readonly'          => true
            ],

            'customer_nature_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\customer\CustomerNature',
                'description'       => 'Nature of the customer (map with rate classes).',
                'onupdate'          => 'onupdateCustomerNatureId'
            ],

            'customer_type_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\customer\CustomerType',
                'description'       => "Customer type (maps to rate classes). Defaults to ‘individual’.",
                'help'              => "If partner is a customer, it can be assigned a customer type.",
                'default'           => 1,
                'onupdate'          => 'onupdateCustomerTypeId'
            ],

            'relationship' => [
                'type'              => 'string',
                'default'           => 'customer',
                'description'       => 'Force relationship to Customer.'
            ],

            'is_active' => [
                'type'              => 'boolean',
                'description'       => 'Whether the validated customer can be used.',
                'default'           => false
            ],

            'ref_account' => [
                'type'              => 'string',
                'description'       => 'Customer account number for external accounting software.',
                'readonly'          => true
            ],

            'receivables_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'sale\receivable\Receivable',
                'foreign_field'     => 'customer_id',
                'description'       => 'List receivables of the customer.'
            ],

            'sales_entries_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'sale\SaleEntry',
                'foreign_field'     => 'customer_id',
                'description'       => 'List sales entries of the customer.'
            ],

            'products_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'inventory\Product',
                'foreign_field'     => 'customer_id',
                'description'       => 'List products of the customer.'
            ],

            'softwares_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'inventory\Software',
                'foreign_field'     => 'customer_id',
                'description'       => 'List softwares of the customer.'
            ],

            'services_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'inventory\service\Service',
                'foreign_field'     => 'customer_id',
                'description'       => 'List services of the customer.'
            ],

            'subscriptions_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'sale\subscription\Subscription',
                'foreign_field'     => 'customer_id',
                'description'       => 'List subscriptions of the customer.'
            ],

            'invoices_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'sale\accounting\invoice\SaleInvoice',
                'foreign_field'     => 'customer_id',
                'description'       => 'List invoices of the customer.'
            ],

            'contacts_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'sale\customer\CustomerContact',
                'foreign_field'     => 'customer_id',
                'description'       => 'List contacts of the customer.'
            ],

            'customer_external_ref' => [
                'type'              => 'string',
                'description'       => 'External reference for the customer, if any.'
            ],

            'annual_revenue_target' => [
                'type'              => 'float',
                'usage'             => 'amount/money:2',
                'description'       => 'Expected annual revenue target for the customer.',
                'default'           => 0.0
            ],

            'status' => [
                'type'              => 'string',
                'description'       => 'Current validation status of the customer.',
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
                'description' => 'Create the accounting account linked to the customer.',
                'policies'    => ['can_create_accounting_account'],
                'function'    => 'doCreateAccountingAccount'
            ]
        ]);
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'can_create_accounting_account' => [
                'description' => 'Ensure the customer accounting account can be created.',
                'function'    => 'policyCanCreateAccountingAccount'
            ]
        ]);
    }

    public static function getWorkflow(): array {
        return [
            'pending' => [
                'description' => 'Customer awaiting validation.',
                'icon'        => 'pending',
                'transitions' => [
                    'validate' => [
                        'description' => 'Validate the customer and create its accounting account.',
                        'policies'    => ['can_create_accounting_account'],
                        'onbefore'    => 'onbeforeValidate',
                        'onafter'     => 'onafterValidate',
                        'status'      => 'validated'
                    ]
                ]
            ],
            'validated' => [
                'description' => 'Validated customer ready for use.',
                'icon'        => 'check_circle',
                'transitions' => []
            ]
        ];
    }

    protected static function policyCanCreateAccountingAccount($self): array {
        $result = [];
        $self->read(['organization_id', 'code']);

        foreach($self as $id => $customer) {
            if(!$customer['organization_id']) {
                $result[$id]['missing_organization'] = 'An organization is required to validate the customer.';
                continue;
            }

            $control_accounts = Account::search([
                    ['organization_id', '=', $customer['organization_id']],
                    ['operation_assignment', '=', 'customers'],
                    ['is_control_account', '=', true]
                ])
                ->read(['code'])
                ->toArray();

            if(count($control_accounts) === 0) {
                $result[$id]['missing_control_account'] = 'A customer control account is required to validate the customer.';
                continue;
            }
            if(count($control_accounts) > 1) {
                $result[$id]['ambiguous_control_account'] = 'A single customer control account is required to validate the customer.';
                continue;
            }

            $control_account = reset($control_accounts);
            $code = $control_account['code'] . $customer['code'];
            if(strlen($code) > 10) {
                $result[$id]['account_code_too_long'] = 'The generated customer account code exceeds the supported length.';
                continue;
            }
            if(Account::search([
                ['organization_id', '=', $customer['organization_id']],
                ['operation_assignment', '=', 'customers_customer'],
                ['code', '=', $code]
            ])->count() > 0) {
                $result[$id]['account_code_conflict'] = 'The generated customer account code is already in use.';
            }
        }

        return $result;
    }

    protected static function doCreateAccountingAccount($self): void {
        $self->read(['organization_id', 'name', 'code']);

        foreach($self as $id => $customer) {
            $control_account = Account::search([
                    ['organization_id', '=', $customer['organization_id']],
                    ['operation_assignment', '=', 'customers'],
                    ['is_control_account', '=', true]
                ])
                ->read(['accounts_chart_id', 'code', 'account_type'])
                ->first(true);

            $code = $control_account['code'] . $customer['code'];
            Account::create([
                'accounts_chart_id'    => $control_account['accounts_chart_id'],
                'parent_account_id'    => $control_account['id'],
                'code'                 => $code,
                'description'          => $customer['name'],
                'account_type'         => $control_account['account_type'],
                'is_control_account'   => false,
                'operation_assignment' => 'customers_customer',
                'customer_id'          => $id
            ]);
        }
    }

    protected static function onafterValidate($self): void {
        $self->update(['is_active' => true]);
    }

    protected static function onbeforeValidate($self): void {
        self::doCreateAccountingAccount($self);
    }

    public function getUniques(): array {
        return [['identity_id']];
    }

    protected static function onupdateCustomerNatureId($self) {
        $self->read(['customer_nature_id' => ['rate_class_id', 'customer_type_id']]);
        foreach($self as $id => $customer) {
            if($customer['customer_nature_id']) {
                self::id($id)->update([
                        'rate_class_id'     => $customer['customer_nature_id']['rate_class_id'],
                        'customer_type_id'  => $customer['customer_nature_id']['customer_type_id']
                    ]);
            }
        }
    }

    protected static function onupdateCustomerTypeId($self) {
        $self->read(['customer_type_id']);

        foreach($self as $id => $customer) {
            // #memo - there is a strict equivalence between identity type and customer type (the only distinction is in the presentation)
            self::id($id)->update(['type_id' => $customer['customer_type_id']]);
        }
    }

    public static function onchange($self, $event, $values) {
        $result = parent::onchange($self, $event, $values);
        if(isset($event['type_id'])) {
            $result['customer_type_id'] = CustomerType::id($event['type_id'])->read(['id', 'name'])->first(true);
        }
        return $result;
    }
}
