<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting\analytic;

use equal\orm\Model;

class AnalyticRule extends Model {

    public static function getName() {
        return 'Analytic Rule';
    }

    public static function getDescription() {
        return 'An analytic rule defines how an accounting entry line amount is distributed across analytic axes.';
    }

    public static function getColumns() {
        return [
            'name' => [
                'type'        => 'string',
                'description' => 'Name of the analytic rule.',
                'required'    => true
            ],

            'description' => [
                'type'        => 'string',
                'description' => 'Short description of the analytic rule.'
            ],

            'is_active' => [
                'type'        => 'boolean',
                'description' => 'Whether the analytic rule can be applied.',
                'default'     => true
            ],

            'analytic_chart_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\analytic\AnalyticChart',
                'description'    => 'Analytic chart containing the rule.',
                'required'       => true,
                'ondelete'       => 'cascade'
            ],

            'analytic_rule_lines_ids' => [
                'type'           => 'one2many',
                'foreign_object' => 'finance\accounting\analytic\AnalyticRuleLine',
                'foreign_field'  => 'analytic_rule_id',
                'description'    => 'Distribution lines belonging to the analytic rule.',
                'ondetach'       => 'delete'
            ]
        ];
    }

    public function getUniques(): array {
        return [
            ['analytic_chart_id', 'name']
        ];
    }
}
