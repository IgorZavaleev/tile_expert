<?php

namespace App\Model;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

class ImageService
{
    private string $imagesDir;
    private Client $httpClient;

    public function __construct()
    {
        $this->imagesDir  = dirname(__DIR__, 2) . '/public_html/images';
        $this->httpClient = new Client([
            'timeout' => 15,
            'verify'  => false,
            'headers' => ['User-Agent' => 'Mozilla/5.0 (compatible; ImageScraper/1.0)'],
        ]);
    }

    /**
     * Fetch and filter images from a URL by minimum dimensions.
     *
     * @return string[] Absolute image URLs meeting the size requirements
     */
    public function fetchImages(string $pageUrl, int $minWidth, int $minHeight): array
    {
        try {
            $html = (string) $this->httpClient->get($pageUrl)->getBody();
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Failed to fetch page: ' . $e->getMessage());
        }

        $dom = new \DOMDocument();
        @$dom->loadHTML($html);

        $results = [];
        $images = $dom->getElementsByTagName('img');
        foreach ($images as $img) {
            $src = $img->getAttribute('src');
            if (!$src) {
                continue;
            }

            $absoluteUrl = $this->toAbsoluteUrl($src, $pageUrl);
            if (!$absoluteUrl) {
                continue;
            }

            $size = @getimagesize($absoluteUrl);
            if (!$size) {
                continue;
            }

            [$width, $height] = $size;
            if ($width >= $minWidth && $height >= $minHeight) {
                $results[] = $absoluteUrl;
            }
        }

        return $results;
    }

    /**
     * Download an image, resize to 200×200 square, overlay text, save to public_html/images.
     *
     * @return string Public URL path to the saved image
     */
    public function processAndSave(string $imageUrl, string $text): string
    {
        try {
            $imageData = (string) $this->httpClient->get($imageUrl)->getBody();
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Failed to download image: ' . $e->getMessage());
        }

        $source = @imagecreatefromstring($imageData);
        if (!$source) {
            throw new \RuntimeException('Cannot decode image from: ' . $imageUrl);
        }

        $origW = imagesx($source);
        $origH = imagesy($source);

        // Resize so height = 200px, keep aspect ratio
        $newH = 200;
        $newW = (int) round($origW * $newH / $origH);

        $resized = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($source);

        // Center-crop width to 200px
        $canvas = imagecreatetruecolor(200, 200);
        $cropX  = (int) max(0, ($newW - 200) / 2);
        imagecopy($canvas, $resized, 0, 0, $cropX, 0, 200, 200);
        imagedestroy($resized);

        // Overlay text
        if ($text !== '') {
            $this->overlayText($canvas, $text);
        }

        $filename = uniqid('img_', true) . '.jpg';
        imagejpeg($canvas, $this->imagesDir . '/' . $filename, 90);
        imagedestroy($canvas);

        return '/images/' . $filename;
    }

    public function clearImages(): void
    {
        foreach (glob($this->imagesDir . '/*.jpg') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * Return public_html paths of all previously saved images, newest first.
     *
     * @return string[]
     */
    public function getSavedImages(): array
    {
        $files = glob($this->imagesDir . '/*.jpg') ?: [];
        usort($files, fn($a, $b) => filemtime($b) - filemtime($a));

        return array_map(fn($f) => '/images/' . basename($f), $files);
    }

    private function overlayText(\GdImage $image, string $text): void
    {
        // Semi-transparent dark bar at the bottom
        $bar = imagecreatetruecolor(200, 40);
        imagefill($bar, 0, 0, imagecolorallocate($bar, 0, 0, 0));
        imagecopymerge($image, $bar, 0, 160, 0, 0, 200, 40, 55);
        imagedestroy($bar);

        $white    = imagecolorallocate($image, 255, 255, 255);
        $fontPath = dirname(__DIR__, 2) . '/resources/DejaVuSans.ttf';

        if (file_exists($fontPath)) {
            imagettftext($image, 11, 0, 5, 183, $white, $fontPath, $text);
        } else {
            imagestring($image, 3, 5, 163, $text, $white);
        }
    }

    private function toAbsoluteUrl(string $src, string $pageUrl): ?string
    {
        try {
            return (string) UriResolver::resolve(new Uri($pageUrl), new Uri($src));
        } catch (\Throwable) {
            return null;
        }
    }
}
