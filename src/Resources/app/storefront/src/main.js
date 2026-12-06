import WscDataLayerPlugin from './plugin/datalayer.plugin';

const PluginManager = window.PluginManager;

// Eigene DataLayer Events (select_item, select_promotion, etc.)
PluginManager.register('WscDataLayerPlugin', WscDataLayerPlugin, 'body');

// HINWEIS: Shopware's Google Analytics Plugin wird automatisch geladen
// wenn window.gtagActive = true gesetzt ist (siehe init.html.twig)
// Wir müssen es hier NICHT manuell importieren
