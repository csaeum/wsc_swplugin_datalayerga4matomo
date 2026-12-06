<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Controller;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\VariableCatalogService;

class DebugSnapshotController extends AbstractController
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly VariableCatalogService $variableCatalogService
    ) {
    }

    public function variables(Request $request): JsonResponse
    {
        $eventName = trim((string) $request->query->get('event', ''));
        if ($eventName === '') {
            return new JsonResponse(['event' => '', 'variables' => []]);
        }

        $catalog = $this->variableCatalogService->getCatalogForEvent($eventName);
        $samples = $this->latestSamplesForEvent($eventName);

        foreach ($catalog as &$entry) {
            $path = $this->tokenToSamplePath($entry['token']);
            $entry['sample'] = ($path !== null && array_key_exists($path, $samples)) ? $samples[$path] : null;
        }
        unset($entry);

        return new JsonResponse([
            'event' => $eventName,
            'variables' => $catalog,
        ]);
    }

    /**
     * Beispielwerte (Pfad => Wert) aus dem juengsten Snapshot je Stage zusammenfuehren.
     *
     * @return array<string, scalar|null>
     */
    private function latestSamplesForEvent(string $eventName): array
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/var/log/wsc-context-snapshot.log';
        if (!is_file($filePath)) {
            return [];
        }

        $lines = @file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return [];
        }

        $seenStages = [];
        $samples = [];
        foreach (array_reverse($lines) as $line) {
            $decoded = json_decode($line, true);
            if (!is_array($decoded) || ($decoded['event'] ?? '') !== $eventName) {
                continue;
            }

            $stage = (string) ($decoded['stage'] ?? 'default');
            if (isset($seenStages[$stage])) {
                continue;
            }
            $seenStages[$stage] = true;

            $pathSamples = $decoded['pathSamples'] ?? [];
            if (is_array($pathSamples)) {
                // Aeltere Stages nicht ueber neuere schreiben.
                $samples += $pathSamples;
            }
        }

        return $samples;
    }

    private function tokenToSamplePath(string $token): ?string
    {
        $map = [
            '{currency}' => 'ecommerce.currency',
            '{value}' => 'ecommerce.value',
            '{transaction_id}' => 'ecommerce.transaction_id',
            '{tax}' => 'ecommerce.tax',
            '{shipping}' => 'ecommerce.shipping',
            '{coupon}' => 'ecommerce.coupon',
            '{affiliation}' => 'ecommerce.affiliation',
            '{campaign}' => 'ecommerce.campaign',
            '{item_list_id}' => 'ecommerce.item_list_id',
            '{item_list_name}' => 'ecommerce.item_list_name',
            '{search_term}' => 'ecommerce.search_term',
            '{item.id}' => 'ecommerce.items.0.item_id',
            '{item.label}' => 'ecommerce.items.0.item_name',
            '{item.variant}' => 'ecommerce.items.0.item_variant',
            '{item.price}' => 'ecommerce.items.0.price',
            '{item.quantity}' => 'ecommerce.items.0.quantity',
            '{item.manufacturer.name}' => 'ecommerce.items.0.item_brand',
            '{item.category}' => 'ecommerce.items.0.item_category',
            '{item.coupon}' => 'ecommerce.items.0.coupon',
            '{item.discount}' => 'ecommerce.items.0.discount',
            '{breadcrumb.category1}' => 'breadcrumb.category1',
            '{breadcrumb.category2}' => 'breadcrumb.category2',
            '{breadcrumb.category3}' => 'breadcrumb.category3',
            '{breadcrumb.category4}' => 'breadcrumb.category4',
            '{breadcrumb.category5}' => 'breadcrumb.category5',
        ];

        return $map[$token] ?? null;
    }

    public function list(Request $request): JsonResponse
    {
        $limit = max(1, min(500, (int) $request->query->get('limit', 100)));
        $eventFilter = trim((string) $request->query->get('event', ''));
        $stageFilter = trim((string) $request->query->get('stage', ''));

        $filePath = $this->getParameter('kernel.project_dir') . '/var/log/wsc-context-snapshot.log';
        if (!is_file($filePath)) {
            return new JsonResponse(['items' => [], 'total' => 0]);
        }

        $lines = @file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return new JsonResponse(['items' => [], 'total' => 0], Response::HTTP_OK);
        }

        $items = [];
        foreach (array_reverse($lines) as $line) {
            $decoded = json_decode($line, true);
            if (!is_array($decoded)) {
                continue;
            }

            if ($eventFilter !== '' && (($decoded['event'] ?? '') !== $eventFilter)) {
                continue;
            }

            if ($stageFilter !== '' && (($decoded['stage'] ?? '') !== $stageFilter)) {
                continue;
            }

            $items[] = $decoded;
            if (count($items) >= $limit) {
                break;
            }
        }

        return new JsonResponse([
            'items' => $items,
            'total' => count($items),
        ]);
    }

    public function clear(): JsonResponse
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/var/log/wsc-context-snapshot.log';
        if (is_file($filePath)) {
            @file_put_contents($filePath, '');
        }

        return new JsonResponse(['ok' => true]);
    }

    public function ingest(Request $request): JsonResponse
    {
        $isDebug = $this->systemConfigService->get(self::CONFIG_PREFIX . 'wscDataLayerDebug');
        if ($isDebug !== true && $isDebug !== 'true') {
            return new JsonResponse(['ok' => false], Response::HTTP_NO_CONTENT);
        }

        $payload = json_decode((string) $request->getContent(), true);
        if (!is_array($payload)) {
            return new JsonResponse(['ok' => false], Response::HTTP_BAD_REQUEST);
        }

        $eventName = (string) ($payload['event'] ?? 'unknown');
        $eventData = $payload['eventData'] ?? [];

        $line = [
            'ts' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'event' => $eventName,
            'stage' => 'client_final',
            'source' => 'storefront_js',
            'eventDataKeys' => is_array($eventData) ? array_values(array_keys($eventData)) : [],
            'contextKeys' => ['client'],
            'mappingPaths' => $this->collectClientPaths(is_array($eventData) ? $eventData : []),
            'pathSamples' => $this->collectClientPathSamples(is_array($eventData) ? $eventData : []),
        ];

        $filePath = $this->getParameter('kernel.project_dir') . '/var/log/wsc-context-snapshot.log';
        $json = json_encode($line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            @file_put_contents($filePath, $json . PHP_EOL, FILE_APPEND);
        }

        return new JsonResponse(['ok' => true]);
    }

    private function collectClientPaths(array $data, int $maxDepth = 3, string $prefix = ''): array
    {
        $paths = [];

        foreach ($data as $key => $value) {
            if (!is_string($key) && !is_int($key)) {
                continue;
            }

            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            $paths[] = $path;

            if ($maxDepth <= 0) {
                continue;
            }

            if (is_array($value)) {
                $paths = array_merge($paths, $this->collectClientPaths($value, $maxDepth - 1, $path));
            }
        }

        return $paths;
    }

    private function collectClientPathSamples(array $data, int $maxDepth = 3, string $prefix = ''): array
    {
        $samples = [];

        foreach ($data as $key => $value) {
            if (!is_string($key) && !is_int($key)) {
                continue;
            }

            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_scalar($value) || $value === null) {
                $samples[$path] = $value;
            }

            if ($maxDepth <= 0) {
                continue;
            }

            if (is_array($value)) {
                $samples = array_merge($samples, $this->collectClientPathSamples($value, $maxDepth - 1, $path));
            }
        }

        return $samples;
    }
}
