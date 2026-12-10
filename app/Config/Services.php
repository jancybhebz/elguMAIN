<?php

namespace Config;

use CodeIgniter\Autoloader\FileLocator;
use CodeIgniter\Autoloader\FileLocatorCached;
use CodeIgniter\Cache\FactoriesCache\FileVarExportHandler;
use CodeIgniter\Config\BaseService;
use Config\Optimize;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /**
     * Use a separate locator cache for each resolved project root and OS.
     * FileLocatorCache stores absolute paths, which cannot safely be shared
     * when writable/cache is copied between Windows and Linux deployments.
     */
    public static function locator(bool $getShared = true)
    {
        if ($getShared) {
            if (! isset(static::$instances['locator'])) {
                $cacheEnabled = class_exists(Optimize::class)
                    && (new Optimize())->locatorCacheEnabled;

                if ($cacheEnabled) {
                    $rootPath = realpath(ROOTPATH) ?: ROOTPATH;
                    $cachePath = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR
                        . 'locator-' . strtolower(PHP_OS_FAMILY) . '-'
                        . substr(hash('sha256', $rootPath), 0, 20);

                    static::$instances['locator'] = new FileLocatorCached(
                        new FileLocator(static::autoloader()),
                        new FileVarExportHandler($cachePath)
                    );
                } else {
                    static::$instances['locator'] = new FileLocator(static::autoloader());
                }
            }

            return static::$mocks['locator'] ?? static::$instances['locator'];
        }

        return new FileLocator(static::autoloader());
    }

    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */
}
