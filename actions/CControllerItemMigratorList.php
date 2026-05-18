<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Actions;

use CController;
use CControllerResponseData;
use CControllerResponseFatal;
use API;
use CWebUser;
use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Controlador principal da página do migrador de dados de itens.
 * Main controller for the item data migrator page.
 */
class CControllerItemMigratorList extends CController {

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
        $ret = $this->validateInput([]);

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
        // Precisa ser Super Administrador / Must be Super Admin
        if ($this->getUserType() != USER_TYPE_SUPER_ADMIN) {
            return false;
        }

        // Precisa pertencer ao grupo de usuários autorizado / Must belong to authorized group
        return $this->isUserInAllowedGroup();
    }

    /**
     * Executa a ação principal do controlador.
     * Executes the controller's main action.
     */
    protected function doAction(): void {
        $data = [
            'title' => T::t('Migração de Dados de Itens'),
            'user_fullname' => CWebUser::$data['name'] . ' ' . CWebUser::$data['surname'],
            'username' => CWebUser::$data['username'],
            'userid' => CWebUser::$data['userid']
        ];

        $response = new CControllerResponseData($data);
        $response->setTitle($data['title']);
        $this->setResponse($response);
    }

    /**
     * Verifica se o usuário atual pertence ao grupo permitido no config.json.
     * Checks if current user belongs to allowed group in config.json.
     */
    private function isUserInAllowedGroup(): bool {
        try {
            $config = $this->loadConfig();
            $allowed_group_name = $config['allowed_user_group'] ?? '';

            if ($allowed_group_name === '') {
                return false;
            }

            $user_groups = API::UserGroup()->get([
                'output' => ['usrgrpid', 'name'],
                'userids' => CWebUser::$data['userid']
            ]);

            foreach ($user_groups as $group) {
                if ($group['name'] === $allowed_group_name) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Carrega as configurações do arquivo json do módulo.
     * Loads module configuration from json file.
     */
    private function loadConfig(): array {
        $config_file = dirname(__DIR__) . '/conf/config.json';

        if (!file_exists($config_file)) {
            return [];
        }

        $content = file_get_contents($config_file);
        $config = json_decode($content, true);

        return is_array($config) ? $config : [];
    }
}
