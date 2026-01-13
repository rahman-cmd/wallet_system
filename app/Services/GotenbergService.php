<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class GotenbergService
{
    private $client;
    private $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.gotenberg.url', env('GOTENBERG_URL', 'http://localhost:3000'));
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 60,
        ]);
    }

    public function generatePdfFromHtml($html, $options = [])
    {
        try {
            $multipart = [
                [
                    'name' => 'files',
                    'contents' => $html,
                    'filename' => 'index.html',
                ],
            ];

            // Add options
            if (isset($options['marginTop'])) {
                $multipart[] = ['name' => 'marginTop', 'contents' => $options['marginTop']];
            }
            if (isset($options['marginBottom'])) {
                $multipart[] = ['name' => 'marginBottom', 'contents' => $options['marginBottom']];
            }
            if (isset($options['marginLeft'])) {
                $multipart[] = ['name' => 'marginLeft', 'contents' => $options['marginLeft']];
            }
            if (isset($options['marginRight'])) {
                $multipart[] = ['name' => 'marginRight', 'contents' => $options['marginRight']];
            }

            $response = $this->client->post('/forms/chromium/convert/html', [
                'multipart' => $multipart,
            ]);

            return $response->getBody()->getContents();
        } catch (\Exception $e) {
            Log::error('Gotenberg PDF generation error: ' . $e->getMessage());
            throw new \Exception('Failed to generate PDF: ' . $e->getMessage());
        }
    }
}
