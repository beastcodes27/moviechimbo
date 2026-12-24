<?php

namespace App\Rules;

use App\Support\VideoSource;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PlayableVideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (VideoSource::fromUrl($value) === null) {
            $fail('The :attribute must be a YouTube, Vimeo or Google Drive link, or a direct link to an .mp4/.webm file.');
        }
    }
}
