<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Commands;

/**
 * php spark livingweb:tools:register: the 1.0 name of servidge:tools:register, kept so existing cron jobs keep working.
 */
class LegacyRegisterTools extends RegisterTools
{
    protected $name = 'livingweb:tools:register';

    protected $description = 'Old name for servidge:tools:register';

    protected $usage = 'livingweb:tools:register [--list]';
}
