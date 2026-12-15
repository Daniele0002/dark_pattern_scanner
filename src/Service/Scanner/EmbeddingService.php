<?php  //agente AI locale

namespace App\Service\Scanner;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class EmbeddingService
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function generate(string $text): array
    {
        $response = $this->httpClient->request(
            'POST',
            'http://localhost:11434/api/embed',
            [
                'json' => [
                    'model' => 'qwen3-embedding:0.6b',
                    'input' => $text
                ]
            ]
        );

        $data = $response->toArray();

        return $data['embeddings'][0];
    }
    public function generateMany(array $texts): array
    {
        if (empty($texts)) {
            return [];
        }

        $response = $this->httpClient->request(
            'POST',
            'http://localhost:11434/api/embed',
            [
                'json' => [
                    'model' => 'qwen3-embedding:0.6b',
                    'input' => array_values($texts)
                ]
            ]
        );

        $data = $response->toArray();

        return $data['embeddings'];
    }
}
