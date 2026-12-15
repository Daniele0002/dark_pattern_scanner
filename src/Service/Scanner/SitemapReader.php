<?php

namespace App\Service\Scanner;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class SitemapReader
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function read(string $url): array
    {
        // Ricava il dominio
        $parsedUrl = parse_url($url);

        if (!isset($parsedUrl['scheme'], $parsedUrl['host'])) {
            throw new \InvalidArgumentException('URL non valido.');
        }

        $sitemapUrl = $parsedUrl['scheme']
            . '://' . $parsedUrl['host']
            . (isset($parsedUrl['port']) ? ':' . $parsedUrl['port'] : '')
            . '/sitemap.xml';

        try {
            // Scarica la sitemap
            $response = $this->httpClient->request('GET', $sitemapUrl);
            $xmlContent = $response->getContent();

            // Legge il documento XML
            $xml = new \DOMDocument();

            if (!$xml->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOBLANKS)) {
                return [];
            }

            // Estrae gli URL delle pagine
            $pages = [];

            foreach ($xml->getElementsByTagName('*') as $element) {

                if ($element->localName !== 'loc') {
                    continue;
                }

                $location = trim($element->textContent);

                if (filter_var($location, FILTER_VALIDATE_URL)) {
                    $pages[] = $location;
                }
            }

            return array_values(array_unique($pages));
        } catch (\Throwable) {
            return [];
        }
    }
}
