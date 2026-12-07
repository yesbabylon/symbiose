<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace finance\accounting;

use equal\orm\Model;

/**
 * Common chart schema shared by templates and organization charts.
 */
abstract class AccountsChartAbstract extends Model {

    public static function getName() {
        return 'Chart of Accounts';
    }

    public static function getDescription() {
        return 'An organizational list containing the financial accounts used by an organization or as a reusable template.';
    }

    public static function getColumns(): array {
        return [
            'name' => [
                'type'        => 'string',
                'description' => 'Name of the chart of accounts.',
                'required'    => true
            ],

            'organization_id' => [
                'type'           => 'many2one',
                'foreign_object' => 'identity\Organization',
                'description'    => 'Organization owning the chart; empty for a reusable template.',
                'ondelete'       => 'cascade'
            ]
        ];
    }
}
