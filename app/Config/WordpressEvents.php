<?php

namespace Config;

use App\Libraries\Wordpress\SyncDispatcher;
use CodeIgniter\Events\Events;

/**
 * Registers non-blocking domain event listeners for `lgu.wp.{module}.{action}`
 * at Events::PRIORITY_LOW so core LGU CRUD transactions never block on HTTP I/O.
 */
$modules = config(WordpressIntegration::class)->canonicalModules;
$actions = ['created', 'updated', 'published', 'archived'];

foreach ($modules as $module) {
    foreach ($actions as $action) {
        $eventName = "lgu.wp.{$module}.{$action}";
        Events::on($eventName, static function (int $recordId, array $context = []) use ($module, $action): void {
            SyncDispatcher::enqueueOrDispatch($module, $recordId, $action, $context);
        }, Events::PRIORITY_LOW);
    }
}
