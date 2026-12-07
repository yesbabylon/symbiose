<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

use equal\orm\Model;

/**
 * Common accounting account schema shared by templates and organization accounts.
 */
abstract class AccountAbstract extends Model {

    public static function getName() {
        return 'Accounting Account';
    }

    public static function getDescription() {
        return 'An account holds information related to a financial account, including its code, classification and hierarchical position.';
    }

    public static function getColumns(): array {
        return [
            'name' => [
                'type'        => 'computed',
                'result_type' => 'string',
                'function'    => 'calcName',
                'description' => 'Display name combining the account code and description.',
                'multilang'   => true,
                'store'       => true,
                'instant'     => true,
                'readonly'    => true
            ],

            'code' => [
                'type'        => 'string',
                'usage'       => 'text/plain:10',
                'description' => 'Variable-length code identifying the account within its chart.',
                'required'    => true,
                'dependents'  => ['name', 'level', 'account_class', 'nature', 'account_nature']
            ],

            'description' => [
                'type'        => 'string',
                'description' => 'Short description of the account.',
                'dependents'  => ['name'],
                'multilang'   => true
            ],

            'level' => [
                'type'        => 'computed',
                'result_type' => 'integer',
                'description' => 'Depth represented by the account code in the chart.',
                'function'    => 'calcLevel',
                'store'       => true,
                'readonly'    => true
            ],

            'account_class' => [
                'type'        => 'computed',
                'result_type' => 'string',
                'usage'       => 'text/plain:2',
                'description' => 'Accounting class derived from the account code.',
                'selection'   => [
                    '00' => 'Linking and closing accounts',
                    '01' => 'Equity, provisions and long-term liabilities',
                    '02' => 'Fixed assets',
                    '03' => 'Inventories and work in progress',
                    '04' => 'Short-term receivables and payables',
                    '05' => 'Financial accounts',
                    '06' => 'Expenses',
                    '07' => 'Revenues'
                ],
                'function'    => 'calcAccountClass',
                'store'       => true,
                'readonly'    => true
            ],

            'nature' => [
                'type'        => 'computed',
                'result_type' => 'string',
                'selection'   => [
                    'B' => 'Balance Sheet',
                    'I' => 'Income Statement'
                ],
                'description' => 'Financial statement section derived from the account code.',
                'function'    => 'calcNature',
                'store'       => true,
                'readonly'    => true
            ],

            'account_nature' => [
                'type'        => 'computed',
                'result_type' => 'string',
                'selection'   => [
                    'asset',
                    'liability'
                ],
                'description' => 'Asset or liability nature derived from the account code.',
                'function'    => 'calcAccountNature',
                'store'       => true,
                'readonly'    => true
            ],

            'account_type' => [
                'type'        => 'string',
                'description' => 'Functional accounting category used for reporting.',
                'selection'   => [
                    'debt'            => 'Balance Sheet>Fixed assets>Debtor',
                    'bank'            => 'Balance Sheet>Fixed assets>Bank and liquidity',
                    'current_asset'   => 'Balance Sheet>Fixed assets>Current assets',
                    'fixed_asset'     => 'Balance Sheet>Fixed assets>Fixed asset',
                    'prepayment'      => 'Balance Sheet>Fixed assets>Prepayments',
                    'fixed_assets'    => 'Balance Sheet>Fixed assets>Fixed assets',
                    'payable'         => 'Balance Sheet>Liabilities>Payable',
                    'credit_card'     => 'Balance Sheet>Liabilities>Credit card',
                    'short_term_debt' => 'Balance Sheet>Liabilities>Short-term debts',
                    'fixed_liability' => 'Balance Sheet>Liabilities>Fixed liabilities',
                    'equity'          => 'Balance Sheet>Equity>Equity',
                    'profits_yearly'  => 'Balance Sheet>Equity>Profits for the current year',
                    'income'          => 'Income Statement>Income>Income',
                    'other_income'    => 'Income Statement>Income>Other income',
                    'expenses'        => 'Income Statement>Expenses>Expenses',
                    'amortization'    => 'Income Statement>Expenses>Amortization',
                    'cost_of_sale'    => 'Income Statement>Expenses>Cost of sales',
                    'off_balance'     => 'Other>Off balance sheet'
                ]
            ],

            'is_control_account' => [
                'type'        => 'boolean',
                'description' => 'Whether the account groups child accounts.',
                'help'        => 'Accounting entries can only be posted to non-control accounts.',
                'default'     => false
            ],

            'operation_assignment' => [
                'type'        => 'string',
                'description' => 'Stable functional role assigned to the account.',
                'help'        => 'Use this identifier to resolve the account required by a generic accounting operation.',
                'default'     => '',
                'selection'   => [
                    '',
                    'accrued_expenses',             // Expenses incurred but not yet recorded - used for PurchaseInvoice before a date range
                    'accrued_income',               // Income earned but not yet recorded
                    'adjustment_account',
                    'bank_current',
                    'bank_fees',
                    'bank_savings',
                    'bank_transfer',
                    'deferred_expenses',            // Recorded expenses attributable to future periods - used for PurchaseInvoice over a date range
                    'deferred_income',              // Recorded income attributable to future periods
                    'pending_creditor_import',
                    'pending_debtor_import',
                    'rounding_adjustment',
                    'suppliers',
                    'suppliers_supplier'            // single Supplier
                ]
            ],

            'is_visible' => [
                'type'        => 'boolean',
                'description' => 'Whether the account is visible to users.',
                'default'     => true
            ]
        ];
    }

    public function getUniques(): array {
        return [
            ['accounts_chart_id', 'code']
        ];
    }

    protected static function calcName($self, $lang): array {
        $result = [];
        $self->read(['code', 'description'], $lang);

        foreach($self as $id => $account) {
            if(empty($account['code'])) {
                continue;
            }
            $result[$id] = self::computeName($account['code'], $account['description'] ?? null);
        }

        return $result;
    }

    protected static function calcLevel($self): array {
        $result = [];
        $self->read(['code']);

        foreach($self as $id => $account) {
            if(isset($account['code'])) {
                $result[$id] = strlen((string) $account['code']);
            }
        }

        return $result;
    }

    protected static function calcAccountClass($self): array {
        $result = [];
        $self->read(['code']);

        foreach($self as $id => $account) {
            if(!empty($account['code'])) {
                $result[$id] = self::computeAccountClass($account['code']);
            }
        }

        return $result;
    }

    protected static function calcNature($self): array {
        $result = [];
        $self->read(['code']);

        foreach($self as $id => $account) {
            if(!empty($account['code'])) {
                $result[$id] = self::computeNature($account['code']);
            }
        }

        return $result;
    }

    protected static function calcAccountNature($self): array {
        $result = [];
        $self->read(['code']);

        foreach($self as $id => $account) {
            if(!empty($account['code'])) {
                $result[$id] = self::computeAccountNature($account['code']);
            }
        }

        return $result;
    }

    public static function onchange($event, $values): array {
        $result = [];

        if(isset($event['code'])) {
            $result['level'] = strlen((string) $event['code']);
            $result['account_class'] = self::computeAccountClass($event['code']);
            $result['nature'] = self::computeNature($event['code']);
            $result['account_nature'] = self::computeAccountNature($event['code']);
        }

        if(isset($event['code']) || array_key_exists('description', $event)) {
            $code = $event['code'] ?? $values['code'] ?? '';
            $description = $event['description'] ?? $values['description'] ?? null;
            $result['name'] = self::computeName($code, $description);
        }

        return $result;
    }

    private static function computeName(string $code, ?string $description): string {
        $name = $code;
        if($description !== null && $description !== '') {
            $name .= ' - ' . $description;
        }
        return $name;
    }

    private static function computeAccountClass(string $code): ?string {
        if($code === '') {
            return null;
        }
        return str_pad(substr($code, 0, 1), 2, '0', STR_PAD_LEFT);
    }

    private static function computeNature(string $code): ?string {
        if($code === '') {
            return null;
        }
        return ((int) substr($code, 0, 1) < 6) ? 'B' : 'I';
    }

    private static function computeAccountNature(string $code): ?string {
        if($code === '') {
            return null;
        }

        $one_digit = (int) substr($code, 0, 1);
        $two_digits = (int) substr($code, 0, 2);

        if(in_array($one_digit, [2, 3, 5], true) || ($two_digits >= 40 && $two_digits <= 41)) {
            return 'asset';
        }
        if($one_digit === 1 || ($two_digits >= 44 && $two_digits <= 47)) {
            return 'liability';
        }

        return null;
    }
}
