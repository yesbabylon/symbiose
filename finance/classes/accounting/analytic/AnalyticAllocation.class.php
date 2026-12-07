<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting\analytic;

use equal\orm\Model;

class AnalyticAllocation extends Model {

    public static function getName() {
        return 'Analytic Allocation';
    }

    public static function getDescription() {
        return 'An analytic allocation stores the amount assigned to an analytic rule line for one accounting entry line.';
    }

    public static function getColumns() {
        return [
            'amount' => [
                'type'        => 'float',
                'usage'       => 'amount/money:4',
                'description' => 'Signed amount allocated to the analytic target.',
                'required'    => true
            ],

            'accounting_entry_line_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\AccountingEntryLine',
                'description'    => 'Accounting entry line receiving the analytic allocation.',
                'required'       => true,
                'ondelete'       => 'cascade'
            ],

            'analytic_rule_line_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'finance\accounting\analytic\AnalyticRuleLine',
                'description'    => 'Analytic rule line that produced the allocation.',
                'required'       => true,
                'dependents'     => ['analytic_axis_id', 'object_class']
            ],

            'analytic_axis_id' => [
                'type'           => 'computed',
                'result_type'    => 'many2one',
                'foreign_object' => 'finance\accounting\analytic\AnalyticAxis',
                'description'    => 'Analytic axis inherited from the analytic rule line.',
                'relation'       => ['analytic_rule_line_id' => 'analytic_axis_id'],
                'store'          => true,
                'readonly'       => true
            ],

            'object_id' => [
                'type'        => 'integer',
                'description' => 'Identifier of the analytic object resolved at rule application.'
            ],

            'object_class' => [
                'type'        => 'computed',
                'result_type' => 'string',
                'description' => 'Optional ORM class inherited from the analytic rule line.',
                'relation'    => ['analytic_rule_line_id' => 'object_class'],
                'store'       => true,
                'readonly'    => true
            ]
        ];
    }

    public function getUniques(): array {
        return [
            ['accounting_entry_line_id', 'analytic_rule_line_id']
        ];
    }
}
