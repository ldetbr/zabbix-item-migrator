<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Actions;

use CController;
use CControllerResponseData;
use CControllerResponseFatal;
use API;
use CWebUser;
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Controlador da visualização de Logs de Migração.
 * Controller for Migration Logs view.
 */
class CControllerItemMigratorLogs extends CController {

    /**
     * Inicializa o controlador desativando validação CSRF.
     * Initializes the controller by disabling CSRF validation.
     */
    protected function init(): void {
        $this->disableCsrfValidation();
    }

    /**
     * Valida os parâmetros de entrada.
     * Validates input parameters.
     */
    protected function checkInput(): bool {
        $fields = [
            'filter_user'   => 'string',
            'filter_host'   => 'string',
            'filter_status' => 'string',
            'filter_set'    => 'in 1',
            'page'          => 'ge 1'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->setResponse(new CControllerResponseFatal());
        }

        return $ret;
    }

    /**
     * Valida permissões do usuário logado.
     * Validates logged-in user's permissions.
     */
    protected function checkPermissions(): bool {
        if ($this->getUserType() != USER_TYPE_SUPER_ADMIN) {
            return false;
        }
        return $this->isUserInAllowedGroup();
    }

    /**
     * Executa a ação principal do controlador.
     * Executes the controller's main action.
     */
    protected function doAction(): void {
        try {
            $page = (int) $this->getInput('page', 1);
            $filter_set = $this->hasInput('filter_set');

            $filter = [
                'user' => $this->getInput('filter_user', ''),
                'host' => $this->getInput('filter_host', ''),
                'status' => $this->getInput('filter_status', '')
            ];

            // Carrega logs do arquivo JSON / Loads logs from JSON file
            $all_logs = \Modules\ItemDataMigrator\Helpers\MigratorLogStorage::getAll();

            // Aplica filtros / Apply filters
            if ($filter_set) {
                $all_logs = $this->filterLogs($all_logs, $filter);
            }

            // Total de registros antes da paginação / Total count before pagination
            $total = count($all_logs);

            // Paginação / Pagination
            $view_curl = (new \CUrl('zabbix.php'))
                ->setArgument('action', 'itemmigrator.logs');

            if ($filter['user'] !== '') {
                $view_curl->setArgument('filter_user', $filter['user']);
            }
            if ($filter['host'] !== '') {
                $view_curl->setArgument('filter_host', $filter['host']);
            }
            if ($filter['status'] !== '') {
                $view_curl->setArgument('filter_status', $filter['status']);
            }
            if ($filter_set) {
                $view_curl->setArgument('filter_set', '1');
            }

            $paging = \CPagerHelper::paginate($page, $all_logs, ZBX_SORT_DOWN, $view_curl);

            $data = [
                'title' => T::t('Logs de Migração'),
                'logs' => $all_logs,
                'filter' => $filter,
                'paging' => $paging,
                'total' => $total,
                'active_tab' => $this->getInput('active_tab', 0)
            ];

            $response = new CControllerResponseData($data);
            $response->setTitle($data['title']);
            $this->setResponse($response);
        } catch (\Exception $e) {
            $data = [
                'title' => T::t('Logs de Migração - Erro'),
                'logs' => [],
                'filter' => [],
                'paging' => null,
                'total' => 0,
                'active_tab' => 0,
                'error' => $e->getMessage()
            ];
            $response = new CControllerResponseData($data);
            $response->setTitle($data['title']);
            $this->setResponse($response);
        }
    }

    /**
     * Aplica os filtros recebidos pela requisição nos logs armazenados no JSON.
     * Retorna um array filtrado pelo host, usuário ou status.
     * Applies the filters to JSON logs.
     */
    private function filterLogs(array $logs, array $filter): array {
        return array_values(array_filter($logs, function ($log) use ($filter) {
            // Filtro por usuário / Filter by user
            if ($filter['user'] !== '') {
                $search = mb_strtolower($filter['user']);
                $requested_by = mb_strtolower($log['requested_by'] ?? '');
                $executed_by_name = mb_strtolower($log['executed_by']['name'] ?? '');
                $executed_by_username = mb_strtolower($log['executed_by']['username'] ?? '');

                if (strpos($requested_by, $search) === false &&
                    strpos($executed_by_name, $search) === false &&
                    strpos($executed_by_username, $search) === false) {
                    return false;
                }
            }

            // Filtro por host / Filter by host
            if ($filter['host'] !== '') {
                $search = mb_strtolower($filter['host']);
                
                // Se for lote, busca nos mappings / If batch, search in mappings
                if (!empty($log['is_batch']) && !empty($log['mappings'])) {
                    $found = false;
                    foreach ($log['mappings'] as $pair) {
                        $source_host = mb_strtolower($pair['source']['host_name'] ?? '');
                        $dest_host = mb_strtolower($pair['destination']['host_name'] ?? '');
                        if (strpos($source_host, $search) !== false || strpos($dest_host, $search) !== false) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) return false;
                } else {
                    $source_host = mb_strtolower($log['source']['host_name'] ?? '');
                    $dest_host = mb_strtolower($log['destination']['host_name'] ?? '');

                    if (strpos($source_host, $search) === false &&
                        strpos($dest_host, $search) === false) {
                        return false;
                    }
                }
            }

            // Filtro por status / Filter by status
            if ($filter['status'] !== '' && ($log['status'] ?? '') !== $filter['status']) {
                return false;
            }

            return true;
        }));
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
