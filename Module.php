<?php

namespace Modules\ItemDataMigrator;

use Zabbix\Core\CModule,
    APP,
    CMenu,
    CMenuItem,
    CWebUser,
    API;

use Modules\ItemDataMigrator\Helpers\MigratorTranslator as T;

/**
 * Classe de inicialização do Módulo.
 * Module initialization class.
 */
class Module extends CModule {

    /**
     * Inicializa o módulo, monta o submenu e registra no menu principal.
     * Initializes the module, builds the submenu, and registers it in the main menu.
     */
    public function init(): void {
        // Exibe o menu apenas para Super Administradores pertencentes ao grupo autorizado
        // Only show menu for Super Admin users who belong to the authorized group
        if (CWebUser::getType() != USER_TYPE_SUPER_ADMIN) {
            return;
        }

        // Verifica se o usuário pertence ao grupo autorizado / Checks if user is in allowed group
        if (!$this->isUserInAllowedGroup()) {
            return;
        }

        // Reconstrói as opções traduzidas / Builds translated menu options
        $submenu = (new CMenu())
            ->add(
                (new CMenuItem(T::t('Migração de Dados')))
                    ->setAction('itemmigrator.list')
            )
            ->add(
                (new CMenuItem(T::t('Logs de Migração')))
                    ->setAction('itemmigrator.logs')
            );

        APP::Component()->get('menu.main')
            ->findOrAdd(T::t('Customizações'))
            ->getSubmenu()
            ->insertAfter(T::t('Templates'),
                (new CMenuItem(T::t('Item Migrator')))
                    ->setSubMenu($submenu)
            );
    }

    /**
     * Verifica se o usuário atual pertence ao grupo permitido no config.json.
     * Check if the current user belongs to the allowed user group defined in config.json.
     */
    private function isUserInAllowedGroup(): bool {
        try {
            $config = $this->loadConfig();
            $allowed_group_name = $config['allowed_user_group'] ?? '';

            if ($allowed_group_name === '') {
                return false;
            }

            // Busca os grupos do usuário atual / Get current user's groups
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
     * Load module configuration from conf/config.json.
     */
    private function loadConfig(): array {
        $config_file = __DIR__ . '/conf/config.json';

        if (!file_exists($config_file)) {
            return [];
        }

        $content = file_get_contents($config_file);
        $config = json_decode($content, true);

        return is_array($config) ? $config : [];
    }
}
