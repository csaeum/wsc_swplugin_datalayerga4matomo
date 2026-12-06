/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-datalayer-field-tree.html.twig';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('wsc-datalayer-field-tree', {
    template,

    inject: ['repositoryFactory'],

    props: {
        eventConfigId: {
            type: String,
            required: true
        }
    },

    watch: {
        eventConfigId() {
            this.onEventConfigChange();
        }
    },

    data() {
        return {
            fields: {},
            loadedParentIds: [],
            isLoadingInitialData: true,
        };
    },

    created() {
        this.createdComponent();
    },

    computed: {
        fieldRepository() {
            return this.repositoryFactory.create('wsc_datalayer_event_field');
        },

        getFields() {
            return Object.values(this.fields);
        }
    },

    methods: {
        createdComponent() {
            this.onEventConfigChange();
        },

        onEventConfigChange() {
            this.isLoadingInitialData = true;

            const criteria = new Criteria();
            criteria.limit = 500;
            criteria.addFilter(Criteria.equals('parentId', null));
            criteria.addFilter(Criteria.equals('eventConfigId', this.eventConfigId));

            const fields = {};
            const loadedParentIds = [];

            return this.fieldRepository
                .search(criteria, Shopware.Context.api)
                .then((result) => {
                    result.forEach((row) => {
                        fields[row.id] = row;
                        loadedParentIds.push(row.parentId);
                    });
                    this.fields = { ...fields };
                    this.loadedParentIds = loadedParentIds;
                    this.isLoadingInitialData = false;

                    return Promise.all(this.getFields.map((parent) => {
                        return this.onGetTreeItems(parent.id).then(() => {
                            if (this.$refs.swTree && parent) {
                                this.$refs.swTree.openTreeById(parent.id);
                            }
                        });
                    }));
                });
        },

        getChildrenFromParent(parentId) {
            return this.onGetTreeItems(parentId);
        },

        onGetTreeItems(parentId) {
            if (this.loadedParentIds.includes(parentId)) {
                return Promise.resolve();
            }

            this.loadedParentIds.push(parentId);
            const fieldCriteria = new Criteria(1, 500);
            fieldCriteria.addFilter(Criteria.equals('parentId', parentId));
            fieldCriteria.addFilter(Criteria.equals('eventConfigId', this.eventConfigId));

            return this.fieldRepository.search(fieldCriteria, Shopware.Context.api).then((children) => {
                this.addFields(children);

                children.forEach((parent) => {
                    this.onGetTreeItems(parent.id).then(() => {
                        if (this.$refs.swTree && parent) {
                            try {
                                this.$refs.swTree.openTreeById(parent.id);
                            } catch (error) {
                                // Ignore errors when opening tree
                            }
                        }
                    });
                });
            }).catch(() => {
                this.loadedParentIds = this.loadedParentIds.filter((id) => {
                    return id !== parentId;
                });
            });
        },

        onUpdatePositions({ draggedItem, oldParentId, newParentId }) {
            if (draggedItem.children.length > 0) {
                draggedItem.children.forEach((child) => {
                    this.removeFromStore(child.id);
                });
                this.loadedParentIds = this.loadedParentIds.filter((id) => id !== draggedItem.id);
            }

            this.syncSiblings({ parentId: newParentId }).then(() => {
                if (oldParentId !== newParentId) {
                    this.syncSiblings({ parentId: oldParentId });
                }
            });
        },

        onFieldSelect(field) {
            if (field && field.id) {
                this.$emit('wsc-field-change', field);
                this.$emit('wsc-field-id-change', field.id);
            } else {
                this.$emit('wsc-field-change', null);
                this.$emit('wsc-field-id-change', null);
            }
        },

        onFieldIdSelect(fieldId) {
            if (fieldId) {
                this.$emit('wsc-field-id-change', fieldId);
                return;
            }

            this.$emit('wsc-field-id-change', null);
        },

        getVisibleTreeItems(treeItems) {
            return (treeItems || []).filter((item) => {
                return item !== null && item.data !== null;
            });
        },

        createNewElement(contextItem, parentId, name = '') {
            if (!parentId && contextItem) {
                parentId = contextItem.parentId;
            }
            const newField = this.createNewField(name, parentId);
            this.addField(newField);
            this.onFieldSelect(newField);

            return newField;
        },

        createNewField(name, parentId) {
            const newField = this.fieldRepository.create(Shopware.Context.api);

            newField.name = name || this.$tc('wsc-datalayer-event-config.fieldTree.newFieldName');
            newField.parentId = parentId;
            newField.eventConfigId = this.eventConfigId;
            newField.childCount = 0;
            newField.value = '';
            newField.enabled = true;
            newField.isDefault = false;
            newField.onEvent = false;

            newField.save = () => {
                return this.fieldRepository.save(newField, Shopware.Context.api).then(() => {
                    return this.onEventConfigChange().then(() => {
                        this.onFieldSelect(newField);
                    });
                });
            };

            return newField;
        },

        addField(field) {
            this.fields[field.id] = field;
            this.fields = { ...this.fields };
        },

        addFields(fields) {
            fields.forEach((field) => {
                this.fields[field.id] = field;
            });
            this.fields = { ...this.fields };
        },

        onDeleteField({ data: field }) {
            if (field.isNew()) {
                delete this.fields[field.id];
                this.fields = { ...this.fields };
                return Promise.resolve();
            }

            // Default-Felder können nicht gelöscht werden
            if (field.isDefault) {
                this.$emit('show-notification', {
                    variant: 'error',
                    message: this.$tc('wsc-datalayer-event-config.fieldTree.errorDeleteDefault')
                });
                return Promise.resolve();
            }

            this.$emit('wsc-field-id-change', null);

            return this.fieldRepository.delete(field.id, Shopware.Context.api).then(() => {
                this.removeFromStore(field.id);

                if (field.parentId !== null) {
                    this.fieldRepository.get(field.parentId, Shopware.Context.api).then((updatedParent) => {
                        const children = this.getFields.filter((child) => {
                            return child.parentId === updatedParent.id;
                        });
                        updatedParent.childCount = children.length;

                        this.fieldRepository.save(updatedParent, Shopware.Context.api).then(() => {
                            this.addField(updatedParent);
                        });
                    });
                }
            });
        },

        onEditEnd({ parentId }) {
            return this.syncSiblings({ parentId: parentId });
        },

        syncSiblings({ parentId }) {
            const siblings = this.getFields.filter((field) => {
                return field.parentId === parentId;
            });

            return this.fieldRepository.sync(siblings, Shopware.Context.api).then(() => {
                this.loadedParentIds = this.loadedParentIds.filter(id => id !== parentId);

                return this.getChildrenFromParent(parentId);
            }).then(() => {
                const parent = this.getFields.filter((field) => {
                    return field.id === parentId;
                });

                if (parent.length) {
                    parent[0].childCount = siblings.length;

                    this.fieldRepository.sync(parent, Shopware.Context.api).then((updatedParent) => {
                        this.addField(updatedParent);
                    });
                }
            });
        },

        removeFromStore(id) {
            const deletedIds = this.getDeletedIds(id);
            this.loadedParentIds = this.loadedParentIds.filter((loadedId) => {
                return !deletedIds.includes(loadedId);
            });

            deletedIds.forEach((deleted) => {
                delete this.fields[deleted];
            });
            this.fields = { ...this.fields };
        },

        getDeletedIds(idToDelete) {
            const idsToDelete = [idToDelete];
            Object.keys(this.fields).forEach((id) => {
                const currentField = this.fields[id];
                if (currentField.parentId === idToDelete) {
                    idsToDelete.push(...this.getDeletedIds(id));
                }
            });

            return idsToDelete;
        }
    }
});
