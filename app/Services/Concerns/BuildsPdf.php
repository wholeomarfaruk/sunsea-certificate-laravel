<?php

namespace App\Services\Concerns;

use App\Models\FileItem;
use FPDF;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Helpers for FPDF documents: Windows-1252 text, text cut to a width, and
 * FileManager images as temp JPGs. Call cleanUp() when the PDF is done.
 *
 * @property FPDF $pdf
 */
trait BuildsPdf
{
    /** @var list<string> */
    protected array $temp = [];

    /** Windows-1252 text for FPDF's core fonts; characters it lacks become "?". */
    protected function text(string $value): string
    {
        return mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
    }

    /** Text cut with "..." to fit a width at the current font. */
    protected function fit(string $value, float $width): string
    {
        $value = $this->text($value);
        if ($this->pdf->GetStringWidth($value) <= $width) {
            return $value;
        }

        while ($value !== '' && $this->pdf->GetStringWidth($value.'...') > $width) {
            $value = substr($value, 0, -1);
        }

        return rtrim($value).'...';
    }

    /* ───────────────────────── Images ───────────────────────── */

    /**
     * A FileManager image (any format GD reads) as a temp JPG on white, and
     * its width / height ratio. With $ratio it is cropped to that ratio
     * (centred, keeping a little more of the top for faces).
     *
     * @return array{0: string, 1: float}|null
     */
    protected function image(mixed $fileId, ?float $ratio = null): ?array
    {
        if (! is_numeric($fileId)) {
            return null;
        }

        $item = FileItem::where('file_id', $fileId)->where('type', 'original')->first();
        $path = $item ? Storage::disk('public')->path($item->path) : null;

        try {
            $source = $path && is_file($path) ? imagecreatefromstring((string) file_get_contents($path)) : null;
        } catch (Throwable) {
            $source = null;
        }
        if (! $source instanceof GdImage) {
            return null;
        }

        $sw = imagesx($source);
        $sh = imagesy($source);
        $ratio ??= $sw / $sh;
        [$cw, $ch] = $sw / $sh > $ratio ? [(int) round($sh * $ratio), $sh] : [$sw, (int) round($sw / $ratio)];
        $outW = min(600, $cw);
        $outH = max(1, (int) round($outW / $ratio));

        $canvas = imagecreatetruecolor($outW, $outH);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) * 0.25), $outW, $outH, $cw, $ch);

        $file = $this->temp[] = tempnam(sys_get_temp_dir(), 'stu');
        imagejpeg($canvas, $file, 90);
        imagedestroy($canvas);
        imagedestroy($source);

        return [$file, $ratio];
    }

    /** Delete the temp images. */
    protected function cleanUp(): void
    {
        foreach ($this->temp as $path) {
            @unlink($path);
        }
        $this->temp = [];
    }
}
