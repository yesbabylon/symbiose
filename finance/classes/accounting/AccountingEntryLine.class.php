<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2021
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/
namespace finance\accounting;
use equal\orm\Model;

class AccountingEntryLine extends Model {

    public static function getName() {
        return "Accounting entry line";
    }

    public static function getDescription() {
        return "Accounting entries lines map invoices lines into records of financial transactions in the accounting books.";
    }

    public static function getColumns() {
        return [

            'name' => [
                'type'              => 'string',
                'description'       => 'Label for identifying the entry.',
            ],

            'accounting_entry_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'finance\accounting\AccountingEntry',
                'description'       => "Accounting entry the line relates to.",
                'required'          => true,
                'ondelete'          => 'cascade'
            ],

            'account_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'finance\accounting\Account',
                'description'       => "Accounting account the entry relates to.",
                'required'          => true,
                'ondelete'          => 'null',
                'domain'            => [
                    ['organization_id', '<>', null],
                    ['is_control_account', '=', false]
                ],
                'dependents'       => ['journal_id', 'organization_id', 'supplier_id', 'customer_id']
            ],

            'organization_id' => [
                'type'           => 'computed',
                'result_type'    => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Organization inherited from the accounting account.',
                'relation'       => ['account_id' => 'organization_id'],
                'store'          => true,
                'instant'        => true,
                'readonly'       => true
            ],

            'supplier_id' => [
                'type'           => 'computed',
                'result_type'    => 'many2one',
                'foreign_object' => 'purchase\supplier\Supplier',
                'description'    => 'Supplier inherited from the accounting account, if any.',
                'relation'       => ['account_id' => 'supplier_id'],
                'domain'         => ['organization_id', '=', 'object.organization_id'],
                'store'          => true,
                'instant'        => true,
                'readonly'       => true
            ],

            'customer_id' => [
                'type'           => 'computed',
                'result_type'    => 'many2one',
                'foreign_object' => 'sale\customer\Customer',
                'description'    => 'Customer inherited from the accounting account, if any.',
                'relation'       => ['account_id' => 'customer_id'],
                'domain'         => ['organization_id', '=', 'object.organization_id'],
                'store'          => true,
                'instant'        => true,
                'readonly'       => true
            ],

            'journal_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'finance\accounting\Journal',
                'description'       => "Accounting journal the entry relates to.",
                'relation'          => ['accounting_entry_id' => 'journal_id'],
                'store'             => true
            ],

            'debit' => [
                'type'              => 'float',
                'usage'             => 'amount/money:4',
                'description'       => 'Amount to be debited on the account.',
                'default'           => 0.0,
                'dependents'        => ['accounting_entry_id' => 'debit']
            ],

            'credit' => [
                'type'              => 'float',
                'usage'             => 'amount/money:4',
                'description'       => 'Amount to be credited on the account.',
                'default'           => 0.0,
                'dependents'        => ['accounting_entry_id' => 'credit']
            ],

            'analytic_allocations_ids' => [
                'type'              => 'one2many',
                'foreign_object'    => 'finance\accounting\analytic\AnalyticAllocation',
                'foreign_field'     => 'accounting_entry_line_id',
                'description'       => 'Analytic allocations attached to the accounting entry line.',
                'ondetach'          => 'delete'
            ]
        ];
    }

    public function getIndexes(): array {
        return array_merge(parent::getIndexes(), [
            ['organization_id', 'supplier_id'],
            ['organization_id', 'customer_id']
        ]);
    }

}
