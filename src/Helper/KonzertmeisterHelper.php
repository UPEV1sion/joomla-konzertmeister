<?php
/*
Copyright (C) 2026 Emanuel Schäffer

This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, see
<https://www.gnu.org/licenses/>.
*/

namespace Orchestra\Module\Konzertmeister\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;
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

        $result = $cache->get([$this, 'fetch'], [
            (string) $params->get('endpoint'),
            (string) $params->get('api_key'),
            (int) $params->get('limit', 10),
            (string) $params->get('types', '1,2'),
            (string) $params->get('show', 'upcoming'),
            (int) $params->get('past_days', 90),
        ]);

        return \is_array($result) ? $result : ['upcoming' => [], 'past' => []];
    }

    public function fetch(string $endpoint, string $apiKey, int $limit, string $types, string $show, int $pastDays): array
    {
        $result = ['upcoming' => [], 'past' => []];

        $url = str_starts_with($endpoint, 'http')
            ? $endpoint
            : 'https://rest.konzertmeister.app/' . ltrim($endpoint, '/');

        if ($apiKey === '') {
            $list = $this->request($url, null, '');
            $result['upcoming'] = \array_slice($list, 0, $limit);
            return $result;
        }

        $typeIds = array_map('intval', array_filter(array_map('trim', explode(',', $types)), 'strlen'));

        $base = [
            'typeIds'              => $typeIds,
            'sortMode'             => 'STARTDATE',
            'activationStatusList' => ['ACTIVE'],
            'publishedStatus'      => 'PUBLISHED',
        ];

        if ($show === 'upcoming' || $show === 'both') {
            $result['upcoming'] = $this->collect($url, $apiKey, $base + ['dateMode' => 'UPCOMING'], $limit);
        }

        if ($show === 'year') {
            $year = (int) date('Y');
            $tz   = new \DateTimeZone('Europe/Berlin');

            $list = $this->collect($url, $apiKey, $base + [
                'dateMode'    => 'FROM_DATE',
                'filterStart' => (new \DateTime($year . '-01-01 00:00:00', $tz))->format('c'),
                'filterEnd'   => (new \DateTime($year . '-12-31 23:59:59', $tz))->format('c'),
            ], 200);

            usort($list, static fn ($a, $b) => strtotime($a->start) <=> strtotime($b->start));
            $result['upcoming'] = $list;
        }

        if ($show === 'past' || $show === 'both') {
            $now  = new \DateTime('now');
            $from = (clone $now)->modify('-' . max(1, $pastDays) . ' days');

            $past = $this->collect($url, $apiKey, $base + [
                'dateMode'    => 'FROM_DATE',
                'filterStart' => $from->format('c'),
                'filterEnd'   => $now->format('c'),
            ], 1000);

            usort($past, static fn ($a, $b) => strtotime($b->start) <=> strtotime($a->start));
            $result['past'] = \array_slice($past, 0, $limit);
        }

        return $result;
    }

    private function collect(string $url, string $apiKey, array $filter, int $max): array
    {
        $items = [];
        $seen  = [];

        for ($page = 0; $page < 10; $page++) {
            $list = $this->request($url, $filter + ['page' => $page], $apiKey);
            $new  = 0;

            foreach ($list as $e) {
                $id = $e->id ?? md5(json_encode($e));
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $items[]   = $e;
                $new++;
            }

            if ($new === 0 || \count($items) >= $max) {
                break;
            }
        }

        return \array_slice($items, 0, $max);
    }

    private function request(string $url, ?array $body, string $apiKey): array
    {
        try {
            $http = HttpFactory::getHttp();

            if ($body !== null) {
                $response = $http->post($url, json_encode($body), [
                    'Content-Type'     => 'application/json',
                    'Accept'           => 'application/json',
                    'X-KM-ORG-API-KEY' => $apiKey,
                ], 10);
            } else {
                $response = $http->get($url, ['Accept' => 'application/json'], 10);
            }
        } catch (\Throwable $e) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('MOD_KONZERTMEISTER_ERROR_REQUEST', $e->getMessage()),
                'error'
            );
            return [];
        }

        $status   = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : $response->code;
        $bodyText = method_exists($response, 'getBody') ? (string) $response->getBody() : (string) $response->body;

        if ($status !== 200) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('MOD_KONZERTMEISTER_ERROR_HTTP', $status, substr($bodyText, 0, 300)),
                'warning'
            );
            return [];
        }

        $data = json_decode($bodyText);

        return \is_array($data) ? $data : [];
    }
}
