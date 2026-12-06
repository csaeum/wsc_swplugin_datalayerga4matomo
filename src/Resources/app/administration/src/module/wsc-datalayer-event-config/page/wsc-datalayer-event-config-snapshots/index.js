/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-datalayer-event-config-snapshots.html.twig';

const { Component, Mixin } = Shopware;

// Kanonische Stage: das tatsaechlich an den dataLayer gepushte Ergebnis.
// Damit entfaellt die Verwirrung durch die internen Zwischen-Stages.
const CANONICAL_STAGE = 'client_final';

Component.register('wsc-datalayer-event-config-snapshots', {
    template,

    inject: ['acl'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            isLoading: false,
            eventFilter: '',
            limit: 100,
            snapshots: [],
            uniquePathsOnly: false,
            showSampleValues: true,
        };
    },

    computed: {
        prettySnapshots() {
            return this.snapshots.map((item) => JSON.stringify(item, null, 2));
        },

        quickFilters() {
            return [
                { label: 'view_item', event: 'view_item' },
                { label: 'view_item_list', event: 'view_item_list' },
                { label: 'add_to_cart', event: 'add_to_cart' },
                { label: 'purchase', event: 'purchase' },
                { label: this.$tc('wsc-datalayer-event-config.snapshots.quickReset'), event: '' },
            ];
        },

        uniquePathRows() {
            const pathMap = new Map();

            this.snapshots.forEach((snapshot) => {
                const paths = Array.isArray(snapshot?.mappingPaths) ? snapshot.mappingPaths : [];
                paths.forEach((path) => {
                    if (!pathMap.has(path)) {
                        pathMap.set(path, {
                            path,
                            sampleValue: this.resolvePathValue(snapshot, path),
                            event: snapshot?.event || '',
                            stage: snapshot?.stage || 'default',
                        });
                    }
                });
            });

            return Array.from(pathMap.values());
        },
    },

    created() {
        this.loadSnapshots();
    },

    methods: {
        async loadSnapshots() {
            this.isLoading = true;

            try {
                const httpClient = Shopware.Application.getContainer('init').httpClient;
                const headers = {
                    Authorization: `Bearer ${Shopware.Context.api.authToken}`,
                    'Content-Type': 'application/json',
                };
                const response = await httpClient.get('_action/wsc-datalayer/snapshots', {
                    headers,
                    params: {
                        limit: this.limit,
                        event: this.eventFilter || undefined,
                        stage: CANONICAL_STAGE,
                    },
                });

                this.snapshots = response.data?.items ?? [];
            } catch (error) {
                const detail = error?.response?.data?.errors?.[0]?.detail || error?.message || '';
                this.createNotificationError({
                    title: this.$tc('global.default.error'),
                    message: `${this.$tc('wsc-datalayer-event-config.snapshots.errorLoad')} ${detail}`.trim(),
                });
            } finally {
                this.isLoading = false;
            }
        },

        applyQuickFilter(filter) {
            this.eventFilter = filter.event;
            this.loadSnapshots();
        },

        async clearLog() {
            this.isLoading = true;

            try {
                const httpClient = Shopware.Application.getContainer('init').httpClient;
                const headers = {
                    Authorization: `Bearer ${Shopware.Context.api.authToken}`,
                    'Content-Type': 'application/json',
                };
                await httpClient.post('_action/wsc-datalayer/snapshots/clear', {}, { headers });

                this.snapshots = [];
                this.createNotificationSuccess({
                    title: this.$tc('global.default.success'),
                    message: this.$tc('wsc-datalayer-event-config.snapshots.clearLogSuccess'),
                });
            } catch (error) {
                const detail = error?.response?.data?.errors?.[0]?.detail || error?.message || '';
                this.createNotificationError({
                    title: this.$tc('global.default.error'),
                    message: `${this.$tc('wsc-datalayer-event-config.snapshots.clearLogError')} ${detail}`.trim(),
                });
            } finally {
                this.isLoading = false;
            }
        },

        async copyText(value, successKey) {
            try {
                await navigator.clipboard.writeText(value);
                this.createNotificationSuccess({
                    title: this.$tc('global.default.success'),
                    message: this.$tc(successKey),
                });
            } catch (error) {
                this.createNotificationError({
                    title: this.$tc('global.default.error'),
                    message: this.$tc('wsc-datalayer-event-config.snapshots.copyError'),
                });
            }
        },

        copySnapshot(snapshot) {
            this.copyText(JSON.stringify(snapshot, null, 2), 'wsc-datalayer-event-config.snapshots.copyJsonSuccess');
        },

        copyPaths(snapshot) {
            const paths = Array.isArray(snapshot?.mappingPaths) ? snapshot.mappingPaths.join('\n') : '';
            this.copyText(paths, 'wsc-datalayer-event-config.snapshots.copyPathsSuccess');
        },

        resolvePathValue(snapshot, path) {
            if (!snapshot || typeof path !== 'string' || path === '') {
                return null;
            }

            const sampleMap = snapshot?.pathSamples;
            if (sampleMap && typeof sampleMap === 'object' && Object.prototype.hasOwnProperty.call(sampleMap, path)) {
                const sampleValue = sampleMap[path];
                if (sampleValue === null || typeof sampleValue === 'undefined') {
                    return null;
                }
                if (typeof sampleValue === 'object') {
                    return JSON.stringify(sampleValue);
                }
                return String(sampleValue);
            }

            const parts = path.split('.');
            let value = snapshot;

            for (const part of parts) {
                if (value === null || typeof value === 'undefined') {
                    return null;
                }

                if (Array.isArray(value)) {
                    const index = Number.parseInt(part, 10);
                    if (Number.isNaN(index)) {
                        return null;
                    }
                    value = value[index];
                    continue;
                }

                if (typeof value === 'object') {
                    value = value[part];
                    continue;
                }

                return null;
            }

            if (value === null || typeof value === 'undefined') {
                return null;
            }

            if (typeof value === 'object') {
                return JSON.stringify(value);
            }

            return String(value);
        },
    },
});
