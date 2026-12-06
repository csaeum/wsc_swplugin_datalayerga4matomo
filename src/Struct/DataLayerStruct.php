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
