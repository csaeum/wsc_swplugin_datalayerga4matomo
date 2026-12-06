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
