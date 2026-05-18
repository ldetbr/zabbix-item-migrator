<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Actions;

use CController;
use API;
use CWebUser;
use DB;
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

class CControllerItemMigratorGetItems extends CController {

    protected function init(): void {
        $this->disableCsrfValidation();
    }

    protected function checkInput(): bool {
        $fields = [
            'hostid' => 'required|db hosts.hostid'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->sendJsonResponse(false, 'Parâmetros de entrada inválidos');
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
            $hostid = $this->getInput('hostid');

            // Busca os itens do host / Fetch items from the host
            $items = API::Item()->get([
                'output' => ['itemid', 'name', 'key_', 'value_type', 'status', 'units', 'description', 'type', 'templateid', 'flags'],
                'hostids' => $hostid,
                'sortfield' => 'name',
                'limit' => 5000
            ]);

            $value_type_labels = [
                '0' => 'Float',
                '1' => 'Character',
                '2' => 'Log',
                '3' => 'Unsigned integer',
                '4' => 'Text'
            ];

            $items_data = [];
            foreach ($items as $item) {
                $vt = (string) $item['value_type'];
                
                // Determina a origem do item (Template, LLD ou Local)
                // Determines the item origin (Template, LLD, or Local)
                $origin = 'Local';
                if (!empty($item['templateid']) && $item['templateid'] != '0') {
                    $origin = 'Template';
                } elseif ((int)$item['flags'] === 4) { // ZBX_FLAG_DISCOVERY_CREATED = 4
                    $origin = 'LLD';
                }

                // Verifica se é calculado (15) ou dependente (18)
                // Checks if it is calculated (15) or dependent (18)
                $item_type = (int)$item['type'];
                $is_calculated = ($item_type === 15);
                $is_dependent = ($item_type === 18);

                $items_data[] = [
                    'itemid' => $item['itemid'],
                    'name' => $item['name'],
                    'key_' => $item['key_'],
                    'value_type' => $vt,
                    'value_type_label' => $value_type_labels[$vt] ?? 'Unknown',
                    'status' => $item['status'],
                    'units' => $item['units'] ?? '',
                    'description' => $item['description'] ?? '',
                    'origin' => $origin,
                    'origin_label' => T::t($origin),
                    'is_calculated' => $is_calculated,
                    'is_dependent' => $is_dependent
                ];
            }

            $this->sendJsonResponse(true, null, [
                'items' => $items_data,
                'count' => count($items_data)
            ]);

        } catch (\Exception $e) {
            error_log('[ItemDataMigrator GetItems] Error: ' . $e->getMessage());
            $this->sendJsonResponse(false, 'Erro ao buscar itens: ' . $e->getMessage());
        }
    }

    /**
     * Send JSON response
     */
    private function sendJsonResponse(bool $success, ?string $errorMessage = null, ?array $data = null): void {
        header('Content-Type: application/json');

        $response = ['success' => $success];

        if ($errorMessage !== null) {
            $response['error'] = [
                'messages' => [$errorMessage]
            ];
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        echo json_encode($response);
        exit();
    }

    /**
     * Verifica se o usuário atual pertence ao grupo permitido
     * Check if the current user belongs to the allowed user group
     */
    private function isUserInAllowedGroup(): bool {
        try {
            $config_file = dirname(__DIR__) . '/conf/config.json';
            if (!file_exists($config_file)) return false;
            $config = json_decode(file_get_contents($config_file), true);
            $allowed_group_name = $config['allowed_user_group'] ?? '';
            if ($allowed_group_name === '') return false;

            $user_groups = API::UserGroup()->get([
                'output' => ['name'],
                'userids' => CWebUser::$data['userid']
            ]);

            foreach ($user_groups as $group) {
                if ($group['name'] === $allowed_group_name) return true;
            }
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }
}
