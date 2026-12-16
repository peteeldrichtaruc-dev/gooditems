<?php

namespace App\Models;

use App\Models\Concerns\HasImageVariants;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;

/**
 * A shopper's photo of the problem. On the media disk under a random name, like
 * product photos; shown only to the shopper, the stall and staff.
 */
class ProblemReportPhoto extends Model
{
    use HasImageVariants;

    protected $fillable = ['path', 'position'];

    protected function casts(): array
    {
        return ['variants' => 'array', 'position' => 'integer'];
    }

    public static function imageColumns(): array
    {
        return ['path' => 'variants'];
    }

    public function url(?int $width = null): string
    {
        return (string) Media::url($this->path, $this->variants, $width);
    }
}
