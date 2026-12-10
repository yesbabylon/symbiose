<?php

use finance\accounting\Account;
use finance\accounting\AccountingEntry;
use finance\accounting\AccountingEntryLine;
use finance\accounting\AccountsChart;
use finance\accounting\Journal;
use identity\Identity;
use identity\Organization;
use purchase\supplier\Supplier;
use sale\customer\Customer;

$tests = [
    '0101' => [
        'description' => 'Project account supplier and customer links onto immutable accounting entry lines.',
        'arrange'     => static function(): array {
            $suffix = str_replace('.', '', uniqid('', true));
            $organization = Organization::search()
                ->read(['id'])
                ->first(true);
            if(!$organization) {
                throw new RuntimeException('An organization is required to run the account party link test.');
            }

            $other_organization = Organization::create([
                    'type_id'    => 3,
                    'legal_name' => "Account party organization {$suffix}"
                ])
                ->read(['id', 'identity_id'])
                ->first(true);

            $create_party = static function(string $party_class, int $organization_id, string $label) use ($suffix): array {
                $identity = Identity::create([
                        'type_id'             => 3,
                        'legal_name'          => "{$label} {$suffix}",
                        'registration_number' => "party-{$label}-{$suffix}"
                    ])
                    ->read(['id'])
                    ->first(true);
                $party = $party_class::create([
                        'identity_id'     => $identity['id'],
                        'organization_id' => $organization_id
                    ])
                    ->read(['id'])
                    ->first(true);

                return [
                    'identity_id' => $identity['id'],
                    'party_id'    => $party['id']
                ];
            };

            $supplier = $create_party(Supplier::class, $organization['id'], 'Supplier');
            $customer = $create_party(Customer::class, $organization['id'], 'Customer');
            $other_supplier = $create_party(Supplier::class, $other_organization['id'], 'OtherSupplier');

            $chart = AccountsChart::create([
                    'name'            => "Account party chart {$suffix}",
                    'organization_id' => $organization['id']
                ])
                ->read(['id'])
                ->first(true);

            $accounts = [];
            foreach([
                'supplier' => '4400001',
                'customer' => '4000001',
                'general'  => '6000001',
                'double'   => '4990001',
                'foreign'  => '4990002'
            ] as $key => $code) {
                $account = Account::create([
                        'accounts_chart_id' => $chart['id'],
                        'code'              => $code,
                        'description'       => "Account party {$key} {$suffix}",
                        'account_type'      => $key === 'supplier' ? 'payable' : 'current_asset'
                    ])
                    ->read(['id'])
                    ->first(true);
                $accounts[$key] = $account['id'];
            }

            $journal = Journal::create([
                    'code'            => 'PTY'.substr($suffix, -5),
                    'mnemo'           => 'PTY',
                    'description'     => 'Account party test journal',
                    'journal_type'    => 'MISC',
                    'organization_id' => $organization['id']
                ])
                ->read(['id'])
                ->first(true);

            return [
                'organization_id'       => $organization['id'],
                'other_organization_id' => $other_organization['id'],
                'other_identity_id'     => $other_organization['identity_id'],
                'supplier'              => $supplier,
                'customer'              => $customer,
                'other_supplier'        => $other_supplier,
                'chart_id'              => $chart['id'],
                'account_ids'           => $accounts,
                'journal_id'            => $journal['id']
            ];
        },
        'act'         => static function(array $args): array {
            Account::id($args['account_ids']['supplier'])
                ->update(['supplier_id' => $args['supplier']['party_id']]);
            Account::id($args['account_ids']['customer'])
                ->update(['customer_id' => $args['customer']['party_id']]);

            $args['double_link_rejected'] = false;
            try {
                Account::id($args['account_ids']['double'])->update([
                    'supplier_id' => $args['supplier']['party_id'],
                    'customer_id' => $args['customer']['party_id']
                ]);
            }
            catch(Throwable $throwable) {
                $args['double_link_rejected'] = true;
            }

            $args['foreign_party_rejected'] = false;
            try {
                Account::id($args['account_ids']['foreign'])
                    ->update(['supplier_id' => $args['other_supplier']['party_id']]);
            }
            catch(Throwable $throwable) {
                $args['foreign_party_rejected'] = true;
            }

            $entry = AccountingEntry::create([
                    'journal_id' => $args['journal_id'],
                    'status'     => 'pending'
                ])
                ->read(['id'])
                ->first(true);
            $args['entry_id'] = $entry['id'];

            $line_values = [
                'supplier' => ['debit' => 10.0, 'credit' => 0.0],
                'customer' => ['debit' => 0.0, 'credit' => 10.0],
                'general'  => ['debit' => 5.0, 'credit' => 0.0]
            ];
            $args['line_ids'] = [];
            foreach($line_values as $key => $amounts) {
                $line = AccountingEntryLine::create([
                        'name'                => "Account party {$key}",
                        'accounting_entry_id' => $entry['id'],
                        'account_id'          => $args['account_ids'][$key],
                        'debit'               => $amounts['debit'],
                        'credit'              => $amounts['credit']
                    ])
                    ->read(['id'])
                    ->first(true);
                $args['line_ids'][$key] = $line['id'];
            }

            $args['party_change_rejected'] = false;
            try {
                Account::id($args['account_ids']['supplier'])
                    ->update(['supplier_id' => null]);
            }
            catch(Throwable $throwable) {
                $args['party_change_rejected'] = true;
            }

            $args['lines'] = [];
            foreach($args['line_ids'] as $key => $line_id) {
                $args['lines'][$key] = AccountingEntryLine::id($line_id)
                    ->read(['organization_id', 'supplier_id', 'customer_id', 'debit', 'credit'])
                    ->first(true);
            }
            $args['supplier_account'] = Account::id($args['account_ids']['supplier'])
                ->read(['supplier_id', 'customer_id'])
                ->first(true);

            return $args;
        },
        'assert'      => static function(array $args): bool {
            $supplier_line = $args['lines']['supplier'];
            $customer_line = $args['lines']['customer'];
            $general_line = $args['lines']['general'];

            return $args['double_link_rejected']
                && $args['foreign_party_rejected']
                && $args['party_change_rejected']
                && (int) $supplier_line['organization_id'] === (int) $args['organization_id']
                && (int) $supplier_line['supplier_id'] === (int) $args['supplier']['party_id']
                && empty($supplier_line['customer_id'])
                && (float) $supplier_line['debit'] === 10.0
                && (float) $supplier_line['credit'] === 0.0
                && (int) $customer_line['organization_id'] === (int) $args['organization_id']
                && (int) $customer_line['customer_id'] === (int) $args['customer']['party_id']
                && empty($customer_line['supplier_id'])
                && (float) $customer_line['debit'] === 0.0
                && (float) $customer_line['credit'] === 10.0
                && (int) $general_line['organization_id'] === (int) $args['organization_id']
                && empty($general_line['supplier_id'])
                && empty($general_line['customer_id'])
                && (float) $general_line['debit'] === 5.0
                && (float) $general_line['credit'] === 0.0
                && (int) $args['supplier_account']['supplier_id'] === (int) $args['supplier']['party_id']
                && empty($args['supplier_account']['customer_id']);
        },
        'rollback'    => static function(array $args): void {
            AccountingEntryLine::ids(array_values($args['line_ids'] ?? []))->delete(true);
            if(!empty($args['entry_id'])) {
                AccountingEntry::id($args['entry_id'])->delete(true);
            }
            Account::ids(array_values($args['account_ids']))->delete(true);
            Journal::id($args['journal_id'])->delete(true);
            AccountsChart::id($args['chart_id'])->delete(true);

            foreach([
                [Supplier::class, $args['supplier']],
                [Customer::class, $args['customer']],
                [Supplier::class, $args['other_supplier']]
            ] as [$party_class, $party]) {
                Identity::id($party['identity_id'])->update([
                    'supplier_id' => null,
                    'customer_id' => null
                ]);
                $party_class::id($party['party_id'])->delete(true);
                Identity::id($party['identity_id'])->delete(true);
            }

            Identity::id($args['other_identity_id'])->update(['organization_id' => null]);
            Organization::id($args['other_organization_id'])->delete(true);
            Identity::id($args['other_identity_id'])->delete(true);
        }
    ]
];
