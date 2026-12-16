<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageService
{
    // 画像をWebPに変換してS3に保存し、保存先のパスを返す
    public function storeAsWebp(UploadedFile $file): string
    {
        $image = imagecreatefromstring(file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw new RuntimeException('画像を読み込めませんでした');
        }

        // ① 256色のPNGも変換できるようにする（1行）
        imagepalettetotruecolor($image);

        // ② 品質80でWebPに変換し、$webp に受け取る（3行）
        ob_start();
        imagewebp($image, null, 80);
        $webp = ob_get_clean();

        $path = 'images/' . Str::uuid() . '.webp';

        // ③ S3に保存する（1行）
        Storage::disk('s3')->put($path, $webp);

        return $path;
    }
}
