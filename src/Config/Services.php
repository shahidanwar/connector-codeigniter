<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Config;

use CodeIgniter\Config\BaseService;
use LivingWeb\CodeIgniter\Http\CoreClient;
use LivingWeb\CodeIgniter\Http\RequestSigner;
use LivingWeb\CodeIgniter\Syncer;

/**
 * Discovered by CodeIgniter's service locator, so `service('servidgeClient')`
 * and `service('servidgeSyncer')` work anywhere once the namespace is
 * autoloaded. The 1.0 names `livingwebClient` and `livingwebSyncer` still work.
 */
class Services extends BaseService
{
    public static function servidgeClient(bool $getShared = true): CoreClient
    {
        if ($getShared) {
            return static::getSharedInstance('servidgeClient');
        }

        $config = Servidge::current();

        return new CoreClient(
            \Config\Services::curlrequest(['timeout' => $config->timeout, 'http_errors' => false], null, null, false),
            new RequestSigner($config->keyId, $config->secret),
            rtrim($config->baseUrl, '/'),
        );
    }

    public static function servidgeSyncer(bool $getShared = true): Syncer
    {
        if ($getShared) {
            return static::getSharedInstance('servidgeSyncer');
        }

        $config = Servidge::current();

        return new Syncer(static::servidgeClient(), $config->siteId, $config->indexable);
    }

    /** @deprecated 1.1 Use servidgeClient. */
    public static function livingwebClient(bool $getShared = true): CoreClient
    {
        return static::servidgeClient($getShared);
    }

    /** @deprecated 1.1 Use servidgeSyncer. */
    public static function livingwebSyncer(bool $getShared = true): Syncer
    {
        return static::servidgeSyncer($getShared);
    }
}
