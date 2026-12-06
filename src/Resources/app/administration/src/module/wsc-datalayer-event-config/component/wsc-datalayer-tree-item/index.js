import template from './wsc-datalayer-tree-item.html.twig';
import './wsc-datalayer-tree-item.scss';

const { Component } = Shopware;

Component.register('wsc-datalayer-tree-item', {
    template,

    props: {
        item: {
            type: Object,
            required: true
        }
    },

    computed: {
        activeTreeItemId() {
            return this.$route.params.fieldId || null;
        }
    },

    methods: {
        getItemData(treeItem) {
            return treeItem?.data ?? treeItem ?? {};
        },

        getItemName(treeItem, getName) {
            const itemData = this.getItemData(treeItem);

            if (itemData.name) {
                return itemData.name;
            }

            if (treeItem?.name) {
                return treeItem.name;
            }

            if (treeItem && typeof getName === 'function') {
                try {
                    return getName(treeItem) || '';
                } catch (error) {
                    return '';
                }
            }

            return '';
        },

        onLabelClick(treeItem) {
            if (!treeItem) {
                return;
            }

            const selectedItem = this.getItemData(treeItem);
            const selectedId = selectedItem?.id ?? null;

            this.$emit('select-item', selectedItem);
            this.$emit('select-item-id', selectedId);
        }
    }
});
