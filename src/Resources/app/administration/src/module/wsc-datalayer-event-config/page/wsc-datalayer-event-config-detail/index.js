/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-datalayer-event-config-detail.html.twig';
import './wsc-datalayer-event-config-detail.scss';

const { Component, Mixin } = Shopware;
const { mapPropertyErrors } = Shopware.Component.getComponentHelper();

Component.register('wsc-datalayer-event-config-detail', {
    template,

    inject: ['repositoryFactory', 'acl'],

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('placeholder')
    ],

    props: {
        configId: {
            type: String,
            required: true
        }
    },

    data() {
        return {
            config: null,
            isLoading: false,
            isSaveSuccessful: false,
            selectedFieldId: null,
            selectedField: null
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(this.identifier)
        };
    },

    computed: {
        identifier() {
            return this.config?.eventName || '';
        },

        eventName() {
            return this.config?.eventName || '';
        },

        configRepository() {
            return this.repositoryFactory.create('wsc_datalayer_event_config');
        },

        ...mapPropertyErrors('config', [
            'eventName',
            'eventType'
        ])
    },

    created() {
        this.loadConfig();
    },

    methods: {

        async loadConfig() {
            this.isLoading = true;

            try {
                this.config = await this.configRepository.get(this.configId);
                this.config.triggerType = this.config.triggerType || 'page_load';
            } catch (error) {
                this.createNotificationError({
                    message: error.message
                });
            } finally {
                this.isLoading = false;
            }
        },

        async onSave() {
            this.isLoading = true;
            this.isSaveSuccessful = false;

            try {
                await this.configRepository.save(this.config);
                this.isSaveSuccessful = true;

                this.createNotificationSuccess({
                    message: this.$tc('wsc-datalayer-event-config.detail.messageSaveSuccess')
                });
            } catch (error) {
                this.createNotificationError({
                    message: error.message
                });
            } finally {
                this.isLoading = false;
            }
        },

        saveFinish() {
            this.isSaveSuccessful = false;
        },

        onFieldIdChange(fieldId) {
            this.selectedFieldId = fieldId;
        },

        onFieldChange(field) {
            this.selectedField = field;
            this.selectedFieldId = field?.id ?? null;
        },

        onFieldSaved() {
            this.$refs.fieldTree?.onEventConfigChange();
        },

        onShowNotification({ variant, message }) {
            if (variant === 'error') {
                this.createNotificationError({ message });
            } else if (variant === 'success') {
                this.createNotificationSuccess({ message });
            } else {
                this.createNotificationInfo({ message });
            }
        }
    }
});
