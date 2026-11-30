<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ComplaintImageSeeder extends Seeder
{
    /**
     * Seed one to three images for every complaint that has none yet.
     *
     * A placeholder JPEG is written to the private disk for each record, under the same
     * "complaints/{id}" directory that uploads use, so the seeded images can be viewed.
     */
    public function run(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('The GD extension is required to generate the placeholder complaint images.');
        }

        Complaint::query()
            ->doesntHave('images')
            ->lazyById()
            ->each(function (Complaint $complaint): void {
                $total = fake()->numberBetween(1, 3);

                for ($number = 1; $number <= $total; $number++) {
                    $path = "complaints/{$complaint->id}/".Str::random(40).'.jpg';

                    Storage::disk(ComplaintImage::Disk)->put($path, $this->placeholderJpeg("Aduan #{$complaint->id} - Gambar {$number}"));

                    ComplaintImage::factory()
                        ->for($complaint)
                        ->create([
                            'image_path' => $path,
                            'created_at' => $complaint->created_at,
                            'updated_at' => $complaint->created_at,
                        ]);
                }
            });
    }

    /**
     * Draw a labelled placeholder picture and return its JPEG contents.
     */
    private function placeholderJpeg(string $label): string
    {
        $width = 800;
        $height = 600;
        $image = imagecreatetruecolor($width, $height);

        imagefill($image, 0, 0, imagecolorallocate($image, random_int(60, 150), random_int(60, 150), random_int(60, 150)));

        for ($shape = 0; $shape < 6; $shape++) {
            $shade = imagecolorallocatealpha($image, random_int(120, 255), random_int(120, 255), random_int(120, 255), 80);
            $centerX = random_int(0, $width);
            $centerY = random_int(0, $height);
            $size = random_int(120, 360);

            imagefilledellipse($image, $centerX, $centerY, $size, $size, $shade);
        }

        $font = 5;
        $textX = intdiv($width - imagefontwidth($font) * strlen($label), 2);
        $textY = intdiv($height - imagefontheight($font), 2);

        imagefilledrectangle($image, $textX - 16, $textY - 12, $width - $textX + 16, $textY + imagefontheight($font) + 12, imagecolorallocate($image, 255, 255, 255));
        imagestring($image, $font, $textX, $textY, $label, imagecolorallocate($image, 33, 37, 41));

        ob_start();
        imagejpeg($image, null, 80);

        return (string) ob_get_clean();
    }
}
