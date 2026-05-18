<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Actions;

use CController;
use API;
use CWebUser;
use DB;
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

class CControllerItemMigratorPreview extends CController {

    /**
     * Mapeamento do tipo de valor para as tabelas / Mapping of value_type to tables
     */
    private const VALUE_TYPE_TABLES = [
        '0' => ['history' => 'history',       'trends' => 'trends'],
        '1' => ['history' => 'history_str',   'trends' => null],
        '2' => ['history' => 'history_log',   'trends' => null],
        '3' => ['history' => 'history_uint',  'trends' => 'trends_uint'],
        '4' => ['history' => 'history_text',  'trends' => null]
    ];

    private const VALUE_TYPE_LABELS = [
        '0' => 'Float',
        '1' => 'Character',
        '2' => 'Log',
        '3' => 'Unsigned integer',
        '4' => 'Text'
    ];

    protected function init(): void {
        $this->disableCsrfValidation();
    }

    protected function checkInput(): bool {
        // Recebe um array de mappings: [{source_itemid: X, dest_itemid: Y}]
        // Receives a mappings array
        $fields = [
            'mappings' => 'required|array'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->sendJsonResponse(false, T::t('Parâmetros de entrada inválidos'));
            return false;
        }

        return $ret;
    }

    protected function checkPermissions(): bool {
        if ($this->getUserType() != USER_TYPE_SUPER_ADMIN) {
            return false;
        }
        return $this->isUserInAllowedGroup();
    }

    protected function doAction(): void {
        try {
            $mappings = $this->getInput('mappings');

            if (empty($mappings)) {
                $this->sendJsonResponse(false, T::t('Nenhum mapeamento fornecido'));
                return;
            }

            // Extrai IDs únicos para otimizar as chamadas à API
            // Extracts unique IDs to optimize API calls
            $source_ids = [];
            $dest_ids = [];
            foreach ($mappings as $map) {
                if (!empty($map['source_itemid'])) $source_ids[] = $map['source_itemid'];
                if (!empty($map['dest_itemid'])) $dest_ids[] = $map['dest_itemid'];
            }

            $source_ids = array_unique($source_ids);
            $dest_ids = array_unique($dest_ids);

            // Busca detalhes dos itens de origem / Fetch source items
            $source_items_raw = API::Item()->get([
                'output' => ['itemid', 'name', 'key_', 'value_type', 'status', 'units'],
                'itemids' => $source_ids,
                'selectHosts' => ['hostid', 'name'],
                'preservekeys' => true
            ]);

            // Busca detalhes dos itens de destino / Fetch destination items
            $dest_items_raw = API::Item()->get([
                'output' => ['itemid', 'name', 'key_', 'value_type', 'status', 'units'],
                'itemids' => $dest_ids,
                'selectHosts' => ['hostid', 'name'],
                'preservekeys' => true
            ]);

            $preview_mappings = [];
            $total_history = 0;
            $total_trends = 0;

            foreach ($mappings as $map) {
                $src_id = $map['source_itemid'];
                $dst_id = $map['dest_itemid'];

                if (!isset($source_items_raw[$src_id])) {
                    $this->sendJsonResponse(false, T::t('Item de origem não encontrado (ID: ') . $src_id . ')');
                    return;
                }
                if (!isset($dest_items_raw[$dst_id])) {
                    $this->sendJsonResponse(false, T::t('Item de destino não encontrado (ID: ') . $dst_id . ')');
                    return;
                }

                $source = $source_items_raw[$src_id];
                $dest = $dest_items_raw[$dst_id];

                $source_vt = (string) $source['value_type'];
                $dest_vt = (string) $dest['value_type'];

                // Bloqueia se os tipos de valor forem diferentes / Blocks if value_types differ
                if ($source_vt !== $dest_vt) {
                    $this->sendJsonResponse(false, T::t('Os tipos de valor dos itens são incompatíveis. Origem: ') . $source_vt . ' | Destino: ' . $dest_vt);
                    return;
                }

                $tables = self::VALUE_TYPE_TABLES[$source_vt] ?? null;
                if ($tables === null) {
                    $this->sendJsonResponse(false, T::t('Tipo de valor não suportado: ') . $source_vt);
                    return;
                }

                // Conta os registros / Counts records
                $src_hist_count = $this->countRecords($tables['history'], $src_id);
                $src_trend_count = $tables['trends'] ? $this->countRecords($tables['trends'], $src_id) : 0;
                
                $total_history += $src_hist_count;
                $total_trends += $src_trend_count;

                $source_host = !empty($source['hosts'][0]) ? $source['hosts'][0] : ['hostid' => '', 'name' => 'N/A'];
                $dest_host = !empty($dest['hosts'][0]) ? $dest['hosts'][0] : ['hostid' => '', 'name' => 'N/A'];

                $preview_mappings[] = [
                    'source' => [
                        'hostid' => $source_host['hostid'],
                        'host_name' => $source_host['name'],
                        'itemid' => $source['itemid'],
                        'item_name' => $source['name'],
                        'item_key' => $source['key_'],
                        'value_type' => $source_vt,
                        'value_type_label' => self::VALUE_TYPE_LABELS[$source_vt] ?? 'Unknown',
                        'history_count' => $src_hist_count,
                        'trends_count' => $src_trend_count
                    ],
                    'destination' => [
                        'hostid' => $dest_host['hostid'],
                        'host_name' => $dest_host['name'],
                        'itemid' => $dest['itemid'],
                        'item_name' => $dest['name'],
                        'item_key' => $dest['key_'],
                        'value_type' => $dest_vt,
                        'value_type_label' => self::VALUE_TYPE_LABELS[$dest_vt] ?? 'Unknown'
                    ],
                    'migration' => [
                        'history_table' => $tables['history'],
                        'trends_table' => $tables['trends'],
                        'rows_to_migrate' => $src_hist_count + $src_trend_count
                    ]
                ];
            }

            $preview_data = [
                'mappings' => $preview_mappings,
                'totals' => [
                    'history_to_migrate' => $total_history,
                    'trends_to_migrate' => $total_trends,
                    'total_to_migrate' => $total_history + $total_trends
                ]
            ];

            $this->sendJsonResponse(true, null, $preview_data);

        } catch (\Exception $e) {
            error_log('[ItemDataMigrator Preview] Error: ' . $e->getMessage());
            $this->sendJsonResponse(false, T::t('Erro ao gerar preview: ') . $e->getMessage());
        }
    }

    /**
     * Conta registros de um item em uma tabela de histórico / Counts records for an item
     */
    private function countRecords(string $table, string $itemid): int {
        try {
            $sql = 'SELECT COUNT(*) AS cnt FROM ' . $table . ' WHERE itemid=' . zbx_dbstr($itemid);
            $result = DBselect($sql);
            $row = DBfetch($result);
            return (int) ($row['cnt'] ?? 0);
        } catch (\Exception $e) {
            error_log('[ItemDataMigrator Preview] Error counting records in ' . $table . ': ' . $e->getMessage());
            return 0;
        }
    }

    private function sendJsonResponse(bool $success, ?string $errorMessage = null, ?array $data = null): void {
        header('Content-Type: application/json');
        $response = ['success' => $success];
        if ($errorMessage !== null) {
            $response['error'] = ['messages' => [$errorMessage]];
        }
        if ($data !== null) {
            $response['data'] = $data;
        }
        echo json_encode($response);
        exit();
    }

    private function isUserInAllowedGroup(): bool {
        try {
            $config_file = dirname(__DIR__) . '/conf/config.json';
            if (!file_exists($config_file)) return false;
            $config = json_decode(file_get_contents($config_file), true);
            $allowed = $config['allowed_user_group'] ?? '';
            if ($allowed === '') return false;
            $groups = API::UserGroup()->get(['output' => ['name'], 'userids' => CWebUser::$data['userid']]);
            foreach ($groups as $g) { if ($g['name'] === $allowed) return true; }
            return false;
        } catch (\Exception $e) { return false; }
    }
}
