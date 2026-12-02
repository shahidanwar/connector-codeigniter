<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Config;

use CodeIgniter\Config\BaseConfig;
use LivingWeb\CodeIgniter\Contracts\DocumentMapper;

/**
 * Connector settings. Set them in `.env` with the usual CodeIgniter config
 * prefix (`servidge.keyId = lw_k_...`) or override this class in
 * app/Config/Servidge.php for the `$indexable` map, which cannot come
 * from the environment.
 *
 * The 1.0 names keep working: `livingweb.*` values in `.env` fill any
 * setting that has no `servidge.*` value, and an app that still overrides
 * app/Config/LivingWeb.php is used when it has no app/Config/Servidge.php.
 */
class Servidge extends BaseConfig
{
    /** Base URL of the Servidge core, without a trailing slash. */
    public string $baseUrl = 'https://servidge.com/livingweb';

    /** Connector key (server to server), minted in the portal under API keys. */
    public string $keyId = '';

    /** Shown once when the key is created. */
    public string $secret = '';

    /** The site this application syncs to, from the portal's Sites page. */
    public string $siteId = '';

    /** Widget key (public), printed by the `servidge_widget()` helper. */
    public string $widgetKeyId = '';

    /** URL of the widget script; empty means `{baseUrl}/widget.js`. */
    public string $widgetUrl = '';

    /**
     * Model class => mapper class implementing DocumentMapper. Example:
     *
     *   \App\Models\PageModel::class => \App\Servidge\PageMapper::class,
     *
     * @var array<class-string, class-string<DocumentMapper>>
     */
    public array $indexable = [];

    /** Push changes as they happen from models using the IndexableModel trait. */
    public bool $observe = true;

    /**
     * Mint an identity token for the signed-in user automatically in
     * `servidge_widget()` (identity.md). The callable returns
     * [subject, ['email' => ..., 'name' => ...]] or null when nobody is
     * signed in. Example for CodeIgniter Shield:
     *
     *   public $identityResolver = [\App\Servidge\Identity::class, 'current'];
     *
     * @var callable|array{0: class-string, 1: string}|null
     */
    public $identityResolver = null;

    /** Lifetime of minted identity tokens, in seconds (at most 86400). */
    public int $identityTtl = 3600;

    /**
     * Tools this application exposes to the assistant (tools.md). Register
     * with `php spark servidge:tools:register`; protect the routes with the
     * VerifyToolRequest filter. Relative endpoints are resolved with base_url().
     *
     * @var array<int, array<string, mixed>>
     */
    public array $tools = [];

    /** HTTP timeout in seconds for calls to the core. */
    public int $timeout = 15;

    public function __construct()
    {
        parent::__construct();

        if (static::class === LivingWeb::class) {
            return;
        }
        foreach (get_object_vars($this) as $name => $value) {
            if (self::envValue('servidge.'.$name) !== null || ($legacy = self::envValue('livingweb.'.$name)) === null) {
                continue;
            }
            $this->{$name} = match (true) {
                is_bool($value) => in_array(strtolower($legacy), ['1', 'true', 'on', 'yes'], true),
                is_int($value) => (int) $legacy,
                is_string($value) => $legacy,
                default => $value,
            };
        }
    }

    /** The settings in use: app/Config/Servidge.php, else an app's 1.0 app/Config/LivingWeb.php, else these defaults. */
    public static function current(): self
    {
        /** @var self $config */
        $config = config('Servidge');
        if ($config::class === self::class) {
            $legacy = config('LivingWeb');
            if ($legacy instanceof self && $legacy::class !== LivingWeb::class) {
                return $legacy;
            }
        }

        return $config;
    }

    private static function envValue(string $key): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return is_string($value) ? $value : null;
    }
}
