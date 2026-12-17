<?php

use finance\accounting\Account;
use finance\accounting\AccountsChart;
use identity\Identity;
use identity\Organization;
use purchase\supplier\Supplier;

$tests = [
    '0101' => [
        'description' => 'Validating a supplier creates and links its individual accounting account.',
        'arrange'     => static function(): array {
            $suffix = str_replace('.', '', uniqid('', true));
            $organization = Organization::create([
                    'type_id'    => 3,
                    'legal_name' => "Supplier validation organization {$suffix}"
                ])
                ->read(['id', 'identity_id'])
                ->first(true);
            $chart = AccountsChart::create([
                    'name'            => "Supplier validation chart {$suffix}",
                    'organization_id' => $organization['id']
                ])
                ->read(['id'])
                ->first(true);
            $control_account = Account::create([
                    'accounts_chart_id'    => $chart['id'],
                    'code'                 => '440',
                    'description'          => 'Suppliers',
                    'account_type'         => 'payable',
                    'is_control_account'   => true,
                    'operation_assignment' => 'suppliers'
                ])
                ->read(['id'])
                ->first(true);
            $supplier = Supplier::create([
                    'type_id'         => 3,
                    'legal_name'      => "Supplier validation {$suffix}",
                    'organization_id' => $organization['id']
                ])
                ->read(['id', 'identity_id', 'code', 'status', 'is_active'])
                ->first(true);

            return [
                'organization_id'          => $organization['id'],
                'organization_identity_id' => $organization['identity_id'],
                'chart_id'                 => $chart['id'],
                'control_account_id'       => $control_account['id'],
                'supplier'                 => $supplier
            ];
        },
        'act'         => static function(array $args): array {
            Supplier::id($args['supplier']['id'])->transition('validate');
            $args['validated_supplier'] = Supplier::id($args['supplier']['id'])
                ->read(['status', 'is_active'])
                ->first(true);
            $args['account'] = Account::search([
                    ['organization_id', '=', $args['organization_id']],
                    ['supplier_id', '=', $args['supplier']['id']]
                ])
                ->read([
                    'accounts_chart_id',
                    'parent_account_id',
                    'code',
                    'operation_assignment',
                    'supplier_id'
                ])
                ->first(true);

            return $args;
        },
        'assert'      => static function(array $args): bool {
            return $args['supplier']['status'] === 'pending'
                && !$args['supplier']['is_active']
                && $args['validated_supplier']['status'] === 'validated'
                && $args['validated_supplier']['is_active']
                && (int) $args['account']['accounts_chart_id'] === (int) $args['chart_id']
                && (int) $args['account']['parent_account_id'] === (int) $args['control_account_id']
                && $args['account']['code'] === '440'.$args['supplier']['code']
                && $args['account']['operation_assignment'] === 'suppliers_supplier'
                && (int) $args['account']['supplier_id'] === (int) $args['supplier']['id'];
        },
        'rollback'    => static function(array $args): void {
            if(!empty($args['account']['id'])) {
                Account::id($args['account']['id'])->delete(true);
            }
            Account::id($args['control_account_id'])->delete(true);
            AccountsChart::id($args['chart_id'])->delete(true);
            Identity::id($args['supplier']['identity_id'])->update(['supplier_id' => null]);
            Supplier::id($args['supplier']['id'])->delete(true);
            Identity::id($args['supplier']['identity_id'])->delete(true);
            Identity::id($args['organization_identity_id'])->update(['organization_id' => null]);
            Organization::id($args['organization_id'])->delete(true);
            Identity::id($args['organization_identity_id'])->delete(true);
        }
    ]
];
