<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MealPhoto
{
    public function store(UploadedFile $file, int $owner, string $folder = 'meals'): string
    {
        $image = @imagecreatefromstring($file->get());
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'Không đọc được ảnh.']);
        }
        $stream = fopen('php://temp', 'w+b');
        $path = $folder.'/'.$owner.'/'.Str::uuid().'.jpg';
        try {
            if (! imagejpeg($image, $stream, 90) || ftell($stream) === 0) {
                throw new RuntimeException('Image encoding failed');
            }
            rewind($stream);
            if (! Storage::disk('local')->put($path, $stream, 'private')) {
                throw new RuntimeException('Image storage failed');
            }

            return $path;
        } finally {
            fclose($stream);
        }
    }
}
