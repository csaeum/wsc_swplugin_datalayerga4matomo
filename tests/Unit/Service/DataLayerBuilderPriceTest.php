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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\ListPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\PriceCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\DataLayerBuilder;

class DataLayerBuilderPriceTest extends TestCase
{
    private function price(float $unit, int $quantity = 1, ?ListPrice $list = null): CalculatedPrice
    {
        return new CalculatedPrice($unit, $unit * $quantity, new CalculatedTaxCollection(), new TaxRuleCollection(), $quantity, null, $list);
    }

    private function builder(): DataLayerBuilder
    {
        return new DataLayerBuilder(new NullLogger(), $this->createMock(SystemConfigService::class));
    }

    private function product(CalculatedPrice $base, ?PriceCollection $tiers = null): SalesChannelProductEntity
    {
        $product = new SalesChannelProductEntity();
        $product->setUniqueIdentifier('p1');
        $product->setProductNumber('SW1');
        $product->setName('Test');
        $product->setCalculatedPrice($base);
        $product->setCalculatedPrices($tiers ?? new PriceCollection());

        return $product;
    }

    public function testPlainPriceIsUsedWithoutTierPrices(): void
    {
        $item = $this->builder()->buildProductItem($this->product($this->price(10.0)));

        $this->assertSame(10.0, $item['price']);
    }

    public function testFirstTierPriceIsUsedWhenTierPricesExist(): void
    {
        // Shopware liefert hier den Grundpreis (963,47), angezeigt wird die erste Staffel (7391,77).
        $tiers = new PriceCollection([
            $this->price(4065.47, 10),
            $this->price(7391.77, 1),
        ]);

        $item = $this->builder()->buildProductItem($this->product($this->price(963.47), $tiers));

        $this->assertSame(7391.77, $item['price']);
    }

    public function testDiscountComesFromDisplayedTierPrice(): void
    {
        $tiers = new PriceCollection([
            $this->price(80.0, 1, ListPrice::createFromUnitPrice(80.0, 100.0)),
        ]);

        $item = $this->builder()->buildProductItem($this->product($this->price(50.0), $tiers));

        $this->assertSame(80.0, $item['price']);
        $this->assertSame(20.0, $item['discount']);
    }
}
