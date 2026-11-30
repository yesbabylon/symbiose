<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

namespace infra\cloud;

use core\security\Credential;

class CloudProjectCredential extends Credential {

    public static function getDescription(): string {
        return 'Credentials used to access a cloud project.';
    }

    public static function getColumns(): array {
        return [

            'cloud_project_id' => [
                'type'              => 'many2one',
                'foreign_object'    => 'infra\cloud\CloudProject',
                'description'       => 'Cloud project accessed with the credentials.',
                'required'          => true
            ]

        ];
    }
}
