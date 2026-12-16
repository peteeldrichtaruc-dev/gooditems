<?php

namespace App\Jobs;

use App\Support\ImageResizer;
use App\Support\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Writes the WebP copies of one image column (HasImageVariants) and records
 * them on the model. Skips quietly if the image was replaced or removed in the
 * meantime, or the file can't be read: the original keeps being shown.
 */
class MakeImageVariants implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public Model $model,
        public string $pathColumn,
        public string $variantsColumn,
        public string $path,
    ) {}

    public function handle(): void
    {
        $model = $this->model->fresh();
        if ($model === null || $model->getAttribute($this->pathColumn) !== $this->path) {
            return;
        }

        $disk = Media::disk();
        if (! $disk->exists($this->path)) {
            Log::warning('Image copies skipped: file missing.', ['path' => $this->path]);

            return;
        }

        try {
            $result = ImageResizer::copies((string) $disk->get($this->path));
        } catch (RuntimeException $e) {
            Log::warning('Image copies skipped: '.$e->getMessage(), ['path' => $this->path]);

            return;
        }

        foreach ($result['copies'] as $width => $bytes) {
            $disk->put(Media::variantPath($this->path, $width), $bytes, ['visibility' => 'public']);
        }

        $model->forceFill([$this->variantsColumn => [
            'width' => $result['width'],
            'height' => $result['height'],
            'widths' => array_keys($result['copies']),
        ]])->saveQuietly();
    }
}
