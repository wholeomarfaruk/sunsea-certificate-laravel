<?php

namespace App\Services;

use App\Enums\Certificate\Status;
use App\Models\FileItem;
use App\Models\StudentCertificate;
use App\Support\CertificateSchema;
use Carbon\Carbon;
use FPDF;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Renders a certificate as an A4 PDF: the template's blank background image
 * with the certificate data and the template's images (signatures, QR code)
 * drawn on it at the positions in its PDF layout — all from the template
 * version the certificate was made with (see CertificateSchema::pdfLayout).
 * Drafts and void certificates get a watermark.
 */
class CertificatePdf
{
    protected const FONTS = [
        'bold-italic' => 'times-new-roman-bold-italic.ttf',
        'bold' => 'times-new-roman-bold.ttf',
        'sans' => 'DejaVuSans.ttf',
        'sans-bold' => 'DejaVuSans-Bold.ttf',
        'serif-bold' => 'DejaVuSerif-Bold.ttf',
    ];

    /** A4 in mm, by orientation. */
    protected const PAGE = ['L' => [297, 210], 'P' => [210, 297]];

    public function canRender(StudentCertificate $certificate): bool
    {
        $template = $certificate->template;

        return $template !== null
            && ! empty($this->layout($certificate)['texts'] ?? [])
            && $this->backgroundPath($certificate) !== null;
    }

    /** One PDF with a page per certificate. */
    public function pdf(iterable $certificates): string
    {
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0);
        $pdf->SetCreator((string) config('app.name'));

        $temp = [];
        try {
            foreach ($certificates as $certificate) {
                $image = $this->image($certificate);
                $path = $temp[] = tempnam(sys_get_temp_dir(), 'cert').'.jpg';
                imagejpeg($image, $path, 92);
                imagedestroy($image);

                $orientation = strtoupper($this->layout($certificate)['page']['orientation'] ?? 'L') === 'P' ? 'P' : 'L';
                [$pageW, $pageH] = self::PAGE[$orientation];
                $pdf->AddPage($orientation);
                $pdf->SetTitle(Str::title($certificate->type->value).' Certificate');

                // Fit the image on the page, keeping its proportions, centred.
                [$w, $h] = getimagesize($path);
                $scale = min($pageW / $w, $pageH / $h);
                $pdf->Image($path, ($pageW - $w * $scale) / 2, ($pageH - $h * $scale) / 2, $w * $scale, $h * $scale, 'JPG');
            }

            return $pdf->Output('S');
        } finally {
            foreach ($temp as $path) {
                @unlink($path);
                @unlink(Str::beforeLast($path, '.jpg'));
            }
        }
    }

    public function filename(StudentCertificate $certificate): string
    {
        $data = $certificate->data ?? [];
        $name = Str::slug((string) ($data['student_name'] ?? $data['welder_name'] ?? 'student'));
        $suffix = $certificate->status === Status::ISSUED ? '' : '-'.$certificate->status->value;

        return "{$certificate->type->value}-certificate-{$name}{$suffix}.pdf";
    }

    /** The certificate as an image (full background resolution). */
    public function image(StudentCertificate $certificate): GdImage
    {
        $template = $certificate->template ?? throw new RuntimeException('Certificate has no template.');
        $layout = $this->layout($certificate);
        $background = $this->backgroundPath($certificate) ?? throw new RuntimeException('Template has no background image.');

        $source = $this->load($background) ?? throw new RuntimeException('Background image could not be read.');

        // Flatten onto white: transparent PNG backgrounds would turn black in the JPEG.
        $image = imagecreatetruecolor(imagesx($source), imagesy($source));
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagealphablending($image, true);
        imagecopy($image, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
        imagedestroy($source);

        $context = ['data' => $certificate->data ?? [], 'settings' => $template->settings ?? []];

        foreach ($layout['images'] ?? [] as $item) {
            $this->drawImage($image, $item, $context);
        }

        foreach ($layout['texts'] ?? [] as $item) {
            $text = $this->text($item, $context, $layout['date_format'] ?? 'd-m-Y');
            if ($text === '') {
                continue;
            }

            $font = $this->font($item['font'] ?? $layout['font'] ?? 'bold-italic');
            $baseSize = (float) ($item['size'] ?? $layout['font_size'] ?? 45);
            $size = $baseSize;
            $color = $this->color($image, $item['color'] ?? $layout['color'] ?? '#131516');
            $lines = preg_split('/\R/', $text);

            // Shrink long values to fit their line (down to 60% of the size).
            if ($max = $item['max_width'] ?? null) {
                $widest = fn () => max(array_map(fn ($line) => $this->width($line, $font, $size), $lines));
                while ($size > $baseSize * 0.6 && $widest() > $max) {
                    $size -= 1;
                }
            }

            $lineHeight = (float) ($item['line_height'] ?? $size * 1.9);
            foreach ($lines as $i => $line) {
                $width = $this->width($line, $font, $size);
                $x = match ($item['align'] ?? 'left') {
                    'center' => $item['x'] - $width / 2,
                    'right' => $item['x'] - $width,
                    default => $item['x'],
                };
                imagettftext($image, $size, 0, (int) round($x), (int) round($item['y'] + $i * $lineHeight), $color, $font, $line);
            }
        }

        if ($certificate->status !== Status::ISSUED) {
            $this->watermark($image, Str::upper($certificate->status->label()));
        }

        return $image;
    }

    /** PDF layout of the template version the certificate was made with. */
    protected function layout(StudentCertificate $certificate): array
    {
        return CertificateSchema::pdfLayout($certificate->type, $certificate->template_version);
    }

    protected function backgroundPath(StudentCertificate $certificate): ?string
    {
        $background = CertificateSchema::background($certificate->type, $certificate->template_version);

        return $background && is_file(public_path($background)) ? public_path($background) : null;
    }

    /** Absolute path of an uploaded file's original. */
    protected function filePath(mixed $fileId): ?string
    {
        if (! is_numeric($fileId)) {
            return null;
        }

        $item = FileItem::where('file_id', $fileId)->where('type', 'original')->first();
        if (! $item) {
            return null;
        }

        $path = Storage::disk('public')->path($item->path);

        return is_file($path) ? $path : null;
    }

    protected function load(string $path): ?GdImage
    {
        try {
            $image = imagecreatefromstring((string) file_get_contents($path));
        } catch (Throwable) {
            return null;
        }

        return $image instanceof GdImage ? $image : null;
    }

    /** First non-empty value among the item's sources. */
    protected function resolve(string|array $sources, array $context): mixed
    {
        foreach ((array) $sources as $source) {
            [$scope, $key] = array_pad(explode('.', (string) $source, 2), 2, null);
            $value = $context[$scope][$key] ?? null;
            if (filled($value)) {
                return $value;
            }
        }

        return null;
    }

    /** Value of a text item: its source, else its fixed `text`. */
    protected function text(array $item, array $context, string $dateFormat): string
    {
        $value = $this->resolve($item['value'] ?? [], $context) ?? ($item['text'] ?? null);
        if (blank($value) || is_array($value)) {
            return '';
        }

        $value = trim((string) $value);
        if (($item['format'] ?? null) === 'date') {
            try {
                $value = Carbon::parse($value)->format($item['date_format'] ?? $dateFormat);
            } catch (Throwable) {
                // Not a date: print as typed.
            }
        }

        return isset($item['wrap']) ? sprintf($item['wrap'], $value) : $value;
    }

    /**
     * Draw an uploaded image in its box, centred. fit "contain" (default) shows
     * all of it; "cover" fills the box and crops the overflow (photos).
     */
    protected function drawImage(GdImage $canvas, array $item, array $context): void
    {
        $path = $this->filePath($this->resolve($item['value'] ?? [], $context));
        $source = $path ? $this->load($path) : null;
        if (! $source) {
            return;
        }

        $sw = imagesx($source);
        $sh = imagesy($source);

        if (($item['fit'] ?? 'contain') === 'cover') {
            $scale = max($item['w'] / $sw, $item['h'] / $sh);
            $cropW = (int) round($item['w'] / $scale);
            $cropH = (int) round($item['h'] / $scale);
            // Centre horizontally; vertically keep a little more of the top (faces).
            imagecopyresampled(
                $canvas, $source, (int) $item['x'], (int) $item['y'],
                (int) (($sw - $cropW) / 2), (int) (($sh - $cropH) * 0.25), (int) $item['w'], (int) $item['h'], $cropW, $cropH
            );
        } else {
            $scale = min($item['w'] / $sw, $item['h'] / $sh);
            $dw = (int) round($sw * $scale);
            $dh = (int) round($sh * $scale);
            imagecopyresampled(
                $canvas, $source,
                (int) ($item['x'] + ($item['w'] - $dw) / 2), (int) ($item['y'] + ($item['h'] - $dh) / 2),
                0, 0, $dw, $dh, $sw, $sh
            );
        }
        imagedestroy($source);
    }

    protected function watermark(GdImage $image, string $text): void
    {
        $font = $this->font('bold');
        $size = imagesx($image) / 9;
        $angle = 25;
        $box = imagettfbbox($size, $angle, $font, $text);
        $w = max($box[2], $box[4]) - min($box[0], $box[6]);
        $h = max($box[1], $box[3]) - min($box[5], $box[7]);
        $x = (int) ((imagesx($image) - $w) / 2 - min($box[0], $box[6]));
        $y = (int) ((imagesy($image) - $h) / 2 - min($box[5], $box[7]));

        imagettftext($image, $size, $angle, $x, $y, imagecolorallocatealpha($image, 220, 38, 38, 95), $font, $text);
    }

    protected function width(string $text, string $font, float $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box[2] - $box[0];
    }

    protected function font(string $name): string
    {
        return resource_path('fonts/certificate/'.(self::FONTS[$name] ?? self::FONTS['bold-italic']));
    }

    protected function color(GdImage $image, string $hex): int
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x') + [19, 21, 22];

        return imagecolorallocate($image, $r ?? 19, $g ?? 21, $b ?? 22);
    }
}
