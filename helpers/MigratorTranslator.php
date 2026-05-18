<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Helpers;

use CWebUser;

/**
 * Tradutor de Strings para o Migrador de Dados de Itens.
 * String Translator for the Item Data Migrator.
 */
class MigratorTranslator {

    /**
     * Dicionário de traduções (pt_BR e en_GB/en_US)
     * Translation dictionary (pt_BR and en_GB/en_US)
     */
    private static array $dictionary = [
        'Migração de Dados de Itens' => [
            'en_US' => 'Item Data Migration'
        ],
        'Como usar o Migrador de Dados' => [
            'en_US' => 'How to use the Data Migrator'
        ],
        '1. Selecione o host de ORIGEM e depois os itens desse host' => [
            'en_US' => '1. Select the SOURCE host and then the items from that host'
        ],
        '2. Selecione o host de DESTINO para ver os emparelhamentos sugeridos' => [
            'en_US' => '2. Select the DESTINATION host to see suggested pairings'
        ],
        '3. Os itens devem ter o mesmo tipo de valor (ex: ambos Float)' => [
            'en_US' => '3. Items must have the same value type (e.g., both Float)'
        ],
        '4. Informe quem solicitou a migração no campo "Solicitante"' => [
            'en_US' => '4. Fill in who requested the migration in the "Requested by" field'
        ],
        '5. Clique em "Gerar Preview" para revisar antes de executar' => [
            'en_US' => '5. Click "Generate Preview" to review before executing'
        ],
        '6. Confirme a migração - os dados dos itens origem serão copiados' => [
            'en_US' => '6. Confirm the migration - source item data will be copied'
        ],
        'Origem' => [
            'en_US' => 'Source'
        ],
        'Destino' => [
            'en_US' => 'Destination'
        ],
        'Preview' => [
            'en_US' => 'Preview'
        ],
        'Resultado' => [
            'en_US' => 'Result'
        ],
        'Etapa 1: Selecionar Itens de Origem' => [
            'en_US' => 'Step 1: Select Source Items'
        ],
        'Host de Origem' => [
            'en_US' => 'Source Host'
        ],
        'Exibir Dependentes/Calculados' => [
            'en_US' => 'Show Dependent/Calculated'
        ],
        'Selecione um host para ver seus itens' => [
            'en_US' => 'Select a host to see its items'
        ],
        'Próximo →' => [
            'en_US' => 'Next →'
        ],
        'Etapa 2: Selecionar e Mapear Itens de Destino' => [
            'en_US' => 'Step 2: Select and Map Destination Items'
        ],
        'Host de Destino' => [
            'en_US' => 'Destination Host'
        ],
        '← Voltar' => [
            'en_US' => '← Back'
        ],
        'Gerar Preview →' => [
            'en_US' => 'Generate Preview →'
        ],
        'Etapa 3: Revisão e Confirmação' => [
            'en_US' => 'Step 3: Review and Confirmation'
        ],
        'Solicitante *' => [
            'en_US' => 'Requested by *'
        ],
        'Nome de quem solicitou a migração' => [
            'en_US' => 'Name of the person who requested the migration'
        ],
        '✓ Confirmar e Executar Migração' => [
            'en_US' => '✓ Confirm and Execute Migration'
        ],
        'Etapa 4: Resultado' => [
            'en_US' => 'Step 4: Result'
        ],
        'Nova Migração' => [
            'en_US' => 'New Migration'
        ],
        'Ver Logs' => [
            'en_US' => 'View Logs'
        ],
        'Confirmação Final' => [
            'en_US' => 'Final Confirmation'
        ],
        'Cancelar' => [
            'en_US' => 'Cancel'
        ],
        'SIM, EXECUTAR MIGRAÇÃO' => [
            'en_US' => 'YES, EXECUTE MIGRATION'
        ],
        'Carregando itens...' => [
            'en_US' => 'Loading items...'
        ],
        'Nenhum item encontrado' => [
            'en_US' => 'No items found'
        ],
        'Buscar item...' => [
            'en_US' => 'Search item...'
        ],
        'itens' => [
            'en_US' => 'items'
        ],
        'Nome' => [
            'en_US' => 'Name'
        ],
        'Key' => [
            'en_US' => 'Key'
        ],
        'Tipo' => [
            'en_US' => 'Type'
        ],
        'Status' => [
            'en_US' => 'Status'
        ],
        'Ativado' => [
            'en_US' => 'Enabled'
        ],
        'Desativado' => [
            'en_US' => 'Disabled'
        ],
        'Erro de conexão' => [
            'en_US' => 'Connection error'
        ],
        'Gerando preview...' => [
            'en_US' => 'Generating preview...'
        ],
        'Selecione ao menos um par de itens' => [
            'en_US' => 'Select at least one pair of items'
        ],
        'Erro: ' => [
            'en_US' => 'Error: '
        ],
        'ORIGEM' => [
            'en_US' => 'SOURCE'
        ],
        'DESTINO' => [
            'en_US' => 'DESTINATION'
        ],
        'Host:' => [
            'en_US' => 'Host:'
        ],
        'Item:' => [
            'en_US' => 'Item:'
        ],
        'Registros:' => [
            'en_US' => 'Records:'
        ],
        'Trends:' => [
            'en_US' => 'Trends:'
        ],
        'Período:' => [
            'en_US' => 'Period:'
        ],
        'Registros atuais:' => [
            'en_US' => 'Current records:'
        ],
        'Trends atuais:' => [
            'en_US' => 'Current trends:'
        ],
        'Resumo da Migração' => [
            'en_US' => 'Migration Summary'
        ],
        'Tabela:' => [
            'en_US' => 'Table:'
        ],
        'A migrar:' => [
            'en_US' => 'To migrate:'
        ],
        'Atuais no destino:' => [
            'en_US' => 'Current in dest:'
        ],
        'Total final:' => [
            'en_US' => 'Final total:'
        ],
        'Atenção:' => [
            'en_US' => 'Attention:'
        ],
        'Os dados históricos serão copiados para o destino. A origem permanecerá intacta.' => [
            'en_US' => 'Historical data will be copied to destination. The source will remain intact.'
        ],
        'Informe o solicitante' => [
            'en_US' => 'Inform the requester'
        ],
        'Confirma a execução desta migração para' => [
            'en_US' => 'Confirm the execution of this migration for'
        ],
        'itens selecionados?' => [
            'en_US' => 'selected items?'
        ],
        'De:' => [
            'en_US' => 'From:'
        ],
        'Para:' => [
            'en_US' => 'To:'
        ],
        'Solicitante:' => [
            'en_US' => 'Requested by:'
        ],
        'Executando...' => [
            'en_US' => 'Executing...'
        ],
        'Migração Concluída!' => [
            'en_US' => 'Migration Completed!'
        ],
        'Detalhes:' => [
            'en_US' => 'Details:'
        ],
        'migrados' => [
            'en_US' => 'migrated'
        ],
        'existiam' => [
            'en_US' => 'existed'
        ],
        'Log ID:' => [
            'en_US' => 'Log ID:'
        ],
        'Erro na Migração' => [
            'en_US' => 'Migration Error'
        ],
        'Mapear Destino (Opcional)' => [
            'en_US' => 'Map Destination (Optional)'
        ],
        'Nenhum item' => [
            'en_US' => 'No item'
        ],
        'Calculado' => [
            'en_US' => 'Calculated'
        ],
        'Dependente' => [
            'en_US' => 'Dependent'
        ],
        'Local' => [
            'en_US' => 'Local'
        ],
        'Template' => [
            'en_US' => 'Template'
        ],
        'LLD' => [
            'en_US' => 'LLD'
        ],
        'Resumo do Lote de Migração' => [
            'en_US' => 'Batch Migration Summary'
        ],
        'Itens a serem migrados:' => [
            'en_US' => 'Items to be migrated:'
        ],
        'Registros History:' => [
            'en_US' => 'History Records:'
        ],
        'Registros Trends:' => [
            'en_US' => 'Trends Records:'
        ],
        'Total Geral:' => [
            'en_US' => 'Grand Total:'
        ],
        'registros a migrar' => [
            'en_US' => 'records to migrate'
        ],
        'DETALHES DA MIGRAÇÃO' => [
            'en_US' => 'MIGRATION DETAILS'
        ],
        'Informações Gerais' => [
            'en_US' => 'General Information'
        ],
        'Mapeamentos do Lote' => [
            'en_US' => 'Batch Mappings'
        ],
        'Tabelas Afetadas' => [
            'en_US' => 'Affected Tables'
        ],
        'TOTAL' => [
            'en_US' => 'TOTAL'
        ],
        'SUCESSO' => [
            'en_US' => 'SUCCESS'
        ],
        'ERROS' => [
            'en_US' => 'ERRORS'
        ],
        'ROLLBACKS' => [
            'en_US' => 'ROLLBACKS'
        ],
        'Filtro' => [
            'en_US' => 'Filter'
        ],
        'Data/Hora' => [
            'en_US' => 'Date/Time'
        ],
        'Solicitante' => [
            'en_US' => 'Requester'
        ],
        'Executado por' => [
            'en_US' => 'Executed by'
        ],
        'Item Origem' => [
            'en_US' => 'Source Item'
        ],
        'Item Destino' => [
            'en_US' => 'Destination Item'
        ],
        'Registros' => [
            'en_US' => 'Records'
        ],
        'Tempo' => [
            'en_US' => 'Time'
        ],
        'Ações' => [
            'en_US' => 'Actions'
        ],
        'Lote (%s itens)' => [
            'en_US' => 'Batch (%s items)'
        ],
        'Entrada de log não encontrada: ' => [
            'en_US' => 'Log entry not found: '
        ],
        'CONFIRMAR ROLLBACK' => [
            'en_US' => 'CONFIRM ROLLBACK'
        ],
        'Tem certeza que deseja reverter esta migração?' => [
            'en_US' => 'Are you sure you want to rollback this migration?'
        ],
        'Esta operação irá remover do destino os dados copiados.' => [
            'en_US' => 'This operation will remove the copied data from the destination.'
        ],
        'Erro no rollback' => [
            'en_US' => 'Rollback error'
        ],
        'Erro no rollback: ' => [
            'en_US' => 'Error in rollback: '
        ],
        'Rollback concluído com sucesso! %s registro(s) revertidos em %s segundos.' => [
            'en_US' => 'Rollback completed successfully! %s record(s) reverted in %s seconds.'
        ],
        'Somente migrações com status "success" podem ser revertidas' => [
            'en_US' => 'Only migrations with status "success" can be reverted'
        ],
        'Esta migração já foi revertida' => [
            'en_US' => 'This migration has already been rolled back'
        ],
        'Dados insuficientes no log para realizar rollback' => [
            'en_US' => 'Insufficient data in log to perform rollback'
        ],
        'Arquivo de log não encontrado' => [
            'en_US' => 'Log file not found'
        ],
        'Formato de log inválido' => [
            'en_US' => 'Invalid log format'
        ],
        'Parâmetros de entrada inválidos' => [
            'en_US' => 'Invalid input parameters'
        ],
        'Exibir Desativados' => [
            'en_US' => 'Show Disabled'
        ],
        'Itens selecionados:' => [
            'en_US' => 'Selected items:'
        ],
        'Lote com' => [
            'en_US' => 'Batch with'
        ],
        'Fechar' => [
            'en_US' => 'Close'
        ],
        'Logs de Migração' => [
            'en_US' => 'Migration Logs'
        ],
        'Logs de Migração - Erro' => [
            'en_US' => 'Migration Logs - Error'
        ],
        'Logs de Migração de Dados' => [
            'en_US' => 'Migration Data Logs'
        ],
        'Usuário / Solicitante' => [
            'en_US' => 'User / Requester'
        ],
        'Buscar por nome' => [
            'en_US' => 'Search by name'
        ],
        'Buscar por host' => [
            'en_US' => 'Search by host'
        ],
        'Todos' => [
            'en_US' => 'All'
        ],
        'Sucesso' => [
            'en_US' => 'Success'
        ],
        'Erro' => [
            'en_US' => 'Error'
        ],
        'Revertido' => [
            'en_US' => 'Rolled back'
        ],
        'Total' => [
            'en_US' => 'Total'
        ],
        'Erros' => [
            'en_US' => 'Errors'
        ],
        'Rollbacks' => [
            'en_US' => 'Rollbacks'
        ],
        'Nenhum log de migração encontrado.' => [
            'en_US' => 'No migration log found.'
        ],
        'Detalhes da Migração' => [
            'en_US' => 'Migration Details'
        ],
        'Confirmar Rollback' => [
            'en_US' => 'Confirm Rollback'
        ],
        'SIM, REVERTER MIGRAÇÃO' => [
            'en_US' => 'YES, ROLLBACK MIGRATION'
        ],
        'Detalhes' => [
            'en_US' => 'Details'
        ],
        'Rollback' => [
            'en_US' => 'Rollback'
        ],
        'Customizações' => [
            'en_US' => 'Customizations'
        ],
        'Templates' => [
            'en_US' => 'Templates'
        ],
        'ID:' => [
            'en_US' => 'ID:'
        ],
        'Data:' => [
            'en_US' => 'Date:'
        ],
        'Solicitante:' => [
            'en_US' => 'Requester:'
        ],
        'Executado por:' => [
            'en_US' => 'Executed by:'
        ],
        'Status:' => [
            'en_US' => 'Status:'
        ],
        'Tempo:' => [
            'en_US' => 'Time:'
        ],
        'Mapeamentos do Lote' => [
            'en_US' => 'Batch Mappings'
        ],
        'Item Origem' => [
            'en_US' => 'Source Item'
        ],
        'Item Destino' => [
            'en_US' => 'Destination Item'
        ],
        'Tabelas Afetadas' => [
            'en_US' => 'Affected Tables'
        ],
        'Informações de Rollback' => [
            'en_US' => 'Rollback Information'
        ],
        'Revertido em:' => [
            'en_US' => 'Rolled back at:'
        ],
        'Revertido por:' => [
            'en_US' => 'Rolled back by:'
        ],
        'Registros revertidos:' => [
            'en_US' => 'Reverted records:'
        ],
        'Host' => [
            'en_US' => 'Host'
        ],
        'Migração de Dados' => [
            'en_US' => 'Data Migration'
        ]
    ];

    /**
     * Traduz uma string / Translates a string
     *
     * @param string $key String em português (pt-BR) a ser traduzida / String in portuguese to be translated
     * @return string String traduzida ou a original se não encontrada / Translated string or original if not found
     */
    public static function t(string $key): string {
        // Verifica o idioma do usuário atual do Zabbix / Checks the current Zabbix user's language
        $lang = CWebUser::$data['lang'] ?? 'pt_BR';

        // Se o idioma for português, retorna a chave original (que já é pt-BR)
        // If language is portuguese, returns original key (which is pt-BR)
        if (str_starts_with($lang, 'pt_')) {
            return $key;
        }

        // Caso contrário, tenta encontrar a tradução em inglês
        // Otherwise, tries to find english translation
        if (isset(self::$dictionary[$key]['en_US'])) {
            return self::$dictionary[$key]['en_US'];
        }

        // Se não encontrar, retorna a original
        // If not found, returns original
        return $key;
    }
}
