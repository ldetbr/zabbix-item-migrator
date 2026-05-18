<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Actions;

use CController;
use API;
use CWebUser;
use DB;
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

class CControllerItemMigratorExecute extends CController {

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
        $fields = [
            'mappings'      => 'required|array',
            'requested_by'  => 'required|string'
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
        $start_time = microtime(true);

        try {
            $mappings = $this->getInput('mappings');
            $requested_by = $this->getInput('requested_by');

            if (empty($mappings)) {
                $this->sendJsonResponse(false, T::t('Nenhum mapeamento fornecido'));
                return;
            }

            // Extrai IDs únicos para otimizar chamadas de API
            // Extracts unique IDs to optimize API calls
            $source_ids = [];
            $dest_ids = [];
            foreach ($mappings as $map) {
                if (!empty($map['source_itemid'])) $source_ids[] = $map['source_itemid'];
                if (!empty($map['dest_itemid'])) $dest_ids[] = $map['dest_itemid'];
            }

            $source_ids = array_unique($source_ids);
            $dest_ids = array_unique($dest_ids);

            // Fetch source items
            $source_items_raw = API::Item()->get([
                'output' => ['itemid', 'name', 'key_', 'value_type'],
                'itemids' => $source_ids,
                'selectHosts' => ['hostid', 'name'],
                'preservekeys' => true
            ]);

            // Fetch destination items
            $dest_items_raw = API::Item()->get([
                'output' => ['itemid', 'name', 'key_', 'value_type'],
                'itemids' => $dest_ids,
                'selectHosts' => ['hostid', 'name'],
                'preservekeys' => true
            ]);

            $total_migrated = 0;
            $tables_affected_global = [];
            $log_mappings = [];

            // Inicia o processo de migração para cada par / Starts migration process for each pair
            foreach ($mappings as $map) {
                $src_id = $map['source_itemid'];
                $dst_id = $map['dest_itemid'];

                if (!isset($source_items_raw[$src_id]) || !isset($dest_items_raw[$dst_id])) {
                    // Ignora itens inválidos / Ignores invalid items
                    continue;
                }

                $source = $source_items_raw[$src_id];
                $dest = $dest_items_raw[$dst_id];
                $source_vt = (string) $source['value_type'];
                $dest_vt = (string) $dest['value_type'];

                if ($source_vt !== $dest_vt) {
                    continue; // Pula se tipos forem incompatíveis / Skips if types differ
                }

                $tables = self::VALUE_TYPE_TABLES[$source_vt] ?? null;
                if ($tables === null) continue;

                $source_host = !empty($source['hosts'][0]) ? $source['hosts'][0] : ['hostid' => '', 'name' => 'N/A'];
                $dest_host = !empty($dest['hosts'][0]) ? $dest['hosts'][0] : ['hostid' => '', 'name' => 'N/A'];

                $pair_migrated = 0;
                $pair_tables_affected = [];

                // History
                $history_before = $this->countRecords($tables['history'], $dst_id);
                $source_history_count = $this->countRecords($tables['history'], $src_id);

                if ($source_history_count > 0) {
                    $this->migrateTable($tables['history'], $src_id, $dst_id);
                }

                $pair_tables_affected[$tables['history']] = [
                    'rows_migrated' => $source_history_count,
                    'rows_existing' => $history_before
                ];
                $pair_migrated += $source_history_count;

                // Transpõe para o agregado global / Transposes to global aggregate
                if (!isset($tables_affected_global[$tables['history']])) {
                    $tables_affected_global[$tables['history']] = ['rows_migrated' => 0, 'rows_existing' => 0];
                }
                $tables_affected_global[$tables['history']]['rows_migrated'] += $source_history_count;
                $tables_affected_global[$tables['history']]['rows_existing'] += $history_before;

                // Trends
                if ($tables['trends'] !== null) {
                    $trends_before = $this->countRecords($tables['trends'], $dst_id);
                    $source_trends_count = $this->countRecords($tables['trends'], $src_id);

                    if ($source_trends_count > 0) {
                        $this->migrateTable($tables['trends'], $src_id, $dst_id);
                    }

                    $pair_tables_affected[$tables['trends']] = [
                        'rows_migrated' => $source_trends_count,
                        'rows_existing' => $trends_before
                    ];
                    $pair_migrated += $source_trends_count;

                    if (!isset($tables_affected_global[$tables['trends']])) {
                        $tables_affected_global[$tables['trends']] = ['rows_migrated' => 0, 'rows_existing' => 0];
                    }
                    $tables_affected_global[$tables['trends']]['rows_migrated'] += $source_trends_count;
                    $tables_affected_global[$tables['trends']]['rows_existing'] += $trends_before;
                }

                $total_migrated += $pair_migrated;

                // Registra dados desse par para o Log / Registers this pair's data for the Log
                $log_mappings[] = [
                    'source' => [
                        'hostid' => $source_host['hostid'],
                        'host_name' => $source_host['name'],
                        'itemid' => $source['itemid'],
                        'item_name' => $source['name'],
                        'item_key' => $source['key_'],
                        'value_type' => $source_vt
                    ],
                    'destination' => [
                        'hostid' => $dest_host['hostid'],
                        'host_name' => $dest_host['name'],
                        'itemid' => $dest['itemid'],
                        'item_name' => $dest['name'],
                        'item_key' => $dest['key_'],
                        'value_type' => $dest_vt
                    ],
                    'tables_affected' => $pair_tables_affected,
                    'rows_migrated' => $pair_migrated
                ];
            }

            $execution_time = round(microtime(true) - $start_time, 2);

            // Gera log consolidado de LOTE / Generates consolidated BATCH log
            $log_entry = [
                'id' => $this->generateUuid(),
                'timestamp' => date('c'),
                'requested_by' => $requested_by,
                'executed_by' => [
                    'userid' => CWebUser::$data['userid'],
                    'username' => CWebUser::$data['username'],
                    'name' => trim(CWebUser::$data['name'] . ' ' . CWebUser::$data['surname'])
                ],
                'is_batch' => true,
                'mappings' => $log_mappings,
                'tables_affected' => $tables_affected_global,
                'total_rows_migrated' => $total_migrated,
                'execution_time_seconds' => $execution_time,
                'status' => 'success',
                'error' => null
            ];

            // Salva log / Saves log
            $this->saveLog($log_entry);

            $this->sendJsonResponse(true, null, [
                'message' => sprintf(
                    T::t('Migração concluída com sucesso! %s registro(s) migrados em %s segundos.'),
                    number_format($total_migrated, 0, ',', '.'),
                    $execution_time
                ),
                'log_id' => $log_entry['id'],
                'total_migrated' => $total_migrated,
                'execution_time' => $execution_time,
                'tables_affected' => $tables_affected_global
            ]);

        } catch (\Exception $e) {
            $execution_time = round(microtime(true) - $start_time, 2);

            error_log('[ItemDataMigrator Execute] Error: ' . $e->getMessage());

            // Tenta salvar log de erro / Tries to save error log
            try {
                $error_log = [
                    'id' => $this->generateUuid(),
                    'timestamp' => date('c'),
                    'requested_by' => $this->getInput('requested_by', 'N/A'),
                    'executed_by' => [
                        'userid' => CWebUser::$data['userid'],
                        'username' => CWebUser::$data['username'],
                        'name' => trim(CWebUser::$data['name'] . ' ' . CWebUser::$data['surname'])
                    ],
                    'is_batch' => true,
                    'mappings' => $this->getInput('mappings', []),
                    'tables_affected' => [],
                    'total_rows_migrated' => 0,
                    'execution_time_seconds' => $execution_time,
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
                $this->saveLog($error_log);
            } catch (\Exception $logEx) {
                error_log('[ItemDataMigrator Execute] Failed to save error log: ' . $logEx->getMessage());
            }

            $this->sendJsonResponse(false, T::t('Erro na migração: ') . $e->getMessage());
        }
    }

    /**
     * Executa a migração via INSERT INTO ... SELECT
     * Executes migration via INSERT INTO ... SELECT
     */
    private function migrateTable(string $table, string $source_itemid, string $dest_itemid): void {
        $schema = DB::getSchema($table);
        $fields = array_keys($schema['fields']);
        
        $select_fields = [];
        foreach ($fields as $field) {
            if ($field === 'itemid') {
                $select_fields[] = zbx_dbstr($dest_itemid);
            } else {
                $select_fields[] = 'src.' . $field;
            }
        }

        // Condição de conflito (ns e clock) / Conflict condition
        $conflict_condition = 'dest.clock = src.clock';
        if (in_array('ns', $fields, true)) {
            $conflict_condition .= ' AND dest.ns = src.ns';
        }

        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $fields) . ')' .
               ' SELECT ' . implode(', ', $select_fields) .
               ' FROM ' . $table . ' AS src' .
               ' WHERE src.itemid=' . zbx_dbstr($source_itemid) .
               ' AND NOT EXISTS (' .
                   'SELECT 1 FROM ' . $table . ' AS dest' .
                   ' WHERE dest.itemid=' . zbx_dbstr($dest_itemid) .
                   ' AND ' . $conflict_condition .
               ')';

        DBexecute($sql);
    }

    private function countRecords(string $table, string $itemid): int {
        try {
            $sql = 'SELECT COUNT(*) AS cnt FROM ' . $table . ' WHERE itemid=' . zbx_dbstr($itemid);
            $result = DBselect($sql);
            $row = DBfetch($result);
            return (int) ($row['cnt'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function saveLog(array $log_entry): void {
        \Modules\ItemDataMigrator\Helpers\MigratorLogStorage::create($log_entry);
    }

    private function generateUuid(): string {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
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
