<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Tests\Fixtures;

use AhmedGoba\FilamentBunnyStream\Concerns\HasBunnyVideo;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    use HasBunnyVideo;

    protected $fillable = ['title', 'video_id', 'video_duration'];

    protected function casts(): array
    {
        return ['video_duration' => 'integer'];
    }
}
