<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

use purchase\supplier\Supplier;
use sale\customer\Customer;

class Account extends AccountAbstract {

    public static function getModelTable(): string {
        return 'finance_accounting_account';
    }

    public static function getColumns(): array {
        return [
            'organization_id' => [
                'type'           => 'computed',
                'result_type'    => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Organization inherited from the account chart.',
                'relation'       => ['accounts_chart_id' => 'organization_id'],
                'store'          => true,
                'instant'        => true,
                'readonly'       => true
            ],

            'supplier_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'purchase\supplier\Supplier',
                'description'    => 'Supplier represented by this individual account, if any.',
                'domain'         => ['organization_id', '=', 'object.organization_id']
            ],

            'customer_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'sale\customer\Customer',
                'description'    => 'Customer represented by this individual account, if any.',
                'domain'         => ['organization_id', '=', 'object.organization_id']
            ],

            'parent_account_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\Account',
                'description'    => 'Nearest parent account in the chart hierarchy.',
                'domain'         => ['accounts_chart_id', '=', 'object.accounts_chart_id'],
                'ondelete'       => 'null'
            ],

            'children_accounts_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\Account',
                'foreign_field'  => 'parent_account_id',
                'description'    => 'Direct child accounts in the chart hierarchy.'
            ],

            'accounts_chart_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AccountsChart',
                'description'    => 'Chart of accounts containing the account.',
                'domain'         => ['organization_id', '<>', null],
                'dependents'     => ['organization_id'],
                'required'       => true,
                'ondelete'       => 'cascade'
            ]
        ];
    }

    public function getIndexes(): array {
        return array_merge(parent::getIndexes(), [
            ['organization_id', 'supplier_id'],
            ['organization_id', 'customer_id']
        ]);
    }

    public static function getConstraints(): array {
        return array_merge(parent::getConstraints(), [
            'supplier_id' => [
                'mutually_exclusive_party' => [
                    'message'  => 'An account cannot represent both a supplier and a customer.',
                    'function' => static function($supplier_id, $values): bool {
                        return empty($supplier_id) || empty($values['customer_id']);
                    }
                ],
                'invalid_party_organization' => [
                    'message'  => 'The supplier must belong to the account organization.',
                    'function' => static function($supplier_id, $values): bool {
                        return self::partyBelongsToAccountOrganization(Supplier::class, $supplier_id, $values);
                    }
                ]
            ],
            'customer_id' => [
                'mutually_exclusive_party' => [
                    'message'  => 'An account cannot represent both a supplier and a customer.',
                    'function' => static function($customer_id, $values): bool {
                        return empty($customer_id) || empty($values['supplier_id']);
                    }
                ],
                'invalid_party_organization' => [
                    'message'  => 'The customer must belong to the account organization.',
                    'function' => static function($customer_id, $values): bool {
                        return self::partyBelongsToAccountOrganization(Customer::class, $customer_id, $values);
                    }
                ]
            ]
        ]);
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'valid_party_links' => [
                'description' => 'Ensure the account represents at most one party from its organization.',
                'function'    => 'policyValidPartyLinks'
            ],
            'party_links_editable' => [
                'description' => 'Ensure party links are not changed after the account has been used.',
                'function'    => 'policyPartyLinksEditable'
            ]
        ]);
    }

    public static function getOperationPolicies(): array {
        return array_replace_recursive(parent::getOperationPolicies(), [
            EQ_R_UPDATE => [
                'supplier_id' => ['valid_party_links', 'party_links_editable'],
                'customer_id' => ['valid_party_links', 'party_links_editable']
            ]
        ]);
    }

    protected static function policyValidPartyLinks($self, $values): array {
        $result = [];
        $self->read(['organization_id', 'supplier_id', 'customer_id']);

        foreach($self as $id => $account) {
            $supplier_id = array_key_exists('supplier_id', $values)
                ? $values['supplier_id']
                : $account['supplier_id'];
            $customer_id = array_key_exists('customer_id', $values)
                ? $values['customer_id']
                : $account['customer_id'];

            if($supplier_id && $customer_id) {
                $result[$id]['mutually_exclusive_party'] = 'An account cannot represent both a supplier and a customer.';
                continue;
            }

            if($supplier_id && !self::partyBelongsToOrganization(Supplier::class, $supplier_id, $account['organization_id'])) {
                $result[$id]['invalid_party_organization'] = 'The supplier must belong to the account organization.';
            }
            elseif($customer_id && !self::partyBelongsToOrganization(Customer::class, $customer_id, $account['organization_id'])) {
                $result[$id]['invalid_party_organization'] = 'The customer must belong to the account organization.';
            }
        }

        return $result;
    }

    protected static function policyPartyLinksEditable($self, $values): array {
        $result = [];
        $self->read(['supplier_id', 'customer_id']);

        foreach($self as $id => $account) {
            $supplier_changed = array_key_exists('supplier_id', $values)
                && (int) ($values['supplier_id'] ?? 0) !== (int) ($account['supplier_id'] ?? 0);
            $customer_changed = array_key_exists('customer_id', $values)
                && (int) ($values['customer_id'] ?? 0) !== (int) ($account['customer_id'] ?? 0);

            if(!$supplier_changed && !$customer_changed) {
                continue;
            }

            if(AccountingEntryLine::search([['account_id', '=', $id]])->count() > 0) {
                $result[$id]['account_party_locked'] = 'Party links cannot be changed after the account has been used.';
            }
        }

        return $result;
    }

    private static function partyBelongsToAccountOrganization(string $party_class, $party_id, array $values): bool {
        if(empty($party_id)) {
            return true;
        }

        $organization_id = $values['organization_id'] ?? null;
        if(!$organization_id && !empty($values['accounts_chart_id'])) {
            $chart = AccountsChart::id($values['accounts_chart_id'])
                ->read(['organization_id'])
                ->first();
            $organization_id = $chart['organization_id'] ?? null;
        }

        return !$organization_id || self::partyBelongsToOrganization($party_class, $party_id, $organization_id);
    }

    private static function partyBelongsToOrganization(string $party_class, $party_id, $organization_id): bool {
        if(empty($party_id)) {
            return true;
        }
        if(empty($organization_id)) {
            return false;
        }

        $party = $party_class::id($party_id)
            ->read(['organization_id'])
            ->first();

        return $party
            && (int) $party['organization_id'] === (int) $organization_id;
    }
}
