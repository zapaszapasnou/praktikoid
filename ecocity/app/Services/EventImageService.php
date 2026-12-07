<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Обрезка по центру 16:9 средствами GD, два файла WebP на публичном диске. */
class EventImageService
{
    private const SIZES = ['preview' => [400, 225], 'full' => [1200, 675]];

    /** Возвращает базовый путь без суффикса и расширения (events/{uuid}). */
    public function store(UploadedFile $file): string
    {
        $this->reserveMemory();

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['image' => __('ecocity.image_broken')]);
        }

        // имя генерирует сервер, имя файла пользователя не используется
        $base = 'events/'.Str::uuid();

        foreach (self::SIZES as $suffix => [$width, $height]) {
            $webp = $this->webp($source, $width, $height);

            if (! Storage::disk('public')->put("$base-$suffix.webp", $webp)) {
                $this->delete($base);
                throw new RuntimeException('Не удалось сохранить изображение.');
            }
        }

        return $base;
    }

    public function delete(?string $base): void
    {
        if ($base) {
            Storage::disk('public')->delete(array_map(fn ($s) => "$base-$s.webp", array_keys(self::SIZES)));
        }
    }

    private function webp(GdImage $source, int $width, int $height): string
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $cropW = min($w, (int) round($h * $width / $height));
        $cropH = min($h, (int) round($w * $height / $width));

        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, intdiv($w - $cropW, 2), intdiv($h - $cropH, 2), $width, $height, $cropW, $cropH);

        ob_start();
        imagewebp($target, null, 82);

        return (string) ob_get_clean();
    }

    /** Распакованный кадр 6000×6000 не помещается в стандартные 128M. */
    private function reserveMemory(): void
    {
        $limit = ini_get('memory_limit');

        if ($limit !== '-1' && ini_parse_quantity($limit) < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }
    }
}
