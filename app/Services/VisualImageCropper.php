<?php

namespace App\Services;

use App\Models\WeeklyVisual;
use Illuminate\Http\UploadedFile;

/**
 * Crops Visual Report photos to the fixed PDF box ratio (2:1, see contoh.pdf).
 *
 * The original upload is kept (EXIF-oriented, downscaled) so the crop can be
 * re-adjusted later; image_path always points to the cropped JPEG used by the PDF.
 */
class VisualImageCropper
{
    public const OUTPUT_WIDTH = 1200;
    public const OUTPUT_HEIGHT = 600;
    private const ORIGINAL_MAX_SIDE = 2400;

    private const DIR = 'uploads/visuals';
    private const ORIGINAL_DIR = 'uploads/visuals/originals';

    /**
     * Store a new upload: keep a normalized original and render the cropped image.
     * $crop comes from the browser cropper, in pixels of the full-size (oriented) file.
     */
    public function store(UploadedFile $file, int $reportId, ?array $crop = null): array
    {
        $img = $this->load($file->getRealPath());

        $scale = min(1, self::ORIGINAL_MAX_SIDE / max(imagesx($img), imagesy($img)));
        if ($scale < 1) {
            $resized = imagescale($img, (int) round(imagesx($img) * $scale), (int) round(imagesy($img) * $scale), IMG_BICUBIC);
            imagedestroy($img);
            $img = $resized;
        }

        $originalPath = self::ORIGINAL_DIR . '/' . $this->filename($reportId);
        $this->ensureDir(self::ORIGINAL_DIR);
        imagejpeg($img, public_path($originalPath), 90);

        $crop = $this->normalizeCrop($crop, $scale);
        $imagePath = $this->renderFrom($img, $reportId, $crop);
        imagedestroy($img);

        return [
            'image_path' => $imagePath,
            'original_path' => $originalPath,
            'crop_data' => $crop,
        ];
    }

    /**
     * Re-render an existing visual from its original with a new crop (null = auto center).
     * Visuals uploaded before cropping existed use their current file as the original.
     */
    public function recrop(WeeklyVisual $visual, ?array $crop = null): void
    {
        $originalPath = $visual->original_path ?: $visual->image_path;
        if (!$originalPath || !file_exists(public_path($originalPath))) {
            return;
        }

        $img = $this->load(public_path($originalPath));
        $crop = $this->normalizeCrop($crop);
        $imagePath = $this->renderFrom($img, $visual->weekly_report_id, $crop);
        imagedestroy($img);

        // The old cropped file is only safe to delete when it is not the original itself
        if ($visual->original_path && $visual->image_path && $visual->image_path !== $originalPath) {
            $this->deleteFile($visual->image_path);
        }

        $visual->update([
            'image_path' => $imagePath,
            'original_path' => $originalPath,
            'crop_data' => $crop,
        ]);
    }

    public function deleteFiles(WeeklyVisual $visual): void
    {
        $this->deleteFile($visual->image_path);
        if ($visual->original_path !== $visual->image_path) {
            $this->deleteFile($visual->original_path);
        }
    }

    private function renderFrom($img, int $reportId, ?array $crop): string
    {
        $rotate = $crop['rotate'] ?? 0;
        $source = $rotate ? imagerotate($img, -$rotate, 0) : $img; // GD rotates counter-clockwise

        $srcW = imagesx($source);
        $srcH = imagesy($source);

        if ($crop) {
            $x = max(0, min($srcW - 1, $crop['x']));
            $y = max(0, min($srcH - 1, $crop['y']));
            $w = max(1, min($srcW - $x, $crop['width']));
            $h = max(1, min($srcH - $y, $crop['height']));
        } else {
            // Auto: largest centered 2:1 area
            $ratio = self::OUTPUT_WIDTH / self::OUTPUT_HEIGHT;
            if ($srcW / $srcH > $ratio) {
                $h = $srcH;
                $w = (int) round($srcH * $ratio);
            } else {
                $w = $srcW;
                $h = (int) round($srcW / $ratio);
            }
            $x = (int) floor(($srcW - $w) / 2);
            $y = (int) floor(($srcH - $h) / 2);
        }

        $out = imagecreatetruecolor(self::OUTPUT_WIDTH, self::OUTPUT_HEIGHT);
        imagecopyresampled($out, $source, 0, 0, $x, $y, self::OUTPUT_WIDTH, self::OUTPUT_HEIGHT, $w, $h);

        $path = self::DIR . '/' . $this->filename($reportId);
        $this->ensureDir(self::DIR);
        imagejpeg($out, public_path($path), 85);

        imagedestroy($out);
        if ($source !== $img) {
            imagedestroy($source);
        }

        return $path;
    }

    /**
     * Load JPG/PNG/GIF as a truecolor image on white, with EXIF orientation applied
     * so pixel coordinates match what the browser shows.
     */
    private function load(string $absPath)
    {
        $raw = imagecreatefromstring(file_get_contents($absPath));
        if (!$raw) {
            throw new \RuntimeException('Gambar tidak dapat dibaca.');
        }

        $img = imagecreatetruecolor(imagesx($raw), imagesy($raw));
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagecopy($img, $raw, 0, 0, 0, 0, imagesx($raw), imagesy($raw));
        imagedestroy($raw);

        $orientation = 1;
        if (function_exists('exif_read_data') && @exif_imagetype($absPath) === IMAGETYPE_JPEG) {
            $exif = @exif_read_data($absPath);
            $orientation = $exif['Orientation'] ?? 1;
        }

        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) {
            $rotated = imagerotate($img, $angle, 0);
            imagedestroy($img);
            $img = $rotated;
        }

        return $img;
    }

    private function normalizeCrop(?array $crop, float $scale = 1): ?array
    {
        if (!$crop || !isset($crop['x'], $crop['y'], $crop['width'], $crop['height'])) {
            return null;
        }

        $rotate = ((int) round(($crop['rotate'] ?? 0) / 90) * 90) % 360;

        return [
            'x' => (int) round($crop['x'] * $scale),
            'y' => (int) round($crop['y'] * $scale),
            'width' => (int) round($crop['width'] * $scale),
            'height' => (int) round($crop['height'] * $scale),
            'rotate' => $rotate < 0 ? $rotate + 360 : $rotate,
        ];
    }

    private function filename(int $reportId): string
    {
        return time() . '_' . $reportId . '_' . uniqid() . '.jpg';
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir(public_path($dir))) {
            mkdir(public_path($dir), 0755, true);
        }
    }

    private function deleteFile(?string $path): void
    {
        if ($path && file_exists(public_path($path))) {
            unlink(public_path($path));
        }
    }
}
