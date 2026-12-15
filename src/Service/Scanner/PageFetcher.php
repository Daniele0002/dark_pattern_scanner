<?php

namespace App\Service\Scanner;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;



class PageFetcher
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function fetch(string $url): string
    {
        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'it-IT,it;q=0.9,en-US;q=0.8,en;q=0.7',
                ],
            ]);

            return $response->getContent();
        } catch (HttpExceptionInterface $e) {
            $statusCode = $e->getResponse()->getStatusCode();

            throw new \RuntimeException(
                sprintf('Pagina non accessibile (HTTP %d).', $statusCode),
                previous: $e
            );
        }
    }
}
