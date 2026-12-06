/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-datalayer-field-detail.html.twig';
import './wsc-datalayer-field-detail.scss';

const { Component, Mixin } = Shopware;

Component.register('wsc-datalayer-field-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification')
    ],

    props: {
        fieldId: {
            type: String,
            required: false,
            default: null
        },
        initialField: {
            type: Object,
            required: false,
            default: null
        },
        eventName: {
            type: String,
            required: false,
            default: ''
        }
    },

    data() {
        return {
            field: null,
            isLoading: false,
            processSuccess: false,
            variableCatalog: [],
            catalogLoading: false,
        };
    },

    watch: {
        initialField: {
            immediate: true,
            handler(newField) {
                if (newField) {
                    this.field = this.prepareField(newField);
                }
            }
        },

        fieldId: {
            immediate: true,
            handler(newFieldId) {
                if (newFieldId) {
                    this.loadField(newFieldId);
                } else {
                    this.field = null;
                }
            }
        },

        eventName: {
            immediate: true,
            handler(newEventName) {
                if (newEventName) {
                    this.loadVariableCatalog(newEventName);
                } else {
                    this.variableCatalog = [];
                }
            }
        }
    },

    computed: {
        fieldRepository() {
            return this.repositoryFactory.create('wsc_datalayer_event_field');
        },

        hashAlgorithmOptions() {
            return [
                { value: null, label: this.$tc('wsc-datalayer-event-config.fieldDetail.hashAlgorithmNone') },
                { value: 'sha256', label: 'SHA-256' },
                { value: 'sha512', label: 'SHA-512' }
            ];
        },

        getValueHelpText() {
            return this.$tc('wsc-datalayer-event-config.fieldDetail.helpTextValue');
        },

        groupedCatalog() {
            const groups = [];
            const indexByGroup = {};

            this.variableCatalog.forEach((entry) => {
                if (!(entry.group in indexByGroup)) {
                    indexByGroup[entry.group] = groups.length;
                    groups.push({ group: entry.group, items: [] });
                }
                groups[indexByGroup[entry.group]].items.push(entry);
            });

            return groups;
        }
    },

    methods: {
        loadVariableCatalog(eventName) {
            this.catalogLoading = true;

            const httpClient = Shopware.Application.getContainer('init').httpClient;
            const headers = {
                Authorization: `Bearer ${Shopware.Context.api.authToken}`,
                'Content-Type': 'application/json',
            };

            httpClient
                .get('_action/wsc-datalayer/variables', { headers, params: { event: eventName } })
                .then((response) => {
                    this.variableCatalog = response.data?.variables ?? [];
                })
                .catch(() => {
                    this.variableCatalog = [];
                })
                .finally(() => {
                    this.catalogLoading = false;
                });
        },

        insertToken(token) {
            if (!this.field) {
                return;
            }

            const current = this.field.value ?? '';
            this.field.value = current.trim() === '' ? token : `${current}${token}`;
        },

        async copyToken(token) {
            try {
                await navigator.clipboard.writeText(token);
                this.createNotificationSuccess({
                    message: this.$tc('wsc-datalayer-event-config.fieldDetail.copyTokenSuccess'),
                });
            } catch (error) {
                this.createNotificationError({ message: error.message });
            }
        },

        formatSample(sample) {
            if (sample === null || typeof sample === 'undefined') {
                return this.$tc('wsc-datalayer-event-config.fieldDetail.sampleNone');
            }
            return String(sample);
        },

        prepareField(field) {
            field.value = field.value ?? this.getFallbackFieldValue(field);

            return field;
        },

        getFallbackFieldValue(field) {
            return field.name ? `{${field.name}}` : '';
        },

        loadField(fieldId) {
            this.isLoading = true;

            this.fieldRepository
                .get(fieldId, Shopware.Context.api)
                .then((field) => {
                    if (!field) {
                        if (this.initialField?.id === fieldId) {
                            this.field = this.prepareField(this.initialField);
                            return;
                        }

                        this.field = null;
                        return;
                    }

                    this.field = this.prepareField(field);
                })
                .catch((error) => {
                    this.createNotificationError({
                        message: error.message
                    });
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        onClickSave() {
            this.isLoading = true;
            this.field = this.prepareField(this.field);

            this.fieldRepository
                .save(this.field, Shopware.Context.api)
                .then(() => {
                    this.processSuccess = true;
                    this.$emit('field-saved');

                    this.createNotificationSuccess({
                        message: this.$tc('wsc-datalayer-event-config.fieldDetail.messageSaveSuccess')
                    });

                    // Reload to get updated data
                    this.loadField(this.field.id);
                })
                .catch((error) => {
                    this.createNotificationError({
                        message: error.message
                    });
                    this.isLoading = false;
                });
        },

        saveFinish() {
            this.processSuccess = false;
        }
    }
});
