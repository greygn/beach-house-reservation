<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PictureService
{
    public static function rules(): array
    {
        return [
            'picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_picture' => ['sometimes', 'boolean'],
        ];
    }

    public function apply(array $data, string $dir, ?string $current, ?UploadedFile $file): array
    {
        $remove = filter_var($data['remove_picture'] ?? false, FILTER_VALIDATE_BOOLEAN);
        unset($data['remove_picture'], $data['picture']);

        $disk = Storage::disk('public');

        if ($file) {
            $data['picture'] = $file->store($dir, 'public');
            if ($current) {
                $disk->delete($current);
            }
        } elseif ($remove) {
            $data['picture'] = null;
            if ($current) {
                $disk->delete($current);
            }
        }

        return $data;
    }
}
