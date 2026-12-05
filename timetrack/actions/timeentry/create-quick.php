<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2024
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use core\setting\Setting;
use timetrack\Project;
use timetrack\TimeEntry;

[$params, $providers] = eQual::announce([
    'description'   => 'Quick create a time entry with minimal information.',
    'params'        => [
        'project_id' => [
            'type'              => 'many2one',
            'foreign_object'    => 'timetrack\Project',
            'description'       => 'Time entry project.',
            'required'          => true
        ],
        'origin' => [
            'type'              => 'string',
            'description'       => 'Time entry origin.',
            'selection'         => [
                'project',
                'backlog',
                'email',
                'support'
            ],
            'required'          => true
        ],
        'reference' => [
            'type'              => 'string',
            'description'       => 'Reference completing the origin.',
            'required'          => true
        ],
        'description' => [
            'type'              => 'string',
            'description'       => 'Short description.',
            'required'          => true
        ],
        'date' => [
            'type'              => 'date',
            'description'       => 'Date on which the task was performed.',
            'default'           => function () { return time(); }
        ],
        'is_full_day' => [
            'type'              => 'boolean',
            'description'       => 'The task of the entry was performed for a whole day.',
            'default'           => false
        ],
        'duration' => [
            'type'              => 'time',
            'description'       => 'Task duration.',
            'visible'           => ['is_full_day', '=', false],
            'default'           => 900
        ]
    ],
    'access'        => [
        'visibility'    => 'protected'
    ],
    'response'      => [
        'content-type'  => 'application/json',
        'charset'       => 'utf-8',
        'accept-origin' => '*'
    ],
    'providers'     => ['context', 'auth']
]);

/**
 * @var \equal\php\Context                  $context
 * @var \equal\auth\AuthenticationManager   $auth
 */
['context' => $context, 'auth' => $auth] = $providers;

$user_id = $auth->userId();

if($user_id <= 0) {
    throw new Exception('unknown_user', EQ_ERROR_NOT_ALLOWED);
}

$project = Project::id($params['project_id'])->first();

if(!isset($project)) {
    throw new Exception('unknown_project', EQ_ERROR_UNKNOWN_OBJECT);
}

// compute start and end times, based on timezone set in settings
$date = $params['date'];

if($params['is_full_day']) {
    // #todo - read schedule values from settings
    $start = (9 * 3600);
    $end = (17 * 3600);
}
// use current time to define start and end (that are not passed as param)
else {
    // compute start time according to received duration and timezone set in config
    $tz_offset = 0;

    $time_zone = Setting::get_value('core', 'locale', 'time.zone');
    if(!is_null($time_zone)) {
        $tz = new DateTimeZone($time_zone);
        // timezone offset in seconds to apply, depending on the date of the time entry
        $tz_offset = $tz->getOffset(new DateTime());
    }

    $begin = time() - strtotime("midnight") - $params['duration'] + $tz_offset;
    $start = (int) (floor(floatval($begin) / 60 / 15) * 15 * 60);
    $end = $start + intval($params['duration']);
}

TimeEntry::create([
        'description' => $params['description'],
        'reference'   => $params['reference'] ?? '',
    ])
    // trigger onupdate events
    ->update([
        'project_id'  => $params['project_id'],
        'origin'      => $params['origin'],
        'date'        => $date,
        'time_start'  => $start,
        'time_end'    => $end
    ])
    ->transition('submit');

$context
    ->httpResponse()
    ->status(201)
    ->send();
