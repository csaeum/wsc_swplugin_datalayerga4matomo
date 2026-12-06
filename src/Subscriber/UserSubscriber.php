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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Subscriber;

use Shopware\Core\Checkout\Customer\Event\CustomerLoginEvent;
use Shopware\Core\Checkout\Customer\Event\CustomerRegisterEvent;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\DataLayerBuilder;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\EventConfigService;

class UserSubscriber implements EventSubscriberInterface
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';
    private const SESSION_KEY_LOGIN = 'wsc_datalayer_login_event';
    private const SESSION_KEY_SIGNUP = 'wsc_datalayer_signup_event';

    public function __construct(
        private readonly DataLayerBuilder $dataLayerBuilder,
        private readonly EventConfigService $eventConfigService,
        private readonly SystemConfigService $systemConfigService,
        private readonly RequestStack $requestStack
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CustomerLoginEvent::class => 'onCustomerLogin',
            CustomerRegisterEvent::class => 'onCustomerRegister',
        ];
    }

    public function onCustomerLogin(CustomerLoginEvent $event): void
    {
        $salesChannelId = $event->getSalesChannelId();

        if (!$this->isEnabled($salesChannelId)) {
            return;
        }

        $context = Context::createDefaultContext();

        if (!$this->eventConfigService->isEventEnabled('login', $context)) {
            return;
        }

        try {
            $customer = $event->getCustomer();
            $dataLayerEvent = $this->dataLayerBuilder->buildLoginData($customer);
            $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'login', $context, [
                'customer' => $customer,
                'salesChannelId' => $salesChannelId,
                '_wscSnapshotStage' => 'final',
            ]);

            $session = $this->requestStack->getSession();
            $session->set(self::SESSION_KEY_LOGIN, $dataLayerEvent);
        } catch (\Throwable) {
        }
    }

    public function onCustomerRegister(CustomerRegisterEvent $event): void
    {
        $salesChannelId = $event->getSalesChannelId();

        if (!$this->isEnabled($salesChannelId)) {
            return;
        }

        $context = Context::createDefaultContext();

        if (!$this->eventConfigService->isEventEnabled('sign_up', $context)) {
            return;
        }

        try {
            $customer = $event->getCustomer();
            $dataLayerEvent = $this->dataLayerBuilder->buildSignUpData($customer);
            $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'sign_up', $context, [
                'customer' => $customer,
                'salesChannelId' => $salesChannelId,
                '_wscSnapshotStage' => 'final',
            ]);

            $session = $this->requestStack->getSession();
            $session->set(self::SESSION_KEY_SIGNUP, $dataLayerEvent);
        } catch (\Throwable) {
        }
    }

    private function isEnabled(?string $salesChannelId): bool
    {
        $value = $this->systemConfigService->get(self::CONFIG_PREFIX . 'wscDataLayerGoogle', $salesChannelId);

        return $value === true || $value === 'true';
    }
}
