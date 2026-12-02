<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Config;

use CodeIgniter\Config\BaseConfig;
use LivingWeb\CodeIgniter\Contracts\DocumentMapper;

/**
 * Connector settings. Set them in `.env` with the usual CodeIgniter config
 * prefix (`livingweb.keyId = lw_k_...`) or override this class in
 * app/Config/LivingWeb.php for the `$indexable` map, which cannot come
 * from the environment.
 */
class LivingWeb extends BaseConfig
{
    /** Base URL of the LivingWeb core, without a trailing slash. */
    public string $baseUrl = 'https://api.livingweb.example';

    /** Connector key (server to server), minted in the portal under API keys. */
    public string $keyId = '';

    /** Shown once when the key is created. */
    public string $secret = '';

    /** The site this application syncs to, from the portal's Sites page. */
    public string $siteId = '';

    /** Widget key (public), printed by the `livingweb_widget()` helper. */
    public string $widgetKeyId = '';

    /** URL of the widget script; empty means `{baseUrl}/widget.js`. */
    public string $widgetUrl = '';

    /**
     * Model class => mapper class implementing DocumentMapper. Example:
     *
     *   \App\Models\PageModel::class => \App\LivingWeb\PageMapper::class,
     *
     * @var array<class-string, class-string<DocumentMapper>>
     */
    public array $indexable = [];

    /** Push changes as they happen from models using the IndexableModel trait. */
    public bool $observe = true;

    /**
     * Mint an identity token for the signed-in user automatically in
     * `livingweb_widget()` (identity.md). The callable returns
     * [subject, ['email' => ..., 'name' => ...]] or null when nobody is
     * signed in. Example for CodeIgniter Shield:
     *
     *   public $identityResolver = [\App\LivingWeb\Identity::class, 'current'];
     *
     * @var callable|array{0: class-string, 1: string}|null
     */
    public $identityResolver = null;

    /** Lifetime of minted identity tokens, in seconds (at most 86400). */
    public int $identityTtl = 3600;

    /**
     * Tools this application exposes to the assistant (tools.md). Register
     * with `php spark livingweb:tools:register`; protect the routes with the
     * VerifyToolRequest filter. Relative endpoints are resolved with base_url().
     *
     * @var array<int, array<string, mixed>>
     */
    public array $tools = [];

    /** HTTP timeout in seconds for calls to the core. */
    public int $timeout = 15;
}
