<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use LivingWeb\CodeIgniter\Config\LivingWeb;
use LivingWeb\CodeIgniter\Exceptions\ConnectorException;

/**
 * php spark livingweb:sync [--check]
 */
class Sync extends BaseCommand
{
    protected $group = 'LivingWeb';

    protected $name = 'livingweb:sync';

    protected $description = 'Push every indexable record to the LivingWeb core and reconcile removals';

    protected $usage = 'livingweb:sync [--check]';

    protected $options = ['--check' => 'Only verify the connection and show the site'];

    /** @param array<int|string, mixed> $params */
    public function run(array $params): int
    {
        /** @var LivingWeb $config */
        $config = config('LivingWeb');
        $client = service('livingwebClient');

        try {
            $ping = $client->ping();
        } catch (ConnectorException $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf('Connected as "%s" (account %s, plan %s).', $ping['key']['name'], $ping['account']['name'], $ping['account']['plan']), 'green');

        $site = null;
        foreach ($ping['sites'] ?? [] as $candidate) {
            if (($candidate['id'] ?? null) === $config->siteId) {
                $site = $candidate;
            }
        }

        if ($site === null) {
            CLI::error("Site {$config->siteId} is not reachable with this key. Sites available: ".implode(', ', array_column($ping['sites'] ?? [], 'id')));

            return EXIT_ERROR;
        }

        CLI::write("Site: {$site['name']} ({$site['url']}), {$site['indexed_documents_count']} documents indexed.");

        if (array_key_exists('check', $params) || CLI::getOption('check') !== null) {
            return EXIT_SUCCESS;
        }

        if ($config->indexable === []) {
            CLI::write('No indexable models configured (Config\LivingWeb::$indexable). Nothing to sync.', 'yellow');

            return EXIT_SUCCESS;
        }

        try {
            $totals = service('livingwebSyncer')->syncAll(static fn (string $m) => CLI::write($m));
        } catch (ConnectorException $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf('Done: %d created, %d updated, %d unchanged, %d deleted.', $totals['created'], $totals['updated'], $totals['unchanged'], $totals['deleted']), 'green');

        return EXIT_SUCCESS;
    }
}
