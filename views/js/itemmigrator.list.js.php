<?php
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Item Data Migrator - Main Page JavaScript
 * @var CView $this
 */
?>
<script type="text/javascript">
jQuery(document).ready(function($) {
    'use strict';
    
    // Objeto principal de controle da migração / Main migration control object
    const migrator = {
        sourceHostId: null,
        sourceItemDatas: [], // array de itens origem selecionados / array of selected source items
        
        destHostId: null,
        destRawItems: [], // itens brutos carregados do host destino / raw items loaded from dest host
        destMappings: [], // array de objetos de mapeamento { source: {...}, dest: {...} } / mapping objects array
        
        previewData: null,
        currentStep: 1,
        
        init: function() {
            this.bindMultiSelectEvents();
            this.bindEvents();
        },
        
        bindMultiSelectEvents: function() {
            const self = this;
            $('#source_hostid').on('change', function() {
                const vals = $(this).multiSelect('getData');
                if (vals.length > 0) { 
                    self.sourceHostId = vals[0].id; 
                    self.loadItems('source', vals[0].id); 
                } else { 
                    self.sourceHostId = null; 
                    self.clearItems('source'); 
                }
            });
            $('#dest_hostid').on('change', function() {
                const vals = $(this).multiSelect('getData');
                if (vals.length > 0) { 
                    self.destHostId = vals[0].id; 
                    self.loadItems('dest', vals[0].id); 
                } else { 
                    self.destHostId = null; 
                    self.clearItems('dest'); 
                }
            });
        },
        
        bindEvents: function() {
            $(document).on('click', '.migrator-modal-mnz', function(e) {
                if ($(e.target).hasClass('migrator-modal-mnz')) $(this).removeClass('is-visible');
            });
            $(document).on('keydown', function(e) { 
                if (e.key === 'Escape') $('.migrator-modal-mnz').removeClass('is-visible'); 
            });
            $('#requested_by').on('input', function() {
                const val = $(this).val().trim();
                if (val !== '' && migrator.previewData) $('.wizard-execute-btn-mnz').removeAttr('disabled');
                else $('.wizard-execute-btn-mnz').attr('disabled', 'disabled');
            });
        },
        
        loadItems: function(type, hostid) {
            const container = $('#' + type + '-items-container');
            container.html('<div class="items-loading-mnz"><?= T::t('Carregando itens...') ?></div>');
            
            const url = new Curl('zabbix.php');
            url.setArgument('action', 'itemmigrator.getitems');
            
            $.ajax({
                url: url.getUrl(), 
                method: 'POST', 
                dataType: 'json',
                data: { hostid: hostid },
                success: function(r) {
                    if (r.success && r.data) {
                        if (type === 'source') {
                            migrator.renderSourceItems(r.data.items);
                        } else {
                            migrator.destRawItems = r.data.items;
                            migrator.renderDestMappings();
                        }
                    } else {
                        container.html('<div class="items-error-mnz">' + escapeHtml((r.error && r.error.messages) ? r.error.messages.join('\n') : 'Erro') + '</div>');
                    }
                },
                error: function() { 
                    container.html('<div class="items-error-mnz"><?= T::t('Erro de conexão') ?></div>'); 
                }
            });
        },
        
        // Renderiza lista de itens da origem / Renders source items list
        renderSourceItems: function(items) {
            const container = $('#source-items-container');
            if (!items || items.length === 0) { 
                container.html('<div class="items-placeholder-mnz"><?= T::t('Nenhum item encontrado') ?></div>'); 
                return; 
            }
            
            let html = '<div class="items-toolbar-mnz">';
            html += '<div class="items-search-mnz"><input type="text" class="item-search-input-mnz" id="source-item-search" placeholder="<?= T::t('Buscar item...') ?>" /></div>';
            html += '<div class="items-filters-mnz" style="display: flex; gap: 15px;">';
            html += '<label><input type="checkbox" id="show-deps-calcs" /> <?= T::t('Exibir Dependentes/Calculados') ?></label>';
            html += '<label><input type="checkbox" id="show-disabled" /> <?= T::t('Exibir Desativados') ?></label>';
            html += '</div>';
            html += '<div class="items-count-wrap-mnz"><span class="items-count-mnz" id="source-items-count">' + items.length + '</span> <?= T::t('itens') ?></div>';
            html += '</div>';
            
            html += '<div class="items-table-wrapper-mnz"><table class="items-table-mnz" id="source-items-table"><thead><tr>';
            html += '<th><input type="checkbox" id="source-select-all" /></th>';
            html += '<th><?= T::t('Nome') ?></th>';
            html += '<th><?= T::t('Key') ?></th>';
            html += '<th><?= T::t('Tipo') ?></th>';
            html += '<th><?= T::t('Origem') ?></th>';
            html += '<th><?= T::t('Status') ?></th>';
            html += '</tr></thead><tbody>';
            
            items.forEach(function(item) {
                const sLabel = item.status === '0' ? '<?= T::t('Ativado') ?>' : '<?= T::t('Desativado') ?>';
                const sClass = item.status === '0' ? 'item-enabled-mnz' : 'item-disabled-mnz';
                
                // Badges de origem / Origin badges
                let originClass = 'origin-local-mnz';
                if (item.origin === 'Template') originClass = 'origin-template-mnz';
                if (item.origin === 'LLD') originClass = 'origin-lld-mnz';
                
                html += '<tr class="item-row-mnz" data-itemid="' + item.itemid + '" data-name="' + escapeHtml(item.name) + '" data-key="' + escapeHtml(item.key_) + '" data-valuetype="' + item.value_type + '" data-valuetypelabel="' + escapeHtml(item.value_type_label) + '" data-iscalc="' + (item.is_calculated?1:0) + '" data-isdep="' + (item.is_dependent?1:0) + '" data-status="' + item.status + '">';
                html += '<td><input type="checkbox" class="item-checkbox-mnz" value="' + item.itemid + '" /></td>';
                html += '<td class="item-name-col-mnz">' + escapeHtml(item.name) + '</td>';
                html += '<td class="item-key-col-mnz"><code>' + escapeHtml(item.key_) + '</code></td>';
                html += '<td><span class="item-type-badge-mnz type-' + item.value_type + '">' + escapeHtml(item.value_type_label) + '</span></td>';
                html += '<td><span class="item-origin-badge-mnz ' + originClass + '">' + escapeHtml(item.origin_label) + '</span></td>';
                html += '<td><span class="' + sClass + '">' + sLabel + '</span></td></tr>';
            });
            html += '</tbody></table></div>';
            
            container.html(html);
            
            // Lógica de seleção / Selection logic
            const updateSelection = function() {
                migrator.sourceItemDatas = [];
                container.find('.item-checkbox-mnz:checked').each(function() {
                    const row = $(this).closest('tr');
                    migrator.sourceItemDatas.push({
                        itemid: String(row.data('itemid')),
                        name: row.data('name'),
                        key: row.data('key'),
                        value_type: String(row.data('valuetype')),
                        value_type_label: row.data('valuetypelabel')
                    });
                });
                
                if (migrator.sourceItemDatas.length > 0) {
                    $('#step1_next').removeAttr('disabled');
                    migrator.showSelectedCard('source', migrator.sourceItemDatas);
                } else {
                    $('#step1_next').attr('disabled', 'disabled');
                    $('#source-selected-card').hide();
                }
            };
            
            // Clique na linha / Row click
            container.find('.item-row-mnz td:not(:first-child)').on('click', function() {
                const cb = $(this).closest('tr').find('.item-checkbox-mnz');
                cb.prop('checked', !cb.prop('checked'));
                $(this).closest('tr').toggleClass('item-selected-mnz', cb.prop('checked'));
                updateSelection();
            });
            
            // Clique no checkbox / Checkbox click
            container.find('.item-checkbox-mnz').on('change', function() {
                $(this).closest('tr').toggleClass('item-selected-mnz', $(this).prop('checked'));
                updateSelection();
            });
            
            // Select All
            $('#source-select-all').on('change', function() {
                const checked = $(this).prop('checked');
                container.find('.item-row-mnz:visible .item-checkbox-mnz').prop('checked', checked);
                container.find('.item-row-mnz:visible').toggleClass('item-selected-mnz', checked);
                updateSelection();
            });
            
            // Filtros / Filters
            const applyFilters = function() {
                const q = $('#source-item-search').val().toLowerCase();
                const showDepsCalcs = $('#show-deps-calcs').prop('checked');
                const showDisabled = $('#show-disabled').prop('checked');
                let visibleCount = 0;
                
                container.find('.item-row-mnz').each(function() {
                    const r = $(this);
                    const n = (r.data('name') || '').toLowerCase();
                    const k = (r.data('key') || '').toLowerCase();
                    const isCalc = r.data('iscalc') === 1;
                    const isDep = r.data('isdep') === 1;
                    const isEnabled = String(r.data('status')) === '0';
                    
                    let matchSearch = (n.indexOf(q) !== -1 || k.indexOf(q) !== -1);
                    let matchType = showDepsCalcs ? true : (!isCalc && !isDep);
                    let matchStatus = showDisabled ? true : isEnabled;
                    
                    if (matchSearch && matchType && matchStatus) {
                        r.show();
                        visibleCount++;
                    } else {
                        r.hide();
                    }
                });
                $('#source-items-count').text(visibleCount);
            };
            
            $('#source-item-search').on('input', applyFilters);
            $('#show-deps-calcs, #show-disabled').on('change', applyFilters);
            
            // Aplica filtro inicial (ocultando deps/calcs e desativados) / Apply initial filter
            applyFilters();
        },
        
        // Renderiza o select dropdown do destino filtrado / Renders destination filtered select dropdown
        renderDestDropdown: function(src, selectedVal, showDepsCalcs, showDisabled) {
            let html = '<select class="dest-mapping-select">';
            html += '<option value=""><?= T::t('Nenhum item') ?></option>';
            
            let bestMatchId = selectedVal || "";
            migrator.destRawItems.forEach(function(dst) {
                if (String(dst.value_type) === src.value_type) {
                    const isCalc = dst.is_calculated;
                    const isDep = dst.is_dependent;
                    const isEnabled = dst.status === '0';
                    
                    // Aplica os filtros na listagem / Applies filters
                    if (!showDepsCalcs && (isCalc || isDep)) return;
                    if (!showDisabled && !isEnabled) return;
                    
                    // Auto-match por nome caso não tenha nenhum selecionado / Auto-match by name
                    if (dst.name === src.name && bestMatchId === "") {
                        bestMatchId = dst.itemid;
                    }
                    
                    const sel = (dst.itemid === bestMatchId) ? ' selected="selected"' : '';
                    html += '<option value="' + dst.itemid + '"' + sel + '>' + escapeHtml(dst.name) + ' (' + escapeHtml(dst.key_) + ')</option>';
                }
            });
            
            html += '</select>';
            return html;
        },

        // Renderiza interface de mapeamento / Renders mapping interface
        renderDestMappings: function() {
            const container = $('#dest-items-container');
            
            // Popula os mapeamentos iniciais / Populates initial mappings
            if (migrator.destMappings.length === 0) {
                migrator.sourceItemDatas.forEach(function(src) {
                    let bestMatchId = "";
                    migrator.destRawItems.forEach(function(dst) {
                        // Encontra melhor match inicial ativado / Finds best initial enabled match
                        if (String(dst.value_type) === src.value_type && dst.name === src.name && dst.status === '0') {
                            bestMatchId = dst.itemid;
                        }
                    });
                    migrator.destMappings.push({
                        source: src,
                        destItemid: bestMatchId
                    });
                });
            }
            
            let html = '<div class="items-toolbar-mnz">';
            html += '<div class="items-filters-mnz" style="display: flex; gap: 15px;">';
            html += '<label><input type="checkbox" id="dest-show-deps-calcs" /> <?= T::t('Exibir Dependentes/Calculados') ?></label>';
            html += '<label><input type="checkbox" id="dest-show-disabled" /> <?= T::t('Exibir Desativados') ?></label>';
            html += '</div>';
            html += '</div>';
            
            html += '<div class="mapping-table-wrapper-mnz"><table class="mapping-table-mnz">';
            html += '<thead><tr><th><?= T::t('Item Origem') ?></th><th></th><th><?= T::t('Mapear Destino (Opcional)') ?></th></tr></thead><tbody>';
            
            migrator.destMappings.forEach(function(map, index) {
                const src = map.source;
                html += '<tr>';
                html += '<td class="mapping-src-col">';
                html += '<strong>' + escapeHtml(src.name) + '</strong><br/>';
                html += '<small><code>' + escapeHtml(src.key) + '</code> | <span class="item-type-badge-mnz type-' + src.value_type + '">' + escapeHtml(src.value_type_label) + '</span></small>';
                html += '</td>';
                html += '<td class="mapping-arrow-col">→</td>';
                html += '<td class="mapping-dst-col" id="mapping-dst-col-' + index + '">';
                // Será preenchido dinamicamente / Will be filled dynamically
                html += '</td></tr>';
            });
            
            html += '</tbody></table></div>';
            container.html(html);
            
            // Função para atualizar os dropdowns com base nos filtros / Function to update dropdowns based on filters
            const updateDestDropdowns = function() {
                const showDepsCalcs = $('#dest-show-deps-calcs').prop('checked');
                const showDisabled = $('#dest-show-disabled').prop('checked');
                
                migrator.destMappings.forEach(function(map, index) {
                    const dropdownHtml = migrator.renderDestDropdown(map.source, map.destItemid, showDepsCalcs, showDisabled);
                    $('#mapping-dst-col-' + index).html(dropdownHtml);
                });
                
                // Re-bind do evento change / Re-binds change event
                container.find('.dest-mapping-select').on('change', function() {
                    const idx = $(this).closest('td').attr('id').replace('mapping-dst-col-', '');
                    migrator.destMappings[idx].destItemid = $(this).val();
                    migrator.checkDestMappings();
                });
                
                migrator.checkDestMappings();
            };
            
            $('#dest-show-deps-calcs, #dest-show-disabled').on('change', updateDestDropdowns);
            
            // Execução inicial / Initial run
            updateDestDropdowns();
        },
        
        checkDestMappings: function() {
            let validCount = 0;
            migrator.destMappings.forEach(function(m) {
                if (m.destItemid && m.destItemid !== "") validCount++;
            });
            
            if (validCount > 0) {
                $('#step2_next').removeAttr('disabled');
            } else {
                $('#step2_next').attr('disabled', 'disabled');
            }
        },
        
        showSelectedCard: function(type, itemsArray) {
            const card = $('#' + type + '-selected-card');
            if (itemsArray.length === 0) { card.hide(); return; }
            
            let html = '<div class="selected-card-content-mnz"><div class="selected-card-icon-mnz">✓</div><div class="selected-card-info-mnz">';
            html += '<strong><?= T::t('Itens selecionados:') ?> ' + itemsArray.length + '</strong><br/>';
            if (itemsArray.length === 1) {
                html += '<small>' + escapeHtml(itemsArray[0].name) + '</small>';
            } else {
                html += '<small><?= T::t('Lote com') ?> ' + itemsArray.length + ' <?= T::t('itens') ?></small>';
            }
            html += '</div></div>';
            
            card.html(html).show();
        },
        
        clearItems: function(type) {
            $('#' + type + '-items-container').html('<div class="items-placeholder-mnz"><?= T::t('Selecione um host para ver seus itens') ?></div>');
            $('#' + type + '-selected-card').hide();
            if (type === 'source') { 
                this.sourceItemDatas = []; 
                $('#step1_next').attr('disabled', 'disabled'); 
            } else { 
                this.destMappings = []; 
                this.destRawItems = [];
                $('#step2_next').attr('disabled', 'disabled'); 
            }
        }
    };
    migrator.init();
    window.migrator = migrator;
});

function wizardNext(step) { 
    jQuery('.wizard-step-mnz').hide(); 
    jQuery('#wizard-step-' + step).show(); 
    jQuery('.wizard-step-indicator-mnz').removeClass('active completed'); 
    for (let i = 1; i < step; i++) jQuery('#step-ind-' + i).addClass('completed'); 
    jQuery('#step-ind-' + step).addClass('active'); 
    window.migrator.currentStep = step; 
}
function wizardPrev(step) { wizardNext(step); }

function generatePreview() {
    const m = window.migrator;
    
    // Filtra apenas os pares válidos / Filters only valid pairs
    const validPairs = m.destMappings.filter(map => map.destItemid && map.destItemid !== "");
    if (validPairs.length === 0) { 
        alert('<?= T::t('Selecione ao menos um par de itens') ?>'); 
        return; 
    }
    
    // Constrói payload / Builds payload
    const payloadPairs = validPairs.map(map => ({
        source_itemid: map.source.itemid,
        dest_itemid: map.destItemid
    }));
    
    wizardNext(3);
    jQuery('#preview-content-area').html('<div class="preview-loading-mnz"><?= T::t('Gerando preview...') ?></div>');
    const url = new Curl('zabbix.php'); 
    url.setArgument('action', 'itemmigrator.preview');
    
    jQuery.ajax({ 
        url: url.getUrl(), 
        method: 'POST', 
        dataType: 'json', 
        data: { mappings: payloadPairs },
        success: function(r) { 
            if (r.success && r.data) { 
                m.previewData = r.data; 
                renderPreview(r.data); 
            } else { 
                jQuery('#preview-content-area').html('<div class="preview-error-mnz">' + escapeHtml((r.error && r.error.messages) ? r.error.messages.join('\n') : 'Erro') + '</div>'); 
            } 
        },
        error: function(x,s,e) { 
            jQuery('#preview-content-area').html('<div class="preview-error-mnz"><?= T::t('Erro: ') ?>' + escapeHtml(e) + '</div>'); 
        }
    });
}

function renderPreview(data) {
    let h = '<div class="preview-summary-mnz"><h4><?= T::t('Resumo do Lote de Migração') ?></h4>';
    h += '<p><strong><?= T::t('Itens a serem migrados:') ?></strong> ' + data.mappings.length + '</p>';
    h += '<div class="summary-grid-mnz">';
    h += '<div class="summary-item-mnz"><span class="summary-label-mnz"><?= T::t('Registros History:') ?></span><span class="summary-value-mnz summary-highlight-mnz">' + formatNumber(data.totals.history_to_migrate) + '</span></div>';
    h += '<div class="summary-item-mnz"><span class="summary-label-mnz"><?= T::t('Registros Trends:') ?></span><span class="summary-value-mnz summary-highlight-mnz">' + formatNumber(data.totals.trends_to_migrate) + '</span></div>';
    h += '<div class="summary-item-mnz"><span class="summary-label-mnz"><?= T::t('Total Geral:') ?></span><span class="summary-value-mnz summary-highlight-mnz">' + formatNumber(data.totals.total_to_migrate) + '</span></div>';
    h += '</div></div>';
    
    h += '<div class="preview-warning-mnz"><strong>⚠ <?= T::t('Atenção:') ?></strong> <?= T::t('Os dados históricos serão copiados para o destino. A origem permanecerá intacta.') ?></div>';
    
    h += '<div class="preview-pairs-list-mnz">';
    data.mappings.forEach(function(pair) {
        h += '<div class="preview-comparison-mnz" style="margin-bottom: 10px; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">';
        h += '<strong>' + escapeHtml(pair.source.item_name) + '</strong> → <strong>' + escapeHtml(pair.destination.item_name) + '</strong>';
        h += '<br/><small>' + formatNumber(pair.migration.rows_to_migrate) + ' <?= T::t('registros a migrar') ?></small>';
        h += '</div>';
    });
    h += '</div>';
    
    jQuery('#preview-content-area').html(h);
}

function executeMigration() {
    const rb = jQuery('#requested_by').val().trim();
    if (!rb) { alert('<?= T::t('Informe o solicitante') ?>'); return; }
    
    const m = window.migrator;
    jQuery('#confirm-modal-body').html('<div class="confirm-content-mnz"><div class="confirm-warning-icon-mnz">⚠</div><p><?= T::t('Confirma a execução desta migração para') ?> ' + m.previewData.mappings.length + ' <?= T::t('itens selecionados?') ?></p><div class="confirm-details-mnz"><p><strong><?= T::t('Registros totais:') ?></strong> ' + formatNumber(m.previewData.totals.total_to_migrate) + '</p><p><strong><?= T::t('Solicitante:') ?></strong> ' + escapeHtml(rb) + '</p></div></div>');
    jQuery('#confirm-modal').addClass('is-visible');
}

function closeConfirmModal() { jQuery('#confirm-modal').removeClass('is-visible'); }

function doExecuteMigration() {
    closeConfirmModal();
    const m = window.migrator;
    jQuery('.wizard-execute-btn-mnz').attr('disabled', 'disabled').text('<?= T::t('Executando...') ?>');
    
    const url = new Curl('zabbix.php'); 
    url.setArgument('action', 'itemmigrator.execute');
    
    const validPairs = m.destMappings.filter(map => map.destItemid && map.destItemid !== "");
    const payloadPairs = validPairs.map(map => ({
        source_itemid: map.source.itemid,
        dest_itemid: map.destItemid
    }));
    
    jQuery.ajax({ 
        url: url.getUrl(), 
        method: 'POST', 
        dataType: 'json',
        data: { mappings: payloadPairs, requested_by: jQuery('#requested_by').val().trim() },
        success: function(r) { 
            wizardNext(4); 
            if (r.success && r.data) renderResult(true, r.data); 
            else renderResult(false, { message: (r.error && r.error.messages) ? r.error.messages.join('\n') : 'Erro' }); 
        },
        error: function(x,s,e) { 
            wizardNext(4); 
            renderResult(false, { message: '<?= T::t('Erro: ') ?>' + e }); 
        }
    });
}

function renderResult(success, data) {
    let h = '<div class="result-content-mnz ' + (success ? 'result-success' : 'result-error') + '">';
    if (success) {
        h += '<div class="result-icon-big-mnz">✓</div><h3><?= T::t('Migração Concluída!') ?></h3><p>' + escapeHtml(data.message) + '</p>';
        if (data.log_id) h += '<p class="result-logid-mnz"><?= T::t('Log ID:') ?> <code>' + escapeHtml(data.log_id) + '</code></p>';
    } else {
        h += '<div class="result-icon-big-mnz result-icon-error-mnz">✕</div><h3><?= T::t('Erro na Migração') ?></h3><p>' + escapeHtml(data.message) + '</p>';
    }
    h += '</div>';
    jQuery('#result-content-area').html(h);
}

function resetWizard() {
    const m = window.migrator;
    m.sourceHostId = m.destHostId = null;
    m.sourceItemDatas = []; m.destRawItems = []; m.destMappings = []; m.previewData = null;
    m.currentStep = 1;
    jQuery('#source_hostid, #dest_hostid').multiSelect('clean');
    m.clearItems('source'); m.clearItems('dest');
    jQuery('#requested_by').val(''); 
    jQuery('#preview-content-area, #result-content-area').html('');
    jQuery('.wizard-execute-btn-mnz').text('<?= T::t('✓ Confirmar e Executar Migração') ?>');
    jQuery('#step1_next, #step2_next, .wizard-execute-btn-mnz').attr('disabled', 'disabled');
    wizardNext(1);
}

function escapeHtml(text) { 
    if (!text) return ''; 
    const d = document.createElement('div'); 
    d.appendChild(document.createTextNode(String(text))); 
    return d.innerHTML; 
}

function formatNumber(num) { 
    if (num === null || num === undefined) return '0'; 
    return Number(num).toLocaleString('pt-BR'); 
}
</script>
