<?php

use document\document\Document;
use sale\contract\ContractType;
use sale\catalog\Family;
use sale\catalog\Product;
use sale\catalog\ProductModel;
use sale\customer\Customer;
use sale\receivable\Receivable;
use sale\receivable\ReceivablesQueue;
use sale\serviceaccount\Report;
use sale\serviceaccount\ServiceAccount;
use sale\serviceaccount\ServiceAccountEntry;
use sale\subscription\Subscription;
use sale\subscription\SubscriptionEntry;
use timetrack\Project;
use timetrack\TimeEntry;

$create_fixture = function(array $entry_dates = [], float $entry_qty = 1.0) {
    $suffix = uniqid();
    $customer = Customer::create([
            'name'                => "Test service account customer {$suffix}",
            'partner_identity_id' => 0
        ])
        ->read(['id'])
        ->first(true);

    $contract_type = ContractType::create([
            'name' => "Test service account type {$suffix}",
            'code' => "SA-{$suffix}"
        ])
        ->read(['id'])
        ->first(true);

    $family = Family::create([
            'name' => "Test service account family {$suffix}"
        ])
        ->read(['id'])
        ->first(true);

    $product_model = ProductModel::create([
            'name'      => "Test service account product model {$suffix}",
            'family_id' => $family['id'],
            'type'      => 'service'
        ])
        ->read(['id'])
        ->first(true);

    $product = Product::create([
            'label'            => "Test service account product {$suffix}",
            'sku'              => "SA-{$suffix}",
            'product_model_id' => $product_model['id']
        ])
        ->read(['id'])
        ->first(true);

    $service_account = ServiceAccount::create([
            'customer_id'          => $customer['id'],
            'contract_type_id'     => $contract_type['id'],
            'date_from'            => strtotime('2026-07-15'),
            'reporting_from'       => strtotime('2026-07-15'),
            'reporting_mode'       => 'send',
            'reporting_frequency'  => 'monthly',
            'is_active'            => true
        ])
        ->read(['id'])
        ->first(true);

    $receivables_queue = ReceivablesQueue::create([
            'customer_id' => $customer['id']
        ])
        ->read(['id'])
        ->first(true);

    $fixture = [
        'customer_id'          => $customer['id'],
        'contract_type_id'     => $contract_type['id'],
        'family_id'            => $family['id'],
        'product_model_id'     => $product_model['id'],
        'product_id'           => $product['id'],
        'service_account_id'   => $service_account['id'],
        'receivables_queue_id' => $receivables_queue['id'],
        'subscription_ids'     => [],
        'subscription_entry_ids' => [],
        'receivable_ids'       => [],
        'entry_ids'            => []
    ];

    foreach($entry_dates as $index => $entry_date) {
        $subscription = Subscription::create([
                'name'        => "Test service account subscription {$suffix}-{$index}",
                'date_from'   => $entry_date,
                'date_to'     => strtotime('+1 month', $entry_date),
                'customer_id' => $customer['id'],
                'product_id'  => $product['id']
            ])
            ->read(['id'])
            ->first(true);

        $subscription_entry = SubscriptionEntry::create([
                'subscription_id' => $subscription['id'],
                'date_from'       => $entry_date,
                'date_to'         => strtotime('+1 month -1 day', $entry_date),
                'qty'             => $entry_qty
            ])
            ->read(['id'])
            ->first(true);

        $receivable = Receivable::create([
                'receivables_queue_id' => $receivables_queue['id'],
                'origin_object_class'  => SubscriptionEntry::class,
                'origin_object_id'     => $subscription_entry['id'],
                'date'                 => $entry_date
            ])
            ->read(['id'])
            ->first(true);

        Receivable::id($receivable['id'])
            ->do('post_service_account', ['service_account_id' => $service_account['id']]);

        $posted = Receivable::id($receivable['id'])
            ->read(['service_account_entry_id'])
            ->first(true);

        $fixture['subscription_ids'][] = $subscription['id'];
        $fixture['subscription_entry_ids'][] = $subscription_entry['id'];
        $fixture['receivable_ids'][] = $receivable['id'];
        $fixture['entry_ids'][] = $posted['service_account_entry_id'];
    }

    return $fixture;
};

$rollback_fixture = function(array $fixture) {
    if(!empty($fixture['receivable_ids'])) {
        Receivable::ids($fixture['receivable_ids'])->update(['service_account_entry_id' => null]);
    }
    if(!empty($fixture['entry_ids'])) {
        ['db' => $db_connector] = eQual::inject(['db']);
        $db = $db_connector->connect();
        $safe_entry_ids = implode(',', array_map('intval', $fixture['entry_ids']));
        $db->sendQuery("DELETE FROM `sale_serviceaccount_serviceaccountentry` WHERE id IN ({$safe_entry_ids});");
    }

    $reports = Report::search([
            ['service_account_id', '=', $fixture['service_account_id']]
        ])
        ->read(['document_id'])
        ->toArray();
    $report_ids = array_column($reports, 'id');
    $document_ids = array_values(array_filter(array_column($reports, 'document_id')));
    if($report_ids) {
        ['db' => $db_connector] = eQual::inject(['db']);
        $db = $db_connector->connect();
        $safe_report_ids = implode(',', array_map('intval', $report_ids));
        $db->sendQuery("DELETE FROM `sale_serviceaccount_report` WHERE id IN ({$safe_report_ids});");
    }
    if($document_ids) {
        Document::ids($document_ids)->delete(true);
    }

    if(!empty($fixture['receivable_ids'])) {
        Receivable::ids($fixture['receivable_ids'])->delete(true);
    }
    if(!empty($fixture['subscription_entry_ids'])) {
        SubscriptionEntry::ids($fixture['subscription_entry_ids'])->delete(true);
    }
    if(!empty($fixture['subscription_ids'])) {
        Subscription::ids($fixture['subscription_ids'])->delete(true);
    }

    ReceivablesQueue::id($fixture['receivables_queue_id'])->delete(true);
    ServiceAccount::id($fixture['service_account_id'])->delete(true);
    ContractType::id($fixture['contract_type_id'])->delete(true);
    Product::id($fixture['product_id'])->delete(true);
    ProductModel::id($fixture['product_model_id'])->delete(true);
    Family::id($fixture['family_id'])->delete(true);
    Customer::id($fixture['customer_id'])->delete(true);
};

$tests = [
    '0100' => [
        'description' => 'The initial balance seeds the first report and cannot be changed after a report exists.',
        'arrange'     => function() use($create_fixture) {
            return $create_fixture([strtotime('2026-07-20')]);
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])
                ->do('set_initial_balance', ['value' => 100.0]);

            $args['before'] = ServiceAccount::id($args['service_account_id'])
                ->read(['balance_effective', 'balance_estimated'])
                ->first(true);

            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            $args['report'] = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['balance_old'])
                ->first(true);

            $args['second_initialization_rejected'] = false;
            try {
                ServiceAccount::id($args['service_account_id'])
                    ->do('set_initial_balance', ['value' => 200.0]);
            }
            catch(Throwable $throwable) {
                $args['second_initialization_rejected'] = true;
            }

            return $args;
        },
        'assert'      => function($args) {
            return (float) $args['before']['balance_effective'] === 100.0
                && (float) $args['before']['balance_estimated'] === 96.0
                && (float) $args['report']['balance_old'] === 100.0
                && $args['second_initialization_rejected'];
        },
        'rollback'    => $rollback_fixture
    ],
    '0101' => [
        'description' => 'Posting a receivable creates one symmetric and idempotent service account entry.',
        'arrange'     => function() use($create_fixture) {
            return $create_fixture([strtotime('2026-07-20')]);
        },
        'act'         => function($args) {
            Receivable::id($args['receivable_ids'][0])
                ->do('post_service_account', ['service_account_id' => $args['service_account_id']]);
            return $args;
        },
        'assert'      => function($args) {
            $receivable = Receivable::id($args['receivable_ids'][0])
                ->read(['service_account_entry_id'])
                ->first(true);
            $entries = ServiceAccountEntry::search([
                    ['receivable_id', '=', $args['receivable_ids'][0]]
                ])
                ->read([
                    'receivable_id' => [
                        'id',
                        'origin_object_class',
                        'origin_object_id'
                    ]
                ])
                ->get(true);

            $entry = reset($entries);
            $entry_receivable = $entry['receivable_id'] ?? [];

            return count($entries) === 1
                && (int) $receivable['service_account_entry_id'] === (int) $args['entry_ids'][0]
                && (int) ($entry_receivable['id'] ?? 0) === (int) $args['receivable_ids'][0]
                && ($entry_receivable['origin_object_class'] ?? null) === SubscriptionEntry::class
                && (int) ($entry_receivable['origin_object_id'] ?? 0) === (int) $args['subscription_entry_ids'][0];
        },
        'rollback'    => $rollback_fixture
    ],
    '0102' => [
        'description' => 'Report regeneration applies the current account period, includes pending entries through its end and reuses one draft.',
        'arrange'     => function() use($create_fixture) {
            return $create_fixture([
                strtotime('2026-06-30'),
                strtotime('2026-07-31 12:00:00'),
                strtotime('2026-08-01')
            ]);
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            ServiceAccount::id($args['service_account_id'])
                ->update(['reporting_from' => strtotime('2026-07-01')]);
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            return $args;
        },
        'assert'      => function($args) {
            $reports = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['id', 'date', 'date_from'])
                ->get(true);
            if(count($reports) !== 1) {
                return false;
            }
            $report = reset($reports);
            $entries = [];
            foreach($args['entry_ids'] as $entry_id) {
                $entries[$entry_id] = ServiceAccountEntry::id($entry_id)
                    ->read(['report_id'])
                    ->first(true);
            }

            return date('Y-m-d', $report['date_from']) === '2026-07-01'
                && date('Y-m-d', $report['date']) === '2026-07-31'
                && (int) $entries[$args['entry_ids'][0]]['report_id'] === (int) $report['id']
                && (int) $entries[$args['entry_ids'][1]]['report_id'] === (int) $report['id']
                && empty($entries[$args['entry_ids'][2]]['report_id']);
        },
        'rollback'    => $rollback_fixture
    ],
    '0103' => [
        'description' => 'Estimated and effective balances follow draft generation and irreversible release.',
        'arrange'     => function() use($create_fixture) {
            $fixture = $create_fixture([strtotime('2026-07-20'), strtotime('2026-08-01')]);
            ServiceAccountEntry::id($fixture['entry_ids'][0])->update(['points' => 10.0]);
            ServiceAccountEntry::id($fixture['entry_ids'][1])->update(['points' => 5.0]);
            return $fixture;
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            $report = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['id'])
                ->first(true);

            $before = ServiceAccount::id($args['service_account_id'])
                ->read(['balance_effective', 'balance_estimated'])
                ->first(true);
            Report::id($report['id'])->do('release');

            $args['report_id'] = $report['id'];
            $args['before'] = $before;
            $entry_update_rejected = false;
            $report_reopen_rejected = false;
            try {
                ServiceAccountEntry::id($args['entry_ids'][0])->update(['points' => 99.0]);
            }
            catch(Throwable $throwable) {
                $entry_update_rejected = true;
            }
            try {
                Report::id($report['id'])->update(['status' => 'pending']);
            }
            catch(Throwable $throwable) {
                $report_reopen_rejected = true;
            }
            return array_merge([
                'entry_update_rejected' => $entry_update_rejected,
                'report_reopen_rejected' => $report_reopen_rejected
            ], $args);
        },
        'assert'      => function($args) {
            $account = ServiceAccount::id($args['service_account_id'])
                ->read(['balance_effective', 'balance_estimated'])
                ->first(true);
            $report = Report::id($args['report_id'])->read(['status'])->first(true);
            $entries = [];
            foreach($args['entry_ids'] as $entry_id) {
                $entries[$entry_id] = ServiceAccountEntry::id($entry_id)
                    ->read(['status'])
                    ->first(true);
            }

            return (float) $args['before']['balance_effective'] === 0.0
                && (float) $args['before']['balance_estimated'] === -15.0
                && (float) $account['balance_effective'] === -8.0
                && (float) $account['balance_estimated'] === -8.0
                && $report['status'] === 'released'
                && $entries[$args['entry_ids'][0]]['status'] === 'released'
                && $entries[$args['entry_ids'][1]]['status'] === 'released'
                && $args['entry_update_rejected']
                && $args['report_reopen_rejected'];
        },
        'rollback'    => $rollback_fixture
    ],
    '0104' => [
        'description' => 'A pending report with entries cannot be deleted.',
        'arrange'     => function() use($create_fixture) {
            $fixture = $create_fixture([strtotime('2026-07-20')]);
            ServiceAccountEntry::id($fixture['entry_ids'][0])->update(['points' => 10.0]);
            return $fixture;
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            $report = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['id'])
                ->first(true);

            $deletion_rejected = false;
            try {
                Report::id($report['id'])->delete(true);
            }
            catch(Throwable $throwable) {
                $deletion_rejected = true;
            }

            $args['report_id'] = $report['id'];
            $args['deletion_rejected'] = $deletion_rejected;
            return $args;
        },
        'assert'      => function($args) {
            $report = Report::id($args['report_id'])
                ->read(['status'])
                ->first(true);
            $entry = ServiceAccountEntry::id($args['entry_ids'][0])
                ->read(['report_id', 'status'])
                ->first(true);
            $account = ServiceAccount::id($args['service_account_id'])
                ->read(['balance_effective', 'balance_estimated'])
                ->first(true);

            return $args['deletion_rejected']
                && $report['status'] === 'pending'
                && (int) $entry['report_id'] === (int) $args['report_id']
                && $entry['status'] === 'pending'
                && (float) $account['balance_effective'] === 0.0
                && (float) $account['balance_estimated'] === -10.0;
        },
        'rollback'    => $rollback_fixture
    ],
    '0105' => [
        'description' => 'Pending entries can move safely while cross-period assignment and a second draft are rejected.',
        'arrange'     => function() use($create_fixture) {
            return $create_fixture([strtotime('2026-07-20'), strtotime('2026-08-15')]);
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            $report = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['id', 'date'])
                ->first(true);

            ServiceAccountEntry::id($args['entry_ids'][0])->update(['report_id' => null]);
            ServiceAccountEntry::id($args['entry_ids'][0])->update(['report_id' => $report['id']]);

            $future_assignment_rejected = false;
            $second_draft_rejected = false;
            $invalid_status_rejected = false;
            try {
                ServiceAccountEntry::id($args['entry_ids'][1])->update(['report_id' => $report['id']]);
            }
            catch(Throwable $throwable) {
                $future_assignment_rejected = true;
            }
            try {
                Report::create([
                    'service_account_id' => $args['service_account_id'],
                    'date'               => $report['date'],
                    'status'             => 'pending'
                ]);
            }
            catch(Throwable $throwable) {
                $second_draft_rejected = true;
            }
            try {
                Report::create([
                    'service_account_id' => $args['service_account_id'],
                    'date'               => $report['date'],
                    'status'             => 'released'
                ]);
            }
            catch(Throwable $throwable) {
                $invalid_status_rejected = true;
            }

            $args['report_id'] = $report['id'];
            $args['future_assignment_rejected'] = $future_assignment_rejected;
            $args['second_draft_rejected'] = $second_draft_rejected;
            $args['invalid_status_rejected'] = $invalid_status_rejected;
            return $args;
        },
        'assert'      => function($args) {
            $included = ServiceAccountEntry::id($args['entry_ids'][0])
                ->read(['report_id', 'status'])
                ->first(true);
            $future = ServiceAccountEntry::id($args['entry_ids'][1])
                ->read(['report_id', 'status'])
                ->first(true);

            return (int) $included['report_id'] === (int) $args['report_id']
                && $included['status'] === 'pending'
                && empty($future['report_id'])
                && $future['status'] === 'pending'
                && $args['future_assignment_rejected']
                && $args['second_draft_rejected']
                && $args['invalid_status_rejected'];
        },
        'rollback'    => $rollback_fixture
    ],
    '0106' => [
        'description' => 'Standalone entries need no polymorphic origin and only pending entries remain editable.',
        'arrange'     => function() use($create_fixture) {
            $fixture = $create_fixture([]);
            $pending_entry = ServiceAccountEntry::create([
                    'service_account_id' => $fixture['service_account_id'],
                    'description'        => 'Pending standalone entry',
                    'date'               => strtotime('2026-07-20'),
                    'status'             => 'pending'
                ])
                ->read(['id'])
                ->first(true);
            $released_entry = ServiceAccountEntry::create([
                    'service_account_id' => $fixture['service_account_id'],
                    'description'        => 'Released standalone entry',
                    'date'               => strtotime('2026-07-20'),
                    'status'             => 'released'
                ])
                ->read(['id'])
                ->first(true);
            $fixture['entry_ids'][] = $pending_entry['id'];
            $fixture['entry_ids'][] = $released_entry['id'];
            return $fixture;
        },
        'act'         => function($args) {
            ServiceAccountEntry::id($args['entry_ids'][0])
                ->update(['description' => 'Updated pending standalone entry']);
            $args['released_update_rejected'] = false;
            try {
                ServiceAccountEntry::id($args['entry_ids'][1])
                    ->update(['description' => 'Updated released standalone entry']);
            }
            catch(Throwable $throwable) {
                $args['released_update_rejected'] = true;
            }
            return $args;
        },
        'assert'      => function($args) {
            $entry = ServiceAccountEntry::id($args['entry_ids'][0])
                ->read(['receivable_id', 'description', 'status'])
                ->first(true);

            return empty($entry['receivable_id'])
                && $entry['description'] === 'Updated pending standalone entry'
                && $entry['status'] === 'pending'
                && $args['released_update_rejected'];
        },
        'rollback'    => $rollback_fixture
    ],
    '0107' => [
        'description' => 'A non-time receivable computes four service account points per quantity unit.',
        'arrange'     => function() use($create_fixture) {
            return $create_fixture([strtotime('2026-07-20')], 2.5);
        },
        'act'         => function($args) {
            ServiceAccountEntry::id($args['entry_ids'][0])->do('compute_points');
            return $args;
        },
        'assert'      => function($args) {
            $receivable = Receivable::id($args['receivable_ids'][0])
                ->read(['qty'])
                ->first(true);
            $entry = ServiceAccountEntry::id($args['entry_ids'][0])
                ->read(['points', 'calculation_log'])
                ->first(true);

            return (float) $receivable['qty'] === 2.5
                && (float) $entry['points'] === 10.0
                && strpos($entry['calculation_log'], 'Retrieved receivable quantity: 2.5') !== false;
        },
        'rollback'    => $rollback_fixture
    ],
    '0108' => [
        'description' => 'Report totals classify entries by sign and render standalone entry snapshots.',
        'arrange'     => function() use($create_fixture) {
            $fixture = $create_fixture([]);
            foreach([129.0, 4.0, -100.0] as $index => $points) {
                $entry = ServiceAccountEntry::create([
                        'service_account_id' => $fixture['service_account_id'],
                        'description'        => "Report sign test {$index}",
                        'date'               => strtotime('2026-07-20'),
                        'points'             => $points,
                        'status'             => 'pending'
                    ])
                    ->read(['id'])
                    ->first(true);
                $fixture['entry_ids'][] = $entry['id'];
            }
            return $fixture;
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            $args['report'] = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['id', 'total_points', 'total_credits', 'balance_new'])
                ->first(true);
            $html = eQual::run('get', 'sale_serviceaccount_Report_render-html', [
                'id'      => $args['report']['id'],
                'details' => true,
                'logs'    => false,
                'lang'    => 'en'
            ]);
            $args['positive_sale_entry_rendered'] = strpos($html, 'Report sign test 1') !== false;
            $args['credit_rendered'] = strpos($html, 'Report sign test 2') !== false;
            return $args;
        },
        'assert'      => function($args) {
            return (float) $args['report']['total_points'] === -133.0
                && (float) $args['report']['total_credits'] === 100.0
                && (float) $args['report']['balance_new'] === -33.0
                && $args['positive_sale_entry_rendered']
                && $args['credit_rendered'];
        },
        'rollback'    => $rollback_fixture
    ],
    '0109' => [
        'description' => 'Synchronizing a time-entry receivable invalidates times, duration and points.',
        'arrange'     => function() use($create_fixture) {
            $fixture = $create_fixture([]);
            $entry_date = strtotime('2026-07-20');

            $project = Project::create([
                    'name'                => 'Test service account project '.uniqid(),
                    'customer_id'         => $fixture['customer_id'],
                    'receivable_queue_id' => $fixture['receivables_queue_id']
                ])
                ->read(['id'])
                ->first(true);

            $time_entry = TimeEntry::create([
                    'project_id'  => $project['id'],
                    'date'        => $entry_date,
                    'time_start'  => 9 * 3600,
                    'time_end'    => 10 * 3600,
                    'pause_time'  => 0,
                    'description' => 'Service account synchronization test',
                    'origin'      => 'project',
                    'priority'    => 2
                ])
                ->read(['id'])
                ->first(true);

            $receivable = Receivable::create([
                    'receivables_queue_id' => $fixture['receivables_queue_id'],
                    'origin_object_class'  => TimeEntry::class,
                    'origin_object_id'     => $time_entry['id'],
                    'date'                 => $entry_date
                ])
                ->read(['id'])
                ->first(true);

            $service_account_entry = ServiceAccountEntry::create([
                    'receivable_id'      => $receivable['id'],
                    'service_account_id' => $fixture['service_account_id'],
                    'status'             => 'pending'
                ])
                ->read(['id', 'start', 'end', 'duration', 'points'])
                ->first(true);

            $fixture['project_id'] = $project['id'];
            $fixture['time_entry_id'] = $time_entry['id'];
            $fixture['receivable_ids'][] = $receivable['id'];
            $fixture['entry_ids'][] = $service_account_entry['id'];
            $fixture['before_sync'] = $service_account_entry;
            return $fixture;
        },
        'act'         => function($args) {
            TimeEntry::id($args['time_entry_id'])
                ->update([
                    'time_start' => 10 * 3600,
                    'time_end'   => 12 * 3600
                ]);

            $args['after_sync'] = ServiceAccountEntry::id($args['entry_ids'][0])
                ->do('sync_from_receivable')
                ->read(['start', 'end', 'duration', 'points'])
                ->first(true);
            return $args;
        },
        'assert'      => function($args) {
            return (int) $args['after_sync']['start'] !== (int) $args['before_sync']['start']
                && (int) $args['after_sync']['end'] !== (int) $args['before_sync']['end']
                && (int) $args['after_sync']['duration'] === 2 * 3600
                && (float) $args['after_sync']['points'] > (float) $args['before_sync']['points'];
        },
        'rollback'    => function($args) use($rollback_fixture) {
            TimeEntry::id($args['time_entry_id'])->delete(true);
            Project::id($args['project_id'])->delete(true);
            $rollback_fixture($args);
        }
    ],
    '0110' => [
        'description' => 'Releasing a report stores its final PDF as a referenced document.',
        'arrange'     => function() use($create_fixture) {
            return $create_fixture([strtotime('2026-07-20')]);
        },
        'act'         => function($args) {
            ServiceAccount::id($args['service_account_id'])->do('generate_report');
            $report = Report::search([
                    ['service_account_id', '=', $args['service_account_id']],
                    ['status', '=', 'pending']
                ])
                ->read(['id'])
                ->first(true);

            Report::id($report['id'])->do('release');
            $args['report'] = Report::id($report['id'])
                ->read([
                    'status',
                    'document_id' => ['name', 'content_type', 'content_size']
                ])
                ->first(true);
            return $args;
        },
        'assert'      => function($args) {
            $document = $args['report']['document_id'] ?? null;

            return $args['report']['status'] === 'released'
                && !empty($document['id'])
                && str_ends_with($document['name'], '.pdf')
                && $document['content_type'] === 'application/pdf'
                && (int) $document['content_size'] > 0;
        },
        'rollback'    => $rollback_fixture
    ]
];
