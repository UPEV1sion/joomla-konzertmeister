<?php
namespace Musikverein\Module\Konzertmeister\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\Registry\Registry;

class KonzertmeisterHelper
{
    public function getEvents(Registry $params): array
    {
        $cache = Factory::getContainer()
            ->get(CacheControllerFactoryInterface::class)
            ->createCacheController('callback', [
                'defaultgroup' => 'mod_konzertmeister',
                'lifetime'     => (int) $params->get('cache', 15),
            ]);

        return $cache->get([$this, 'fetch'], [
            (string) $params->get('endpoint'),
            (string) $params->get('api_key'),
            (int) $params->get('limit', 10),
            (string) $params->get('types', '1,2'),
        ]) ?: [];
    }

    public function fetch(string $endpoint, string $apiKey, int $limit, string $types): array
    {
        $url = str_starts_with($endpoint, 'http')
            ? $endpoint
            : 'https://rest.konzertmeister.app/' . ltrim($endpoint, '/');

        try {
            $http = HttpFactory::getHttp();

            if ($apiKey !== '') {
                $body = [
                    'typeIds'              => array_map('intval', array_filter(array_map('trim', explode(',', $types)), 'strlen')),
                    'dateMode'             => 'UPCOMING',
                    'sortMode'             => 'STARTDATE',
                    'activationStatusList' => ['ACTIVE'],
                    'publishedStatus'      => 'PUBLISHED',
                    'page'                 => 0,
                ];

                $response = $http->post($url, json_encode($body), [
                    'Content-Type'     => 'application/json',
                    'Accept'           => 'application/json',
                    'X-KM-ORG-API-KEY' => $apiKey,
                ], 10);
            } else {
                // Terminlisten-Link ohne API-Key
                $response = $http->get($url, ['Accept' => 'application/json'], 10);
            }
        } catch (\Throwable $e) {
            Factory::getApplication()->enqueueMessage('Konzertmeister Fehler: ' . $e->getMessage(), 'error');
            return [];
        }

        $status   = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : $response->code;
        $bodyText = method_exists($response, 'getBody') ? (string) $response->getBody() : (string) $response->body;

        if ($status !== 200) {
            Factory::getApplication()->enqueueMessage(
                'Konzertmeister HTTP ' . $status . ': ' . substr($bodyText, 0, 300),
                'warning'
            );
            return [];
        }

        $data = json_decode($bodyText);

        return \is_array($data) ? \array_slice($data, 0, $limit) : [];

        $data = json_decode($response->body);

        return \is_array($data) ? \array_slice($data, 0, $limit) : [];
    }
}
