<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Struct;

use Shopware\Core\Framework\Struct\Struct;

class DataLayerStruct extends Struct
{
    protected array $dataLayerEvent;

    protected string $activeRoute;

    public function __construct(array $dataLayerEvent, string $activeRoute)
    {
        $this->dataLayerEvent = $dataLayerEvent;
        $this->activeRoute = $activeRoute;
    }

    public function getDataLayerEvent(): array
    {
        return $this->dataLayerEvent;
    }

    public function setDataLayerEvent(array $dataLayerEvent): void
    {
        $this->dataLayerEvent = $dataLayerEvent;
    }

    public function getActiveRoute(): string
    {
        return $this->activeRoute;
    }

    public function setActiveRoute(string $activeRoute): void
    {
        $this->activeRoute = $activeRoute;
    }
}
