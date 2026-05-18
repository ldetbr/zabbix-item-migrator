<?php
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Item Data Migrator - Logs View
 *
 * @var CView $this
 * @var array $data
 */

$this->includeJsFile('itemmigrator.logs.js.php');

// Create page
$html_page = (new CHtmlPage())
    ->setTitle(T::t('Logs de Migração de Dados'))
    ->setDocUrl('manual/config/items');

// Filter
$filter_column1 = (new CFormGrid())
    ->addItem([
        new CLabel(T::t('Usuário / Solicitante'), 'filter_user'),
        new CFormField(
            (new CTextBox('filter_user', $data['filter']['user'] ?? ''))
                ->setWidth(ZBX_TEXTAREA_FILTER_SMALL_WIDTH)
                ->setAttribute('placeholder', T::t('Buscar por nome'))
        )
    ])
    ->addItem([
        new CLabel(T::t('Host'), 'filter_host'),
        new CFormField(
            (new CTextBox('filter_host', $data['filter']['host'] ?? ''))
                ->setWidth(ZBX_TEXTAREA_FILTER_SMALL_WIDTH)
                ->setAttribute('placeholder', T::t('Buscar por host'))
        )
    ])
    ->addItem([
        new CLabel(T::t('Status'), 'filter_status'),
        new CFormField(
            (new CSelect('filter_status'))
                ->setId('filter_status')
                ->setValue($data['filter']['status'] ?? '')
                ->addOptions(CSelect::createOptionsFromArray([
                    '' => T::t('Todos'),
                    'success' => T::t('Sucesso'),
                    'error' => T::t('Erro'),
                    'rollback' => T::t('Rollback'),
                    'rolled_back' => T::t('Revertido')
                ]))
        )
    ]);

$reset_url = (new CUrl('zabbix.php'))
    ->setArgument('action', 'itemmigrator.logs')
    ->setArgument('filter_user', '')
    ->setArgument('filter_host', '')
    ->setArgument('filter_status', '')
    ->setArgument('filter_set', '1');

$filter = (new CFilter())
    ->setResetUrl($reset_url)
    ->setProfile('web.itemmigrator.logs.filter')
    ->setActiveTab($data['active_tab'] ?? 0)
    ->addVar('action', 'itemmigrator.logs')
    ->addVar('filter_set', '1')
    ->addFilterTab(T::t('Filtro'), [$filter_column1]);

$html_page->addItem($filter);

// Stats summary
$total = $data['total'];
$success_count = 0;
$error_count = 0;
$rollback_count = 0;

foreach ($data['logs'] as $log) {
    $status = $log['status'] ?? '';
    if ($status === 'success') $success_count++;
    elseif ($status === 'error') $error_count++;
    elseif ($status === 'rollback' || $status === 'rolled_back') $rollback_count++;
}

$stats = (new CDiv())
    ->addClass('log-stats-mnz')
    ->addItem([
        (new CDiv([
            (new CSpan($total))->addClass('log-stat-count-mnz'),
            (new CSpan(T::t('Total')))->addClass('log-stat-label-mnz')
        ]))->addClass('log-stat-card-mnz log-stat-total-mnz'),
        (new CDiv([
            (new CSpan($success_count))->addClass('log-stat-count-mnz'),
            (new CSpan(T::t('Sucesso')))->addClass('log-stat-label-mnz')
        ]))->addClass('log-stat-card-mnz log-stat-success-mnz'),
        (new CDiv([
            (new CSpan($error_count))->addClass('log-stat-count-mnz'),
            (new CSpan(T::t('Erros')))->addClass('log-stat-label-mnz')
        ]))->addClass('log-stat-card-mnz log-stat-error-mnz'),
        (new CDiv([
            (new CSpan($rollback_count))->addClass('log-stat-count-mnz'),
            (new CSpan(T::t('Rollbacks')))->addClass('log-stat-label-mnz')
        ]))->addClass('log-stat-card-mnz log-stat-rollback-mnz')
    ]);

$html_page->addItem($stats);

// Logs table
$table = (new CTableInfo())
    ->setHeader([
        T::t('Data/Hora'),
        T::t('Solicitante'),
        T::t('Executado por'),
        T::t('Item Origem'),
        T::t('Item Destino'),
        T::t('Registros'),
        T::t('Tempo'),
        T::t('Status'),
        T::t('Ações')
    ])
    ->setId('migration-logs-table');

if (!empty($data['logs'])) {
    $status_classes = [
        'success' => 'status-success-mnz',
        'error' => 'status-error-mnz',
        'rollback' => 'status-rollback-mnz',
        'rolled_back' => 'status-rolledback-mnz'
    ];

    $status_labels = [
        'success' => T::t('Sucesso'),
        'error' => T::t('Erro'),
        'rollback' => T::t('Rollback'),
        'rolled_back' => T::t('Revertido')
    ];

    foreach ($data['logs'] as $log) {
        $timestamp = !empty($log['timestamp'])
            ? date('d/m/Y H:i:s', strtotime($log['timestamp']))
            : '-';

        $requested_by = $log['requested_by'] ?? '-';

        $executed_by = '-';
        if (!empty($log['executed_by'])) {
            $executed_by = $log['executed_by']['name'] ?? $log['executed_by']['username'] ?? '-';
        }

        // Source and Destination info
        $source_info = '-';
        $dest_info = '-';

        if (!empty($log['is_batch']) && !empty($log['mappings'])) {
            $count = count($log['mappings']);
            
            // Pega o host do primeiro item do lote como referência / Takes first item's host as reference
            $first_src_host = $log['mappings'][0]['source']['host_name'] ?? '-';
            $first_dst_host = $log['mappings'][0]['destination']['host_name'] ?? '-';
            
            $source_info = (new CDiv([
                (new CSpan($first_src_host))->addClass('log-host-name-mnz'),
                (new CTag('br')),
                (new CSpan(sprintf(T::t('Lote (%s itens)'), $count)))->addClass('log-item-name-mnz')
            ]));
            
            $dest_info = (new CDiv([
                (new CSpan($first_dst_host))->addClass('log-host-name-mnz'),
                (new CTag('br')),
                (new CSpan(sprintf(T::t('Lote (%s itens)'), $count)))->addClass('log-item-name-mnz')
            ]));
        } else {
            // Formato antigo / Old format
            if (!empty($log['source']['host_name']) && !empty($log['source']['item_name'])) {
                $source_info = (new CDiv([
                    (new CSpan($log['source']['host_name']))->addClass('log-host-name-mnz'),
                    (new CTag('br')),
                    (new CSpan($log['source']['item_name']))->addClass('log-item-name-mnz')
                ]));
            }
            if (!empty($log['destination']['host_name']) && !empty($log['destination']['item_name'])) {
                $dest_info = (new CDiv([
                    (new CSpan($log['destination']['host_name']))->addClass('log-host-name-mnz'),
                    (new CTag('br')),
                    (new CSpan($log['destination']['item_name']))->addClass('log-item-name-mnz')
                ]));
            }
        }

        $rows_migrated = number_format($log['total_rows_migrated'] ?? 0, 0, ',', '.');
        $exec_time = ($log['execution_time_seconds'] ?? 0) . 's';

        $status = $log['status'] ?? 'unknown';
        $status_badge = (new CSpan($status_labels[$status] ?? $status))
            ->addClass('log-status-badge-mnz')
            ->addClass($status_classes[$status] ?? '');

        // Actions column
        $actions = [];
        $log_id = $log['id'] ?? '';

        // Detail button
        $actions[] = (new CButton('detail_' . $log_id, T::t('Detalhes')))
            ->addClass('btn-alt')
            ->addClass('btn-small-mnz')
            ->onClick('showLogDetail(' . json_encode($log) . ');');

        // Rollback button (only for successful non-rolled-back entries)
        if ($status === 'success') {
            $actions[] = (new CButton('rollback_' . $log_id, T::t('Rollback')))
                ->addClass('btn-alt')
                ->addClass('btn-small-mnz btn-rollback-mnz')
                ->onClick('confirmRollback(' . json_encode($log_id) . ');');
        }

        $table->addRow([
            $timestamp,
            (new CSpan($requested_by))->addClass('log-requested-by-mnz'),
            $executed_by,
            $source_info,
            $dest_info,
            $rows_migrated,
            $exec_time,
            $status_badge,
            (new CDiv($actions))->addClass('log-actions-mnz')
        ]);
    }
} else {
    $table->setNoDataMessage(T::t('Nenhum log de migração encontrado.'));
}

$html_page->addItem([$table, $data['paging']]);

// Detail modal
$detail_modal = (new CDiv())
    ->setId('detail-modal')
    ->addClass('migrator-modal-mnz')
    ->setAttribute('style', 'display: none;')
    ->addItem([
        (new CDiv())
            ->addClass('modal-content-mnz')
            ->addItem([
                (new CDiv())
                    ->addClass('modal-header-mnz')
                    ->addItem([
                        (new CTag('h3', true, T::t('Detalhes da Migração'))),
                        (new CButton('close_detail', '×'))
                            ->addClass('modal-close-btn-mnz')
                            ->onClick('closeDetailModal();')
                    ]),
                (new CDiv())
                    ->setId('detail-modal-body')
                    ->addClass('modal-body-mnz'),
                (new CDiv())
                    ->addClass('modal-footer-mnz')
                    ->addItem([
                        (new CButton('close_detail_btn', T::t('Fechar')))
                            ->addClass('btn-alt')
                            ->onClick('closeDetailModal();')
                    ])
            ])
    ]);

$html_page->addItem($detail_modal);

// Rollback confirmation modal
$rollback_modal = (new CDiv())
    ->setId('rollback-modal')
    ->addClass('migrator-modal-mnz')
    ->setAttribute('style', 'display: none;')
    ->addItem([
        (new CDiv())
            ->addClass('modal-content-mnz')
            ->addItem([
                (new CDiv())
                    ->addClass('modal-header-mnz')
                    ->addItem([
                        (new CTag('h3', true, T::t('Confirmar Rollback'))),
                        (new CButton('close_rollback', '×'))
                            ->addClass('modal-close-btn-mnz')
                            ->onClick('closeRollbackModal();')
                    ]),
                (new CDiv())
                    ->setId('rollback-modal-body')
                    ->addClass('modal-body-mnz'),
                (new CDiv())
                    ->addClass('modal-footer-mnz')
                    ->addItem([
                        (new CButton('cancel_rollback', T::t('Cancelar')))
                            ->addClass('btn-alt')
                            ->onClick('closeRollbackModal();'),
                        (new CButton('do_rollback', T::t('SIM, REVERTER MIGRAÇÃO')))
                            ->addClass('btn-alt')
                            ->addClass('btn-rollback-confirm-mnz')
                            ->onClick('doRollback();')
                    ])
            ])
    ]);

$html_page->addItem($rollback_modal);

$html_page->show();
