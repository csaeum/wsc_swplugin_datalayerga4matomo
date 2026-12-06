<?php declare(strict_types=1);

use Shopware\Core\TestBootstrapper;

$loader = (new TestBootstrapper())
    ->addCallingPlugin()
    ->addActivePlugins('WSCPluginSWDatalayerGA4Matomo')
    ->setForceInstallPlugins(true)
    ->bootstrap()
    ->getClassLoader();

$loader->addPsr4('WSC\\WSCPluginSWDatalayerGA4Matomo\\Tests\\', __DIR__);
