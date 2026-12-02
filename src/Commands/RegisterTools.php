<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use LivingWeb\CodeIgniter\Config\Servidge;
use LivingWeb\CodeIgniter\Exceptions\ConnectorException;

/**
 * php spark servidge:tools:register [--list]
 *
 * Sends the tool definitions from Config\Servidge::$tools to the core,
 * replacing the ones this connector key registered before.
 */
class RegisterTools extends BaseCommand
{
    protected $group = 'Servidge';

    protected $name = 'servidge:tools:register';

    protected $description = 'Register this application\'s Servidge tools with the core';

    protected $usage = 'servidge:tools:register [--list]';

    protected $options = ['--list' => 'Show the tools the core has, without changing anything'];

    /** @param array<int|string, mixed> $params */
    public function run(array $params): int
    {
        $config = Servidge::current();
        $client = service('servidgeClient');

        try {
            if (CLI::getOption('list') !== null) {
                foreach ($client->tools()['tools'] as $tool) {
                    CLI::write(sprintf('%-24s %s %s', $tool['name'], $tool['enabled'] ? 'on ' : 'off', $tool['endpoint']));
                }

                return EXIT_SUCCESS;
            }

            $tools = $config->tools;
            foreach ($tools as &$tool) {
                if (isset($tool['endpoint']) && ! str_starts_with((string) $tool['endpoint'], 'http')) {
                    $tool['endpoint'] = base_url((string) $tool['endpoint']);
                }
            }
            unset($tool);

            $result = $client->registerTools($tools);
            CLI::write(sprintf('Registered %d tool(s), removed %d.', count($result['tools']), $result['removed']), 'green');
            foreach ($result['tools'] as $tool) {
                CLI::write('  '.$tool['name'].'  ->  '.$tool['endpoint']);
            }

            return EXIT_SUCCESS;
        } catch (ConnectorException $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }
    }
}
