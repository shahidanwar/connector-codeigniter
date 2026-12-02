<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Models;

use LivingWeb\CodeIgniter\Config\LivingWeb;
use Throwable;

/**
 * Pushes a record to the core when it is inserted, updated or deleted
 * through this model. Add the trait to a CodeIgniter\Model subclass whose
 * class is listed in Config\LivingWeb::$indexable.
 *
 * If your model defines its own initialize(), call
 * `$this->registerLivingWebEvents()` from it.
 *
 * Failures are logged, never thrown: the application's own save must not
 * fail because the index is unreachable. `php spark livingweb:sync`
 * reconciles anything missed. Updates made with a where() instead of ids
 * cannot be attributed to records and are left to the reconciliation too.
 */
trait IndexableModel
{
    protected function initialize(): void
    {
        $this->registerLivingWebEvents();
    }

    protected function registerLivingWebEvents(): void
    {
        $this->afterInsert[] = 'livingwebAfterWrite';
        $this->afterUpdate[] = 'livingwebAfterWrite';
        $this->afterDelete[] = 'livingwebAfterDelete';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function livingwebAfterWrite(array $data): array
    {
        foreach ($this->livingwebIds($data) as $id) {
            $this->livingwebPush($id);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function livingwebAfterDelete(array $data): array
    {
        foreach ($this->livingwebIds($data) as $id) {
            $this->livingwebPush($id);
        }

        return $data;
    }

    /**
     * Re-read the record so the mapper sees exactly what is stored (casts,
     * defaults, soft-delete state); a missing row means "remove".
     */
    protected function livingwebPush(int|string $id): void
    {
        /** @var LivingWeb $config */
        $config = config('LivingWeb');
        if (! $config->observe) {
            return;
        }

        try {
            $syncer = service('livingwebSyncer');
            $record = $this->withDeleted(false)->find($id);

            if ($record === null) {
                $syncer->deleteExternal(static::class, $syncer->mapperFor(static::class)->externalIdForKey($id));
            } else {
                $syncer->pushRecord(static::class, $record);
            }
        } catch (Throwable $e) {
            log_message('warning', 'LivingWeb: failed to push '.static::class.'#'.$id.': '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int|string>
     */
    private function livingwebIds(array $data): array
    {
        $ids = $data['id'] ?? null;
        if ($ids === null || $ids === [] || $ids === '' || $ids === 0) {
            return [];
        }

        return is_array($ids) ? array_values($ids) : [$ids];
    }
}
