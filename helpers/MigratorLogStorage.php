<?php declare(strict_types=1);

namespace Modules\ItemDataMigrator\Helpers;

/**
 * Classe auxiliar para gerenciar a gravação e leitura segura dos logs
 * de migração que ficam armazenados em formato JSON.
 *
 * Helper class to manage secure read/write operations of migration logs
 * stored in JSON format.
 */
class MigratorLogStorage {

    /**
     * Obter o caminho completo do arquivo de log.
     * Get the full path to the log file.
     */
    private static function getLogPath(): string {
        $config_file = dirname(__DIR__) . '/conf/config.json';
        $config = [];
        if (file_exists($config_file)) {
            $config = json_decode(file_get_contents($config_file), true) ?: [];
        }
        return dirname(__DIR__) . '/' . ($config['log_file'] ?? 'logs/migrations.json');
    }

    /**
     * Retorna todos os logs parseados em um array.
     * Suprime erros nativos para não quebrar o layout SPA caso haja falhas de permissão.
     *
     * Returns all parsed logs in an array.
     * Suppresses native errors to avoid breaking the SPA layout if permission failures occur.
     *
     * @return array Array contendo os logs / Array containing logs
     */
    public static function getAll(): array {
        $log_path = self::getLogPath();

        if (!file_exists($log_path) || !is_readable($log_path)) {
            return [];
        }

        $content = @file_get_contents($log_path);
        if ($content === false) {
            return [];
        }

        $logs = json_decode($content, true);
        return is_array($logs) ? $logs : [];
    }

    /**
     * Adiciona um novo registro de log no início do arquivo JSON.
     * Cria a pasta logs/ automaticamente caso não exista.
     *
     * Adds a new log record to the beginning of the JSON file.
     * Automatically creates the logs/ folder if it doesn't exist.
     *
     * @param array $log_entry Dados do log a serem salvos / Log data to be saved
     * @return bool Retorna true se salvou com sucesso / Returns true if successfully saved
     */
    public static function create(array $log_entry): bool {
        $log_path = self::getLogPath();
        $log_dir = dirname($log_path);

        // Garante que a pasta de logs existe, com permissões de gravação
        // Ensures log folder exists, with write permissions
        if (!is_dir($log_dir)) {
            if (!@mkdir($log_dir, 0775, true)) {
                return false;
            }
        }

        $logs = self::getAll();
        
        // Insere o novo registro na primeira posição do array (mais recentes primeiro)
        // Inserts new record in the first position (newest first)
        array_unshift($logs, $log_entry);

        // Transforma o array novamente em JSON de forma legível e sem alterar acentuação
        // Encodes the array back to JSON formatted beautifully, maintaining accents
        $json = json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }

        return file_put_contents($log_path, $json) !== false;
    }
}
