<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Commands;

/**
 * php spark livingweb:sync: the 1.0 name of servidge:sync, kept so existing cron jobs keep working.
 */
class LegacySync extends Sync
{
    protected $name = 'livingweb:sync';

    protected $description = 'Old name for servidge:sync';

    protected $usage = 'livingweb:sync [--check]';
}
