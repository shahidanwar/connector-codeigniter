<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Config;

use CodeIgniter\Config\BaseService;
use LivingWeb\CodeIgniter\Http\CoreClient;
use LivingWeb\CodeIgniter\Http\RequestSigner;
use LivingWeb\CodeIgniter\Syncer;

/**
 * Discovered by CodeIgniter's service locator, so `service('livingwebClient')`
 * and `service('livingwebSyncer')` work anywhere once the namespace is
 * autoloaded.
 */
class Services extends BaseService
{
    public static function livingwebClient(bool $getShared = true): CoreClient
    {
        if ($getShared) {
            return static::getSharedInstance('livingwebClient');
        }

        /** @var LivingWeb $config */
        $config = config('LivingWeb');

        return new CoreClient(
            \Config\Services::curlrequest(['timeout' => $config->timeout, 'http_errors' => false], null, null, false),
            new RequestSigner($config->keyId, $config->secret),
            rtrim($config->baseUrl, '/'),
        );
    }

    public static function livingwebSyncer(bool $getShared = true): Syncer
    {
        if ($getShared) {
            return static::getSharedInstance('livingwebSyncer');
        }

        /** @var LivingWeb $config */
        $config = config('LivingWeb');

        return new Syncer(static::livingwebClient(), $config->siteId, $config->indexable);
    }
}
