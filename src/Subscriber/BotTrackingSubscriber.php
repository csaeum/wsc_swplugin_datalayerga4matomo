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

use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\MatomoChatbotTracker;

/**
 * Stößt das serverseitige KI-Chatbot-Tracking an – bewusst auf `kernel.terminate`,
 * also NACH dem Ausliefern der Antwort, damit der Matomo-Aufruf keine Wartezeit
 * für den Besucher/Bot verursacht. Es werden nur Storefront-GET-Requests betrachtet.
 *
 * MatomoChatbotTracker erkennt AI-Chatbots über den User-Agent-String
 * (Matomo-Core-Plugin "BotTracking", Report "AI Chatbot Overview").
 *
 * Die Sales-Channel-ID ist am Request-Objekt bei kernel.terminate NICHT mehr verfügbar:
 * Shopwares RequestTransformer erzeugt für die eigentliche Verarbeitung ein dupliziertes
 * Request-Objekt (`$request->duplicate()`), auf dem die Attribute (u. a. die
 * Sales-Channel-ID) gesetzt werden – das ursprüngliche, bei kernel.terminate ankommende
 * Objekt bleibt attributlos. Deshalb wird die ID hier stattdessen bei kernel.controller
 * (läuft auf dem transformierten Request, mit vollständigen Attributen) zwischengespeichert.
 */
class BotTrackingSubscriber implements EventSubscriberInterface
{
    private ?string $salesChannelId = null;

    public function __construct(private readonly MatomoChatbotTracker $chatbotTracker)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onController',
            KernelEvents::TERMINATE => 'onTerminate',
        ];
    }

    public function onController(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $salesChannelId = $event->getRequest()->attributes->get(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_ID);
        $this->salesChannelId = is_string($salesChannelId) && $salesChannelId !== '' ? $salesChannelId : null;
    }

    public function onTerminate(TerminateEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();

        if ($request->getMethod() !== Request::METHOD_GET) {
            return;
        }

        // Nur erfolgreich ausgelieferte HTML-Seiten erfassen. Das schließt Assets
        // (CSS/JS/Bilder), JSON-/API-Antworten und Fehlerseiten sauber aus.
        if (!$response->isSuccessful() || !str_contains((string) $response->headers->get('Content-Type', ''), 'text/html')) {
            return;
        }

        // Admin/API/Store-API zusätzlich per Pfad ausschließen.
        $path = $request->getPathInfo();
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/api') || str_starts_with($path, '/store-api')) {
            return;
        }

        $this->chatbotTracker->track($request, $this->salesChannelId);
    }
}
