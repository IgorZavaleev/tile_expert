<?php

namespace App\Controller;

use App\Model\ImageService;

class ImageController
{
    private ImageService $service;

    public function __construct()
    {
        $this->service = new ImageService();
    }

    public function handleRequest(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                echo json_encode([
                    'success' => true,
                    'images'  => $this->service->getSavedImages(),
                ]);
                return;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $url       = trim($_POST['url'] ?? '');
                $minWidth  = (int) ($_POST['min_width']  ?? 0);
                $minHeight = (int) ($_POST['min_height'] ?? 0);
                $text      = trim($_POST['text'] ?? '');

                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Некорректный URL']);
                    return;
                }

                $this->service->clearImages();
                $imageUrls = $this->service->fetchImages($url, $minWidth, $minHeight);

                if (empty($imageUrls)) {
                    echo json_encode([
                        'success' => true,
                        'images'  => [],
                        'message' => 'На странице не найдено изображений, удовлетворяющих условиям.',
                    ]);
                    return;
                }

                $saved = [];
                foreach ($imageUrls as $imageUrl) {
                    try {
                        $saved[] = $this->service->processAndSave($imageUrl, $text);
                    } catch (\RuntimeException) {
                        // Skip unprocessable images silently
                    }
                }

                echo json_encode(['success' => true, 'images' => $saved]);
                return;
            }

            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);

        } catch (\RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
