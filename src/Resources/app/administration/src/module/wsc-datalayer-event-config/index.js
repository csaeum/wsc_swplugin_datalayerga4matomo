import './page/wsc-datalayer-event-config-list';
import './page/wsc-datalayer-event-config-detail';
import './page/wsc-datalayer-event-config-snapshots';
import './component/wsc-datalayer-field-tree';
import './component/wsc-datalayer-field-detail';
import './component/wsc-datalayer-tree-item';

import deDE from '../../snippet/de-DE.json';
import enGB from '../../snippet/en-GB.json';
import frFR from '../../snippet/fr-FR.json';

Shopware.Module.register('wsc-datalayer-event-config', {
    type: 'plugin',
    name: 'wsc-datalayer-event-config',
    title: 'wsc-datalayer-event-config.general.mainMenuItemGeneral',
    description: 'wsc-datalayer-event-config.general.descriptionTextModule',
    color: '#ff6b35',
    icon: 'regular-cog',
    favicon: 'icon-module-content.png',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
        'fr-FR': frFR
    },

    routes: {
        list: {
            component: 'wsc-datalayer-event-config-list',
            path: 'list',
            meta: {
                parentPath: 'sw.settings.index.plugins',
                privilege: 'wsc_datalayer_event_config.viewer'
            }
        },
        detail: {
            component: 'wsc-datalayer-event-config-detail',
            path: 'detail/:id',
            props: {
                default: (route) => ({ configId: route.params.id })
            },
            meta: {
                privilege: 'wsc_datalayer_event_config.viewer',
                parentPath: 'wsc.datalayer.event.config.list'
            }
        },
        snapshots: {
            component: 'wsc-datalayer-event-config-snapshots',
            path: 'snapshots',
            meta: {
                privilege: 'wsc_datalayer_event_config.viewer',
                parentPath: 'wsc.datalayer.event.config.list'
            }
        }
    },

    settingsItem: {
        label: 'wsc-datalayer-event-config.general.mainMenuItemGeneral',
        group: 'plugins',
        to: 'wsc.datalayer.event.config.list',
        icon: 'regular-cog',
        privilege: 'wsc_datalayer_event_config.viewer'
    }
});
