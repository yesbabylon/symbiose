<?php

use finance\accounting\Account;
use finance\accounting\AccountsChart;
use identity\Identity;
use identity\Organization;
use sale\customer\Customer;

$tests = [
    '0101' => [
        'description' => 'Validating a customer creates and links its individual accounting account.',
        'arrange'     => static function(): array {
            $suffix = str_replace('.', '', uniqid('', true));
            $organization = Organization::create([
                    'type_id'    => 3,
                    'legal_name' => "Customer validation organization {$suffix}"
                ])
                ->read(['id', 'identity_id'])
                ->first(true);
            $chart = AccountsChart::create([
                    'name'            => "Customer validation chart {$suffix}",
                    'organization_id' => $organization['id']
                ])
                ->read(['id'])
                ->first(true);
            $control_account = Account::create([
                    'accounts_chart_id'    => $chart['id'],
                    'code'                 => '400',
                    'description'          => 'Customers',
                    'account_type'         => 'current_asset',
                    'is_control_account'   => true,
                    'operation_assignment' => 'customers'
                ])
                ->read(['id'])
                ->first(true);
            $customer = Customer::create([
                    'type_id'         => 3,
                    'legal_name'      => "Customer validation {$suffix}",
                    'organization_id' => $organization['id']
                ])
                ->read(['id', 'identity_id', 'code', 'status', 'is_active'])
                ->first(true);

            return [
                'organization_id'          => $organization['id'],
                'organization_identity_id' => $organization['identity_id'],
                'chart_id'                 => $chart['id'],
                'control_account_id'       => $control_account['id'],
                'customer'                 => $customer
            ];
        },
        'act'         => static function(array $args): array {
            Customer::id($args['customer']['id'])->transition('validate');
            $args['validated_customer'] = Customer::id($args['customer']['id'])
                ->read(['status', 'is_active'])
                ->first(true);
            $args['account'] = Account::search([
                    ['organization_id', '=', $args['organization_id']],
                    ['customer_id', '=', $args['customer']['id']]
                ])
                ->read([
                    'accounts_chart_id',
                    'parent_account_id',
                    'code',
                    'operation_assignment',
                    'customer_id'
                ])
                ->first(true);

            return $args;
        },
        'assert'      => static function(array $args): bool {
            return $args['customer']['status'] === 'pending'
                && !$args['customer']['is_active']
                && $args['validated_customer']['status'] === 'validated'
                && $args['validated_customer']['is_active']
                && (int) $args['account']['accounts_chart_id'] === (int) $args['chart_id']
                && (int) $args['account']['parent_account_id'] === (int) $args['control_account_id']
                && $args['account']['code'] === '400'.$args['customer']['code']
                && $args['account']['operation_assignment'] === 'customers_customer'
                && (int) $args['account']['customer_id'] === (int) $args['customer']['id'];
        },
        'rollback'    => static function(array $args): void {
            if(!empty($args['account']['id'])) {
                Account::id($args['account']['id'])->delete(true);
            }
            Account::id($args['control_account_id'])->delete(true);
            AccountsChart::id($args['chart_id'])->delete(true);
            Identity::id($args['customer']['identity_id'])->update(['customer_id' => null]);
            Customer::id($args['customer']['id'])->delete(true);
            Identity::id($args['customer']['identity_id'])->delete(true);
            Identity::id($args['organization_identity_id'])->update(['organization_id' => null]);
            Organization::id($args['organization_id'])->delete(true);
            Identity::id($args['organization_identity_id'])->delete(true);
        }
    ]
];
