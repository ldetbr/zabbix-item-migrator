<?php
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Item Data Migrator - Logs Page JavaScript
 * @var CView $this
 */
?>
<script type="text/javascript">
var pendingRollbackId = null;

// Exibe os detalhes de um log / Displays log details
function showLogDetail(log) {
    let h = '<div class="detail-grid-mnz">';
    h += '<div class="detail-section-mnz"><h4><?= T::t('Informações Gerais') ?></h4>';
    h += '<div class="detail-row-mnz"><label><?= T::t('ID:') ?></label><code>' + escapeHtml(log.id) + '</code></div>';
    h += '<div class="detail-row-mnz"><label><?= T::t('Data:') ?></label>' + escapeHtml(log.timestamp) + '</div>';
    h += '<div class="detail-row-mnz"><label><?= T::t('Solicitante:') ?></label>' + escapeHtml(log.requested_by) + '</div>';
    if (log.executed_by) h += '<div class="detail-row-mnz"><label><?= T::t('Executado por:') ?></label>' + escapeHtml(log.executed_by.name || log.executed_by.username) + ' (' + escapeHtml(log.executed_by.username) + ')</div>';
    h += '<div class="detail-row-mnz"><label><?= T::t('Status:') ?></label><span class="log-status-badge-mnz status-' + log.status + '-mnz">' + escapeHtml(log.status) + '</span></div>';
    h += '<div class="detail-row-mnz"><label><?= T::t('Tempo:') ?></label>' + (log.execution_time_seconds || 0) + 's</div>';
    h += '</div>';

    // Se for lote, renderiza todos os mapeamentos / If batch, renders all mappings
    if (log.is_batch && log.mappings) {
        h += '<div class="detail-section-mnz" style="grid-column: span 2;"><h4><?= T::t('Mapeamentos do Lote') ?></h4>';
        h += '<div class="batch-mappings-list-mnz" style="max-height: 250px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 4px;">';
        log.mappings.forEach(function(pair) {
            h += '<div style="margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; gap: 10px;">';
            h += '<div style="flex: 1;"><strong>' + escapeHtml(pair.source.host_name) + ': ' + escapeHtml(pair.source.item_name) + '</strong><br/>';
            h += '<code>' + escapeHtml(pair.source.item_key) + '</code></div>';
            h += '<div style="margin: 0 10px;">→</div>';
            h += '<div style="flex: 1;"><strong>' + escapeHtml(pair.destination.host_name) + ': ' + escapeHtml(pair.destination.item_name) + '</strong><br/>';
            h += '<code>' + escapeHtml(pair.destination.item_key) + '</code></div>';
            h += '<div style="white-space: nowrap;"><span class="preview-count-mnz">' + formatNumber(pair.rows_migrated) + '</span> <?= T::t('migrados') ?></div>';
            h += '</div>';
        });
        h += '</div></div>';
    } else {
        // Formato de item único antigo / Old single item format
        if (log.source && log.source.host_name) {
            h += '<div class="detail-section-mnz"><h4><?= T::t('Item Origem') ?></h4>';
            h += '<div class="detail-row-mnz"><label><?= T::t('Host:') ?></label>' + escapeHtml(log.source.host_name) + '</div>';
            h += '<div class="detail-row-mnz"><label><?= T::t('Item:') ?></label>' + escapeHtml(log.source.item_name) + '</div>';
            h += '<div class="detail-row-mnz"><label><?= T::t('Key:') ?></label><code>' + escapeHtml(log.source.item_key) + '</code></div>';
            h += '<div class="detail-row-mnz"><label><?= T::t('ItemID:') ?></label>' + escapeHtml(log.source.itemid) + '</div>';
            h += '</div>';
        }

        if (log.destination && log.destination.host_name) {
            h += '<div class="detail-section-mnz"><h4><?= T::t('Item Destino') ?></h4>';
            h += '<div class="detail-row-mnz"><label><?= T::t('Host:') ?></label>' + escapeHtml(log.destination.host_name) + '</div>';
            h += '<div class="detail-row-mnz"><label><?= T::t('Item:') ?></label>' + escapeHtml(log.destination.item_name) + '</div>';
            h += '<div class="detail-row-mnz"><label><?= T::t('Key:') ?></label><code>' + escapeHtml(log.destination.item_key) + '</code></div>';
            h += '<div class="detail-row-mnz"><label><?= T::t('ItemID:') ?></label>' + escapeHtml(log.destination.itemid) + '</div>';
            h += '</div>';
        }
    }

    if (log.tables_affected) {
        h += '<div class="detail-section-mnz"><h4><?= T::t('Tabelas Afetadas') ?></h4>';
        for (const [table, info] of Object.entries(log.tables_affected)) {
            h += '<div class="detail-row-mnz"><label>' + escapeHtml(table) + ':</label>' + formatNumber(info.rows_migrated) + ' <?= T::t('migrados') ?> / ' + formatNumber(info.rows_existing) + ' <?= T::t('existiam') ?></div>';
        }
        h += '<div class="detail-row-mnz"><label><strong><?= T::t('Total:') ?></strong></label><strong>' + formatNumber(log.total_rows_migrated) + '</strong></div>';
        h += '</div>';
    }

    if (log.rollback_info) {
        h += '<div class="detail-section-mnz"><h4><?= T::t('Informações de Rollback') ?></h4>';
        h += '<div class="detail-row-mnz"><label><?= T::t('Revertido em:') ?></label>' + escapeHtml(log.rollback_info.rolled_back_at) + '</div>';
        if (log.rollback_info.rolled_back_by) h += '<div class="detail-row-mnz"><label><?= T::t('Revertido por:') ?></label>' + escapeHtml(log.rollback_info.rolled_back_by.name || log.rollback_info.rolled_back_by.username) + '</div>';
        h += '<div class="detail-row-mnz"><label><?= T::t('Registros revertidos:') ?></label>' + formatNumber(log.rollback_info.rows_reversed) + '</div>';
        h += '</div>';
    }

    if (log.error) {
        h += '<div class="detail-section-mnz detail-error-mnz"><h4><?= T::t('Erro') ?></h4><p>' + escapeHtml(log.error) + '</p></div>';
    }

    h += '</div>';
    jQuery('#detail-modal-body').html(h);
    jQuery('#detail-modal').show();
}

function closeDetailModal() { jQuery('#detail-modal').hide(); }

function confirmRollback(logId) {
    pendingRollbackId = logId;
    jQuery('#rollback-modal-body').html('<div class="rollback-confirm-content-mnz"><div class="confirm-warning-icon-mnz">⚠</div><p><strong><?= T::t('Tem certeza que deseja reverter esta migração?') ?></strong></p><p><?= T::t('Esta operação irá remover do destino os dados copiados.') ?></p><p><?= T::t('Log ID:') ?> <code>' + escapeHtml(logId) + '</code></p></div>');
    jQuery('#rollback-modal').show();
}

function closeRollbackModal() { jQuery('#rollback-modal').hide(); pendingRollbackId = null; }

function doRollback() {
    if (!pendingRollbackId) return;
    const logId = pendingRollbackId;
    closeRollbackModal();
    const url = new Curl('zabbix.php'); url.setArgument('action', 'itemmigrator.rollback');
    jQuery.ajax({ url: url.getUrl(), method: 'POST', dataType: 'json', data: { log_id: logId },
        success: function(r) {
            if (r.success && r.data) { alert(r.data.message); location.reload(); }
            else { alert((r.error && r.error.messages) ? r.error.messages.join('\n') : '<?= T::t('Erro no rollback') ?>'); }
        },
        error: function(x,s,e) { alert('<?= T::t('Erro: ') ?>' + e); }
    });
}

function escapeHtml(text) { if (!text) return ''; const d = document.createElement('div'); d.appendChild(document.createTextNode(String(text))); return d.innerHTML; }
function formatNumber(num) { if (num === null || num === undefined) return '0'; return Number(num).toLocaleString('pt-BR'); }
</script>
