<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Service;

/**
 * Field Mapping Service
 *
 * Löst Platzhalter wie {customer.email} gegen die Kontext-Daten auf.
 * Werte ohne Platzhalter werden unverändert zurückgegeben (Konstanten).
 */
class FieldMappingService
{
    /**
     * Platzhalter auflösen (z.B. {customer.email})
     */
    public function resolvePlaceholder(string $placeholder, array $contextData): mixed
    {
        if (!preg_match_all('/\{\{?\s*([^{}]+?)\s*\}?\}/', $placeholder, $matches, PREG_SET_ORDER)) {
            return $placeholder;
        }

        if (count($matches) === 1 && trim($placeholder) === $matches[0][0]) {
            return $this->resolvePathExpression($matches[0][1], $contextData);
        }

        return preg_replace_callback('/\{\{?\s*([^{}]+?)\s*\}?\}/', function (array $matches) use ($contextData): string {
            $value = $this->resolvePathExpression($matches[1], $contextData);

            if ($value === null || is_array($value) || is_object($value)) {
                return '';
            }

            return (string) $value;
        }, $placeholder);
    }

    private function resolvePathExpression(string $expression, array $contextData): mixed
    {
        $path = $this->normalizePlaceholderPath($expression);
        if ($path === '') {
            return null;
        }

        if (!isset($contextData['context']) && isset($contextData['salesChannelContext'])) {
            $contextData['context'] = $contextData['salesChannelContext'];
        }

        $parts = explode('.', $path);
        $value = $contextData;

        foreach ($parts as $part) {
            if (is_array($value) && isset($value[$part])) {
                $value = $value[$part];
            } elseif (is_object($value)) {
                $getter = 'get' . ucfirst($part);
                if (method_exists($value, $getter)) {
                    $value = $value->$getter();
                } elseif (property_exists($value, $part)) {
                    $value = $value->$part;
                } else {
                    return null;
                }
            } else {
                return null;
            }
        }

        return $value;
    }

    private function normalizePlaceholderPath(string $expression): string
    {
        $expression = trim($expression);
        $expression = preg_replace('/\s+\?\?.*$/', '', $expression) ?? $expression;
        $expression = explode('|', $expression, 2)[0];

        return trim($expression);
    }
}
