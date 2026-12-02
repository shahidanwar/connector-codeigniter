<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter;

use LivingWeb\CodeIgniter\Contracts\DocumentMapper;
use LivingWeb\CodeIgniter\Exceptions\ConnectorException;
use LivingWeb\CodeIgniter\Http\CoreClient;

/**
 * Pushes the application's indexable records to the core, in batches that
 * respect the contract's limits (100 upserts, 500 deletes per request).
 */
final class Syncer
{
    public const UPSERT_BATCH = 100;

    public const DELETE_BATCH = 500;

    /** @var array<class-string, DocumentMapper> */
    private array $resolved = [];

    /** @param array<class-string, class-string<DocumentMapper>> $mappers model class => mapper class */
    public function __construct(
        private readonly CoreClient $client,
        private readonly string $siteId,
        private readonly array $mappers,
    ) {}

    /**
     * Push one record right away (used by the IndexableModel trait).
     *
     * @param  class-string  $modelClass
     * @return array{created: int, updated: int, unchanged: int, deleted: int}
     */
    public function pushRecord(string $modelClass, mixed $record, bool $deleted = false): array
    {
        $mapper = $this->mapperFor($modelClass);
        $externalId = $mapper->externalId($record);
        $document = $deleted ? null : $mapper->toDocument($record);

        $response = $document === null
            ? $this->client->ingest($this->siteId, delete: [$externalId])
            : $this->client->ingest($this->siteId, upsert: [$document + ['external_id' => $externalId]]);

        return $response['result'];
    }

    /**
     * Remove a record by id when it no longer exists locally.
     *
     * @param  class-string  $modelClass
     * @return array{created: int, updated: int, unchanged: int, deleted: int}
     */
    public function deleteExternal(string $modelClass, string $externalId): array
    {
        $this->mapperFor($modelClass); // validates the configuration

        return $this->client->ingest($this->siteId, delete: [$externalId])['result'];
    }

    /**
     * Push every indexable record of every mapped model, and remove records
     * the mapper no longer wants indexed.
     *
     * @param  callable(string $message): void|null  $report
     * @return array{created: int, updated: int, unchanged: int, deleted: int}
     */
    public function syncAll(?callable $report = null): array
    {
        $totals = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'deleted' => 0];
        $report ??= static fn (string $m): null => null;

        foreach (array_keys($this->mappers) as $modelClass) {
            $mapper = $this->mapperFor($modelClass);
            $upserts = [];
            $deletes = [];

            $report("Scanning {$modelClass}");

            foreach ($mapper->records() as $record) {
                $document = $mapper->toDocument($record);

                if ($document === null) {
                    $deletes[] = $mapper->externalId($record);
                } else {
                    $document['external_id'] ??= $mapper->externalId($record);
                    $upserts[] = $document;
                }

                if (count($upserts) >= self::UPSERT_BATCH) {
                    $this->add($totals, $this->client->ingest($this->siteId, upsert: $upserts)['result']);
                    $upserts = [];
                }
                if (count($deletes) >= self::DELETE_BATCH) {
                    $this->add($totals, $this->client->ingest($this->siteId, delete: $deletes)['result']);
                    $deletes = [];
                }
            }

            if ($upserts !== [] || $deletes !== []) {
                $this->add($totals, $this->client->ingest($this->siteId, $upserts, $deletes)['result']);
            }
        }

        return $totals;
    }

    /** @param class-string $modelClass */
    public function mapperFor(string $modelClass): DocumentMapper
    {
        foreach ($this->mappers as $candidate => $mapperClass) {
            if ($modelClass === $candidate || is_subclass_of($modelClass, $candidate)) {
                return $this->resolved[$candidate] ??= $this->resolve($mapperClass);
            }
        }

        throw ConnectorException::misconfigured('no mapper registered for '.$modelClass);
    }

    /** @param class-string<DocumentMapper> $class */
    private function resolve(string $class): DocumentMapper
    {
        if (! class_exists($class)) {
            throw ConnectorException::misconfigured("mapper {$class} does not exist");
        }

        $mapper = new $class;

        if (! $mapper instanceof DocumentMapper) {
            throw ConnectorException::misconfigured("{$class} must implement DocumentMapper");
        }

        return $mapper;
    }

    /**
     * @param  array{created: int, updated: int, unchanged: int, deleted: int}  $totals
     * @param  array<string, mixed>  $result
     */
    private function add(array &$totals, array $result): void
    {
        foreach ($totals as $k => $v) {
            $totals[$k] = $v + (int) ($result[$k] ?? 0);
        }
    }
}
