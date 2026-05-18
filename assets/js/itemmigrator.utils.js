/**
 * Item Data Migrator - Utility Functions
 */
(function() {
    'use strict';
    window.ItemMigrator = window.ItemMigrator || {};

    ItemMigrator.formatTimestamp = function(timestamp) {
        if (!timestamp) return '-';
        const date = new Date(timestamp * 1000);
        return date.toLocaleString('pt-BR');
    };

    ItemMigrator.showNotification = function(type, message) {
        if (typeof makeMessageBox === 'function' && typeof addMessage === 'function') {
            const msgType = type === 'success' ? 'good' : (type === 'error' ? 'bad' : 'warning');
            const messageBox = makeMessageBox(msgType, [], message, true, true);
            addMessage(messageBox);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        ItemMigrator.init && ItemMigrator.init();
    });
})();
