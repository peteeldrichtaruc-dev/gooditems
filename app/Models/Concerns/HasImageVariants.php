<?php

namespace App\Models\Concerns;

use App\Jobs\MakeImageVariants;
use Illuminate\Database\Eloquent\Model;

/**
 * Image columns that get resized WebP copies. Whenever a path column changes,
 * its variants column is cleared and MakeImageVariants is queued (after the
 * transaction commits), so no upload path can forget it.
 *
 * Models list them in imageColumns(): ['logo_path' => 'logo_variants', …].
 */
trait HasImageVariants
{
    /** @return array<string, string> path column => variants column */
    abstract public static function imageColumns(): array;

    public static function bootHasImageVariants(): void
    {
        static::saving(function (Model $model) {
            foreach (static::imageColumns() as $path => $variants) {
                if ($model->isDirty($path)) {
                    $model->setAttribute($variants, null);
                }
            }
        });

        static::saved(function (Model $model) {
            foreach (static::imageColumns() as $path => $variants) {
                $value = $model->getAttribute($path);
                if ($model->isDirty($path) && is_string($value) && $value !== '') {
                    MakeImageVariants::dispatch($model, $path, $variants, $value)->afterCommit();
                }
            }
        });
    }

    /** Queue copies for every image of this model that has none yet. */
    public function queueMissingImageVariants(bool $force = false): int
    {
        $queued = 0;
        foreach (static::imageColumns() as $path => $variants) {
            $value = $this->getAttribute($path);
            if (is_string($value) && $value !== '' && ($force || $this->getAttribute($variants) === null)) {
                MakeImageVariants::dispatch($this, $path, $variants, $value);
                $queued++;
            }
        }

        return $queued;
    }
}
