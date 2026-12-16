<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\ProductImage;
use App\Models\Store;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Queues WebP copies for images uploaded before they were made automatically
 * (or after changing the sizes, with --force). The queue worker does the work.
 */
class MakeImageVariantsCommand extends Command
{
    protected $signature = 'images:variants {--force : Remake copies that already exist}';

    protected $description = 'Queue resized WebP copies for uploaded images that have none';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $queued = 0;

        /** @var list<class-string<Model>> $models */
        $models = [ProductImage::class, Store::class, Category::class];

        foreach ($models as $class) {
            $query = $class::query()->where(function (Builder $q) use ($class, $force) {
                foreach ($class::imageColumns() as $path => $variants) {
                    $q->orWhere(fn (Builder $c) => $force
                        ? $c->whereNotNull($path)
                        : $c->whereNotNull($path)->whereNull($variants));
                }
            });

            $query->lazyById(200)->each(function (Model $model) use (&$queued, $force) {
                $queued += $model->queueMissingImageVariants($force);
            });
        }

        $this->components->info($queued === 0
            ? 'Every image already has its copies.'
            : "Queued copies for {$queued} ".str('image')->plural($queued).'. The queue worker makes them.');

        return self::SUCCESS;
    }
}
