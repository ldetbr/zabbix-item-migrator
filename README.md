# Zabbix Item Data Migrator

> **Português do Brasil (pt-BR)**
> O Item Data Migrator é um módulo customizado para a interface do Zabbix (testado no Zabbix 7.0) que permite a migração segura e auditável de dados históricos e tendências (trends) entre itens. 
> 
> **Funcionalidades principais:**
> - Migração em Lote (Batch): Selecione múltiplos itens de origem e migre-os simultaneamente.
> - Cópia Segura (Copy-only): Os dados são copiados e combinados com o destino, mantendo a origem intacta e sem duplicar registros graças à verificação de nanosegundos (ns) e clock.
> - Histórico e Tendências (Trends): Se um item possuir as duas tabelas (`history` e `trends`), ambas serão migradas.
> - Filtragem Avançada: Opções para visualizar itens calculados e dependentes. Badges visuais indicando se o item vem de um Template, descoberta de baixo nível (LLD) ou se é local.
> - Sugestão Inteligente (Auto-mapping): Ao selecionar o host de destino, o sistema tentará emparelhar automaticamente itens de mesmo nome e tipo.
> - Auditoria e Rollback: Cada operação de lote gera um registro de log unificado (em `logs/migrations.json`). É possível reverter (rollback) operações bem-sucedidas através da remoção exata das inserções efetuadas.
> - Internacionalização (i18n): Suporte nativo em pt-BR e en-US baseado nas preferências do usuário ativo.

> **English (en-US)**
> The Item Data Migrator is a custom module for the Zabbix Frontend (tested on Zabbix 7.0) that enables safe and auditable migration of historical data and trends between items.
>
> **Main Features:**
> - Batch Migration: Select multiple source items and migrate them simultaneously.
> - Safe Copy (Copy-only): Data is copied and merged into the destination, keeping the source intact and preventing duplicates via nanosecond (ns) and clock verification.
> - History and Trends: If an item has both tables (`history` and `trends`), both will be migrated.
> - Advanced Filtering: Toggles to display calculated and dependent items. Visual badges indicating whether the item comes from a Template, low-level discovery (LLD), or is local.
> - Smart Auto-mapping: When selecting the destination host, the system attempts to auto-pair items of the same name and type.
> - Audit and Rollback: Each batch operation generates a single, unified log record (in `logs/migrations.json`). You can rollback successful operations by explicitly removing the inserted data.
> - Internationalization (i18n): Native support for pt-BR and en-US based on the active user's preferences.

## Instalação / Installation

### pt-BR
1. Copie esta pasta inteira (ex: `item-data-migrator`) para o diretório `ui/modules/` ou `/usr/share/zabbix/modules/` do seu Frontend Zabbix.
2. Certifique-se de que o Apache/Nginx ou usuário `zabbix` tenha permissões de escrita na pasta do módulo, pois os arquivos de log JSON serão salvos no subdiretório `logs/`.
3. Edite o arquivo `conf/config.json` e defina `allowed_user_group` com o nome exato de um Grupo de Usuários Zabbix que terá permissão de acessar o módulo. O módulo é restrito para perfis "Super Admin".
4. Navegue até a interface do Zabbix: Administração -> Geral -> Módulos. Localize o `Item Data Migrator`, marque-o e clique em `Enable` (Ativar).

### en-US
1. Copy this entire folder (e.g., `item-data-migrator`) to the `ui/modules/` or `/usr/share/zabbix/modules/` directory of your Zabbix Frontend.
2. Ensure that Apache/Nginx or the `zabbix` user has write permissions to the module's folder, as the JSON log files will be saved in the `logs/` subdirectory.
3. Edit the `conf/config.json` file and set `allowed_user_group` to the exact name of a Zabbix User Group that is permitted to access the module. This module is restricted to "Super Admin" profiles.
4. Go to the Zabbix interface: Administration -> General -> Modules. Find `Item Data Migrator`, select it and click `Enable`.
