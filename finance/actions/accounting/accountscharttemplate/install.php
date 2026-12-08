<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use core\Lang;
use finance\accounting\AccountAbstract;
use finance\accounting\AccountsChartTemplate;
use finance\accounting\AccountTemplate;

$catalog_codes = eQual::run('get', 'finance_accounting_accountscharttemplate_catalog');


[$params, $providers] = eQual::announce([
    'description'   => 'Install one packaged account chart template from the finance catalog.',
    'params'        => [
        'code' => [
            'type'        => 'string',
            'description' => 'Filename of the account chart template to install.',
            'selection'   => $catalog_codes,
            'required'    => true
        ]
    ],
    'access'        => [
        'visibility' => 'protected',
        'groups'     => ['admins']
    ],
    'response'      => [
        'content-type'  => 'application/json',
        'charset'       => 'utf-8',
        'accept-origin' => '*'
    ],
    'providers'     => ['context']
]);

/**
 * @var \equal\php\Context $context
 */
['context' => $context] = $providers;

if(!in_array($params['code'], $catalog_codes, true)) {
    throw new Exception('account_chart_template_unknown', EQ_ERROR_UNKNOWN_OBJECT);
}

$definition_file = EQ_BASEDIR
    . '/packages/finance/init/data/account-chart-templates/'
    . $params['code'];
$definition_json = file_get_contents($definition_file);
if($definition_json === false) {
    throw new Exception('account_chart_template_file_unreadable', EQ_ERROR_INVALID_CONFIG);
}

try {
    $definition = json_decode($definition_json, true, 512, JSON_THROW_ON_ERROR);
}
catch(Exception $exception) {
    trigger_error(
        "APP::Invalid account chart template JSON in {$definition_file}: {$exception->getMessage()}.",
        EQ_REPORT_ERROR
    );
    throw new Exception('account_chart_template_json_invalid', EQ_ERROR_INVALID_CONFIG);
}

$required_fields = [
    'schema_version',
    'code',
    'country',
    'profile',
    'name',
    'version',
    'accounts'
];
if(!is_array($definition)) {
    throw new Exception('account_chart_template_root_invalid', EQ_ERROR_INVALID_CONFIG);
}
foreach($required_fields as $field) {
    if(!array_key_exists($field, $definition)) {
        throw new Exception('account_chart_template_required_field_missing', EQ_ERROR_INVALID_CONFIG);
    }
}

if($definition['schema_version'] !== 1) {
    throw new Exception('account_chart_template_schema_version_unsupported', EQ_ERROR_INVALID_CONFIG);
}
if($definition['code'] !== pathinfo($params['code'], PATHINFO_FILENAME)) {
    throw new Exception('account_chart_template_code_mismatch', EQ_ERROR_INVALID_CONFIG);
}
if($definition['country'] !== null && (!is_string($definition['country']) || !preg_match('/^[A-Z]{2}$/', $definition['country']))) {
    throw new Exception('account_chart_template_country_invalid', EQ_ERROR_INVALID_CONFIG);
}
if(!is_string($definition['profile']) || !in_array($definition['profile'], ['standard', 'nonprofit', 'generic'], true)) {
    throw new Exception('account_chart_template_profile_invalid', EQ_ERROR_INVALID_CONFIG);
}
if(!is_string($definition['name']) || trim($definition['name']) === '') {
    throw new Exception('account_chart_template_name_invalid', EQ_ERROR_INVALID_CONFIG);
}
if(!is_string($definition['version']) || !preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $definition['version'])) {
    throw new Exception('account_chart_template_version_invalid', EQ_ERROR_INVALID_CONFIG);
}
$definition['legacy_names'] = $definition['legacy_names'] ?? [];
if(!is_array($definition['legacy_names']) || $definition['legacy_names'] !== array_values($definition['legacy_names'])) {
    throw new Exception('account_chart_template_legacy_names_invalid', EQ_ERROR_INVALID_CONFIG);
}
foreach($definition['legacy_names'] as $legacy_name) {
    if(!is_string($legacy_name) || trim($legacy_name) === '') {
        throw new Exception('account_chart_template_legacy_name_invalid', EQ_ERROR_INVALID_CONFIG);
    }
}

$account_columns = AccountAbstract::getColumns();
$account_type_selection = $account_columns['account_type']['selection'];
$operation_assignment_selection = $account_columns['operation_assignment']['selection'];
$allowed_account_types = array_fill_keys(
    array_is_list($account_type_selection) ? $account_type_selection : array_keys($account_type_selection),
    true
);
$allowed_operation_assignments = array_fill_keys(
    array_is_list($operation_assignment_selection) ? $operation_assignment_selection : array_keys($operation_assignment_selection),
    true
);
$default_lang = constant('DEFAULT_LANG');
$installed_language_codes = [];
$installed_languages = Lang::search()->read(['code']);
foreach($installed_languages as $language) {
    $installed_language_codes[$language['code']] = true;
}

if(!is_array($definition['accounts']) || $definition['accounts'] !== array_values($definition['accounts']) || !$definition['accounts']) {
    throw new Exception('account_chart_template_accounts_invalid', EQ_ERROR_INVALID_CONFIG);
}

$accounts_by_code = [];
$assignments_by_name = [];
foreach($definition['accounts'] as $account) {
    if(!is_array($account)) {
        throw new Exception('account_chart_template_account_invalid', EQ_ERROR_INVALID_CONFIG);
    }

    $account_code = $account['code'] ?? null;
    if(!is_string($account_code) || !preg_match('/^\d{1,10}$/', $account_code)) {
        throw new Exception('account_chart_template_account_code_invalid', EQ_ERROR_INVALID_CONFIG);
    }
    if(isset($accounts_by_code[$account_code])) {
        throw new Exception('account_chart_template_account_code_duplicate', EQ_ERROR_INVALID_CONFIG);
    }

    $description = $account['description'] ?? null;
    if(!is_array($description) || !$description) {
        throw new Exception('account_chart_template_account_description_missing', EQ_ERROR_INVALID_CONFIG);
    }
    foreach($description as $language => $text) {
        if(!is_string($language) || !preg_match('/^[a-z]{2}$/', $language) || !is_string($text) || trim($text) === '') {
            throw new Exception('account_chart_template_account_description_invalid', EQ_ERROR_INVALID_CONFIG);
        }
    }
    $description = array_intersect_key($description, $installed_language_codes);
    if(!$description) {
        throw new Exception('account_chart_template_account_description_unavailable', EQ_ERROR_INVALID_CONFIG);
    }

    $account_type = $account['account_type'] ?? null;
    if(!is_string($account_type) || !isset($allowed_account_types[$account_type])) {
        throw new Exception('account_chart_template_account_type_invalid', EQ_ERROR_INVALID_CONFIG);
    }

    $operation_assignment = $account['operation_assignment'] ?? '';
    if(!is_string($operation_assignment) || !isset($allowed_operation_assignments[$operation_assignment])) {
        throw new Exception('account_chart_template_operation_assignment_invalid', EQ_ERROR_INVALID_CONFIG);
    }
    if($operation_assignment !== '') {
        if(isset($assignments_by_name[$operation_assignment])) {
            throw new Exception('account_chart_template_operation_assignment_duplicate', EQ_ERROR_INVALID_CONFIG);
        }
        $assignments_by_name[$operation_assignment] = $account_code;
    }

    if(isset($account['is_visible']) && !is_bool($account['is_visible'])) {
        throw new Exception('account_chart_template_account_visibility_invalid', EQ_ERROR_INVALID_CONFIG);
    }
    if(array_key_exists('parent_code', $account) && $account['parent_code'] !== null && !is_string($account['parent_code'])) {
        throw new Exception('account_chart_template_parent_code_invalid', EQ_ERROR_INVALID_CONFIG);
    }

    $accounts_by_code[$account_code] = [
        'code'                 => $account_code,
        'description'          => $description,
        'parent_code'          => $account['parent_code'] ?? null,
        'account_type'         => $account_type,
        'operation_assignment' => $operation_assignment,
        'is_visible'           => $account['is_visible'] ?? true
    ];
}

foreach($accounts_by_code as $account_code => &$account) {
    if($account['parent_code'] === null) {
        for($length = strlen($account_code) - 1; $length > 0; --$length) {
            $candidate = substr($account_code, 0, $length);
            if(isset($accounts_by_code[$candidate])) {
                $account['parent_code'] = $candidate;
                break;
            }
        }
    }
    if($account['parent_code'] !== null && !isset($accounts_by_code[$account['parent_code']])) {
        throw new Exception('account_chart_template_parent_unknown', EQ_ERROR_INVALID_CONFIG);
    }
    if($account['parent_code'] === $account_code) {
        throw new Exception('account_chart_template_parent_self_reference', EQ_ERROR_INVALID_CONFIG);
    }
}
unset($account);

$depths = [];
$visiting = [];
$get_depth = static function(string $account_code) use (
    &$get_depth,
    &$depths,
    &$visiting,
    $accounts_by_code
): int {
    if(isset($depths[$account_code])) {
        return $depths[$account_code];
    }
    if(isset($visiting[$account_code])) {
        throw new Exception('account_chart_template_hierarchy_cyclic', EQ_ERROR_INVALID_CONFIG);
    }
    $visiting[$account_code] = true;
    $parent_code = $accounts_by_code[$account_code]['parent_code'];
    $depths[$account_code] = $parent_code === null ? 0 : $get_depth($parent_code) + 1;
    unset($visiting[$account_code]);
    return $depths[$account_code];
};

$control_accounts = [];
foreach($accounts_by_code as $account_code => $account) {
    $get_depth($account_code);
    if($account['parent_code'] !== null) {
        $control_accounts[$account['parent_code']] = true;
    }
}

$definition['accounts'] = array_values($accounts_by_code);
usort($definition['accounts'], static function(array $left, array $right) use ($depths): int {
    $depth_comparison = $depths[$left['code']] <=> $depths[$right['code']];
    return $depth_comparison !== 0 ? $depth_comparison : strcmp($left['code'], $right['code']);
});
foreach($definition['accounts'] as &$account) {
    $account['is_control_account'] = isset($control_accounts[$account['code']]);
}
unset($account);
$definition['checksum'] = hash('sha256', $definition_json);

$templates = AccountsChartTemplate::search([
        ['catalog_code', '=', $definition['code']]
    ])
    ->read([
        'name',
        'organization_id',
        'catalog_code',
        'country_code',
        'profile',
        'source_version',
        'source_checksum'
    ]);
$template_ids = $templates->ids();
if(count($template_ids) > 1) {
    throw new Exception('account_chart_template_duplicate', EQ_ERROR_CONFLICT_OBJECT);
}

$template = $templates->first();
$adopted_legacy = false;
if(!$template) {
    $legacy_template_ids = [];
    foreach($definition['legacy_names'] as $legacy_name) {
        $legacy_templates = AccountsChartTemplate::search([
            ['name', '=', $legacy_name],
            ['organization_id', '=', null],
            ['catalog_code', '=', null]
        ]);
        foreach($legacy_templates->ids() as $legacy_template_id) {
            $legacy_template_ids[$legacy_template_id] = true;
        }
    }
    if(count($legacy_template_ids) > 1) {
        throw new Exception('account_chart_template_legacy_duplicate', EQ_ERROR_CONFLICT_OBJECT);
    }
    if($legacy_template_ids) {
        $template = AccountsChartTemplate::id(array_key_first($legacy_template_ids))
            ->read([
                'name',
                'organization_id',
                'catalog_code',
                'country_code',
                'profile',
                'source_version',
                'source_checksum'
            ])
            ->first();
        $adopted_legacy = true;
    }
}

if($template && !empty($template['source_checksum']) && $template['source_checksum'] !== $definition['checksum']) {
    throw new Exception('account_chart_template_version_conflict', EQ_ERROR_CONFLICT_OBJECT);
}

$created = false;
if(!$template) {
    $template = AccountsChartTemplate::create([
            'name'            => $definition['name'],
            'catalog_code'    => $definition['code'],
            'country_code'    => $definition['country'],
            'profile'         => $definition['profile'],
            'source_version'  => $definition['version'],
            'source_checksum' => null
        ])
        ->first();
    $created = true;
}

$template_id = $template['id'];
$existing_accounts = AccountTemplate::search([
        ['accounts_chart_id', '=', $template_id]
    ])
    ->read(['code']);
$account_ids_by_code = [];
foreach($existing_accounts as $account_id => $account) {
    $account_code = (string) ($account['code'] ?? '');
    if(isset($account_ids_by_code[$account_code])) {
        throw new Exception('account_chart_template_duplicate_account', EQ_ERROR_CONFLICT_OBJECT);
    }
    $account_ids_by_code[$account_code] = $account_id;
}

$definition_codes = array_fill_keys(array_column($definition['accounts'], 'code'), true);
$unknown_account_codes = array_diff_key($account_ids_by_code, $definition_codes);
if($unknown_account_codes) {
    throw new Exception('account_chart_template_contains_unknown_accounts', EQ_ERROR_CONFLICT_OBJECT);
}

if(
    !$created
    && !$adopted_legacy
    && $template['source_checksum'] === $definition['checksum']
    && count($account_ids_by_code) === count($definition_codes)
) {
    $context
        ->httpResponse()
        ->body([
            'id'      => $template_id,
            'code'    => $definition['code'],
            'version' => $definition['version'],
            'status'  => 'already_installed'
        ])
        ->send();
    return;
}

AccountsChartTemplate::id($template_id)->update([
    'name'            => $definition['name'],
    'catalog_code'    => $definition['code'],
    'country_code'    => $definition['country'],
    'profile'         => $definition['profile'],
    'source_version'  => $definition['version'],
    'source_checksum' => null
]);

foreach($definition['accounts'] as $account) {
    $parent_account_id = $account['parent_code'] === null
        ? null
        : $account_ids_by_code[$account['parent_code']];
    $base_description = $account['description'][$default_lang] ?? reset($account['description']);
    $values = [
        'accounts_chart_id'    => $template_id,
        'parent_account_id'    => $parent_account_id,
        'code'                 => $account['code'],
        'description'          => $base_description,
        'account_type'         => $account['account_type'],
        'is_control_account'   => $account['is_control_account'],
        'operation_assignment' => $account['operation_assignment'],
        'is_visible'           => $account['is_visible']
    ];

    if(isset($account_ids_by_code[$account['code']])) {
        $account_id = $account_ids_by_code[$account['code']];
        AccountTemplate::id($account_id)->update($values);
    }
    else {
        $created_account = AccountTemplate::create($values)->first();
        $account_id = $created_account['id'];
        $account_ids_by_code[$account['code']] = $account_id;
    }

    foreach($account['description'] as $language => $description) {
        if($language === $default_lang) {
            continue;
        }
        AccountTemplate::id($account_id)->update([
            'description' => $description,
            'name'        => null
        ], $language);
    }
}

AccountsChartTemplate::id($template_id)->update([
    'source_checksum' => $definition['checksum']
]);

$status = $created ? 'installed' : ($adopted_legacy ? 'adopted' : 'repaired');
$context
    ->httpResponse()
    ->status(201)
    ->body([
        'id'      => $template_id,
        'code'    => $definition['code'],
        'version' => $definition['version'],
        'status'  => $status
    ])
    ->send();

