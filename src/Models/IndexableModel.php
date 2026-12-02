<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Models;

use LivingWeb\CodeIgniter\Config\Servidge;
use Throwable;

/**
 * Pushes a record to the core when it is inserted, updated or deleted
 * through this model. Add the trait to a CodeIgniter\Model subclass whose
 * class is listed in Config\Servidge::$indexable.
 *
 * If your model defines its own initialize(), call
 * `$this->registerServidgeEvents()` from it (the 1.0 name
 * `registerLivingWebEvents()` still works).
 *
 * Failures are logged, never thrown: the application's own save must not
 * fail because the index is unreachable. `php spark servidge:sync`
 * reconciles anything missed. Updates made with a where() instead of ids
 * cannot be attributed to records and are left to the reconciliation too.
 */
trait IndexableModel
{
    protected function initialize(): void
    {
        $this->registerServidgeEvents();
    }

    /** @deprecated 1.1 Use registerServidgeEvents(). */
    protected function registerLivingWebEvents(): void
    {
        $this->registerServidgeEvents();
    }

    protected function registerServidgeEvents(): void
    {
        $this->afterInsert[] = 'servidgeAfterWrite';
        $this->afterUpdate[] = 'servidgeAfterWrite';
        $this->afterDelete[] = 'servidgeAfterDelete';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function servidgeAfterWrite(array $data): array
    {
        foreach ($this->servidgeIds($data) as $id) {
            $this->servidgePush($id);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function servidgeAfterDelete(array $data): array
    {
        foreach ($this->servidgeIds($data) as $id) {
            $this->servidgePush($id);
        }

        return $data;
    }

    /**
     * Re-read the record so the mapper sees exactly what is stored (casts,
     * defaults, soft-delete state); a missing row means "remove".
     */
    protected function servidgePush(int|string $id): void
    {
        $config = Servidge::current();
        if (! $config->observe) {
            return;
        }

        try {
            $syncer = service('servidgeSyncer');
            $record = $this->withDeleted(false)->find($id);

            if ($record === null) {
                $syncer->deleteExternal(static::class, $syncer->mapperFor(static::class)->externalIdForKey($id));
            } else {
                $syncer->pushRecord(static::class, $record);
            }
        } catch (Throwable $e) {
            log_message('warning', 'Servidge: failed to push '.static::class.'#'.$id.': '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int|string>
     */
    private function servidgeIds(array $data): array
    {
        $ids = $data['id'] ?? null;
        if ($ids === null || $ids === [] || $ids === '' || $ids === 0) {
            return [];
        }

        return is_array($ids) ? array_values($ids) : [$ids];
    }
}
