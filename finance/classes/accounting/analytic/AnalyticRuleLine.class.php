<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting\analytic;

use equal\orm\Model;

class AnalyticRuleLine extends Model {

    public static function getName() {
        return 'Analytic Rule Line';
    }

    public static function getDescription() {
        return 'An analytic rule line defines the share assigned to one analytic axis and the expected object class.';
    }

    public static function getColumns() {
        return [
            'name' => [
                'type'        => 'string',
                'description' => 'Name used to identify the analytic rule line.',
                'required'    => true
            ],

            'share' => [
                'type'        => 'float',
                'usage'       => 'amount/percent',
                'description' => 'Share of the entry line amount assigned by this rule line.',
                'default'     => 1.0,
                'required'    => true
            ],

            'object_class' => [
                'type'        => 'string',
                'description' => 'ORM class of the analytic object resolved at rule application.'
            ],

            'analytic_rule_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\analytic\AnalyticRule',
                'description'    => 'Parent analytic rule.',
                'required'       => true,
                'ondelete'       => 'cascade'
            ],

            'analytic_axis_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\analytic\AnalyticAxis',
                'description'    => 'Analytic axis to which the share applies.',
                'required'       => true
            ],

            'analytic_allocations_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\analytic\AnalyticAllocation',
                'foreign_field'  => 'analytic_rule_line_id',
                'description'    => 'Accounting allocations generated from this rule line.'
            ]
        ];
    }

    public static function getConstraints() {
        return [
            'share' => [
                'invalid_share' => [
                    'message'  => 'The analytic rule line share must be greater than zero and lower than or equal to one.',
                    'function' => function($share, $values) {
                        return (float) $share > 0.0 && (float) $share <= 1.0;
                    }
                ]
            ]
        ];
    }

    public static function getPolicies(): array {
        return array_merge(parent::getPolicies(), [
            'is_unused' => [
                'description' => 'Check that no accounting allocation uses the analytic rule line.',
                'function'    => 'policyIsUnused'
            ]
        ]);
    }

    public static function getOperationPolicies(): array {
        return array_replace_recursive(parent::getOperationPolicies(), [
            EQ_R_UPDATE => [
                'name'             => ['is_unused'],
                'share'            => ['is_unused'],
                'object_class'     => ['is_unused'],
                'analytic_rule_id' => ['is_unused'],
                'analytic_axis_id' => ['is_unused']
            ],
            EQ_R_DELETE => [
                '*' => ['is_unused']
            ]
        ]);
    }

    protected static function policyIsUnused($self): array {
        $result = [];

        $self->read(['analytic_allocations_ids']);
        foreach($self as $id => $rule_line) {
            if(count($rule_line['analytic_allocations_ids']) > 0) {
                $result[$id] = [
                    'analytic_rule_line_in_use' => 'An analytic rule line used by accounting allocations cannot be changed or deleted.'
                ];
            }
        }

        return $result;
    }
}
