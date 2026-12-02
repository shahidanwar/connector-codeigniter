<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Contracts;

/**
 * Turns one of the application's records into a connector document
 * (packages/connector-contract/schema/document.schema.json). Records are
 * whatever your model returns: arrays, entities or objects.
 *
 * Only public content may be returned. If a record must not be indexed
 * (draft, unpublished, private), return null from toDocument() and it is
 * removed from the index instead.
 */
interface DocumentMapper
{
    /**
     * Every record this mapper may index, lazily if the table is large.
     *
     * @return iterable<mixed>
     */
    public function records(): iterable;

    /** Stable id on this platform, e.g. "page:{$record['id']}". */
    public function externalId(mixed $record): string;

    /**
     * The same id from a primary key alone, for records that no longer
     * exist locally (hard deletes), e.g. "page:{$key}".
     */
    public function externalIdForKey(int|string $key): string;

    /**
     * @return array<string, mixed>|null the document, or null if the record must not be indexed
     */
    public function toDocument(mixed $record): ?array;
}
