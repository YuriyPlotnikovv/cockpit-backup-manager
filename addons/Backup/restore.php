<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(0);
ignore_user_abort(true);
session_start();

$GLOBALS['LOCALES_RU'] = [
        'Cockpit CMS Restore' => 'Восстановление Cockpit CMS',
        'Item not found, assuming deleted: %s' => 'Элемент не найден, считается удаленным: %s',
        'Deleting file: %s' => 'Удаление файла: %s',
        'Failed to delete file "%s". PHP Error: %s' => 'Не удалось удалить файл "%s". Ошибка PHP: %s',
        'File deleted: %s' => 'Файл удален: %s',
        'Link deleted: %s' => 'Ссылка удалена: %s',
        'Failed to delete link "%s". PHP Error: %s' => 'Не удалось удалить ссылку "%s". Ошибка PHP: %s',
        'Error: Failed to create runtime directory "%s" after restore.' => 'Ошибка: Не удалось создать служебную директорию "%s" после восстановления.',
        'Attempting to delete directory: %s' => 'Попытка удаления директории: %s',
        'Failed to delete root directory "%s". PHP Error: %s' => 'Не удалось удалить корневую директорию "%s". Ошибка PHP: %s',
        'Directory deleted: %s' => 'Директория удалена: %s',
        'Directory kept, it holds protected items: %s' => 'Директория сохранена, в ней остаются защищённые элементы: %s',
        'Error during recursive directory deletion of "%s": %s' => 'Ошибка при рекурсивном удалении директории "%s": %s',
        'Cannot delete item "%s": neither a file nor a directory.' => 'Невозможно удалить элемент "%s": ни файл, ни директория.',
        'Error: Failed to copy file from "%s" to "%s". PHP Error: %s' => 'Ошибка: Не удалось скопировать файл из "%s" в "%s". Ошибка PHP: %s',
        'Error: Failed to create directory "%s" for copying.' => 'Ошибка: Не удалось создать директорию "%s" для копирования.',
        'Warning: Source \'%s\' is neither a file nor a directory. Skipping.' => 'Предупреждение: Источник \'%s\' не является ни файлом, ни директорией. Пропускается.',
        'Warning: Backup directory \'%s\' not found. Cannot scan for backups.' => 'Предупреждение: Директория резервных копий \'%s\' не найдена. Невозможно сканировать на наличие резервных копий.',
        'Backup archive not found: \'%s\'.' => 'Архив резервной копии не найден: \'%s\'.',
        'Failed to create temporary directory for manifest extraction.' => 'Не удалось создать временную директорию для извлечения манифеста.',
        'Extracting manifest from \'%s\' to \'%s\'.' => 'Извлечение манифеста из \'%s\' в \'%s\'.',
        'Manifest file not found in the archive after extraction.' => 'Файл манифеста не найден в архиве после извлечения.',
        'Manifest extracted and parsed successfully.' => 'Манифест успешно извлечен и разобран.',
        'The backup manifest lists unknown parts: %s' => 'В манифесте резервной копии указаны неизвестные части: %s',
        'Error reading manifest from archive: %s' => 'Ошибка чтения манифеста из архива: %s',
        'Cleaning up temporary manifest directory: %s' => 'Очистка временной директории манифеста: %s',
        'Restore Confirmation' => 'Подтверждение восстановления',
        'WARNING!' => 'ВНИМАНИЕ!',
        'You are about to restore your site from backup' => 'Вы собираетесь восстановить ваш сайт из резервной копии',
        'This action <strong>will overwrite all current files and database</strong> on your server.' => 'Это действие <strong>перезапишет все текущие файлы и базу данных</strong> на вашем сервере.',
        'It <strong>cannot be undone</strong>. Ensure you have backed up the current state of your site if necessary.' => 'Это <strong>нельзя отменить</strong>. Убедитесь, что вы сделали резервную копию текущего состояния вашего сайта, если это необходимо.',
        'Backup Details:' => 'Детали резервной копии:',
        'Filename:' => 'Имя файла:',
        'Cockpit Version:' => 'Версия Cockpit:',
        'Creation Date:' => 'Дата создания:',
        'DB Type:' => 'Тип БД:',
        'DB Name (MongoDB):' => 'Имя БД (MongoDB):',
        'DB DSN:' => 'DSN БД:',
        'password is masked' => 'пароль скрыт',
        'Keeping the current permissions of %s.' => 'Права доступа %s оставлены без изменений.',
        'MongoDB connection string (the password is not stored in the backup, replace *** with the password):' => 'Строка подключения MongoDB (пароль не хранится в резервной копии, замените *** на пароль):',
        'Error: The MongoDB connection string is required for the restore: the backup does not store the database password. Enter the connection string with the password.' => 'Ошибка: Для восстановления нужна строка подключения MongoDB: резервная копия не хранит пароль базы данных. Введите строку подключения с паролем.',
        'Path to Cockpit CMS installation (where index.php is):' => 'Путь к установке Cockpit CMS (где находится index.php):',
        'Path to Mongolite data folder (e.g., /cockpit/storage/data):' => 'Путь к папке данных Mongolite (например, /cockpit/storage/data):',
        'Start Restoration' => 'Начать восстановление',
        'Cancel' => 'Отмена',
        'Restoration Complete' => 'Восстановление завершено',
        'Restoration Log:' => 'Журнал восстановления:',
        'Start Over' => 'Начать сначала',
        'PHP Phar extension is not enabled. It is required for backup/restore operations.' => 'Расширение PHP Phar не включено. Оно необходимо для операций резервного копирования/восстановления.',
        'shell_exec function is disabled. MongoDB restoration will not be possible.' => 'Функция shell_exec отключена. Восстановление MongoDB будет невозможно.',
        '\'mongorestore\' utility not found in PATH. MongoDB restoration will not be possible.' => 'Утилита \'mongorestore\' не найдена в PATH. Восстановление MongoDB будет невозможно.',
        'Error: proc_open function is disabled. MongoDB restoration not possible.' => 'Ошибка: Функция proc_open отключена. Восстановление MongoDB будет невозможно.',
        "No backup files (.tar.gz) found in '%s'. Please place a backup file in this directory." => "Файлы резервных копий (.tar.gz) не найдены в '%s'. Пожалуйста, поместите файл резервной копии в эту директорию.",
        'Invalid backup filename specified.' => 'Указано неверное имя файла резервной копии.',
        'Internal Error: Chosen backup data could not be resolved, despite backups being found.' => 'Внутренняя ошибка: Выбранные данные резервной копии не удалось разрешить, несмотря на то, что резервные копии были найдены.',
        "Security Error: Resolved backup file '%s' is not within the expected backup directory '%s'." => "Ошибка безопасности: Разрешенный файл резервной копии '%s' не находится в ожидаемой директории резервных копий '%s'.",
        "Resolved backup file '%s' does not exist or is not a file. This indicates a filesystem issue or incorrect path resolving." => "Разрешенный файл резервной копии '%s' не существует или не является файлом. Это указывает на проблему файловой системы или неверное разрешение пути.",
        'Cockpit CMS installation path cannot be empty.' => 'Путь установки Cockpit CMS не может быть пустым.',
        "Invalid or unsafe Cockpit CMS installation path: '%s'. Path must be absolute and within the script's directory '%s'. Check for traversal attempts or non-existent parent directories." => "Неверный или небезопасный путь установки Cockpit CMS: '%s'. Путь должен быть абсолютным и находиться в директории скрипта '%s'. Проверьте попытки обхода или несуществующие родительские директории.",
        "Invalid or unsafe Mongolite data path: '%s'. Path must be absolute and within the Cockpit CMS installation path '%s'. Check for traversal attempts or non-existent parent directories." => "Неверный или небезопасный путь к данным Mongolite: '%s'. Путь должен быть абсолютным и находиться в пути установки Cockpit CMS '%s'. Проверьте попытки обхода или несуществующие родительские директории.",
        '--- Starting restoration process ---' => '--- Начало процесса восстановления ---',
        'Selected backup: %s' => 'Выбранная резервная копия: %s',
        'Backup source path: %s' => 'Исходный путь резервной копии: %s',
        'Cockpit CMS installation path: %s' => 'Путь установки Cockpit CMS: %s',
        'Mongolite data path: %s' => 'Путь к данным Mongolite: %s',
        'Extracting backup to temporary directory: %s' => 'Извлечение резервной копии во временную директорию: %s',
        'Failed to create temporary extraction directory "%s".' => 'Не удалось создать временную директорию для извлечения "%s".',
        'Backup extracted successfully.' => 'Резервная копия успешно извлечена.',
        'Error extracting backup: %s' => 'Ошибка извлечения резервной копии: %s',
        'Backup manifest loaded from backup file.' => 'Манифест резервной копии загружен из файла.',
        '--- Restoring Files ---' => '--- Восстановление файлов ---',
        "Database dump file '%s' not found in backup at '%s'." => "Файл дампа базы данных '%s' не найден в резервной копии по адресу '%s'.",
        'Copying database dump: %s to %s' => 'Копирование дампа базы данных: %s в %s',
        'Mongolite database restored.' => 'База данных Mongolite восстановлена.',
        'Copying the backup archive to a temporary directory before restoring: %s' => 'Копирование архива резервной копии во временную директорию перед восстановлением: %s',
        'Failed to copy the backup archive to the temporary directory "%s".' => 'Не удалось скопировать архив резервной копии во временную директорию "%s".',
        'Skipping protected path: %s' => 'Пропускается защищённый путь: %s',
        'Error: Failed to start "%s".' => 'Ошибка: не удалось запустить "%s".',
        'Failed to create temporary files for the external tool output.' => 'Не удалось создать временные файлы для вывода внешней утилиты.',
        'Restoring Cockpit CMS files to: %s' => 'Восстановление файлов Cockpit CMS в: %s',
        'Warning: Cockpit CMS files directory not found in backup (expected: %s). Skipping Cockpit file restoration.' => 'Предупреждение: Директория файлов Cockpit CMS не найдена в резервной копии (ожидалось: %s). Пропускается восстановление файлов Cockpit.',
        'Restoring project root files to: %s' => 'Восстановление файлов корня проекта в: %s',
        'File restoration complete.' => 'Восстановление файлов завершено.',
        "\n--- Restoring Database ---" => "\n--- Восстановление базы данных ---",
        'Mongolite database restoration is implicitly handled by "Core" files restoration. No separate database dump restore needed.' => 'Восстановление базы данных Mongolite неявно обрабатывается при восстановлении файлов "Ядра". Отдельное восстановление дампа базы данных не требуется.',
        'Failed to ensure Mongolite data directory exists at \'%s\'.' => 'Не удалось убедиться в существовании директории данных Mongolite по адресу \'%s\'.',
        'Error: shell_exec function is disabled. MongoDB restoration not possible.' => 'Ошибка: Функция shell_exec отключена. Восстановление MongoDB будет невозможно.',
        "Error: 'mongorestore' utility not found. MongoDB restoration not possible." => "Ошибка: Утилита 'mongorestore' не найдена. Восстановление MongoDB будет невозможно.",
        "MongoDB archive file not found in backup at '%s'. Skipping database restoration." => "Ошибка: Архивный файл MongoDB не найден в резервной копии по адресу '%s'. Пропускается восстановление базы данных.",
        'Database DSN or name is missing. Cannot restore MongoDB.' => 'Ошибка: Отсутствует DSN или имя базы данных. Невозможно восстановить MongoDB.',
        'Restoring MongoDB database.' => 'Восстановление базы данных MongoDB.',
        '  Database DSN: %s' => '  DSN базы данных: %s',
        '  Database Name: %s' => '  Имя базы данных: %s',
        '  Archive: %s' => '  Архив: %s',
        'Executing command: %s' => 'Выполнение команды: %s',
        "MongoDB restoration output:\n%s" => "Вывод восстановления MongoDB:\n%s",
        'Error: MongoDB restoration failed (exit code %s). Check the output above and ensure mongorestore utility is installed and accessible.' => 'Ошибка: Восстановление MongoDB завершилось сбоем (код выхода %s). Проверьте вывод выше и убедитесь, что утилита mongorestore установлена и доступна.',
        'MongoDB database restored.' => 'База данных MongoDB восстановлена.',
        'Warning: Unsupported database type \'%s\' found in manifest. Skipping database restoration.' => 'Предупреждение: Неподдерживаемый тип базы данных \'%s\' найден в манифесте. Пропускается восстановление базы данных.',
        "\n--- Cleanup ---" => "\n--- Очистка ---",
        'Removing temporary extraction directory: %s' => 'Удаление временной директории извлечения: %s',
        'Clearing Cockpit CMS cache at \'%s\'...' => 'Очистка кэша Cockpit CMS по адресу \'%s\'...',
        'Warning: Failed to recreate Cockpit CMS cache directory: \'%s\'.' => 'Предупреждение: Не удалось воссоздать директорию кэша Cockpit CMS: \'%s\'.',
        'Cockpit CMS cache cleared.' => 'Кэш Cockpit CMS очищен.',
        "\n--- Restoration Complete ---" => "\n--- Восстановление завершено ---",
        '--- Starting post-restoration cleanup ---' => '--- Начало очистки после восстановления ---',
        'Final cleanup: removing temporary extraction directory: %s' => 'Окончательная очистка: удаление временной директории извлечения: %s',
        'CRITICAL ERROR: %s' => 'КРИТИЧЕСКАЯ ОШИБКА: %s',
        'Restoration failed: %s' => 'Восстановление завершилось сбоем: %s',
        'Site restored successfully!' => 'Сайт успешно восстановлен!',
        'An unexpected error occurred during page setup or no action was taken. This might indicate that no backup was found or a critical error prevented rendering.' => 'Произошла непредвиденная ошибка при настройке страницы или не было предпринято никаких действий. Это может указывать на то, что резервная копия не найдена или критическая ошибка предотвратила рендеринг.',
        'Unknown error' => 'Неизвестная ошибка',
        'Internal Error: Script directory path \'%s\' is not resolvable.' => 'Внутренняя ошибка: Путь к директории скрипта \'%s\' неразрешим.',
        'Cockpit CMS installation path \'%s\' does not exist yet. Will attempt to create it.' => 'Путь установки Cockpit CMS \'%s\' еще не существует. Будет предпринята попытка его создания.',
        'Mongolite data path \'%s\' does not exist yet. Will attempt to create it.' => 'Путь к данным Mongolite \'%s\' еще не существует. Будет предпринята попытка его создания.',
        'Invalid or unsafe Cockpit CMS installation path: \'%s\'. Path must be absolute and within the script\'s directory \'%s\'. Check for traversal attempts or non-existent parent directories.' => 'Неверный или небезопасный путь установки Cockpit CMS: \'%s\'. Путь должен быть абсолютным и находиться в директории скрипта \'%s\'. Проверьте попытки обхода или несуществующие родительские директории.',
        'Invalid or unsafe Mongolite data path: \'%s\'. Path must be absolute and within the Cockpit CMS installation path \'%s\'. Check for traversal attempts or non-existent parent directories.' => 'Неверный или небезопасный путь к данным Mongolite: \'%s\'. Путь должен быть абсолютным и находиться в пути установки Cockpit CMS \'%s\'. Проверьте попытки обхода или несуществующие родительские директории.',
        'Setting appropriate file permissions for %s...' => 'Установка соответствующих прав доступа для %s...',
        'Failed to set permissions for %s. PHP Error: %s' => 'Не удалось установить права для %s. Ошибка PHP: %s',
        'Permissions set for %s.' => 'Права установлены для %s.',
        'Warning: Path not found for permission setting: %s. Skipping.' => 'Предупреждение: Путь не найден для установки прав: %s. Пропускается.',
        'Warning: Skipping inaccessible item for permission setting: %s.' => 'Предупреждение: Пропускается недоступный элемент для установки прав: %s.',
        'Failed to set permissions for directory %s. PHP Error: %s' => 'Не удалось установить права для директории %s. Ошибка PHP: %s',
        'Failed to set permissions for file %s. PHP Error: %s' => 'Не удалось установить права для файла %s. Ошибка PHP: %s',
        'Failed to set permissions for root directory %s. PHP Error: %s' => 'Не удалось установить права для корневой директории %s. Ошибка PHP: %s',
        'Error setting permissions for %s: %s' => 'Ошибка установки прав для %s: %s',
        'Error: Failed to create Cockpit CMS installation directory "%s".' => 'Ошибка: Не удалось создать директорию установки Cockpit CMS "%s".',
        'Restoring project file/directory: %s to %s' => 'Восстановление файла/директории проекта: %s в %s',
        'Attempting to delete backup file: %s' => 'Попытка удаления файла резервной копии: %s',
        'Backup file %s deleted successfully.' => 'Файл резервной копии %s успешно удален.',
        'Warning: Failed to delete backup file %s. Error: %s' => 'Предупреждение: Не удалось удалить файл резервной копии %s. Ошибка: %s',
        'Attempting to delete restore script: %s' => 'Попытка удаления скрипта восстановления: %s',
        'Restore script %s deleted successfully. Redirecting to Cockpit admin...' => 'Скрипт восстановления %s успешно удален. Перенаправление на страницу администрирования Cockpit...',
        'CRITICAL WARNING: Failed to delete restore script %s. Error: %s. You MUST delete this file manually!' => 'КРИТИЧЕСКОЕ ПРЕДУПРЕЖДЕНИЕ: Не удалось удалить скрипт восстановления %s. Ошибка: %s. Вы ДОЛЖНЫ удалить этот файл вручную!',
        'Failed to delete restore script %s. You MUST delete this file manually!' => 'Не удалось удалить скрипт восстановления %s. Вы ДОЛЖНЫ удалить этот файл вручную!',
        'Restoration Failed' => 'Восстановление завершилось сбоем',
        'Be sure to delete the script "restore.php" from the server after the recovery is completed.' => 'Обязательно удалите скрипт "restore.php" с сервера после завершения восстановления.',
        'Finish' => 'Завершить',
        'Are you sure you want to delete the backup file and this restore script? This action cannot be undone!' => 'Вы уверены, что хотите удалить файл резервной копии и этот скрипт восстановления? Это действие необратимо!',
        'Invalid or missing security token. Please go back and retry.' => 'Неверный или отсутствующий токен безопасности. Пожалуйста, вернитесь назад и повторите попытку.',
        'Files restored successfully, but database restoration failed. Check the restoration log above.' => 'Файлы успешно восстановлены, но восстановление базы данных завершилось сбоем. Подробности смотрите в журнале восстановления выше.',
        'Restoration Completed With Warnings' => 'Восстановление завершено с предупреждениями',
        'Cleanup warning: failed to remove temporary directory: %s' => 'Предупреждение при очистке: не удалось удалить временную директорию: %s',
        'Staging directory for the restore: %s' => 'Рабочая директория восстановления: %s',
        'Failed to create staging directory "%s" next to the Cockpit installation.' => 'Не удалось создать рабочую директорию "%s" рядом с установкой Cockpit.',
        'Moving the current files aside instead of deleting them: they go back if anything fails.' => 'Текущие файлы не удаляются, а переносятся в рабочую директорию: при любой ошибке они возвращаются на место.',
        'Moving aside: %s' => 'Перенос текущего файла: %s',
        'Failed to move "%s" aside. The file is probably in use by another process (a running queue worker): stop it and retry.' => 'Не удалось перенести "%s". Вероятно, файл занят другим процессом (запущенным воркером очереди): остановите его и повторите попытку.',
        'Rolling back: the previous files go back.' => 'Откат: возврат предыдущих файлов на место.',
        'Rollback failed: %s. The previous files are kept in "%s".' => 'Откат не удался: %s. Предыдущие файлы сохранены в "%s".',
        'Rollback complete: the previous state is back.' => 'Откат выполнен: предыдущее состояние возвращено.',
        'Removing the previous files: %s' => 'Удаление предыдущих файлов: %s',
        'Warning: some previous files could not be removed, they stay in "%s": %s' => 'Предупреждение: часть предыдущих файлов удалить не удалось, они остаются в "%s": %s',
        'The backup module keeps its queue and run records in the database: the jobs of the backup moment must not run again after the restore.' => 'Модуль резервного копирования хранит очередь и записи запусков в базе: задания момента резервной копии не должны выполниться повторно после восстановления.',
        'Cancelling backup module jobs restored with the database.' => 'Отмена заданий модуля резервного копирования, восстановленных вместе с базой.',
        'Removed %s queue job(s), interrupted %s run record(s).' => 'Удалено заданий очереди: %s, прервано записей запусков: %s.',
        'Warning: the backup module queue was not cleaned up: %s' => 'Предупреждение: очередь модуля резервного копирования не очищена: %s',
        'The database may be partly restored: check it before using the site.' => 'База данных могла быть восстановлена частично: проверьте её перед использованием сайта.',
];
$GLOBALS['CURRENT_LANG'] = 'en';

$acceptedLanguages = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en';
$preferredLanguages = explode(',', $acceptedLanguages);

function loadLocales($lang): bool
{
    if ($lang === 'ru' && isset($GLOBALS['LOCALES_RU'])) {
        $GLOBALS['LOCALE'] = $GLOBALS['LOCALES_RU'];
        return true;
    }
    return false;
}

function loc($key, $args = [])
{
    $translated = $GLOBALS['LOCALE'][$key] ?? $key;
    if (!empty($args)) {
        return sprintf($translated, ...$args);
    }
    return $translated;
}

function accumulateMessage($message, $type = 'info'): void
{
    global $outputBoxContentAccumulated;
    $outputBoxContentAccumulated .= "<div class='message $type'>" . nl2br(htmlspecialchars($message)) . "</div>\n";
}

function recursiveDelete($path, array $protectedPaths = []): bool
{
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

    if ($protectedPaths !== [] && isProtectedPath($path, $protectedPaths)) {
        accumulateMessage(loc('Skipping protected path: %s', [$path]), 'info');
        return true;
    }

    if (!file_exists($path)) {
        accumulateMessage(loc('Item not found, assuming deleted: %s', [$path]), 'info');
        return true;
    }
    if (isLinkItem($path, realpath($path))) {
        deleteLink($path);
        accumulateMessage(loc('Link deleted: %s', [$path]), 'success');
        return true;
    }
    if (is_file($path)) {
        accumulateMessage(loc('Deleting file: %s', [$path]), 'info');
        if (!@unlink($path)) {
            $error = error_get_last();
            throw new RuntimeException(sprintf(loc('Failed to delete file "%s". PHP Error: %s'), $path, $error['message'] ?? loc('Unknown error')));
        }
        accumulateMessage(loc('File deleted: %s', [$path]), 'success');
        return true;
    }
    if (is_dir($path)) {
        accumulateMessage(loc('Attempting to delete directory: %s', [$path]), 'info');
        try {
            foreach (new DirectoryIterator($path) as $item) {
                if (!$item->isDot()) {
                    recursiveDelete($item->getPathname(), $protectedPaths);
                }
            }
            if (count(scandir($path)) > 2) {
                accumulateMessage(loc('Directory kept, it holds protected items: %s', [$path]), 'info');
                return true;
            }
            if (!@rmdir($path)) {
                $error = error_get_last();
                throw new RuntimeException(sprintf(loc('Failed to delete root directory "%s". PHP Error: %s'), $path, $error['message'] ?? loc('Unknown error')));
            }
            accumulateMessage(loc('Directory deleted: %s', [$path]), 'success');
            return true;
        } catch (Exception $e) {
            throw new RuntimeException(sprintf(loc('Error during recursive directory deletion of "%s": %s'), $path, $e->getMessage()));
        }
    }
    throw new RuntimeException(sprintf(loc('Cannot delete item "%s": neither a file nor a directory.'), $path));
}

function scanForBackups($directory): array
{
    $directory = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $directory);
    $backups = [];
    if (!is_dir($directory)) {
        accumulateMessage(loc("Warning: Backup directory '%s' not found. Cannot scan for backups.", [$directory]), 'warning');
        return $backups;
    }
    $files = new DirectoryIterator($directory);
    foreach ($files as $file) {
        if ($file->isFile() && preg_match('/\.tar\.gz$/', $file->getFilename())) {
            $backups[] = [
                    'path' => $file->getPathname(),
                    'filename' => $file->getFilename(),
                    'mtime' => $file->getMTime(),
                    'size' => $file->getSize(),
            ];
        }
    }
    usort($backups, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return $backups;
}

function readDataFromArchive($archivePath)
{
    $archivePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $archivePath);
    if (!file_exists($archivePath)) {
        throw new RuntimeException(loc("Backup archive not found: '%s'.", [$archivePath]));
    }
    $tempManifestDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cockpit_manifest_extract_' . uniqid('', true);
    if (!mkdir($tempManifestDir, 0755, true) && !is_dir($tempManifestDir)) {
        throw new RuntimeException(loc('Failed to create temporary directory for manifest extraction.'));
    }
    accumulateMessage(loc("Extracting manifest from '%s' to '%s'.", [$archivePath, $tempManifestDir]));
    try {
        $phar = new PharData($archivePath);
        $phar->extractTo($tempManifestDir, 'backup_manifest.json', true);
        $manifestFilePath = $tempManifestDir . DIRECTORY_SEPARATOR . 'backup_manifest.json';
        if (!file_exists($manifestFilePath)) {
            throw new Exception(loc('Manifest file not found in the archive after extraction.'));
        }
        $manifest = json_decode(file_get_contents($manifestFilePath), true, 512, JSON_THROW_ON_ERROR);
        $parts = $manifest['parts'] ?? null;
        if (
                !is_array($parts)
                || $parts === []
                || array_diff($parts, ['cockpit', 'site', 'database']) !== []
                || !is_string($manifest['paths']['database_dump_relative_path'] ?? null)
        ) {
            throw new Exception(loc('The backup manifest lists unknown parts: %s', [is_array($parts) ? implode(', ', $parts) : gettype($parts)]));
        }
        accumulateMessage(loc('Manifest extracted and parsed successfully.'), 'success');
        return $manifest;
    } catch (Exception $e) {
        throw new RuntimeException(loc('Error reading manifest from archive: %s', [$e->getMessage()]));
    } finally {
        if (is_dir($tempManifestDir)) {
            accumulateMessage(loc('Cleaning up temporary manifest directory: %s', [$tempManifestDir]), 'info');
            try {
                recursiveDelete($tempManifestDir);
            } catch (Exception $e) {
                accumulateMessage(loc('Cleanup warning: failed to remove temporary directory: %s', [$e->getMessage()]), 'warning');
            }
        }
    }
}

function renderHtmlPage($title, $bodyContent): bool|string
{
    ob_start(); ?>
    <!DOCTYPE html>
    <html lang="<?= htmlspecialchars($GLOBALS['CURRENT_LANG']) ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?> | Cockpit CMS Restore Tool</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                margin: 0;
                padding: 20px;
                background-color: #f0f2f5;
                color: #333;
                line-height: 1.6;
            }

            .container {
                max-width: 900px;
                margin: 20px auto;
                background-color: #ffffff;
                padding: 30px;
                border-radius: 10px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            }

            h1, h2 {
                color: #2c3e50;
                border-bottom: 1px solid #e0e0e0;
                padding-bottom: 15px;
                margin-bottom: 25px;
                font-size: 24px;
                font-weight: 600;
            }

            h2 {
                font-size: 20px;
                margin-top: 30px;
            }

            .warning {
                color: #8a6d3b;
                background-color: #fcf8e3;
                border: 1px solid #faebcc;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 14px;
                line-height: 1.5;
            }

            .error {
                color: #a94442;
                background-color: #f2dede;
                border: 1px solid #ebccd1;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 14px;
                line-height: 1.5;
            }

            .success {
                color: #3c763d;
                background-color: #dff0d8;
                border: 1px solid #d6e9c6;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 14px;
                line-height: 1.5;
            }

            .info {
                color: #31708f;
                background-color: #d9edf7;
                border: 1px solid #bce8f1;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 14px;
                line-height: 1.5;
            }

            .message strong {
                font-weight: 700;
            }

            .form-group {
                margin-bottom: 20px;
            }

            label {
                display: block;
                margin-bottom: 8px;
                font-weight: 600;
                color: #555;
            }

            input[type="text"], input[type="password"], select, input[type="file"] {
                width: 100%;
                padding: 12px;
                border: 1px solid #ccc;
                border-radius: 6px;
                box-sizing: border-box;
                font-size: 16px;
                transition: border-color 0.2s;
            }

            input[type="text"]:focus, input[type="password"]:focus, select:focus, input[type="file"]:focus {
                border-color: #007bff;
                outline: none;
                box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
            }

            button {
                background-color: #007bff;
                color: white;
                padding: 12px 25px;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                font-size: 16px;
                font-weight: 600;
                transition: background-color 0.2s;
            }

            button:hover {
                background-color: #0056b3;
            }

            button:disabled {
                background-color: #cccccc;
                cursor: not-allowed;
            }

            .button-danger {
                background-color: #dc3545;
            }

            .button-danger:hover {
                background-color: #c82333;
            }

            .output-box {
                background-color: #f8f8f8;
                border: 1px solid #e7e7e7;
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 8px;
                max-height: 350px;
                overflow-y: auto;
                overflow-x: hidden;
                white-space: pre-wrap;
                font-family: 'Roboto Mono', monospace;
                font-size: 13px;
                margin-top: 25px;
                line-height: 1.4;
                color: #444;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }

            th, td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
            }

            th {
                background-color: #f2f2f2;
                font-weight: 600;
            }

            tr:nth-child(even) {
                background-color: #f9f9f9;
            }

            tr:hover {
                background-color: #f0f0f0;
            }

            .text-center {
                text-align: center;
            }

            .actions a {
                margin-right: 10px;
                color: #007bff;
                text-decoration: none;
            }

            .actions a:hover {
                text-decoration: underline;
            }

            .back-link {
                display: inline-block;
                margin-top: 20px;
                color: #007bff;
                text-decoration: none;
            }

            .back-link:hover {
                text-decoration: underline;
            }
        </style>
    </head>
    <body>
    <div class="container">
        <?= $bodyContent ?>
    </div>
    </body>
    </html>
    <?php return ob_get_clean();
}

function renderConfirmRestore($backupFilename, $manifest, $warnings = []): bool|string
{
    ob_start();
    $displayDsn = maskDsnPassword((string)($manifest['database']['dsn'] ?? 'N/A'));
    $defaultCockpitPath = __DIR__ . DIRECTORY_SEPARATOR . 'cockpit';
    $defaultMongoliteDataPath = $defaultCockpitPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'data';
    ?>
    <h1><?= loc('Restore Confirmation') ?></h1>
    <div class="warning">
        <strong><?= loc('WARNING!') ?></strong> <?= loc('You are about to restore your site from backup') ?>
        "
        <strong><?= htmlspecialchars($backupFilename) ?></strong>
        ".
        <br><?= loc('This action <strong>will overwrite all current files and database</strong> on your server.') ?>
        <br><?= loc('It <strong>cannot be undone</strong>. Ensure you have backed up the current state of your site if necessary.') ?>
    </div>
    <?php if (!empty($warnings)): ?>
    <?php foreach ($warnings as $warn): ?>
        <div class="message warning"><?= htmlspecialchars($warn) ?></div>
    <?php endforeach; ?>
<?php endif; ?>
    <h3><?= loc('Backup Details:') ?></h3>
    <ul>
        <li>
            <strong><?= loc('Filename:') ?></strong> <?= htmlspecialchars($backupFilename) ?></li>
        <li>
            <strong><?= loc('Cockpit Version:') ?></strong> <?= htmlspecialchars($manifest['cockpit_version'] ?? 'N/A') ?>
        </li>
        <li>
            <strong><?= loc('Creation Date:') ?></strong> <?= date('Y-m-d H:i:s', $manifest['timestamp'] ?? time()) ?>
        </li>
        <li>
            <strong><?= loc('DB Type:') ?></strong> <?= htmlspecialchars($manifest['database']['type'] ?? 'N/A') ?></li>
        <li>
            <strong><?= loc('DB Name (MongoDB):') ?></strong> <?= htmlspecialchars($manifest['database']['db_name'] ?? 'N/A') ?>
        </li>
        <li>
            <strong><?= loc('DB DSN:') ?></strong>
            <code><?= htmlspecialchars($displayDsn) ?></code>
            <span
                    style="font-size:0.8em;color:#888;">(<?= loc('password is masked') ?>)</span>
        </li>
    </ul>
    <form method="POST" action="?state=perform_restore&backup=<?= urlencode($backupFilename) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['cockpit_restore_csrf'] ?? '') ?>">
        <div class="form-group">
            <label for="cockpit_path"><?= loc('Path to Cockpit CMS installation (where index.php is):') ?></label>
            <input type="text" id="cockpit_path" name="cockpit_path"
                   value="<?= htmlspecialchars($defaultCockpitPath) ?>" required>
        </div>
        <?php if (($manifest['database']['type'] ?? null) === 'mongolite'): ?>
            <div class="form-group">
                <label
                        for="mongolite_data_path"><?= loc('Path to Mongolite data folder (e.g., /cockpit/storage/data):') ?></label>
                <input type="text" id="mongolite_data_path" name="mongolite_data_path"
                       value="<?= htmlspecialchars($defaultMongoliteDataPath) ?>"
                       required>
            </div>
        <?php elseif (($manifest['database']['type'] ?? null) === 'mongodb'): ?>
            <div class="form-group">
                <label
                        for="mongodb_dsn"><?= loc('MongoDB connection string (the password is not stored in the backup, replace *** with the password):') ?></label>
                <input type="text" id="mongodb_dsn" name="mongodb_dsn" autocomplete="off"
                       value="<?= htmlspecialchars($displayDsn === 'N/A' ? 'mongodb://localhost:27017' : $displayDsn) ?>"
                       required>
            </div>
        <?php endif; ?>
        <button type="submit" class="button-danger" name="action"
                value="restore_confirm"><?= loc('Start Restoration') ?></button>
        <a href="?" class="back-link"><?= loc('Cancel') ?></a>
    </form>
    <?php return ob_get_clean();
}

function renderFinalStatus($message, $type = 'success', $outputContent = '', $backupFilePath = null, $title = null): bool|string
{
    global $finalPageTitle;
    $h1 = $title ?? ($type === 'error' ? loc('Restoration Failed') : loc('Restoration Complete'));
    $finalPageTitle = $h1;
    ob_start(); ?>
    <h1><?= $h1 ?></h1>
    <div class="message <?= htmlspecialchars($type) ?>"><?= nl2br(htmlspecialchars($message)) ?></div>
    <?php if ($outputContent): ?>
    <h2><?= loc('Restoration Log:') ?></h2>
    <div class="output-box" id="restore-output">
        <?= $outputContent ?>
    </div>
<?php endif; ?>
    <div class="warning">
        <strong><?= loc('Be sure to delete the script "restore.php" from the server after the recovery is completed.') ?></strong>
    </div>
    <div style="margin-top: 20px;">
        <a href="?" class="back-link"><?= loc('Start Over') ?></a>
        <?php if ($backupFilePath && file_exists($backupFilePath)): ?>
            <form method="POST" action="?state=delete_files&backup=<?= urlencode(basename($backupFilePath)) ?>"
                  style="display:inline-block; margin-left: 20px;">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['cockpit_restore_csrf'] ?? '') ?>">
                <button type="submit" class="button-danger"
                        onclick="return confirm('<?= loc('Are you sure you want to delete the backup file and this restore script? This action cannot be undone!') ?>')">
                    <?= loc('Finish') ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

function normalizePath(string $path): string
{
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    return rtrim($path, DIRECTORY_SEPARATOR);
}

function isLinkItem(string $pathname, $realPath): bool
{
    if ($realPath === false || $realPath === null) {
        return false;
    }
    return strcasecmp(normalizePath($pathname), normalizePath($realPath)) !== 0;
}

function deleteLink(string $pathname): void
{
    $removed = DIRECTORY_SEPARATOR === '\\'
            ? (@rmdir($pathname) || @unlink($pathname))
            : @unlink($pathname);
    if (!$removed) {
        $error = error_get_last();
        throw new RuntimeException(sprintf(loc('Failed to delete link "%s". PHP Error: %s'), $pathname, $error['message'] ?? loc('Unknown error')));
    }
}

function comparePath(string $targetPath, string $basePath): bool
{
    $normalizedTargetPath = normalizePath($targetPath);
    $normalizedBasePath = normalizePath($basePath);
    if (str_contains($normalizedTargetPath, DIRECTORY_SEPARATOR . '..') || str_contains($normalizedTargetPath, '..' . DIRECTORY_SEPARATOR)) {
        return false;
    }
    if ($normalizedTargetPath === '..' || $normalizedTargetPath === '.') {
        return false;
    }
    if ($normalizedTargetPath === $normalizedBasePath) {
        return true;
    }
    if (str_starts_with($normalizedTargetPath, $normalizedBasePath . DIRECTORY_SEPARATOR)) {
        return true;
    }
    return false;
}

function getMongoToolWarnings(array $manifest, ?string $mongoRestoreToolPath): array
{
    if (($manifest['database']['type'] ?? null) !== 'mongodb') {
        return [];
    }

    if (!function_exists('shell_exec')) {
        return [loc('shell_exec function is disabled. MongoDB restoration will not be possible.')];
    }

    if ($mongoRestoreToolPath === null) {
        return [loc("'mongorestore' utility not found in PATH. MongoDB restoration will not be possible.")];
    }

    return [];
}

function findMongoTool(string $tool): ?string
{
    if (!function_exists('shell_exec')) {
        return null;
    }

    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $systemEncoding = 'CP866';
        $chcpOutput = @shell_exec('chcp 2>&1') ?? '';

        if (preg_match('/Active code page:\s*(\d+)/', $chcpOutput, $matches)) {
            $codePage = $matches[1];
            if ($codePage === '866') {
                $systemEncoding = 'CP866';
            } elseif ($codePage === '1251') {
                $systemEncoding = 'CP1251';
            }
        }

        $rawOutput = @shell_exec('where ' . escapeshellarg($tool) . ' 2>&1') ?? '';
        $output = mb_convert_encoding($rawOutput, 'UTF-8', $systemEncoding);

        if (stripos($output, 'could not find') !== false) {
            return null;
        }

        foreach (array_filter(array_map('trim', explode("\n", $output))) as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    $candidate = trim(@shell_exec('command -v ' . escapeshellarg($tool) . ' 2>/dev/null') ?? '');

    return ($candidate !== '' && is_file($candidate)) ? $candidate : null;
}

function maskDsnPassword(string $dsn): string
{
    if (preg_match('#^(.*://)([^@/]+)@(.*)$#', $dsn, $m)) {
        $credentials = $m[2];
        $maskedCredentials = str_contains($credentials, ':')
                ? explode(':', $credentials, 2)[0] . ':***'
                : $credentials;

        return $m[1] . $maskedCredentials . '@' . $m[3];
    }

    return $dsn;
}

function setFullPermissions(string $path, int $dirPermissions = 0755, int $filePermissions = 0644, array $skipDirectories = []): void
{
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    if (!file_exists($path)) {
        accumulateMessage(sprintf(loc('Warning: Path not found for permission setting: %s. Skipping.'), $path), 'warning');
        return;
    }
    accumulateMessage(sprintf(loc('Setting appropriate file permissions for %s...'), $path), 'info');
    try {
        if (is_file($path)) {
            if (!@chmod($path, $filePermissions)) {
                $error = error_get_last();
                accumulateMessage(sprintf(loc('Failed to set permissions for %s. PHP Error: %s'), $path, $error['message'] ?? loc('Unknown error')), 'error');
            }
            return;
        }
        $skipRealPaths = [];
        foreach ($skipDirectories as $skipDirectory) {
            $skipPath = $path . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($skipDirectory, '/\\'));
            if (is_dir($skipPath)) {
                $skipRealPaths[] = strtolower(normalizePath((string)realpath($skipPath)));
                accumulateMessage(sprintf(loc('Keeping the current permissions of %s.'), $skipPath), 'info');
            }
        }
        $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($items as $item) {
            $currentPath = $item->getRealPath();
            if ($currentPath === false) {
                accumulateMessage(sprintf(loc('Warning: Skipping inaccessible item for permission setting: %s.'), $item->getPathname()), 'warning');
                continue;
            }
            if ($skipRealPaths) {
                $normalizedCurrentPath = strtolower(normalizePath($currentPath));
                foreach ($skipRealPaths as $skipRealPath) {
                    if ($normalizedCurrentPath === $skipRealPath || str_starts_with($normalizedCurrentPath, $skipRealPath . DIRECTORY_SEPARATOR)) {
                        continue 2;
                    }
                }
            }
            if ($item->isDir()) {
                if (!@chmod($currentPath, $dirPermissions)) {
                    $error = error_get_last();
                    accumulateMessage(sprintf(loc('Failed to set permissions for directory %s. PHP Error: %s'), $currentPath, $error['message'] ?? loc('Unknown error')), 'error');
                }
            } elseif ($item->isFile()) {
                if (!@chmod($currentPath, $filePermissions)) {
                    $error = error_get_last();
                    accumulateMessage(sprintf(loc('Failed to set permissions for file %s. PHP Error: %s'), $currentPath, $error['message'] ?? loc('Unknown error')), 'error');
                }
            }
        }
        if (!@chmod($path, $dirPermissions)) {
            $error = error_get_last();
            accumulateMessage(sprintf(loc('Failed to set permissions for root directory %s. PHP Error: %s'), $path, $error['message'] ?? loc('Unknown error')), 'error');
        } else {
            accumulateMessage(sprintf(loc('Permissions set for %s.'), $path), 'success');
        }
    } catch (Exception $e) {
        accumulateMessage(sprintf(loc('Error setting permissions for %s: %s'), $path, $e->getMessage()), 'error');
    }
}

function getProtectedPaths(array $manifest, string $cockpitRoot, string $extractedCockpitRoot, string $tempExtractSourceDir): array
{
    $projectRoot = normalizePath((string)realpath(__DIR__));
    $paths = [normalizePath((string)realpath(__FILE__))];

    $paths[] = normalizePath($cockpitRoot . DIRECTORY_SEPARATOR . 'backups');

    foreach (scanForBackups(__DIR__) as $backup) {
        $paths[] = normalizePath((string)realpath($backup['path']));
    }

    $paths[] = normalizePath($cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache');
    $paths[] = normalizePath($cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tmp');

    foreach ($manifest['excluded'] ?? [] as $exclusion) {
        $resolvedPath = resolveExclusionPath((string)$exclusion, $projectRoot, $cockpitRoot);
        if ($resolvedPath !== null) {
            $paths[] = $resolvedPath;
        }
    }

    $dataPath = $cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'data';
    $extractedDataPath = $extractedCockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'data';
    $hasDump = is_dir($tempExtractSourceDir . DIRECTORY_SEPARATOR . $manifest['paths']['database_dump_relative_path']);

    if (!is_dir($extractedDataPath) || (($manifest['database']['type'] ?? null) === 'mongolite' && $hasDump)) {
        $paths[] = $dataPath;
    }

    if (!in_array('site', $manifest['parts'], true)) {
        $paths[] = normalizePath($cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads');
    }

    $paths[] = normalizePath($cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs');

    return $paths;
}

function resolveExclusionPath(string $exclusion, string $projectRoot, string $cockpitRoot): ?string
{
    $trimmed = trim($exclusion);
    if ($trimmed === '') {
        return null;
    }

    $normalized = str_replace('\\', '/', $trimmed);
    $isAbsolute = str_starts_with($normalized, '/') || preg_match('#^[a-zA-Z]:/#', $normalized) === 1;
    if ($isAbsolute) {
        return normalizePath($trimmed);
    }

    $sanitized = trim(str_replace(['\\', '/'], '/', $trimmed), " \t\n\r\0\x0B/");
    if ($sanitized === '') {
        return null;
    }

    if ($sanitized === 'cockpit' || str_starts_with($sanitized, 'cockpit/')) {
        return normalizePath($cockpitRoot . substr($sanitized, strlen('cockpit')));
    }

    if ($sanitized === 'storage' || str_starts_with($sanitized, 'storage/')) {
        return normalizePath($cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . substr($sanitized, strlen('storage')));
    }

    return normalizePath($projectRoot . DIRECTORY_SEPARATOR . $sanitized);
}

function isProtectedPath(string $path, array $protectedPaths): bool
{
    $lowerPath = strtolower(normalizePath($path));

    foreach ($protectedPaths as $protectedPath) {
        $lowerProtectedPath = strtolower(normalizePath($protectedPath));

        if ($lowerPath === $lowerProtectedPath || str_starts_with($lowerPath, $lowerProtectedPath . DIRECTORY_SEPARATOR)) {
            return true;
        }
    }

    return false;
}

function containsProtectedPath(string $directory, array $protectedPaths): bool
{
    $lowerDirectory = strtolower(normalizePath($directory)) . DIRECTORY_SEPARATOR;

    foreach ($protectedPaths as $protectedPath) {
        if (str_starts_with(strtolower(normalizePath($protectedPath)), $lowerDirectory)) {
            return true;
        }
    }

    return false;
}

function ensureRuntimeDirectories(string $cockpitRoot): void
{
    $storagePath = $cockpitRoot . DIRECTORY_SEPARATOR . 'storage';


    foreach (['cache', 'tmp', 'uploads', 'logs'] as $directory) {
        $path = normalizePath($storagePath . DIRECTORY_SEPARATOR . $directory);

        if (!is_dir($path) && !@mkdir($path, 0755, true) && !is_dir($path)) {
            throw new RuntimeException(sprintf(loc('Error: Failed to create runtime directory "%s" after restore.'), $path));
        }
    }
}

function moveItem(string $from, string $to): bool
{
    $to = normalizePath($to);

    if (!is_dir(dirname($to)) && !@mkdir(dirname($to), 0755, true) && !is_dir(dirname($to))) {
        return false;
    }

    return @rename($from, $to);
}

function copyTracked(string $source, string $dest, array $protectedPaths, array &$created): void
{
    $source = normalizePath($source);
    $dest = normalizePath($dest);

    if (isProtectedPath($dest, $protectedPaths)) {
        return;
    }

    if (is_dir($source)) {
        $existed = is_dir($dest);

        if (!$existed && !@mkdir($dest, 0755, true) && !is_dir($dest)) {
            throw new RuntimeException(sprintf(loc('Error: Failed to create directory "%s" for copying.'), $dest));
        }
        if (!$existed) {
            $created[] = ['created', $dest];
        }

        foreach (new DirectoryIterator($source) as $item) {
            if (!$item->isDot()) {
                copyTracked($item->getPathname(), $dest . DIRECTORY_SEPARATOR . $item->getFilename(), $protectedPaths, $created);
            }
        }
        return;
    }

    if (is_file($source)) {
        if (!@copy($source, $dest)) {
            $error = error_get_last();
            throw new RuntimeException(sprintf(loc('Error: Failed to copy file from "%s" to "%s". PHP Error: %s'), $source, $dest, $error['message'] ?? loc('Unknown error')));
        }
        $created[] = ['created', $dest];
        return;
    }

    accumulateMessage(loc("Warning: Source '%s' is neither a file nor a directory. Skipping.", [$source]), 'warning');
}

function replaceTree(string $extracted, string $live, string $stageOldDir, array $protectedPaths, array &$journal): void
{
    moveTreeAside($live, $stageOldDir, $protectedPaths, $journal);

    foreach (new DirectoryIterator($extracted) as $item) {
        if (!$item->isDot()) {
            copyTracked($item->getPathname(), $live . DIRECTORY_SEPARATOR . $item->getFilename(), $protectedPaths, $journal);
        }
    }
}

function moveTreeAside(string $live, string $stageOldDir, array $protectedPaths, array &$journal): void
{
    foreach (new DirectoryIterator($live) as $item) {
        if ($item->isDot() || isProtectedPath($item->getPathname(), $protectedPaths)) {
            continue;
        }

        $oldCopy = $stageOldDir . DIRECTORY_SEPARATOR . $item->getFilename();

        if (isLinkItem($item->getPathname(), $item->getRealPath())) {
            moveAside($item->getPathname(), $oldCopy);
            $journal[] = ['moved', $item->getPathname(), $oldCopy];
            continue;
        }

        if ($item->isDir() && containsProtectedPath($item->getPathname(), $protectedPaths)) {
            moveTreeAside($item->getPathname(), $oldCopy, $protectedPaths, $journal);
            continue;
        }

        moveAside($item->getPathname(), $oldCopy);
        $journal[] = ['moved', $item->getPathname(), $oldCopy];
    }
}

function moveAside(string $path, string $oldCopy): void
{
    accumulateMessage(loc('Moving aside: %s', [$path]), 'info');

    if (!moveItem($path, $oldCopy)) {
        $error = error_get_last();
        throw new RuntimeException(sprintf(loc('Failed to move "%s" aside. The file is probably in use by another process (a running queue worker): stop it and retry.'), $path) . ($error ? ' [' . $error['message'] . ']' : ''));
    }
}

function rollbackTree(array $journal, array $protectedPaths): array
{
    $problems = [];

    foreach (array_reverse($journal) as $entry) {
        [$kind, $path] = $entry;
        $oldCopy = $entry[2] ?? null;

        try {
            if ($kind === 'created') {
                if (is_file($path)) {
                    if (!@unlink($path) && file_exists($path)) {
                        throw new RuntimeException(sprintf('unlink("%s")', $path));
                    }
                } elseif (file_exists($path) || is_dir($path)) {
                    recursiveDelete($path, $protectedPaths);
                }
            } elseif ($kind === 'moved') {
                if ($oldCopy === null || !moveItem($oldCopy, $path)) {
                    throw new RuntimeException(sprintf('rename("%s", "%s")', $oldCopy ?? '-', $path));
                }
            }
        } catch (Exception $e) {
            $problems[] = $e->getMessage();
        }
    }

    return $problems;
}

function discardMovedTree(string $stageOldDir): array
{
    $leftovers = [];

    if (!is_dir($stageOldDir)) {
        return $leftovers;
    }

    foreach (new RecursiveIteratorIterator(
                     new RecursiveDirectoryIterator($stageOldDir, FilesystemIterator::SKIP_DOTS),
                     RecursiveIteratorIterator::CHILD_FIRST
             ) as $item) {
        $itemPath = $item->getPathname();

        try {
            if (isLinkItem($itemPath, $item->getRealPath())) {
                deleteLink($itemPath);
            } elseif ($item->isDir()) {
                @rmdir($itemPath);
            } elseif (!@unlink($itemPath)) {
                $leftovers[] = $itemPath;
            }
        } catch (Exception $e) {
            $leftovers[] = $itemPath;
        }
    }

    @rmdir($stageOldDir);

    return $leftovers;
}

function resolveMongoliteDbName(string $cockpitRoot): string
{
    $configFile = $cockpitRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

    if (!is_file($configFile)) {
        return 'app';
    }

    try {
        $config = @include $configFile;
    } catch (Throwable $e) {
        $config = null;
    }

    $dbName = is_array($config) ? trim((string)($config['database']['options']['db'] ?? ''), '/\\') : '';

    return $dbName !== '' ? $dbName : 'app';
}

function cancelBackupModuleJobs(string $dbType, array $manifest, string $cockpitRoot, string $dbDsn = ''): array
{
    $jobUidPrefix = 'backup-';

    if ($dbType === 'mongolite') {
        $dataPath = $cockpitRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'data';
        $queuePdo = new PDO('sqlite:' . $dataPath . DIRECTORY_SEPARATOR . 'queuelite.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $deletedJobs = 0;

        foreach ($queuePdo->query('SELECT id, document FROM queue', PDO::FETCH_ASSOC) as $row) {
            $document = json_decode((string)$row['document'], true);
            $uid = (string)($document['uid'] ?? '');

            if (in_array($document['status'] ?? '', [
                            'pending',
                            'reserved',
                    ], true) && (str_starts_with($uid, $jobUidPrefix) || $uid === 'backup-schedule')) {
                $queuePdo->prepare('DELETE FROM queue WHERE id = ?')->execute([$row['id']]);
                $deletedJobs++;
            }
        }

        $runsPdo = new PDO('sqlite:' . $dataPath . DIRECTORY_SEPARATOR . resolveMongoliteDbName($cockpitRoot) . '.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $interruptedRuns = 0;

        foreach ($runsPdo->query('SELECT id, document FROM backup_runs', PDO::FETCH_ASSOC) as $row) {
            $document = json_decode((string)$row['document'], true);

            if (in_array($document['status'] ?? '', ['running', 'queued'], true)) {
                $document['status'] = 'interrupted';
                $document['finishedAt'] = time();
                $runsPdo->prepare('UPDATE backup_runs SET document = ? WHERE id = ?')->execute([
                        json_encode($document, JSON_UNESCAPED_UNICODE),
                        $row['id'],
                ]);
                $interruptedRuns++;
            }
        }

        return ['jobs' => $deletedJobs, 'runs' => $interruptedRuns];
    }

    if ($dbType === 'mongodb') {
        if (!class_exists('MongoDB\Driver\Manager')) {
            throw new RuntimeException('mongodb extension not loaded');
        }

        $dbName = (string)($manifest['database']['db_name'] ?? '');

        if ($dbDsn === '' || $dbName === '') {
            throw new RuntimeException('database DSN or name not found in manifest');
        }

        $manager = new MongoDB\Driver\Manager($dbDsn);
        $delete = new MongoDB\Driver\BulkWrite();
        $delete->delete([
                'uid' => ['$regex' => '^' . preg_quote($jobUidPrefix, '#')],
                'status' => ['$in' => ['pending', 'reserved']],
        ], ['limit' => 0]);
        $deleteResult = $manager->executeBulkWrite($dbName . '.queuelite_queue', $delete);
        $update = new MongoDB\Driver\BulkWrite();
        $update->update(['status' => ['$in' => ['running', 'queued']]], [
                '$set' => [
                        'status' => 'interrupted',
                        'finishedAt' => time(),
                ],
        ], ['multi' => true]);
        $updateResult = $manager->executeBulkWrite($dbName . '.backup_runs', $update);

        return ['jobs' => $deleteResult->getDeletedCount(), 'runs' => $updateResult->getModifiedCount()];
    }

    return ['jobs' => 0, 'runs' => 0];
}

function runProcess(string $binary, array $arguments): array
{
    $outputFile = tempnam(sys_get_temp_dir(), 'cockpit_restore_out_');
    $errorFile = tempnam(sys_get_temp_dir(), 'cockpit_restore_err_');

    if ($outputFile === false || $errorFile === false) {
        throw new RuntimeException(loc('Failed to create temporary files for the external tool output.'));
    }

    $process = proc_open(
            array_merge([$binary], $arguments),
            [0 => ['pipe', 'r'], 1 => ['file', $outputFile, 'w'], 2 => ['file', $errorFile, 'w']],
            $pipes
    );

    if (!is_resource($process)) {
        throw new RuntimeException(sprintf(loc('Error: Failed to start "%s".'), $binary));
    }

    fclose($pipes[0]);
    $exitCode = proc_close($process);
    $output = (string)file_get_contents($outputFile) . (string)file_get_contents($errorFile);
    unlink($outputFile);
    unlink($errorFile);

    return ['exit_code' => $exitCode, 'output' => convertConsoleOutput($output)];
}

function convertConsoleOutput(string $output): string
{
    if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
        return $output;
    }

    $systemEncoding = 'CP866';
    $chcpOutput = @shell_exec('chcp 2>&1') ?? '';

    if (preg_match('/Active code page:\s*(\d+)/', $chcpOutput, $matches)) {
        if ($matches[1] === '1251') {
            $systemEncoding = 'CP1251';
        }
    }

    return mb_convert_encoding($output, 'UTF-8', $systemEncoding);
}

foreach ($preferredLanguages as $lang) {
    $lang = trim(explode(';', $lang)[0]);
    $langShort = strtolower(substr($lang, 0, 2));
    if ($langShort === 'ru') {
        $GLOBALS['CURRENT_LANG'] = 'ru';
        loadLocales('ru');
        break;
    }
}

$globalRestoreError = null;
$finalPageTitle = loc('Cockpit CMS Restore');
$outputBoxContentAccumulated = '';
$pageContent = '';
$restoreSuccess = false;
$tempExtractBaseDir = null;
$restoreJournal = [];
$protectedPaths = [];
$stageOldDir = null;
$dbTouched = false;

if (empty($_SESSION['cockpit_restore_csrf'])) {
    $_SESSION['cockpit_restore_csrf'] = bin2hex(random_bytes(16));
}

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    if ($errno === E_WARNING || $errno === E_NOTICE || $errno === E_USER_WARNING || $errno === E_USER_NOTICE) {
        if (str_starts_with($errstr, 'mkdir():') || str_starts_with($errstr, 'rmdir():') || str_starts_with($errstr, 'unlink():') || str_starts_with($errstr, 'copy():')) {
            return false;
        }
    }
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

try {
    if (!class_exists('PharData')) {
        throw new RuntimeException(loc('PHP Phar extension is not enabled. It is required for backup/restore operations.'));
    }
    $mongoRestoreToolPath = findMongoTool('mongorestore');
    $state = $_GET['state'] ?? 'confirm_restore';
    $selectedBackupFilename = (isset($_GET['backup']) && $_GET['backup'] !== '') ? $_GET['backup'] : null;
    $action = $_POST['action'] ?? '';
    $backupDir = __DIR__;
    $availableBackups = scanForBackups($backupDir);
    if (empty($availableBackups)) {
        throw new RuntimeException(sprintf(loc("No backup files (.tar.gz) found in '%s'. Please place a backup file in this directory."), $backupDir));
    }
    $chosenBackupData = null;
    if ($selectedBackupFilename !== null) {
        if (!preg_match('/^[a-zA-Z0-9._-]+\.tar\.gz$/', $selectedBackupFilename) || str_contains($selectedBackupFilename, '..') || str_contains($selectedBackupFilename, '/')) {
            throw new RuntimeException(loc('Invalid backup filename specified.'));
        }
        foreach ($availableBackups as $backup) {
            if ($backup['filename'] === $selectedBackupFilename) {
                $chosenBackupData = $backup;
                break;
            }
        }
    }
    if ($chosenBackupData === null) {
        $chosenBackupData = $availableBackups[0];
        $selectedBackupFilename = $chosenBackupData['filename'];
        if ($state === 'confirm_restore' && !isset($_GET['autoselected']) && !isset($_POST['action'])) {
            header('Location: ?state=confirm_restore&backup=' . urlencode($selectedBackupFilename) . '&autoselected=1');
            exit;
        }
    }
    if ($chosenBackupData === null) {
        throw new RuntimeException(loc('Internal Error: Chosen backup data could not be resolved, despite backups being found.'));
    }
    $backupFilePath = $chosenBackupData['path'];
    $realBackupFilePath = realpath($backupFilePath);
    $realBackupDir = realpath($backupDir);
    if ($realBackupFilePath === false || $realBackupDir === false || !str_starts_with($realBackupFilePath, $realBackupDir)) {
        throw new RuntimeException(sprintf(loc("Security Error: Resolved backup file '%s' is not within the expected backup directory '%s'."), $backupFilePath, $backupDir));
    }
    if (!file_exists($backupFilePath) || !is_file($backupFilePath)) {
        throw new RuntimeException(sprintf(loc("Resolved backup file '%s' does not exist or is not a file. This indicates a filesystem issue or incorrect path resolving."), $backupFilePath));
    }

    if ($state === 'delete_files' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrfToken = $_POST['csrf_token'] ?? '';

        if ($csrfToken === '' || !hash_equals($_SESSION['cockpit_restore_csrf'] ?? '', $csrfToken)) {
            throw new RuntimeException(loc('Invalid or missing security token. Please go back and retry.'));
        }

        $backupFileToDelete = $backupFilePath;
        $restoreScriptPath = __FILE__;

        accumulateMessage(loc('--- Starting post-restoration cleanup ---'), 'info');

        accumulateMessage(sprintf(loc('Attempting to delete backup file: %s'), $backupFileToDelete), 'info');
        try {
            recursiveDelete($backupFileToDelete);
            accumulateMessage(sprintf(loc('Backup file %s deleted successfully.'), $backupFileToDelete), 'success');
        } catch (RuntimeException $e) {
            accumulateMessage(sprintf(loc('Warning: Failed to delete backup file %s. Error: %s'), $backupFileToDelete, $e->getMessage()), 'warning');
        }

        accumulateMessage(sprintf(loc('Attempting to delete restore script: %s'), $restoreScriptPath), 'info');
        if (@unlink($restoreScriptPath)) {
            accumulateMessage(sprintf(loc('Restore script %s deleted successfully. Redirecting to Cockpit admin...'), $restoreScriptPath), 'success');
            $redirectUrl = $_SESSION['cockpit_restore']['redirect_url'] ?? '/';
            session_write_close();
            header('Location: ' . $redirectUrl);
            exit;
        } else {
            $error = error_get_last();
            $errorMessage = sprintf(loc('CRITICAL WARNING: Failed to delete restore script %s. Error: %s. You MUST delete this file manually!'), $restoreScriptPath, $error['message'] ?? loc('Unknown error'));
            accumulateMessage($errorMessage, 'error');
            $globalRestoreError = loc('Failed to delete restore script %s. You MUST delete this file manually!', [$restoreScriptPath]);
            $pageContent = renderFinalStatus($globalRestoreError, 'error', $outputBoxContentAccumulated, $backupFilePath);
        }

    } elseif ($state === 'perform_restore' && $action === 'restore_confirm') {
        $csrfToken = $_POST['csrf_token'] ?? '';

        if ($csrfToken === '' || !hash_equals($_SESSION['cockpit_restore_csrf'] ?? '', $csrfToken)) {
            throw new RuntimeException(loc('Invalid or missing security token. Please go back and retry.'));
        }

        $inputCockpitRootPath = $_POST['cockpit_path'] ?? '';
        $inputCockpitRootPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $inputCockpitRootPath);
        $inputCockpitRootPath = rtrim($inputCockpitRootPath, DIRECTORY_SEPARATOR);
        if (empty($inputCockpitRootPath)) {
            throw new RuntimeException(loc('Cockpit CMS installation path cannot be empty.'));
        }
        $realScriptDir = realpath(__DIR__);
        if ($realScriptDir === false) {
            throw new RuntimeException(sprintf(loc("Internal Error: Script directory path '%s' is not resolvable."), __DIR__));
        }
        $normalizedRealScriptDir = normalizePath($realScriptDir);
        if (!comparePath($inputCockpitRootPath, $normalizedRealScriptDir)) {
            throw new RuntimeException(sprintf(loc("Invalid or unsafe Cockpit CMS installation path: '%s'. Path must be absolute and within the script's directory '%s'. Check for traversal attempts or non-existent parent directories."), $inputCockpitRootPath, $normalizedRealScriptDir));
        }
        $realInputCockpitRootPath = realpath($inputCockpitRootPath);
        if ($realInputCockpitRootPath === false) {
            accumulateMessage(sprintf(loc("Cockpit CMS installation path '%s' does not exist yet. Will attempt to create it."), $inputCockpitRootPath), 'info');
        } else {
            $inputCockpitRootPath = normalizePath($realInputCockpitRootPath);
        }
        $cockpitRelativeUrl = trim(str_replace(DIRECTORY_SEPARATOR, '/', substr(normalizePath($inputCockpitRootPath), strlen($normalizedRealScriptDir))), '/');
        $_SESSION['cockpit_restore']['redirect_url'] = '/' . $cockpitRelativeUrl;
        $manifest = readDataFromArchive($backupFilePath);
        $dbType = $manifest['database']['type'] ?? null;
        $inputMongoliteDataPath = null;
        if ($dbType === 'mongolite') {
            $inputMongoliteDataPath = $_POST['mongolite_data_path'] ?? ($inputCockpitRootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'data');
            $inputMongoliteDataPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $inputMongoliteDataPath);
            $inputMongoliteDataPath = rtrim($inputMongoliteDataPath, DIRECTORY_SEPARATOR);
            if (!comparePath($inputMongoliteDataPath, $inputCockpitRootPath)) {
                throw new RuntimeException(sprintf(loc("Invalid or unsafe Mongolite data path: '%s'. Path must be absolute and within the Cockpit CMS installation path '%s'. Check for traversal attempts or non-existent parent directories."), $inputMongoliteDataPath, $inputCockpitRootPath));
            }
            $realInputMongoliteDataPath = realpath($inputMongoliteDataPath);
            if ($realInputMongoliteDataPath === false) {
                accumulateMessage(sprintf(loc("Mongolite data path '%s' does not exist yet. Will attempt to create it."), $inputMongoliteDataPath), 'info');
            } else {
                $inputMongoliteDataPath = normalizePath($realInputMongoliteDataPath);
            }
        }
        $inputMongoDbDsn = null;
        if ($dbType === 'mongodb') {
            $inputMongoDbDsn = trim((string)($_POST['mongodb_dsn'] ?? ''));

            if ($inputMongoDbDsn === '' || str_contains($inputMongoDbDsn, '***')) {
                throw new RuntimeException(loc('Error: The MongoDB connection string is required for the restore: the backup does not store the database password. Enter the connection string with the password.'));
            }
        }
        foreach (getMongoToolWarnings($manifest, $mongoRestoreToolPath) as $warn) {
            accumulateMessage($warn, 'warning');
        }
        accumulateMessage(loc('--- Starting restoration process ---'), 'info');
        accumulateMessage(loc('Selected backup: %s', [$selectedBackupFilename]), 'info');
        accumulateMessage(loc('Backup source path: %s', [$backupFilePath]), 'info');
        accumulateMessage(loc('Cockpit CMS installation path: %s', [$inputCockpitRootPath]), 'info');
        if ($dbType === 'mongolite') {
            accumulateMessage(loc('Mongolite data path: %s', [$inputMongoliteDataPath]), 'info');
        }
        $tempExtractBaseDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cockpit_restore_' . uniqid('', true);
        $tempExtractSourceDir = $tempExtractBaseDir . DIRECTORY_SEPARATOR . 'source';
        $backupCopyPath = $tempExtractBaseDir . DIRECTORY_SEPARATOR . 'backup.tar.gz';
        accumulateMessage(loc('Extracting backup to temporary directory: %s', [$tempExtractSourceDir]), 'info');
        try {
            if (!is_dir($tempExtractSourceDir)) {
                if (!mkdir($tempExtractSourceDir, 0755, true) && !is_dir($tempExtractSourceDir)) {
                    throw new RuntimeException(sprintf(loc('Failed to create temporary extraction directory "%s".', $tempExtractSourceDir)));
                }
            }
            accumulateMessage(loc('Copying the backup archive to a temporary directory before restoring: %s', [$backupCopyPath]), 'info');
            if (!copy($backupFilePath, $backupCopyPath)) {
                throw new RuntimeException(sprintf(loc('Failed to copy the backup archive to the temporary directory "%s".', $backupCopyPath)));
            }
            $phar = new PharData($backupCopyPath);
            $phar->extractTo($tempExtractSourceDir, null, true);
            accumulateMessage(loc('Backup extracted successfully.'), 'success');
        } catch (Exception $e) {
            throw new RuntimeException(loc('Error extracting backup: %s', [$e->getMessage()]));
        }
        accumulateMessage(loc('Backup manifest loaded from backup file.'), 'success');
        $dbType = $manifest['database']['type'] ?? null;
        $dbDsn = $dbType === 'mongodb' ? $inputMongoDbDsn : ($manifest['database']['dsn'] ?? null);
        $dbName = $manifest['database']['db_name'] ?? null;
        $dbDumpRelativePath = $manifest['paths']['database_dump_relative_path'];
        accumulateMessage(loc('--- Restoring Files ---'));
        $extractedCockpitRoot = $tempExtractSourceDir . DIRECTORY_SEPARATOR . 'cockpit';
        $protectedPaths = getProtectedPaths($manifest, $inputCockpitRootPath, $extractedCockpitRoot, $tempExtractSourceDir);

        $stageDir = normalizePath(__DIR__ . DIRECTORY_SEPARATOR . '.cockpit_restore_' . uniqid('', true));
        $stageOldDir = $stageDir . DIRECTORY_SEPARATOR . 'old';
        $protectedPaths[] = $stageDir;
        $restoreJournal = [];
        $dbRestored = false;
        $dbTouched = false;

        if (!is_dir($stageDir) && !@mkdir($stageDir, 0755, true) && !is_dir($stageDir)) {
            throw new RuntimeException(sprintf(loc('Failed to create staging directory "%s" next to the Cockpit installation.'), $stageDir));
        }
        accumulateMessage(loc('Staging directory for the restore: %s', [$stageDir]), 'info');
        accumulateMessage(loc('Moving the current files aside instead of deleting them: they go back if anything fails.'), 'info');

        if (is_dir($extractedCockpitRoot)) {
            if (!is_dir($inputCockpitRootPath)) {
                if (!mkdir($inputCockpitRootPath, 0755, true) && !is_dir($inputCockpitRootPath)) {
                    throw new RuntimeException(sprintf(loc('Error: Failed to create Cockpit CMS installation directory "%s".'), $inputCockpitRootPath));
                }
                $restoreJournal[] = ['created', $inputCockpitRootPath, null];
            }
            accumulateMessage(loc('Restoring Cockpit CMS files to: %s', [$inputCockpitRootPath]), 'info');
            replaceTree($extractedCockpitRoot, $inputCockpitRootPath, $stageOldDir . DIRECTORY_SEPARATOR . 'cockpit', $protectedPaths, $restoreJournal);
            ensureRuntimeDirectories($inputCockpitRootPath);
            setFullPermissions($inputCockpitRootPath, 0755, 0644, ['config']);
        } else {
            accumulateMessage(loc('Warning: Cockpit CMS files directory not found in backup (expected: %s). Skipping Cockpit file restoration.', [$extractedCockpitRoot]), 'warning');
        }

        accumulateMessage(loc('Restoring project root files to: %s', [__DIR__]), 'info');
        $siteItems = [];
        foreach (new DirectoryIterator($tempExtractSourceDir) as $item) {
            if ($item->isDot() || $item->getBasename() === 'cockpit' || $item->getBasename() === $dbDumpRelativePath || $item->getBasename() === 'backup_manifest.json') {
                continue;
            }
            $source = $item->getRealPath();
            $dest = __DIR__ . DIRECTORY_SEPARATOR . $item->getBasename();
            if (isProtectedPath($dest, $protectedPaths)) {
                accumulateMessage(loc('Skipping protected path: %s', [$dest]), 'info');
                continue;
            }
            $siteItems[] = [$source, $dest];

            if (file_exists($dest)) {
                $siteOldPath = $stageOldDir . DIRECTORY_SEPARATOR . 'site' . DIRECTORY_SEPARATOR . $item->getBasename();
                moveAside($dest, $siteOldPath);
                $restoreJournal[] = ['moved', $dest, $siteOldPath];
            }
        }
        foreach ($siteItems as [$source, $dest]) {
            accumulateMessage(loc('Restoring project file/directory: %s to %s', [$source, $dest]), 'info');
            copyTracked($source, $dest, $protectedPaths, $restoreJournal);
            setFullPermissions($dest);
        }
        accumulateMessage(loc('File restoration complete.'), 'success');

        accumulateMessage(loc("\n--- Restoring Database ---"), 'info');
        $dbRestoreFailed = false;
        $extractedDbDumpPath = $tempExtractSourceDir . DIRECTORY_SEPARATOR . $dbDumpRelativePath;
        if ($dbType === 'mongolite') {
            if (!is_dir($inputMongoliteDataPath) && (!mkdir($inputMongoliteDataPath, 0755, true) && !is_dir($inputMongoliteDataPath))) {
                throw new RuntimeException(sprintf(loc("Failed to ensure Mongolite data directory exists at '%s'."), $inputMongoliteDataPath));
            }

            $dbFile = $manifest['database']['db_file'] ?? null;
            $dbFiles = $manifest['database']['db_files'] ?? null;
            if (!is_array($dbFiles) || $dbFiles === []) {
                $dbFiles = is_string($dbFile) && $dbFile !== '' ? [$dbFile] : [];
            }
            if ($dbFiles === []) {
                accumulateMessage(loc('Mongolite database restoration is implicitly handled by "Core" files restoration. No separate database dump restore needed.'), 'info');
            } else {
                $dumpFiles = [];
                foreach ($dbFiles as $dbFile) {
                    if (!is_string($dbFile) || $dbFile === '' || basename($dbFile) !== $dbFile) {
                        continue;
                    }
                    $dumpedDbFile = $extractedDbDumpPath . DIRECTORY_SEPARATOR . $dbFile;
                    if (!is_file($dumpedDbFile)) {
                        throw new RuntimeException(sprintf(loc("Database dump file '%s' not found in backup at '%s'."), $dbFile, $dumpedDbFile));
                    }
                    $dumpFiles[] = [$dumpedDbFile, $dbFile];
                }

                $stageDbDir = $stageOldDir . DIRECTORY_SEPARATOR . 'db';
                foreach ($dumpFiles as [, $dbFile]) {
                    foreach ([$dbFile, $dbFile . '-wal', $dbFile . '-shm', $dbFile . '-journal'] as $liveFileName) {
                        $liveFilePath = $inputMongoliteDataPath . DIRECTORY_SEPARATOR . $liveFileName;
                        if (!file_exists($liveFilePath)) {
                            continue;
                        }
                        moveAside($liveFilePath, $stageDbDir . DIRECTORY_SEPARATOR . $liveFileName);
                        $restoreJournal[] = ['moved', $liveFilePath, $stageDbDir . DIRECTORY_SEPARATOR . $liveFileName];
                    }
                }

                foreach ($dumpFiles as [$dumpedDbFile, $dbFile]) {
                    $targetDbFile = $inputMongoliteDataPath . DIRECTORY_SEPARATOR . $dbFile;
                    accumulateMessage(loc('Copying database dump: %s to %s', [$dumpedDbFile, $targetDbFile]), 'info');
                    copyTracked($dumpedDbFile, $targetDbFile, [], $restoreJournal);
                }
                $dbRestored = true;
                accumulateMessage(loc('Mongolite database restored.'), 'success');
            }
            setFullPermissions($inputMongoliteDataPath);
        } elseif ($dbType === 'mongodb') {
            if (!function_exists('shell_exec')) {
                accumulateMessage(loc('Error: shell_exec function is disabled. MongoDB restoration not possible.'), 'error');
                $dbRestoreFailed = true;
            } elseif ($mongoRestoreToolPath === null) {
                accumulateMessage(loc("Error: 'mongorestore' utility not found. MongoDB restoration not possible."), 'error');
                $dbRestoreFailed = true;
            } elseif (!function_exists('proc_open')) {
                accumulateMessage(loc('Error: proc_open function is disabled. MongoDB restoration not possible.'), 'error');
                $dbRestoreFailed = true;
            } else {
                accumulateMessage(loc('Restoring MongoDB database.'), 'info');
                $dbArchiveFile = $extractedDbDumpPath . DIRECTORY_SEPARATOR . 'db.archive';
                if (!file_exists($dbArchiveFile)) {
                    throw new RuntimeException(loc("MongoDB archive file not found in backup at '%s'. Skipping database restoration.", [$dbArchiveFile]));
                }
                if (empty($dbDsn) || empty($dbName)) {
                    throw new RuntimeException(loc('Database DSN or name is missing. Cannot restore MongoDB.'));
                }
                accumulateMessage(loc('  Database DSN: %s', [maskDsnPassword($dbDsn)]), 'info');
                accumulateMessage(loc('  Database Name: %s', [$dbName]), 'info');
                accumulateMessage(loc('  Archive: %s', [$dbArchiveFile]), 'info');
                $arguments = [
                        '--uri=' . $dbDsn,
                        '--archive=' . $dbArchiveFile,
                        '--nsInclude=' . $dbName . '.*',
                        '--gzip',
                        '--drop',
                        '--quiet',
                ];
                $loggedCommand = $mongoRestoreToolPath . ' --uri=' . maskDsnPassword($dbDsn) . ' --archive=' . $dbArchiveFile
                        . ' --nsInclude=' . $dbName . '.* --gzip --drop --quiet';
                accumulateMessage(loc('Executing command: %s', [$loggedCommand]), 'info');
                $dbTouched = true;
                $result = runProcess($mongoRestoreToolPath, $arguments);
                accumulateMessage(loc("MongoDB restoration output:\n%s", [$result['output']]), 'info');

                if ($result['exit_code'] !== 0) {
                    throw new RuntimeException(sprintf(loc('Error: MongoDB restoration failed (exit code %s). Check the output above and ensure mongorestore utility is installed and accessible.'), $result['exit_code']));
                }
                accumulateMessage(loc('MongoDB database restored.'), 'success');
                $dbRestored = true;
            }
        } else {
            accumulateMessage(loc("Warning: Unsupported database type '%s' found in manifest. Skipping database restoration.", [$dbType]), 'warning');
        }

        if ($dbRestored) {
            accumulateMessage(loc('The backup module keeps its queue and run records in the database: the jobs of the backup moment must not run again after the restore.'), 'info');
            try {
                $cancelled = cancelBackupModuleJobs($dbType, $manifest, $inputCockpitRootPath, (string)$dbDsn);
                accumulateMessage(loc('Cancelling backup module jobs restored with the database.'), 'success');
                accumulateMessage(loc('Removed %s queue job(s), interrupted %s run record(s).', [
                        $cancelled['jobs'],
                        $cancelled['runs'],
                ]), 'info');
            } catch (Exception $e) {
                accumulateMessage(loc('Warning: the backup module queue was not cleaned up: %s', [$e->getMessage()]), 'warning');
            }
        }

        accumulateMessage(loc("\n--- Cleanup ---"), 'info');
        accumulateMessage(loc('Removing temporary extraction directory: %s', [$tempExtractBaseDir]), 'info');
        recursiveDelete($tempExtractBaseDir);
        $cockpitCachePath = $inputCockpitRootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache';
        if (is_dir($cockpitCachePath)) {
            accumulateMessage(loc("Clearing Cockpit CMS cache at '%s'...", [$cockpitCachePath]));
            recursiveDelete($cockpitCachePath);
            if (!mkdir($cockpitCachePath, 0755, true) && !is_dir($cockpitCachePath)) {
                accumulateMessage(loc("Warning: Failed to recreate Cockpit CMS cache directory: '%s'.", [$cockpitCachePath]), 'warning');
            } else {
                accumulateMessage(loc('Cockpit CMS cache cleared.'), 'success');
                setFullPermissions($cockpitCachePath);
            }
        }

        accumulateMessage(loc('Removing the previous files: %s', [$stageDir]), 'info');
        $leftovers = discardMovedTree($stageDir);
        if ($leftovers !== []) {
            accumulateMessage(loc('Warning: some previous files could not be removed, they stay in "%s": %s', [
                    $stageDir,
                    implode(', ', array_slice($leftovers, 0, 10)) . (count($leftovers) > 10 ? ' …' : ''),
            ]), 'warning');
        }

        accumulateMessage(loc("\n--- Restoration Complete ---"), 'success');
        $restoreSuccess = true;
        $restoreJournal = [];

        if (!empty($dbRestoreFailed)) {
            $pageContent = renderFinalStatus(
                    loc('Files restored successfully, but database restoration failed. Check the restoration log above.'),
                    'warning',
                    $outputBoxContentAccumulated,
                    $backupFilePath,
                    loc('Restoration Completed With Warnings')
            );
        } else {
            $pageContent = renderFinalStatus(loc('Site restored successfully!'), 'success', $outputBoxContentAccumulated, $backupFilePath);
        }
    } else {
        $manifest = readDataFromArchive($backupFilePath);
        $pageContent = renderConfirmRestore($selectedBackupFilename, $manifest, getMongoToolWarnings($manifest, $mongoRestoreToolPath));
    }
} catch (Exception $e) {
    $globalRestoreError = loc('CRITICAL ERROR: %s', [$e->getMessage()]);
    accumulateMessage($globalRestoreError, 'error');
} finally {
    if (!empty($restoreJournal) && isset($stageOldDir)) {
        accumulateMessage(loc('Rolling back: the previous files go back.'), 'info');
        $rollbackProblems = rollbackTree($restoreJournal, $protectedPaths);

        if ($rollbackProblems !== []) {
            $stagePath = dirname($stageOldDir);
            accumulateMessage(loc('Rollback failed: %s. The previous files are kept in "%s".', [
                    implode('; ', $rollbackProblems),
                    $stagePath,
            ]), 'error');
            $globalRestoreError = ($globalRestoreError ? $globalRestoreError . "\n" : '') . loc('Rollback failed: %s. The previous files are kept in "%s".', [
                            implode('; ', $rollbackProblems),
                            $stagePath,
                    ]);
        } else {
            accumulateMessage(loc('Rollback complete: the previous state is back.'), 'success');

            $stageLeftovers = discardMovedTree(dirname($stageOldDir));
            if ($stageLeftovers !== []) {
                accumulateMessage(loc('Warning: some previous files could not be removed, they stay in "%s": %s', [
                        dirname($stageOldDir),
                        implode(', ', array_slice($stageLeftovers, 0, 10)) . (count($stageLeftovers) > 10 ? ' …' : ''),
                ]), 'warning');
            }
        }
    }

    if (!empty($dbTouched) && !$restoreSuccess) {
        accumulateMessage(loc('The database may be partly restored: check it before using the site.'), 'warning');
    }

    if (isset($tempExtractBaseDir) && is_dir($tempExtractBaseDir)) {
        accumulateMessage(loc('Final cleanup: removing temporary extraction directory: %s', [$tempExtractBaseDir]), 'info');
        try {
            recursiveDelete($tempExtractBaseDir);
        } catch (Exception $e) {
            accumulateMessage(loc('Cleanup warning: failed to remove temporary directory: %s', [$e->getMessage()]), 'warning');
        }
    }
    if ($globalRestoreError) {
        $finalPageTitle = loc('Restoration Failed');
        $pageContent = renderFinalStatus(loc('Restoration failed: %s', [$globalRestoreError]), 'error', $outputBoxContentAccumulated);
    }
    if (empty($pageContent)) {
        $finalPageTitle = loc('Restoration Failed');
        $pageContent = renderFinalStatus(loc('An unexpected error occurred during page setup or no action was taken. This might indicate that no backup was found or a critical error prevented rendering.'), 'error', $outputBoxContentAccumulated);
    }
}

session_write_close();
echo renderHtmlPage($finalPageTitle, $pageContent);
restore_error_handler();
?>
