<?php

namespace App\Services;

use App\Exceptions\PictureException;
use App\Models\LearnerPicture;
use App\Models\User;
use App\Support\PictureSettings;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Learner pictures: clean names, checks, re-encoding (no EXIF or GPS, longest side capped) and the
 * name => address map the preview and the published site use.
 */
class PictureService
{
    /** Starter pictures every learner can use; not counted in the limit. */
    public const STARTER_PREFIX = 'starter-';

    public const STARTER_FOLDER = 'images/starter';

    /** Larger pictures would need too much memory to decode (a "decompression bomb"). */
    private const MAX_PIXELS = 50_000_000;

    /**
     * Checks and stores an upload for this learner. Throws PictureException with a message for the learner.
     */
    public function store(User $user, UploadedFile $file, bool $byAdmin = false): LearnerPicture
    {
        if (! $byAdmin && ! PictureSettings::enabled()) {
            throw PictureException::because('off', [], 403);
        }

        $original = $this->originalName($file);

        if (! $file->isValid()) {
            // PHP refused it before Laravel saw it (upload_max_filesize / post_max_size): almost always the size
            throw PictureException::because('too_big', ['name' => $original, 'size' => '?', 'max' => PictureSettings::maxMb()]);
        }

        if ($file->getSize() > PictureSettings::maxBytes()) {
            throw PictureException::because('too_big', [
                'name' => $original,
                'size' => $this->megabytes($file->getSize()),
                'max' => PictureSettings::maxMb(),
            ]);
        }

        $count = $user->pictures()->count();
        if ($count >= PictureSettings::maxCount()) {
            throw PictureException::because('too_many', ['count' => $count]);
        }

        // The real type comes from the file's content, never from its name or the browser
        $info = @getimagesize($file->getRealPath());
        $extension = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };

        if ($extension === null) {
            throw PictureException::because('wrong_type', ['name' => $original]);
        }

        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw PictureException::because('too_many_pixels', ['name' => $original]);
        }

        [$bytes, $width, $height] = $this->reencode($file->getRealPath(), $extension, $original);

        $path = Str::random(40).'.'.$extension;
        Storage::disk(config('pictures.disk'))->put($this->storagePath($path), $bytes);

        try {
            return DB::transaction(fn (): LearnerPicture => $user->pictures()->create([
                'name' => $this->cleanName($original, $extension, $user->pictures()->lockForUpdate()->pluck('name')->all()),
                'original_name' => Str::limit($original, 250, ''),
                'path' => $path,
                'mime' => PictureSettings::TYPES[$extension],
                'size' => strlen($bytes),
                'width' => $width,
                'height' => $height,
            ]));
        } catch (\Throwable $exception) {
            Storage::disk(config('pictures.disk'))->delete($this->storagePath($path));

            throw $exception;
        }
    }

    public function delete(LearnerPicture $picture): void
    {
        Storage::disk(config('pictures.disk'))->delete($this->storagePath($picture->path));
        $picture->delete();
    }

    public function storagePath(string $path): string
    {
        return config('pictures.folder').'/'.$path;
    }

    /**
     * The name the learner writes in their code: lowercase, a-z 0-9 - . only, the real extension
     * (jpeg becomes jpg), picture-1, picture-2... when nothing is left, -2, -3 for a name already used.
     * "starter-" is kept for the starter pictures.
     *
     * @param  list<string>  $taken
     */
    public function cleanName(string $original, string $extension, array $taken): string
    {
        $base = Str::lower(pathinfo($original, PATHINFO_FILENAME));
        $base = Str::ascii($base) === $base ? $base : preg_replace('/[^\x00-\x7F]/u', '-', $base);
        $base = preg_replace('/[^a-z0-9.-]+/', '-', (string) $base);
        $base = preg_replace('/-{2,}/', '-', (string) $base);
        $base = preg_replace('/\.{2,}/', '.', (string) $base);
        $base = trim(Str::limit((string) $base, 80, ''), '-.');

        if (str_starts_with($base, self::STARTER_PREFIX)) {
            $base = 'my-'.$base;
        }

        if ($base === '') {
            $number = 1;
            while (in_array("picture-{$number}.{$extension}", $taken, true)) {
                $number++;
            }

            return "picture-{$number}.{$extension}";
        }

        $name = "{$base}.{$extension}";
        $number = 2;
        while (in_array($name, $taken, true)) {
            $name = "{$base}-{$number}.{$extension}";
            $number++;
        }

        return $name;
    }

    /**
     * Starter pictures: name => address. The drawn backgrounds (images/starter/starter-*.jpg) come first, then the
     * ready-made photos (config pictures.starter_photos_folder, starter-*.jpg or .webp); a photo never replaces a
     * background with the same name.
     *
     * @return array<string, string>
     */
    public function starters(): array
    {
        $backgrounds = $this->startersIn(self::STARTER_FOLDER, ['jpg']);
        $photos = $this->startersIn(trim((string) config('pictures.starter_photos_folder', self::STARTER_FOLDER.'/photos'), '/'), ['jpg', 'webp']);

        return $backgrounds + $photos;
    }

    /**
     * @param  list<string>  $extensions
     * @return array<string, string>
     */
    private function startersIn(string $folder, array $extensions): array
    {
        return collect(glob(public_path($folder.'/'.self::STARTER_PREFIX.'*')) ?: [])
            ->filter(fn (string $file): bool => is_file($file) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $extensions, true))
            ->sort()
            ->mapWithKeys(fn (string $file): array => [basename($file) => asset($folder.'/'.basename($file))])
            ->all();
    }

    /**
     * Every picture name this learner may write in their code, with its address. Their own pictures
     * never start with "starter-", so the two lists never share a name.
     *
     * @return array<string, string>
     */
    public function mapFor(?User $user): array
    {
        $own = $user === null ? [] : $user->pictures()->get()
            ->mapWithKeys(fn (LearnerPicture $picture): array => [$picture->name => $picture->url()])
            ->all();

        return $this->starters() + $own;
    }

    /**
     * @return Collection<int, LearnerPicture>
     */
    public function picturesOf(User $user): Collection
    {
        return $user->pictures()->latest('id')->get();
    }

    public function megabytes(int $bytes): string
    {
        return rtrim(rtrim(number_format($bytes / 1024 / 1024, 1, '.', ''), '0'), '.');
    }

    /**
     * Decodes and encodes the picture again: that drops EXIF and GPS data, turns a sideways phone photo
     * upright and makes the longest side at most config pictures.max_side.
     *
     * @return array{0: string, 1: int, 2: int}
     */
    private function reencode(string $file, string $extension, string $original): array
    {
        $memory = ini_get('memory_limit');
        ini_set('memory_limit', '512M');

        try {
            $image = match ($extension) {
                'jpg' => @imagecreatefromjpeg($file),
                'png' => @imagecreatefrompng($file),
                'webp' => @imagecreatefromwebp($file),
            };

            if (! $image instanceof GdImage) {
                throw PictureException::because('broken', ['name' => $original]);
            }

            if ($extension === 'jpg') {
                $image = $this->upright($image, $file);
            }

            $image = $this->fit($image, (int) config('pictures.max_side'));

            ob_start();
            match ($extension) {
                'jpg' => imagejpeg($image, null, (int) config('pictures.quality')),
                'png' => imagepng($image, null, 6),
                'webp' => imagewebp($image, null, (int) config('pictures.quality')),
            };
            $bytes = (string) ob_get_clean();

            return [$bytes, imagesx($image), imagesy($image)];
        } finally {
            ini_set('memory_limit', (string) $memory);
        }
    }

    private function upright(GdImage $image, string $file): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file)['Orientation'] ?? 1) : 1;

        return match ((int) $orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private function fit(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $maxSide) {
            return $image;
        }

        $scale = $maxSide / max($width, $height);
        $resized = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height);

        return $resized;
    }

    private function originalName(UploadedFile $file): string
    {
        return Str::limit(basename(str_replace('\\', '/', (string) $file->getClientOriginalName())), 120, '') ?: 'picture';
    }
}
