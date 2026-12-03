<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/
namespace sale\receivable;

use core\setting\Setting;
use equal\orm\Model;
use sale\accounting\invoice\SaleInvoice;
use sale\accounting\invoice\SaleInvoiceLine;
use sale\accounting\invoice\SaleInvoiceLineGroup;
use sale\serviceaccount\ServiceAccount;
use sale\serviceaccount\ServiceAccountEntry;
use sale\subscription\Subscription;
use sale\subscription\SubscriptionEntry;
use sale\SaleEntry;

class Receivable extends Model {

    public static function getDescription() {
        return 'A Sale Receivable represent a good or a service that has been sold to a Customer, and whose amount must be received.';
    }

    public static function getColumns() {

        return [
            'name' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'description'       => 'Default label of the line, based on product.',
                'function'          => 'calcName',
                'store'             => true,
                'readonly'          => true
            ],

            'description' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'usage'             => 'text/plain',
                'description'       => 'Description of the receivable.',
                'function'          => 'calcDescription',
                'store'             => true,
                'readonly'          => true
            ],

            'receivables_queue_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\receivable\ReceivablesQueue',
                'description'       => 'The parent Queue the receivable is attached to.',
                'required'          => true,
                'domain'            => ['customer_id', '=', 'object.customer_id']
            ],

            'date' => [
                'type'              => 'datetime',
                'description'       => 'Creation date of the receivable.',
                'help'              => 'Not all sale entries are synchronous, and a receivable might have a distinct date (i.e. subscription).',
                'readonly'          => true
            ],

            'billing_mode' => [
                'type'          => 'string',
                'selection'     => [
                    'invoice',
                    'service_account'
                ],
                'description'   => 'Billing method applicable to the entry.',
                'default'       => 'invoice'
            ],

            'origin_object_class' => [
                'type'              => 'string',
                'description'       => 'Entity class that the Receivable originates from.',
                'help'              => 'Sale entries can to extended by other classes to enrich logic behavior. This field is used to store the class name of the object. Selection is provided as a memo but is non-exhaustive.',
                'default'           => 'sale\SaleEntry',
                'dependents'        => ['name', 'employee_id'],
                'selection'         => [
                    'sale\SaleEntry',
                    'timetrack\TimeEntry',
                    'sale\subscription\SubscriptionEntry'
                ]
            ],

            'origin_object_id' => [
                'type'              => 'integer',
                'description'       => 'Object identifier, as a complement to `origin_object_class`.',
                'help'              => 'Together origin_object_class and origin_object_id reference the accounting document the entry is linked to.',
                'dependents'        => ['name', 'description', 'employee_id', 'product_id', 'price_id', 'unit_price', 'vat_rate', 'qty', 'discount', 'total', 'price'],
                'required'          => true,
                'readonly'          => true
            ],

            'sale_entry_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'sale\SaleEntry',
                'relation'          => ['origin_object_id'],
                'readonly'          => true,
                'domain'            => ['model', '=', 'sale\SaleEntry'],
                'visible'           => ['origin_object_class', '=', 'sale\SaleEntry']
            ],

            'time_entry_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'timetrack\TimeEntry',
                'relation'          => ['origin_object_id'],
                'readonly'          => true,
                'domain'            => ['model', '=', 'timetrack\TimeEntry'],
                'visible'           => ['origin_object_class', '=', 'timetrack\TimeEntry']
            ],

            'subscription_entry_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'sale\subscription\SubscriptionEntry',
                'relation'          => ['origin_object_id'],
                'readonly'          => true,
                'domain'            => ['model', '=', 'sale\subscription\SubscriptionEntry'],
                'visible'           => ['origin_object_class', '=', 'sale\subscription\SubscriptionEntry']
            ],

            'invoice_group' => [
                'type'              => 'string',
                'description'       => 'Custom name to group sales on invoices (optional).',
            ],

            'customer_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'sale\customer\Customer',
                'description'       => 'The Customer to who refers the item.',
                'function'          => 'calcCustomerId',
                'store'             => true,
                'readonly'          => true
            ],

            'employee_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'hr\employee\Employee',
                'description'       => 'Employee who performed the work.',
                'function'          => 'calcEmployeeId',
                'store'             => true,
                'readonly'          => true
            ],

            'product_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'sale\catalog\Product',
                'description'       => 'The product (SKU) the receivable relates to.',
                'function'          => 'calcProductId',
                'store'             => true,
                'readonly'          => true
            ],

            'price_id' => [
                'type'              => 'computed',
                'result_type'       => 'many2one',
                'foreign_object'    => 'sale\price\Price',
                'description'       => 'The price the receivable relates to.',
                'function'          => 'calcPriceId',
                'store'             => true,
                'readonly'          => true
            ],

            'unit_price' => [
                'type'              => 'computed',
                'result_type'       => 'float',
                'usage'             => 'amount/money:4',
                'description'       => 'Unit price of the product related to the receivable.',
                'function'          => 'calcUnitPrice',
                'store'             => true,
                'dependents'        => ['total', 'price'],
                'readonly'          => true
            ],

            'vat_rate' => [
                'type'              => 'computed',
                'result_type'       => 'float',
                'usage'             => 'amount/rate',
                'description'       => 'VAT rate to be applied.',
                'function'          => 'calcVatRate',
                'store'             => true,
                'dependents'        => ['price'],
                'readonly'          => true
            ],

            'qty' => [
                'type'              => 'computed',
                'result_type'       => 'float',
                'description'       => 'Quantity of product.',
                'function'          => 'calcQty',
                'store'             => true,
                'dependents'        => ['total', 'price'],
                'readonly'          => true
            ],

            'discount' => [
                'type'              => 'computed',
                'result_type'       => 'float',
                'usage'             => 'amount/rate',
                'description'       => 'Total amount of discount to apply, if any.',
                'function'          => 'calcDiscount',
                'store'             => true,
                'dependents'        => ['total', 'price'],
                'readonly'          => true
            ],

            'total' => [
                'type'              => 'computed',
                'result_type'       => 'float',
                'usage'             => 'amount/money:4',
                'description'       => 'Total tax-excluded price of the receivable.',
                'function'          => 'calcTotal',
                'store'             => true,
                'readonly'          => true
            ],

            'price' => [
                'type'              => 'computed',
                'result_type'       => 'float',
                'usage'             => 'amount/money:2',
                'description'       => 'Final tax-included price of the receivable.',
                'function'          => 'calcPrice',
                'store'             => true,
                'readonly'          => true
            ],

            'invoice_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\accounting\invoice\SaleInvoice',
                'description'       => 'Invoice on which the receivable has been accounted.',
                'ondelete'          => 'null'
            ],

            'invoice_status' => [
                'type'              => 'computed',
                'result_type'       => 'string',
                'relation'          => ['invoice_id' => 'status'],
                'store'             => false
            ],

            // receivable is either linked to an invoice line or to a service account entry

            'invoice_line_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\accounting\invoice\SaleInvoiceLine',
                'description'       => 'The invoice line that has been generated based on the item.',
                'ondelete'          => 'null'
            ],

            'service_account_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\serviceaccount\ServiceAccount',
                'description'       => 'Service Account on which the receivable has been accounted.',
                'ondelete'          => 'null'
            ],

            'service_account_entry_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'sale\serviceaccount\ServiceAccountEntry',
                'description'       => 'The SA entry that has been generated based on the item.',
                'ondelete'          => 'null'
            ],

            'status' => [
                'type'              => 'string',
                'description'       => 'Status of the receivable (open, settled or cancelled).',
                'selection'         => [
                    'open',
                    'settled',
                    'cancelled'
                ],
                'default'           => 'open'
            ]

        ];
    }

    public static function getActions() {
        return array_merge(parent::getActions(), [
            'post_invoice' => [
                'description' => 'Create invoice lines from open receivables.',
                'help'        => 'Uses the provided proforma invoice when possible, otherwise creates or reuses a customer proforma.',
                'policies'    => [],
                'function'    => 'doPostInvoice'
            ],
            'post_service_account' => [
                'description' => 'Create service account entries from open receivables.',
                'help'        => 'Uses the provided service account when possible, otherwise uses the unique active service account of the customer.',
                'policies'    => ['can_post_service_account'],
                'function'    => 'doPostServiceAccount'
            ],
            'unpost_invoice' => [
                'description' => 'Remove receivables from their proforma invoices.',
                'help'        => 'Deletes the related invoice lines and sets the receivables back to open.',
                'policies'    => ['can_unpost_invoice'],
                'function'    => 'doUnpostInvoice'
            ]

        ]);
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'can_post_service_account' => [
                'description' => 'Check whether receivables can be posted to a service account.',
                'function'    => 'policyCanPostServiceAccount'
            ],
            'can_unpost_invoice' => [
                'description' => 'Check whether receivables can be removed from their invoices.',
                'function'    => 'policyCanUnpostInvoice'
            ]
        ]);
    }

    protected static function policyCanPostServiceAccount($self): array {
        $result = [];

        $self->read([
            'status',
            'origin_object_class',
            'customer_id',
            'service_account_entry_id' => ['id', 'receivable_id'],
            'time_entry_id' => [
                'id',
                'billed_duration',
                'product_id' => [
                    'product_model_id' => ['type']
                ]
            ],
            'sale_entry_id' => [
                'product_id' => [
                    'product_model_id' => ['type']
                ]
            ],
            'subscription_entry_id' => [
                'id',
                'product_id' => [
                    'product_model_id' => ['type']
                ]
            ]
        ]);

        foreach($self as $id => $receivable) {
            if(!empty($receivable['service_account_entry_id']['id'])) {
                if((int) ($receivable['service_account_entry_id']['receivable_id'] ?? 0) !== (int) $id) {
                    $result[$id] = [
                        'service_account_entry_mismatch' => 'The receivable and service account entry relations are not symmetric.'
                    ];
                }
                continue;
            }
            if($receivable['status'] !== 'open') {
                $result[$id] = [
                    'receivable_not_open' => 'Only open receivables can be posted to a service account.'
                ];
            }
            /*
            elseif(!in_array($receivable['origin_object_class'], ['timetrack\\TimeEntry', 'sale\\subscription\\SubscriptionEntry'], true)) {
                $result[$id] = [
                    'non_supported_origin_class' => 'The receivable origin class is not supported for service account posting.'
                ];
            }
            */
            elseif(
                (
                    $receivable['time_entry_id']['product_id']['product_model_id']['type']
                    ?? $receivable['subscription_entry_id']['product_id']['product_model_id']['type']
                    ?? $receivable['sale_entry_id']['product_id']['product_model_id']['type']
                    ?? null
                ) !== 'service'
            ) {
                $result[$id] = [
                    'product_model_not_service' => 'Only receivables for service products can be posted to a service account.'
                ];
            }
            elseif(!$receivable['customer_id']) {
                $result[$id] = [
                    'missing_customer' => 'The receivable is not linked to a customer.'
                ];
            }
            elseif($receivable['origin_object_class'] === 'timetrack\\TimeEntry' && !isset($receivable['time_entry_id']['billed_duration'])) {
                $result[$id] = [
                    'receivable_has_no_billable_duration' => 'The receivable has no billable duration.'
                ];
            }
        }

        return $result;
    }

    protected static function policyCanUnpostInvoice($self): array {
        $result = [];

        $self->read([
            'status',
            'invoice_id' => ['id', 'status'],
            'invoice_line_id' => ['id', 'invoice_id', 'receivable_id']
        ]);

        foreach($self as $id => $receivable) {
            if($receivable['status'] !== 'settled') {
                $result[$id] = [
                    'receivable_not_settled' => 'Only settled receivables can be removed from an invoice.'
                ];
            }
            elseif(!isset($receivable['invoice_id']['id'])) {
                $result[$id] = [
                    'missing_invoice' => 'The receivable is not linked to an invoice.'
                ];
            }
            elseif($receivable['invoice_id']['status'] !== 'proforma') {
                $result[$id] = [
                    'invoice_not_proforma' => 'The receivable can only be removed from a proforma invoice.'
                ];
            }
            elseif(!isset($receivable['invoice_line_id']['id'])) {
                $result[$id] = [
                    'missing_invoice_line' => 'The receivable is not linked to an invoice line.'
                ];
            }
            elseif(
                $receivable['invoice_line_id']['invoice_id'] !== $receivable['invoice_id']['id']
                || $receivable['invoice_line_id']['receivable_id'] !== $id
            ) {
                $result[$id] = [
                    'invoice_line_mismatch' => 'The invoice line does not match the receivable.'
                ];
            }
        }

        return $result;
    }

    protected static function doPostInvoice($self, $values) {

        if(isset($values['invoice_id']) && $values['invoice_id'] > 0) {
            $defaultInvoice = SaleInvoice::id($values['invoice_id'])
                ->read(['id', 'customer_id'])
                ->first();
            if(!$defaultInvoice) {
                throw new \Exception('unknown_invoice', EQ_ERROR_UNKNOWN_OBJECT);
            }
        }

        $self->read([
                'id',
                'name',
                'date',
                'description',
                'invoice_group',
                'customer_id',
                'product_id' => ['id', 'name', 'description'],
                'price_id',
                'unit_price',
                'vat_rate',
                'qty',
                'discount'
            ]);

        foreach($self as $id => $receivable) {
            $invoice = null;
            if(isset($defaultInvoice) && $receivable['customer_id'] === $defaultInvoice['customer_id']) {
                $invoice = $defaultInvoice;
            }
            else {
                $invoice = SaleInvoice::search([
                        ['customer_id', '=', $receivable['customer_id']],
                        ['status', '=', 'proforma']
                    ])
                    ->first();

                if(!isset($invoice)) {
                    $invoice = SaleInvoice::create([
                            'customer_id' => $receivable['customer_id']
                        ])
                        ->first();
                }
            }

            $invoice_line_group_name = 'Additional Services (' . date('Y-m-d') . ')';

            if(isset($receivable['invoice_group'])) {
                $invoice_line_group_name = $receivable['invoice_group'];
            }

            if(!empty($values['invoice_line_group_name'])) {
                $invoice_line_group_name = $values['invoice_line_group_name'];
            }

            $invoiceLineGroup = SaleInvoiceLineGroup::search([
                    ['invoice_id', '=', $invoice['id']],
                    ['name', '=', $invoice_line_group_name]
                ])
                ->read(['id'])
                ->first();

            if(!$invoiceLineGroup) {
                $invoiceLineGroup = SaleInvoiceLineGroup::create([
                        'invoice_id' => $invoice['id'],
                        'name'       => $invoice_line_group_name
                    ])
                    ->first();
            }

            $invoiceLine = SaleInvoiceLine::create([
                    // #memo - force name to receivable name instead of computed value (receivable name holds its own description when applicable)
                    'name'                  => $receivable['name'],
                    'description'           => implode(' - ', array_filter([$receivable['product_id']['name'], strip_tags($receivable['product_id']['description'])])),
                    'invoice_line_group_id' => $invoiceLineGroup['id'],
                    'invoice_id'            => $invoice['id'],
                    'product_id'            => $receivable['product_id']['id'],
                    'price_id'              => $receivable['price_id'],
                    'unit_price'            => $receivable['unit_price'],
                    'vat_rate'              => $receivable['vat_rate'],
                    'qty'                   => $receivable['qty'],
                    'discount'              => $receivable['discount'],
                    'has_receivable'        => true,
                    'receivable_id'         => $receivable['id']
                ])
                ->do('reset_invoice_prices')
                ->first();

            self::id($id)
                ->update([
                    'invoice_id'      => $invoice['id'],
                    'invoice_line_id' => $invoiceLine['id'],
                    'status'          => 'settled'
                ]);
        }
    }

    protected static function doUnpostInvoice($self) {
        $self->read(['invoice_line_id']);

        foreach($self as $id => $receivable) {
            SaleInvoiceLine::id($receivable['invoice_line_id'])
                ->do('reset_invoice_prices')
                ->delete(true);

            self::id($id)
                ->update([
                    'status'          => 'open',
                    'invoice_id'      => null,
                    'invoice_line_id' => null
                ]);
        }
    }

    protected static function doPostServiceAccount($self, $values) {

        $self->read([
                'id',
                'name',
                'description',
                'origin_object_class',
                'origin_object_id',
                'date',
                'customer_id',
                'employee_id',
                'service_account_id',
                'service_account_entry_id' => ['id', 'receivable_id', 'service_account_id'],
                'time_entry_id' => [
                    'travel_time',
                    'on_site',
                    'origin',
                    'priority'
                ]
            ]);

        $serviceAccount = null;
        if(isset($values['service_account_id']) && $values['service_account_id'] > 0) {
            $serviceAccount = ServiceAccount::id($values['service_account_id'])
                ->read(['id', 'customer_id', 'is_active'])
                ->first();

            if(!isset($serviceAccount)) {
                throw new \Exception('unknown_service_account', EQ_ERROR_UNKNOWN_OBJECT);
            }
        }

        $service_account_id = $serviceAccount['id'] ?? null;

        // Resolve one Service Account for the whole collection before creating any entry.
        foreach($self as $receivable) {
            $receivable_service_account_id = $receivable['service_account_id'] ?? null;
            $entry_service_account_id = $receivable['service_account_entry_id']['service_account_id'] ?? null;

            if(
                $receivable_service_account_id
                && $entry_service_account_id
                && (int) $receivable_service_account_id !== (int) $entry_service_account_id
            ) {
                throw new \Exception('service_account_entry_account_mismatch', EQ_ERROR_CONFLICT_OBJECT);
            }

            $linked_service_account_id = $entry_service_account_id ?: $receivable_service_account_id;
            if(
                $linked_service_account_id
                && $service_account_id
                && (int) $linked_service_account_id !== (int) $service_account_id
            ) {
                throw new \Exception('service_account_entry_account_mismatch', EQ_ERROR_CONFLICT_OBJECT);
            }

            if(!$serviceAccount) {
                if($linked_service_account_id) {
                    $serviceAccount = ServiceAccount::id($linked_service_account_id)
                        ->read(['id', 'customer_id', 'is_active'])
                        ->first();

                    if(!$serviceAccount) {
                        throw new \Exception('unknown_service_account', EQ_ERROR_UNKNOWN_OBJECT);
                    }
                }
                else {
                    $serviceAccount = ServiceAccount::search([
                            ['customer_id', '=', $receivable['customer_id']],
                            ['is_active', '=', true]
                        ])
                        ->read(['id', 'customer_id', 'is_active'])
                        ->first();

                    if(!$serviceAccount) {
                        throw new \Exception('missing_service_account', EQ_ERROR_INVALID_PARAM);
                    }
                }

                $service_account_id = $serviceAccount['id'];
            }

            if(!isset($serviceAccount['customer_id']) || (int) $serviceAccount['customer_id'] !== (int) $receivable['customer_id']) {
                throw new \Exception('service_account_customer_mismatch', EQ_ERROR_INVALID_PARAM);
            }

            if(!isset($serviceAccount['is_active']) || !$serviceAccount['is_active']) {
                throw new \Exception('inactive_service_account', EQ_ERROR_INVALID_PARAM);
            }
        }

        if(!$service_account_id) {
            throw new \Exception('missing_service_account', EQ_ERROR_INVALID_PARAM);
        }

        foreach($self as $id => $receivable) {
            if(!empty($receivable['service_account_entry_id']['id'])) {
                continue;
            }

            $existing_entries_ids = ServiceAccountEntry::search([
                    ['receivable_id', '=', $id]
                ], [
                    'limit' => 2
                ])
                ->ids();
            if($existing_entries_ids) {
                throw new \Exception('receivable_already_linked', EQ_ERROR_CONFLICT_OBJECT);
            }

            $timeEntry = $receivable['origin_object_class'] === 'timetrack\\TimeEntry'
                ? ($receivable['time_entry_id'] ?? [])
                : [];

            $serviceAccountEntry = ServiceAccountEntry::create([
                    'receivable_id'       => $id,
                    'service_account_id'  => $service_account_id,
                    'employee_id'         => $receivable['employee_id'] ?? null,
                    'status'              => 'pending',
                    'posting_date'        => time(),
                    'travel_time'         => ($timeEntry['travel_time'] ?? 0),
                    'on_site'             => ($timeEntry['on_site'] ?? false),
                    'helpdesk'            => (($timeEntry['origin'] ?? null) === 'support'),
                    'priority'            => ($timeEntry['priority'] ?? 2)
                ])
                ->read(['id', 'points'])
                ->first();

            if(!$serviceAccountEntry) {
                throw new \Exception('service_account_entry_creation_failed', EQ_ERROR_INVALID_PARAM);
            }

            self::id($receivable['id'])
                ->update([
                    'service_account_id'       => $service_account_id,
                    'service_account_entry_id' => $serviceAccountEntry['id'],
                    'status'                   => 'settled'
                ]);
        }

        ServiceAccount::id($service_account_id)->do('sync_balance');
    }

    protected static function calcName($self): array {
        $result = [];
        $self->read(['origin_object_class', 'origin_object_id']);

        $date_format = Setting::get_value('core', 'locale', 'date.format', 'm/d/Y');

        foreach($self as $id => $receivable) {
            $origin_object_class = $receivable['origin_object_class'] ?? SaleEntry::class;

            $saleEntry = $origin_object_class::id($receivable['origin_object_id'])
                ->read(['name', 'date'])
                ->first();

            if($saleEntry) {
                $result[$id] = $saleEntry['name'];

                if($origin_object_class === 'timetrack\\TimeEntry') {
                    $name = date($date_format, $saleEntry['date']) . ' - ' . $result[$id];
                    if(strlen($name) > 255) {
                        $name = substr($name, 0, 251) . '…';
                    }
                    $result[$id] = $name;
                }
            }
        }

        return $result;
    }

    protected static function calcDescription($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['description'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['description'];
            }
        }

        return $result;
    }

    protected static function calcCustomerId($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['customer_id'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['customer_id'];
            }
        }

        return $result;
    }

    protected static function calcEmployeeId($self): array {
        $result = [];
        $self->read(['origin_object_class', 'origin_object_id']);

        foreach($self as $id => $receivable) {
            $origin_object_class = $receivable['origin_object_class'] ?? SaleEntry::class;
            $saleEntry = $origin_object_class::id($receivable['origin_object_id'])
                ->read(['employee_id'])
                ->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['employee_id'];
            }
        }

        return $result;
    }

    protected static function calcProductId($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['product_id'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['product_id'];
            }
        }

        return $result;
    }

    protected static function calcPriceId($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['price_id'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['price_id'];
            }
        }

        return $result;
    }

    protected static function calcUnitPrice($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['unit_price'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['unit_price'];
            }
        }

        return $result;
    }

    protected static function calcVatRate($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['vat_rate'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['vat_rate'];
            }
        }

        return $result;
    }

    protected static function calcQty($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['qty'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['qty'];
            }
        }

        return $result;
    }

    protected static function calcDiscount($self): array {
        $result = [];
        $self->read(['origin_object_id']);

        foreach($self as $id => $receivable) {
            $saleEntry = SaleEntry::id($receivable['origin_object_id'])->read(['discount'])->first();
            if($saleEntry) {
                $result[$id] = $saleEntry['discount'];
            }
        }

        return $result;
    }

    protected static function calcTotal($self) {
        $result = [];
        $self->read(['unit_price', 'discount', 'qty']);
        foreach($self as $id => $receivable) {
            if(!isset($receivable['unit_price'], $receivable['qty'])) {
                continue;
            }

            $unit_price = (float) $receivable['unit_price'];
            $discount = (float) ($receivable['discount'] ?? 0.0);
            $qty = (float) $receivable['qty'];
            $result[$id] = $unit_price * (1.0 - $discount) * $qty;
        }

        return $result;
    }

    protected static function calcPrice($self) {
        $result = [];
        $self->read(['total', 'vat_rate']);
        $currency_decimal_precision = Setting::get_value('core', 'locale', 'currency.decimal_precision', 2);

        foreach($self as $id => $receivable) {
            if(!isset($receivable['total'])) {
                continue;
            }

            $total = (float) $receivable['total'];
            $vat = (float) ($receivable['vat_rate'] ?? 0.0);

            $result[$id] = round($total * (1.0 + $vat), $currency_decimal_precision);
        }

        return $result;
    }

    protected static function canupdate($self, $values) {
        $self->read(['status']);
        foreach($self as $receivable) {
            if(array_key_exists('receivables_queue_id', $values)) {
                if($receivable['status'] !== 'open') {
                    return ['receivables_queue_id' => ['not_allowed' => 'Queue can be modified only when status is open.']];
                }

                if(is_null($values['receivables_queue_id'])) {
                    return ['receivables_queue_id' => ['not_allowed' => 'A receivable must be linked to a queue.']];
                }
            }
        }

        return parent::canupdate($self, $values);
    }
}
