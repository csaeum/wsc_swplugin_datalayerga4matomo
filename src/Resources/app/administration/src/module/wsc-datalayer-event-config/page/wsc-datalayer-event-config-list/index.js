/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-datalayer-event-config-list.html.twig';
import './wsc-datalayer-event-config-list.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

const DEFAULT_EVENT_NAMES = [
    'view_item',
    'view_item_list',
    'select_item',
    'view_cart',
    'add_to_cart',
    'remove_from_cart',
    'add_to_wishlist',
    'begin_checkout',
    'add_shipping_info',
    'add_payment_info',
    'purchase',
    'refund',
    'view_search_results',
    'login',
    'sign_up',
    'user_data',
    'view_promotion',
    'select_promotion',
    'page_view'
];

Component.register('wsc-datalayer-event-config-list', {
    template,

    inject: ['repositoryFactory', 'acl'],

    mixins: [
        Mixin.getByName('listing'),
        Mixin.getByName('notification')
    ],

    data() {
        return {
            configs: null,
            isLoading: false,
            sortBy: 'position',
            sortDirection: 'ASC',
            total: 0,
            filterType: null,
            showCreateModal: false,
            showDeleteModal: false,
            isCreating: false,
            isDeleting: false,
            eventToDelete: null,
            newEvent: {
                eventName: '',
                eventType: 'page',
                triggerRoute: '*',
                description: ''
            },
            searchConfigEntity: 'wsc_datalayer_event_config'
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle()
        };
    },

    computed: {
        configRepository() {
            return this.repositoryFactory.create('wsc_datalayer_event_config');
        },

        configCriteria() {
            const criteria = new Criteria(this.page, this.limit);

            criteria.setTerm(this.term);
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));

            if (this.filterType) {
                criteria.addFilter(Criteria.equals('eventType', this.filterType));
            }

            return criteria;
        },

        columns() {
            return [
                {
                    property: 'active',
                    label: 'wsc-datalayer-event-config.list.columnActive',
                    width: '80px',
                    align: 'center'
                },
                {
                    property: 'eventName',
                    label: 'wsc-datalayer-event-config.list.columnEventName',
                    routerLink: 'wsc.datalayer.event.config.detail',
                    allowResize: true,
                    primary: true
                },
                {
                    property: 'customEventName',
                    label: 'wsc-datalayer-event-config.list.columnCustomEventName',
                    allowResize: true
                },
                {
                    property: 'eventType',
                    label: 'wsc-datalayer-event-config.list.columnEventType',
                    allowResize: true
                },
                {
                    property: 'position',
                    label: 'wsc-datalayer-event-config.list.columnPosition',
                    width: '100px',
                    align: 'right'
                }
            ];
        },

        eventTypeOptions() {
            return [
                { value: null, label: this.$tc('wsc-datalayer-event-config.list.filterAll') },
                { value: 'ecommerce', label: this.$tc('wsc-datalayer-event-config.list.filterEcommerce') },
                { value: 'user', label: this.$tc('wsc-datalayer-event-config.list.filterUser') },
                { value: 'promotion', label: this.$tc('wsc-datalayer-event-config.list.filterPromotion') },
                { value: 'page', label: this.$tc('wsc-datalayer-event-config.list.filterPage') }
            ];
        },

        createEventTypeOptions() {
            return this.eventTypeOptions.filter((option) => option.value !== null);
        }
    },

    created() {
        this.getList();
    },

    methods: {
        createEmptyEvent() {
            return {
                eventName: '',
                eventType: 'page',
                triggerRoute: '*',
                description: ''
            };
        },

        async getList() {
            this.isLoading = true;

            try {
                const result = await this.configRepository.search(this.configCriteria);
                this.configs = result;
                this.total = result.total;
            } catch (error) {
                this.createNotificationError({
                    message: error.message
                });
            } finally {
                this.isLoading = false;
            }
        },

        onChangeLanguage() {
            this.getList();
        },

        onFilterChange(value) {
            this.filterType = value;
            this.getList();
        },

        onOpenSnapshots() {
            this.$router.push({ name: 'wsc.datalayer.event.config.snapshots' });
        },

        onOpenCreateModal() {
            this.newEvent = this.createEmptyEvent();
            this.showCreateModal = true;
        },

        onCloseCreateModal() {
            if (this.isCreating) {
                return;
            }

            this.showCreateModal = false;
        },

        async onCreateEvent() {
            const eventName = this.newEvent.eventName.trim();

            if (!eventName) {
                this.createNotificationError({
                    message: this.$tc('wsc-datalayer-event-config.list.messageCreateEventNameRequired')
                });
                return;
            }

            this.isCreating = true;

            try {
                const eventConfig = this.configRepository.create(Shopware.Context.api);
                eventConfig.eventName = eventName;
                eventConfig.eventType = this.newEvent.eventType || 'page';
                eventConfig.description = this.newEvent.description || null;
                eventConfig.triggerType = 'page_load';
                eventConfig.triggerRoute = this.newEvent.triggerRoute || '*';
                eventConfig.active = true;
                eventConfig.fieldMappings = [];
                eventConfig.additionalFields = [];
                eventConfig.excludedFields = [];
                eventConfig.position = (this.total + 1) * 10;

                await this.configRepository.save(eventConfig, Shopware.Context.api);

                this.showCreateModal = false;
                this.createNotificationSuccess({
                    message: this.$tc('wsc-datalayer-event-config.list.messageCreateSuccess')
                });

                await this.$router.push({
                    name: 'wsc.datalayer.event.config.detail',
                    params: { id: eventConfig.id }
                });
            } catch (error) {
                this.createNotificationError({
                    message: error.message
                });
            } finally {
                this.isCreating = false;
            }
        },

        canDeleteEvent(item) {
            return item?.eventName && !DEFAULT_EVENT_NAMES.includes(item.eventName);
        },

        onOpenDeleteModal(item) {
            if (!this.canDeleteEvent(item)) {
                return;
            }

            this.eventToDelete = item;
            this.showDeleteModal = true;
        },

        onCloseDeleteModal() {
            if (this.isDeleting) {
                return;
            }

            this.showDeleteModal = false;
            this.eventToDelete = null;
        },

        async onDeleteEvent() {
            if (!this.eventToDelete || !this.canDeleteEvent(this.eventToDelete)) {
                return;
            }

            this.isDeleting = true;

            try {
                await this.configRepository.delete(this.eventToDelete.id, Shopware.Context.api);

                this.createNotificationSuccess({
                    message: this.$tc('wsc-datalayer-event-config.list.messageDeleteSuccess')
                });

                this.showDeleteModal = false;
                this.eventToDelete = null;
                await this.getList();
            } catch (error) {
                this.createNotificationError({
                    message: error.message
                });
            } finally {
                this.isDeleting = false;
            }
        },

        updateTotal({ total }) {
            this.total = total;
        },

        getEventTypeVariant(type) {
            const variants = {
                'ecommerce': 'success',
                'user': 'info',
                'promotion': 'warning',
                'page': 'neutral'
            };
            return variants[type] || 'neutral';
        }
    }
});
