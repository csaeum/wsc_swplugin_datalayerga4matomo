/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import WscDataLayerPlugin from './plugin/datalayer.plugin';

const PluginManager = window.PluginManager;

// Eigene DataLayer Events (select_item, select_promotion, etc.)
PluginManager.register('WscDataLayerPlugin', WscDataLayerPlugin, 'body');

// HINWEIS: Shopware's Google Analytics Plugin wird automatisch geladen
// wenn window.gtagActive = true gesetzt ist (siehe init.html.twig)
// Wir müssen es hier NICHT manuell importieren
