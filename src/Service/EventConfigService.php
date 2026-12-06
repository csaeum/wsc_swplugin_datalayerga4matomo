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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Service;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpKernel\KernelInterface;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventConfig\DataLayerEventConfigCollection;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventConfig\DataLayerEventConfigEntity;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventField\DataLayerEventFieldCollection;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventField\DataLayerEventFieldEntity;

class EventConfigService
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    private ?DataLayerEventConfigCollection $cachedConfigs = null;
    private array $additionalEventsQueue = [];

    /**
     * @param EntityRepository<EntityCollection<Entity>> $eventConfigRepository
     * @param EntityRepository<EntityCollection<Entity>> $eventFieldRepository
     */
    public function __construct(
        private readonly EntityRepository $eventConfigRepository,
        private readonly EntityRepository $eventFieldRepository,
        private readonly FieldMappingService $fieldMappingService,
        private readonly SystemConfigService $systemConfigService,
        private readonly LoggerInterface $logger,
        private readonly KernelInterface $kernel
    ) {
    }

    public function getEventConfig(string $eventName, Context $context): ?DataLayerEventConfigEntity
    {
        $configs = $this->getAllConfigs($context);

        return $configs->getByEventName($eventName);
    }

    public function isEventEnabled(string $eventName, Context $context): bool
    {
        $config = $this->getEventConfig($eventName, $context);

        if ($config === null) {
            return true; // Default: aktiviert wenn keine Konfiguration existiert
        }

        return $config->isActive();
    }

    public function getEffectiveEventName(string $eventName, Context $context): string
    {
        $config = $this->getEventConfig($eventName, $context);

        if ($config === null) {
            return $eventName;
        }

        return $config->getEffectiveEventName();
    }

    public function applyEventConfig(array $eventData, string $eventName, Context $context, array $contextData = []): array
    {
        $this->logDebugContextSnapshot($eventName, $eventData, $contextData);

        $config = $this->getEventConfig($eventName, $context);

        if ($config === null || !$config->isActive()) {
            return $this->removeNullValuesIfNeeded($eventData, $contextData);
        }

        // Custom Event-Name anwenden
        if ($config->getCustomEventName()) {
            $eventData['event'] = $config->getCustomEventName();
        }

        // Hierarchische Felder aus Datenbank anwenden
        $eventData = $this->applyFieldsFromDatabase($eventData, $config, $context, $contextData);

        return $this->removeNullValuesIfNeeded($eventData, $contextData);
    }

    public function getAllConfigs(Context $context): DataLayerEventConfigCollection
    {
        if ($this->cachedConfigs !== null) {
            return $this->cachedConfigs;
        }

        $criteria = new Criteria();
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));

        /** @var DataLayerEventConfigCollection $collection */
        $collection = $this->eventConfigRepository->search($criteria, $context)->getEntities();

        $this->cachedConfigs = $collection;

        return $collection;
    }

    public function getActiveConfigs(Context $context): DataLayerEventConfigCollection
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('active', true));
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));

        /** @var DataLayerEventConfigCollection $collection */
        $collection = $this->eventConfigRepository->search($criteria, $context)->getEntities();

        return $collection;
    }

    public function getConfigsByType(string $eventType, Context $context): DataLayerEventConfigCollection
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('eventType', $eventType));
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));

        /** @var DataLayerEventConfigCollection $collection */
        $collection = $this->eventConfigRepository->search($criteria, $context)->getEntities();

        return $collection;
    }

    public function clearCache(): void
    {
        $this->cachedConfigs = null;
    }

    /**
     * Gibt zusätzliche Events zurück, die durch onEvent-Felder generiert wurden
     */
    public function getAdditionalEvents(): array
    {
        $events = $this->additionalEventsQueue;
        $this->additionalEventsQueue = [];
        return $events;
    }

    /**
     * Wendet hierarchische Felder aus der Datenbank auf das Event an
     */
    private function applyFieldsFromDatabase(
        array $eventData,
        DataLayerEventConfigEntity $config,
        Context $context,
        array $contextData
    ): array {
        $fields = $this->loadFieldsForEvent($config->getId(), $context);

        if ($fields->count() === 0) {
            return $eventData;
        }

        // Root-Felder (ohne Parent) laden
        $rootFields = $this->sortFieldsByAfterId($fields->filter(fn ($field) => $field->getParentId() === null));

        $configuredEventData = ['event' => $eventData['event'] ?? $config->getEffectiveEventName()];

        // Felder rekursiv anwenden. Die Builder-Daten dienen nur als Quelle für Platzhalterwerte.
        foreach ($rootFields as $field) {
            if (!$field->isEnabled()) {
                continue;
            }

            $configuredEventData = $this->applyFieldRecursive($configuredEventData, $field, $fields, $contextData, $eventData);

            // onEvent-Felder als separate Events in Queue
            if ($field->isOnEvent() && $field->getEventName()) {
                $this->additionalEventsQueue[] = [
                    'event' => $field->getEventName(),
                    $field->getName() => $this->resolveFieldValue($field, $eventData, $contextData),
                ];
            }
        }

        return $configuredEventData;
    }

    /**
     * Lädt alle Felder für ein Event aus der Datenbank
     */
    private function loadFieldsForEvent(string $eventConfigId, Context $context): DataLayerEventFieldCollection
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('eventConfigId', $eventConfigId));

        /** @var DataLayerEventFieldCollection $collection */
        $collection = $this->eventFieldRepository->search($criteria, $context)->getEntities();

        return $collection;
    }

    /**
     * Wendet ein Feld und seine Kinder rekursiv an
     */
    private function applyFieldRecursive(
        array $eventData,
        $field,
        DataLayerEventFieldCollection $allFields,
        array $contextData,
        ?array $sourceEventData = null
    ): array {
        $sourceEventData ??= $eventData;
        $fieldName = $field->getName();
        $fieldValue = $this->resolveFieldValue($field, $sourceEventData, $contextData);

        // Kinder laden
        $children = $this->sortFieldsByAfterId($allFields->filter(fn ($f) => $f->getParentId() === $field->getId() && $f->isEnabled()));

        // Wenn Kinder vorhanden, als Objekt/Array behandeln
        if (count($children) > 0) {
            $childData = [];

            foreach ($children as $child) {
                $childName = $child->getName();

                // Rekursiver Aufruf für verschachtelte Strukturen
                $childValue = $this->resolveFieldValue($child, $sourceEventData, $contextData);

                $grandChildren = $this->sortFieldsByAfterId($allFields->filter(fn ($f) => $f->getParentId() === $child->getId() && $f->isEnabled()));

                if (count($grandChildren) > 0) {
                    if ($childName === 'items' && isset($sourceEventData[$fieldName]['items']) && is_array($sourceEventData[$fieldName]['items'])) {
                        $childData[$childName] = $this->applyItemChildren(
                            $sourceEventData[$fieldName]['items'],
                            $grandChildren,
                            $contextData
                        );
                        continue;
                    }

                    // Rekursiv für Kinder
                    $nestedData = [];
                    foreach ($grandChildren as $grandChild) {
                        if (!$grandChild->isEnabled()) {
                            continue;
                        }
                        $nestedData = $this->applyFieldRecursive($nestedData, $grandChild, $allFields, $contextData, $sourceEventData);
                    }
                    $childData[$childName] = $nestedData;
                } else {
                    $childData[$childName] = $childValue;
                }
            }

            // Spezialfall: "items" als Array behandeln
            if ($fieldName === 'items' && isset($sourceEventData['ecommerce']['items'])) {
                // Items-Array durchlaufen und Felder hinzufügen
                foreach ($sourceEventData['ecommerce']['items'] as $index => $item) {
                    foreach ($childData as $key => $value) {
                        $eventData['ecommerce']['items'][$index][$key] = $this->resolveItemFieldValue($value, $item, $contextData);
                    }
                }
                return $eventData;
            }

            $eventData[$fieldName] = $childData;
        } else {
            // Leaf-Node: Wert direkt setzen
            $eventData[$fieldName] = $fieldValue;
        }

        return $eventData;
    }

    private function applyItemChildren(array $items, iterable $children, array $contextData): array
    {
        $children = $this->sortFieldsByAfterId($children);
        $configuredItems = [];

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            $normalizedItem = $this->normalizeItemContext($item);
            $configuredItem = [];

            foreach ($children as $child) {
                if (!$child->isEnabled()) {
                    continue;
                }

                $configuredItem[$child->getName()] = $this->resolveItemFieldValueFromField(
                    $child,
                    $normalizedItem,
                    $contextData
                );
            }

            $configuredItems[$index] = $configuredItem;
        }

        return $configuredItems;
    }

    /**
     * Reconstructs sibling order from Shopware's sw-tree afterId linked list.
     */
    private function sortFieldsByAfterId(iterable $fields): array
    {
        $originalOrder = [];
        $fieldsById = [];
        $nextByAfterId = [];

        foreach ($fields as $field) {
            if (!$field instanceof DataLayerEventFieldEntity) {
                continue;
            }

            $originalOrder[] = $field;
            $fieldsById[$field->getId()] = $field;
        }

        foreach ($originalOrder as $field) {
            $afterId = $field->getAfterId();
            if ($afterId !== null && isset($fieldsById[$afterId]) && !isset($nextByAfterId[$afterId])) {
                $nextByAfterId[$afterId] = $field;
            }
        }

        $first = null;
        foreach ($originalOrder as $field) {
            $afterId = $field->getAfterId();
            if ($afterId === null || !isset($fieldsById[$afterId])) {
                $first = $field;
                break;
            }
        }

        $sorted = [];
        $seen = [];
        $current = $first;

        while ($current instanceof DataLayerEventFieldEntity && !isset($seen[$current->getId()])) {
            $sorted[] = $current;
            $seen[$current->getId()] = true;
            $current = $nextByAfterId[$current->getId()] ?? null;
        }

        foreach ($originalOrder as $field) {
            if (!isset($seen[$field->getId()])) {
                $sorted[] = $field;
            }
        }

        return $sorted;
    }

    private function resolveItemFieldValueFromField(DataLayerEventFieldEntity $field, array $item, array $contextData): mixed
    {
        return $this->resolveFieldValue($field, $item, array_merge($contextData, ['item' => $item]));
    }

    /**
     * Löst den Wert eines Feldes auf (Platzhalter wie {customer.email}, optional gehasht)
     */
    private function resolveFieldValue($field, array $eventData, array $contextData): mixed
    {
        $value = $field->getValue();

        $mappingData = $this->buildMappingData($eventData, $contextData);

        $resolved = $this->fieldMappingService->resolvePlaceholder($value ?? '', $mappingData);

        // SHA-256/SHA-512 Hash anwenden wenn konfiguriert (für DSGVO-konforme Nutzer-Daten)
        $hashAlgorithm = $field->getHashAlgorithm();
        if ($hashAlgorithm !== null && is_string($resolved) && $resolved !== '') {
            $normalized = strtolower(trim($resolved));
            return $normalized !== '' ? hash($hashAlgorithm, $normalized) : '';
        }

        return $resolved;
    }

    private function buildMappingData(array $eventData, array $contextData): array
    {
        $mappingData = array_merge($eventData, $contextData);

        if (isset($eventData['ecommerce']) && is_array($eventData['ecommerce'])) {
            $mappingData = array_merge($eventData['ecommerce'], $mappingData);
        }

        if (!isset($mappingData['context']) && isset($contextData['salesChannelContext'])) {
            $mappingData['context'] = $contextData['salesChannelContext'];
        }

        return $mappingData;
    }

    /**
     * Löst Feld-Wert für Item-Arrays auf
     */
    private function resolveItemFieldValue($template, array $item, array $contextData): mixed
    {
        if (is_string($template) && preg_match('/\{[^{}]+\}/', $template)) {
            return $this->fieldMappingService->resolvePlaceholder($template, array_merge(['item' => $item], $contextData));
        }
        return $template;
    }

    private function normalizeItemContext(array $item): array
    {
        $item['id'] ??= $item['item_id'] ?? null;
        $item['label'] ??= $item['item_name'] ?? null;
        $item['variant'] ??= $item['item_variant'] ?? null;
        $item['category'] ??= $item['item_category'] ?? null;

        if (!isset($item['manufacturer']) && isset($item['item_brand'])) {
            $item['manufacturer'] = ['name' => $item['item_brand']];
        }

        return $item;
    }

    private function parseFieldValue(mixed $value): mixed
    {
        if (is_string($value)) {
            // JSON-String parsen
            if (str_starts_with($value, '{') || str_starts_with($value, '[')) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $decoded;
                }
            }

            // Boolean-Strings
            if ($value === 'true') {
                return true;
            }
            if ($value === 'false') {
                return false;
            }

            // Numerische Strings
            if (is_numeric($value)) {
                return str_contains($value, '.') ? (float) $value : (int) $value;
            }
        }

        return $value;
    }

    private function removeNullValuesIfNeeded(array $eventData, array $contextData): array
    {
        if ($this->isDebugEnabled($contextData)) {
            return $eventData;
        }

        return $this->removeNullValues($eventData);
    }

    private function isDebugEnabled(array $contextData): bool
    {
        $salesChannelId = null;
        $salesChannelContext = $contextData['salesChannelContext'] ?? null;
        if ($salesChannelContext instanceof SalesChannelContext) {
            $salesChannelId = $salesChannelContext->getSalesChannelId();
        } elseif (isset($contextData['salesChannelId']) && is_string($contextData['salesChannelId'])) {
            $salesChannelId = $contextData['salesChannelId'];
        }

        $value = $this->systemConfigService->get(self::CONFIG_PREFIX . 'wscDataLayerDebug', $salesChannelId);

        return $value === true || $value === 'true';
    }

    private function removeNullValues(array $data): array
    {
        $isList = array_is_list($data);

        foreach ($data as $key => $value) {
            if ($value === null) {
                unset($data[$key]);
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->removeNullValues($value);
            }
        }

        return $isList ? array_values($data) : $data;
    }

    private function logDebugContextSnapshot(string $eventName, array $eventData, array $contextData): void
    {
        if (!$this->isDebugEnabled($contextData)) {
            return;
        }

        $mappingData = $this->buildMappingData($eventData, $contextData);
        $stage = isset($contextData['_wscSnapshotStage']) && is_string($contextData['_wscSnapshotStage'])
            ? $contextData['_wscSnapshotStage']
            : 'default';

        $this->logger->info('EventConfigService: debug context snapshot', [
            'event' => $eventName,
            'stage' => $stage,
            'eventDataKeys' => array_keys($eventData),
            'contextKeys' => array_keys($contextData),
            'mappingPaths' => $this->collectPaths($mappingData, 3),
            'pathSamples' => $this->collectPathSamples($mappingData, 3),
        ]);

        $logLine = [
            'ts' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'event' => $eventName,
            'stage' => $stage,
            'eventDataKeys' => array_values(array_keys($eventData)),
            'contextKeys' => array_values(array_keys($contextData)),
            'mappingPaths' => $this->collectPaths($mappingData, 3),
            'pathSamples' => $this->collectPathSamples($mappingData, 3),
        ];

        $filePath = rtrim($this->kernel->getProjectDir(), '/') . '/var/log/wsc-context-snapshot.log';
        $json = json_encode($logLine, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return;
        }

        @file_put_contents($filePath, $json . PHP_EOL, FILE_APPEND);
    }

    private function collectPaths(array $data, int $maxDepth, string $prefix = ''): array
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
                $paths = array_merge($paths, $this->collectPaths($value, $maxDepth - 1, $path));
                continue;
            }

            if (is_object($value)) {
                $paths[] = $path . ' (object:' . $value::class . ')';
            }
        }

        return $paths;
    }

    private function collectPathSamples(array $data, int $maxDepth, string $prefix = ''): array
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
                $samples = array_merge($samples, $this->collectPathSamples($value, $maxDepth - 1, $path));
            }
        }

        return $samples;
    }
}
