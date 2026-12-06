<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Extension;

use Shopware\Core\Framework\Struct\Struct;
use WSC\WSCPluginSWDatalayerGA4Matomo\Struct\DataLayerStruct;

class DataLayerPageExtension extends Struct
{
    protected DataLayerStruct $dataLayer;

    public function __construct(DataLayerStruct $dataLayer)
    {
        $this->dataLayer = $dataLayer;
    }

    public function getDataLayer(): DataLayerStruct
    {
        return $this->dataLayer;
    }

    public function setDataLayer(DataLayerStruct $dataLayer): void
    {
        $this->dataLayer = $dataLayer;
    }
}
