<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Config;

/**
 * The 1.0 name of the settings class, kept so apps that extend it in
 * app/Config/LivingWeb.php or set `livingweb.*` in `.env` keep working.
 * New apps use Servidge.
 *
 * @deprecated 1.1 Use Servidge.
 */
class LivingWeb extends Servidge {}
