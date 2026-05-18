<?php
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Item Data Migrator - Main View (Migration Wizard)
 *
 * @var CView $this
 * @var array $data
 */

$this->includeJsFile('itemmigrator.list.js.php');

// Create page
$html_page = (new CHtmlPage())
    ->setTitle(T::t('Migração de Dados de Itens'))
    ->setDocUrl('manual/config/items');

// Info box with instructions
$info_box = (new CDiv())
    ->addClass('migrator-info-box-mnz')
    ->addItem([
        (new CTag('h4', true, T::t('Como usar o Migrador de Dados'))),
        (new CList([
            T::t('1. Selecione o host de ORIGEM e depois os itens desse host'),
            T::t('2. Selecione o host de DESTINO para ver os emparelhamentos sugeridos'),
            T::t('3. Os itens devem ter o mesmo tipo de valor (ex: ambos Float)'),
            T::t('4. Informe quem solicitou a migração no campo "Solicitante"'),
            T::t('5. Clique em "Gerar Preview" para revisar antes de executar'),
            T::t('6. Confirme a migração - os dados dos itens origem serão copiados')
        ]))
    ]);

$html_page->addItem($info_box);

// Wizard container
$wizard = (new CDiv())->addClass('migrator-wizard-mnz');

// ===== Step indicator =====
$steps_indicator = (new CDiv())
    ->addClass('wizard-steps-indicator-mnz')
    ->addItem([
        (new CDiv([
            (new CSpan('1'))->addClass('step-number-mnz'),
            (new CSpan(T::t('Origem')))->addClass('step-label-mnz')
        ]))->addClass('wizard-step-indicator-mnz active')->setId('step-ind-1'),
        (new CDiv())->addClass('step-connector-mnz'),
        (new CDiv([
            (new CSpan('2'))->addClass('step-number-mnz'),
            (new CSpan(T::t('Destino')))->addClass('step-label-mnz')
        ]))->addClass('wizard-step-indicator-mnz')->setId('step-ind-2'),
        (new CDiv())->addClass('step-connector-mnz'),
        (new CDiv([
            (new CSpan('3'))->addClass('step-number-mnz'),
            (new CSpan(T::t('Preview')))->addClass('step-label-mnz')
        ]))->addClass('wizard-step-indicator-mnz')->setId('step-ind-3'),
        (new CDiv())->addClass('step-connector-mnz'),
        (new CDiv([
            (new CSpan('4'))->addClass('step-number-mnz'),
            (new CSpan(T::t('Resultado')))->addClass('step-label-mnz')
        ]))->addClass('wizard-step-indicator-mnz')->setId('step-ind-4')
    ]);

$wizard->addItem($steps_indicator);

// ===== Step 1: Source Selection =====
$step1 = (new CDiv())
    ->addClass('wizard-step-mnz')
    ->setId('wizard-step-1')
    ->addItem([
        (new CTag('h3', true, T::t('Etapa 1: Selecionar Itens de Origem'))),
        (new CFormGrid())
            ->addItem([
                new CLabel(T::t('Host de Origem'), 'source_host_ms'),
                new CFormField(
                    (new CMultiSelect([
                        'name' => 'source_hostid',
                        'object_name' => 'hosts',
                        'data' => [],
                        'multiple' => false,
                        'popup' => [
                            'parameters' => [
                                'srctbl' => 'hosts',
                                'srcfld1' => 'hostid',
                                'dstfrm' => 'migrator_form',
                                'dstfld1' => 'source_hostid'
                            ]
                        ]
                    ]))
                        ->setWidth(ZBX_TEXTAREA_FILTER_STANDARD_WIDTH)
                )
            ]),
        (new CDiv())
            ->setId('source-items-container')
            ->addClass('items-container-mnz')
            ->addItem(
                (new CDiv(T::t('Selecione um host para ver seus itens')))
                    ->addClass('items-placeholder-mnz')
            ),
        (new CDiv())
            ->addClass('selected-item-card-mnz')
            ->setId('source-selected-card')
            ->setAttribute('style', 'display: none;'),
        (new CDiv([
            (new CButton('step1_next', T::t('Próximo →')))
                ->addClass('btn-alt')
                ->addClass('wizard-next-btn-mnz')
                ->setAttribute('disabled', 'disabled')
                ->onClick('wizardNext(2);')
        ]))->addClass('wizard-actions-mnz')
    ]);

$wizard->addItem($step1);

// ===== Step 2: Destination Selection =====
$step2 = (new CDiv())
    ->addClass('wizard-step-mnz')
    ->setId('wizard-step-2')
    ->setAttribute('style', 'display: none;')
    ->addItem([
        (new CTag('h3', true, T::t('Etapa 2: Selecionar e Mapear Itens de Destino'))),
        (new CFormGrid())
            ->addItem([
                new CLabel(T::t('Host de Destino'), 'dest_host_ms'),
                new CFormField(
                    (new CMultiSelect([
                        'name' => 'dest_hostid',
                        'object_name' => 'hosts',
                        'data' => [],
                        'multiple' => false,
                        'popup' => [
                            'parameters' => [
                                'srctbl' => 'hosts',
                                'srcfld1' => 'hostid',
                                'dstfrm' => 'migrator_form',
                                'dstfld1' => 'dest_hostid'
                            ]
                        ]
                    ]))
                        ->setWidth(ZBX_TEXTAREA_FILTER_STANDARD_WIDTH)
                )
            ]),
        (new CDiv())
            ->setId('dest-items-container')
            ->addClass('items-container-mnz')
            ->addItem(
                (new CDiv(T::t('Selecione um host para ver seus itens')))
                    ->addClass('items-placeholder-mnz')
            ),
        (new CDiv())
            ->addClass('selected-item-card-mnz')
            ->setId('dest-selected-card')
            ->setAttribute('style', 'display: none;'),
        (new CDiv([
            (new CButton('step2_prev', T::t('← Voltar')))
                ->addClass('btn-alt')
                ->addClass('wizard-prev-btn-mnz')
                ->onClick('wizardPrev(1);'),
            (new CButton('step2_next', T::t('Gerar Preview →')))
                ->addClass('btn-alt')
                ->addClass('wizard-next-btn-mnz')
                ->setAttribute('disabled', 'disabled')
                ->onClick('generatePreview();')
        ]))->addClass('wizard-actions-mnz')
    ]);

$wizard->addItem($step2);

// ===== Step 3: Preview =====
$step3 = (new CDiv())
    ->addClass('wizard-step-mnz')
    ->setId('wizard-step-3')
    ->setAttribute('style', 'display: none;')
    ->addItem([
        (new CTag('h3', true, T::t('Etapa 3: Revisão e Confirmação'))),
        (new CDiv())->setId('preview-content-area')->addClass('preview-area-mnz'),
        (new CFormGrid())
            ->addItem([
                new CLabel(T::t('Solicitante *'), 'requested_by'),
                new CFormField(
                    (new CTextBox('requested_by', ''))
                        ->setWidth(ZBX_TEXTAREA_MEDIUM_WIDTH)
                        ->setId('requested_by')
                        ->setAttribute('placeholder', T::t('Nome de quem solicitou a migração'))
                )
            ]),
        (new CDiv([
            (new CButton('step3_prev', T::t('← Voltar')))
                ->addClass('btn-alt')
                ->addClass('wizard-prev-btn-mnz')
                ->onClick('wizardPrev(2);'),
            (new CButton('step3_execute', T::t('✓ Confirmar e Executar Migração')))
                ->addClass('btn-alt')
                ->addClass('wizard-execute-btn-mnz')
                ->setAttribute('disabled', 'disabled')
                ->onClick('executeMigration();')
        ]))->addClass('wizard-actions-mnz')
    ]);

$wizard->addItem($step3);

// ===== Step 4: Result =====
$step4 = (new CDiv())
    ->addClass('wizard-step-mnz')
    ->setId('wizard-step-4')
    ->setAttribute('style', 'display: none;')
    ->addItem([
        (new CTag('h3', true, T::t('Etapa 4: Resultado'))),
        (new CDiv())->setId('result-content-area')->addClass('result-area-mnz'),
        (new CDiv([
            (new CButton('new_migration', T::t('Nova Migração')))
                ->addClass('btn-alt')
                ->addClass('wizard-new-btn-mnz')
                ->onClick('resetWizard();'),
            (new CLink(T::t('Ver Logs'), (new CUrl('zabbix.php'))->setArgument('action', 'itemmigrator.logs')))
                ->addClass('btn-alt')
                ->addClass('wizard-logs-btn-mnz')
        ]))->addClass('wizard-actions-mnz')
    ]);

$wizard->addItem($step4);

// Hidden form for multiselect
$form = (new CForm())
    ->setId('migrator_form')
    ->setName('migrator_form')
    ->addItem($wizard);

$html_page->addItem($form);

// Confirmation modal
$confirm_modal = (new CDiv())
    ->setId('confirm-modal')
    ->addClass('migrator-modal-mnz')
    ->setAttribute('style', 'display: none;')
    ->addItem([
        (new CDiv())
            ->addClass('modal-content-mnz')
            ->addItem([
                (new CDiv())
                    ->addClass('modal-header-mnz')
                    ->addItem([
                        (new CTag('h3', true, T::t('Confirmação Final'))),
                        (new CButton('close_confirm', '×'))
                            ->addClass('modal-close-btn-mnz')
                            ->onClick('closeConfirmModal();')
                    ]),
                (new CDiv())
                    ->setId('confirm-modal-body')
                    ->addClass('modal-body-mnz'),
                (new CDiv())
                    ->addClass('modal-footer-mnz')
                    ->addItem([
                        (new CButton('cancel_confirm', T::t('Cancelar')))
                            ->addClass('btn-alt')
                            ->onClick('closeConfirmModal();'),
                        (new CButton('do_confirm', T::t('SIM, EXECUTAR MIGRAÇÃO')))
                            ->addClass('btn-alt')
                            ->addClass('confirm-execute-btn-mnz')
                            ->onClick('doExecuteMigration();')
                    ])
            ])
    ]);

$html_page->addItem($confirm_modal);

// Store user data for JS
$html_page->addItem(
    (new CTag('script', true,
        'window.migratorUserData = ' . json_encode([
            'userid' => $data['userid'],
            'username' => $data['username'],
            'fullname' => $data['user_fullname']
        ]) . ';'
    ))->setAttribute('type', 'text/javascript')
);

$html_page->show();
