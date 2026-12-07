<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting\analytic;

use equal\orm\Model;

class AnalyticAxis extends Model {

    public static function getName() {
        return 'Analytic Axis';
    }

    public static function getDescription() {
        return 'An analytic axis defines an independent dimension used to allocate accounting entry line amounts.';
    }

    public static function getColumns() {
        return [
            'name' => [
                'type'        => 'string',
                'description' => 'Name of the analytic axis.',
                'required'    => true
            ],

            'code' => [
                'type'        => 'string',
                'description' => 'Functional code identifying the analytic axis within its chart.',
                'required'    => true
            ],

            'description' => [
                'type'        => 'string',
                'description' => 'Short description of the analytic axis.'
            ],

            'is_required' => [
                'type'        => 'boolean',
                'description' => 'Whether the axis requires an allocation when rules are applied.',
                'default'     => false
            ],

            'is_active' => [
                'type'        => 'boolean',
                'description' => 'Whether the analytic axis can be used by analytic rules.',
                'default'     => true
            ],

            'analytic_chart_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\analytic\AnalyticChart',
                'description'    => 'Analytic chart containing the axis.',
                'required'       => true,
                'ondelete'       => 'cascade'
            ],

            'analytic_rule_lines_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\analytic\AnalyticRuleLine',
                'foreign_field'  => 'analytic_axis_id',
                'description'    => 'Analytic rule lines using this axis.'
            ]
        ];
    }

    public function getUniques(): array {
        return [
            ['analytic_chart_id', 'code']
        ];
    }
}
