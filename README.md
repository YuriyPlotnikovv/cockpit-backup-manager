# Cockpit Backup Manager

[![Support the author](https://img.shields.io/badge/YooMoney-32CD32?style=for-the-badge&label=Support%20the%20author)](https://yoomoney.ru/fundraise/1DA9AHH90MC.251010)

[🇬🇧 English](#english) | [🇷🇺 Русский](#русский)

---

## English

### Cockpit Backup Manager

A module for Cockpit CMS designed to create, manage, and restore backups of your system and data.

---

## Table of Contents

* [Features](#features)
* [Requirements](#requirements)
* [Installation](#installation)
* [Configuration](#configuration)
* [Usage](#usage)
    * [Creating and Managing Backups (via Admin Panel)](#creating-and-managing-backups-via-admin-panel)
    * [Restoring via the Admin Panel](#restoring-via-the-admin-panel)
    * [Restoring to an Empty Server (using `restore.php`)](#restoring-to-an-empty-server-using-restorephp)
* [License](#license)

---

## Features

* **Flexible Backup**: Create `.tar.gz` archives, including:
    * **Cockpit CMS Core**: Cockpit system files.
    * **Website Files**: All project files, except the `cockpit` folder.
    * **Database**:
        * For **Mongolite**: Database data is copied along with Cockpit core files (stored in `cockpit/storage/data`).
        * For **MongoDB**: A separate database dump is created using the `mongodump` utility.
* **Exclusions**: Ability to specify paths (files or directories) to exclude from the backup via module settings.
* **Backup Management**:
    * View a list of created backups with size and date information.
    * Download backups via the admin panel.
    * Delete backups via the admin panel.
* **Restoration from Backup**:
    * Restoration functionality via the admin panel (for a working server).
    * **Special script `restore.php`** for restoring to a new or "empty" server (outside the admin panel).
* **Remote Storage**:
    * Upload a copy of each backup to **Amazon S3 / any S3-compatible storage** (MinIO, Yandex Object Storage, etc.),
      **FTP**, **FTPS** or **SFTP**.
    * Auto-upload of scheduled backups and — by a separate switch — of manual backups; the other copies are uploaded
      with a button in the list.
    * One list for all copies with two status columns — **Local** and **In storage**: a copy that exists only in the
      storage (the local file was deleted) stays in the list and can be downloaded back to the server, restored or
      deleted from the storage.
    * Retention rules (keep count / max age), separate for the copies on this server and for the copies in the
      storage; they apply to every copy, scheduled and manual alike, and work only while the schedule is enabled.

---

## Requirements

### Base:

* **Cockpit CMS**: v2.x (the module was developed for this version).
* **PHP**: v8.1+ (or higher, depending on Cockpit CMS requirements).

### For the remote storage (optional):

* **S3**: the AWS SDK is already bundled with Cockpit — nothing to install.
* **FTP / FTPS**: the PHP `ftp` extension (FTPS also needs `openssl`).
* **SFTP**: the `phpseclib` library bundled with Cockpit (v3). On installations without it SFTP is unavailable — the
  module shows a warning in the tab.
* Scheduled backups run in one of two modes (chosen on the **Schedule** tab): either through the Cockpit queue
  worker — start it **once** as a permanent process
  (`php /path/to/cockpit/tower app:worker:start`, under systemd, supervisor or `nohup`), never from cron, because the
  command does not detect an already running worker and a second one would repeat a backup that is still in
  progress; or through the system cron and the `addons/Backup/cron.php` script (`*/5 * * * *`). A web worker runs
  in 24-second requests, so a long job may be interrupted in the middle — for large backups prefer a CLI worker or
  the cron mode. The module lifts the PHP time limit for every job itself. Manual operations (create, upload,
  download, restore) run without a worker too: the job runs as a browser request with a progress bar.

### For restoration via `restore.php` script:

* **PHP `Phar` Extension**: Must be enabled in PHP configuration.
* **For MongoDB backup/restore**:
    * The `shell_exec` function must be enabled in PHP configuration.
    * The `mongodump` and `mongorestore` utilities must be installed on the server and available via PATH.

---

## Installation

1. Copy the `Backup` folder from this repository to `your_cockpit_root/addons/`. The Russian translation is
   included in the module (`Backup/i18n/ru.php`) — nothing else to copy.
   Your folder structure should look approximately like this:
   ```
   your_project_root/
   ├── cockpit/
   │   └── addons/
   │       └── Backup/
   │           ├── Controller/
   │           ├── Helper/
   │           │   └── Storage/
   │           ├── i18n/
   │           │   └── ru.php
   │           ├── views/
   │           ├── admin.php
   │           ├── bootstrap.php
   │           ├── cron.php
   │           ├── icon.svg
   │           ├── info.json
   │           └── restore.php
   ```
2. Log in to the Cockpit admin panel.
3. Go to `Settings` -> `Backup`.

---

## Configuration

Module configuration is done via the Cockpit admin panel:

1. In the admin panel, go to `Settings` -> `Backup`.
2. On the **"Backup Settings"** tab:
    * **Backup Configuration**: Select which parts of the system will be included in the backup (Cockpit Core, Website
      Files, Database).
    * **Excluded Paths**: Specify paths (relative to the site root) that should be excluded from the backup. For
      example: `my_temp_folder`, `cockpit/cache/some_large_files`. The **"Add exclusion"** button (bottom panel of the
      tab) adds an empty row to the list; the paths take effect after **"Save settings"**.
      **Additional configuration for backup storage path (via `cockpit/config/config.php` file):**
      By default, backups are stored in `your_cockpit_root/backups`. You can change this by adding the following section
      to `cockpit/config/config.php`:

```php
<?php
return [
    'backup' => [
        'config' => [
            'backup_path' => '/path_to_your_custom_backups_folder',
        ],
    ],
];
```

3. On the **"Storage"** tab (requires the `backup/storage` permission) — optional, uploads a copy of each backup
   to a remote storage:
    * **Storage type**: `S3` or `FTP / FTPS / SFTP`. Unavailable types (a missing PHP extension or library) are
      marked with a badge and cannot be selected.
    * **Connection**:
        * *S3*: Endpoint (**a required field**; for Amazon S3 specify `https://s3.<region>.amazonaws.com`, for an
          S3-compatible storage — its URL), Region, Bucket, Access key, Secret key, Prefix (folder inside the
          bucket).
        * *FTP*: Host, Port, User, Password, Path, **Security** (`FTP — without encryption`, `FTPS — FTP over TLS/SSL`
          or `SFTP — over SSH`; the standard port of the chosen kind is substituted automatically), Passive mode.
          For SFTP the tab also shows the **Server key**: the key is remembered automatically at the first successful
          connection (trust on first use) and every next connection is refused if the server shows a different key.
          After a deliberate key change on the server use **Forget the key**.
    * **Upload rules**: two independent switches — **Auto-upload scheduled backups** (on by default) and
      **Auto-upload manual backups** (off by default). The kinds of backups with the switch off are uploaded with the
      **Upload to storage** button in the list.
    * **Test connection** checks the credentials and the write access by uploading and deleting a small probe file.
    * Access keys, secret keys and passwords are stored on the server and are never sent to the browser. Leave the
      field empty to keep the stored value.

    **Security note:** FTPS in PHP (`ftp_ssl_connect`) encrypts the data but does not verify the server certificate.
    Prefer SFTP when possible.

    **Note for nginx:** the folder with the copies (`your_cockpit_root/backups` by default) is protected with an
    `.htaccess` file, which nginx ignores. Close the folder in the server configuration, for example:

    ```nginx
    location ~ ^/cockpit/backups/ {
        deny all;
        return 404;
    }
    ```

4. On the **"Schedule"** tab — automatic creation of copies and the retention rules:
    * **Automatic backups**: the switch enables the schedule. Below it — the **run mode**: **Queue worker** (the
      backup job goes to the Cockpit queue; the tab shows the start command and a warning when no worker is running)
      or **System cron** (the tab shows the crontab line `*/5 * * * * php /path/to/cockpit/addons/Backup/cron.php`;
      the script creates a backup only when the scheduled time has come). The frequency is **Every N minutes**
      (from 5 to 1440), **Daily**, **Weekly** (day of the week) or **Monthly** (day of the month, 1–28), with the time
      and the time zone. The **Status** block shows the next run, the last run and its error or warning.
    * **Retention**: how many copies to keep and their max age — separately for the local copies and for the
      copies in the storage (the second block is visible only with a configured storage). The rules apply to every
      copy, scheduled and manual alike, and work only while the schedule is enabled. `0` disables the rule.

---

## Usage

### Creating and Managing Backups (via Admin Panel)

1. Go to `Settings` -> `Backup`.
2. On the **"List of backups"** tab:
    * You will see a single list of all copies. Two status columns (requires the `backup/storage` permission and a
      configured storage) show where each copy exists: **Local** and **In storage** — a check mark when the copy is
      there, a dash when it is not (hover the mark for the details).
    * For a copy that is on this server:
        * **Download** (`download`): Downloads the backup archive to your computer.
        * **Restore** (`restore`): Initiates the restoration process from the current server. **ATTENTION:** This will
          overwrite existing files and the database.
        * **Delete** (`delete`): Deletes the local backup file.
        * **Upload to storage** (`cloud_upload`): Uploads the archive to the configured remote storage (requires the
          `backup/storage` permission and a configured storage); hidden for the copies already in the storage.
    * For a copy that exists only in the storage (the local file was deleted) — requires the `backup/storage`
      permission:
        * **Download to server** (`cloud_download`): Downloads the copy to this server as a regular backup (a job
          with a progress bar). The copy stays in the storage, both columns get a check mark.
        * **Restore** (`restore`): Downloads the copy to the server first, then shows the usual restore confirmation.
          The downloaded copy stays on the server even if you cancel.
        * **Delete from storage** (`delete`): Deletes the copy from the storage only.
    * The **"Create a backup"** button starts the process of creating a new backup according to current settings.
    * The list is refreshed automatically after every operation and when the tab is opened.

### Restoring via the Admin Panel

Restores the current server from a copy located on it. Requires the `backup/restore` permission.

1. On the **"List of backups"** tab click **Restore** (`restore`) on the needed copy. For a copy that exists only in the
   storage, the module first downloads it to the server (a job with a progress bar), then shows the same confirmation;
   the downloaded copy stays on the server even if you cancel.
2. Read the warning in the dialog: **all current files will be overwritten with the backup version, the action cannot
   be undone**; for MongoDB — the database will be dropped and replaced by the data from the archive. Confirm.
3. The restoration runs as a job (with a queue worker — in the worker, without one — in the browser request with a
   progress bar). The site is unavailable during the process, do not close the page.

What is restored is defined by the copy itself, not by the current settings: the parts saved in the copy are restored
(Cockpit core, the site, the database — Mongolite by copying the files, MongoDB via `mongorestore` from the path
specified in the settings). The module folder, the copies, `storage/data`, the temporary folder and the paths excluded
from the copy are not touched. After the restoration the module clears the Cockpit cache.

If the restoration fails, the module rolls back the files replaced so far to their previous state and shows the error
(including the MongoDB connection failure). If the rollback itself fails, the previous files are kept in a
`rollback_*` folder inside the module folder — the message names it.

### Restoring to an Empty Server (using `restore.php`)

This method is intended for situations where Cockpit CMS is not functioning or is being installed on a new server.
**IMPORTANT:**

1. **Placement of the `restore.php` script**:
    * Download the `restore.php` file from the admin panel: the **"List of backups"** tab, the **"Restore script"**
      card, link **"Restore script file: restore.php"**.
    * **Upload this `restore.php` to the ROOT DIRECTORY OF YOUR WEBSITE**.
    * For example, if your domain `example.com` points to `public_html/`, then `restore.php` should be in
      `public_html/`. The `cockpit` folder after restoration will be in `public_html/cockpit`.
2. **Placement of the backup file**:
    * Upload your `.tar.gz` backup file to **the same directory** as the `restore.php` script.
3. **Initiating the restoration process**:
    * Open `restore.php` in your browser (e.g., `https://yourdomain.ru/restore.php`).
    * The script will automatically detect backup files in the current directory and select the most recent one.
    * On the restoration confirmation page:
        * Check the backup details.
        * **Make sure the paths to your Cockpit CMS installation and Mongolite data folder are specified correctly.**
          The script will attempt to suggest default paths based on its location, but they may require adjustment.
        * For a MongoDB copy specify the MongoDB connection string: the password is not stored in the backup, so the
          string shown in the copy is masked (`***`) — replace the mask with the password.
        * Click **"Start Restoration"**.
    * The script will perform the following actions:
        * Extract the archive to a temporary directory.
        * Delete existing files in target directories (Cockpit, project files) before copying from the backup.
        * Copy Cockpit core files and project files.
        * **Set necessary permissions** for all restored files and directories (the `config` folder keeps the
          permissions set by the hosting).
        * Restore the database (Mongolite by copying files, MongoDB via `mongorestore`).
        * Clear Cockpit CMS cache.
        * Delete temporary files.
    * After successful restoration, the page will display:
        * A link **"Start Over"**.
        * A button **"Finish"** — deletes the backup file and `restore.php`, then opens the site.

**WARNING:**

* **After successful restoration, YOU MUST IMMEDIATELY DELETE the `restore.php` file from the server.** This is a
  powerful tool that can be used by malicious actors to completely overwrite your site. Use the **"Finish"** button
  for safe cleanup. If automatic deletion fails, remove the files manually.

---

## License

The module is distributed under
the [GNU Affero General Public License v3 (AGPLv3)](https://www.gnu.org/licenses/agpl-3.0.html).

---

## Contacts

Author: Yuriy Plotnikov  
Website: https://yuriyplotnikovv.ru

---

## Русский

### Cockpit Backup Manager

Модуль для Cockpit CMS, предназначенный для создания, управления и восстановления резервных копий вашей системы и
данных.

---

## Содержание

* [Возможности](#возможности)
* [Требования](#требования)
* [Установка](#установка)
* [Конфигурация](#конфигурация)
* [Использование](#использование)
    * [Создание и управление резервными копиями](#создание-и-управление-резервными-копиями)
    * [Восстановление через админ-панель](#восстановление-через-админ-панель)
    * [Восстановление на пустой сервер (используя `restore.php`)](#восстановление-на-пустой-сервер-используя-restorephp)
* [Лицензия](#лицензия)

---

## Возможности

* **Гибкое резервное копирование**: Создание `.tar.gz` архивов, включающих:
    * **Ядро Cockpit CMS**: Системные файлы Cockpit.
    * **Файлы сайта**: Все файлы вашего проекта, кроме папки `cockpit`.
    * **База данных**:
        * Для **Mongolite**: Данные базы данных копируются вместе с файлами ядра Cockpit (хранятся в
          `cockpit/storage/data`).
        * Для **MongoDB**: Создается отдельный дамп базы данных с использованием утилиты `mongodump`.
* **Исключения**: Возможность указывать пути (файлы или директории) для исключения из резервной копии через настройки
  модуля.
* **Управление резервными копиями**:
    * Просмотр списка созданных резервных копий с информацией о размере и дате.
    * Скачивание резервных копий через админ-панель.
    * Удаление резервных копий через админ-панель.
* **Восстановление из резервной копии**:
    * Функциональность восстановления через админ-панель (для рабочего сервера).
    * **Специальный скрипт `restore.php`** для восстановления на новом или "пустом" сервере (вне админ-панели).
* **Удалённое хранилище**:
    * Выгрузка копии каждой резервной копии в **Amazon S3 / любое S3-совместимое хранилище** (MinIO, Yandex Object
      Storage и т. п.), **FTP**, **FTPS** или **SFTP**.
    * Автовыгрузка копий, созданных по расписанию, и — отдельным переключателем — ручных копий; остальные копии
      выгружаются кнопкой в списке.
    * Один список всех копий с двумя колонками-статусами — **«Локально»** и **«В хранилище»**: копия, которая есть
      только в хранилище (локальный файл был удалён), остаётся в списке — её можно скачать обратно на сервер,
      восстановиться из неё или удалить из хранилища.
    * Правила хранения (количество / максимальный возраст) — отдельно для копий на этом сервере и для копий в
      хранилище; действуют на все копии, и созданные по расписанию, и вручную, и работают только при включённом
      расписании.

---

## Требования

### Основные:

* **Cockpit CMS**: v2.x (модуль разрабатывался для этой версии).
* **PHP**: v8.1+ (или выше, в зависимости от требований Cockpit CMS).

### Для удалённого хранилища (опционально):

* **S3**: AWS SDK уже входит в состав Cockpit — ничего устанавливать не нужно.
* **FTP / FTPS**: расширение PHP `ftp` (для FTPS также нужен `openssl`).
* **SFTP**: библиотека `phpseclib`, входящая в состав Cockpit (v3). Если её нет в установке, SFTP недоступен — модуль
  покажет предупреждение во вкладке.
* Для копий по расписанию и выгрузок нужен один из двух режимов (выбирается на вкладке **"Расписание"**):
    * **Воркер очереди** — воркер Cockpit, запущенный один раз как постоянный процесс
      (`php /path/to/cockpit/tower app:worker:start` — из-под systemd, supervisor или `nohup`). Не запускайте воркер
      из cron: команда не определяет уже запущенный воркер, и второй воркер попробует повторить копию, которая ещё
      создаётся. Запущенный из веба воркер работает запросами по 24 секунды, и долгая задача может быть прервана
      посреди процесса — для больших копий запускайте воркер из CLI.
    * **Системный cron** — задание `*/5 * * * * php /path/to/cockpit/addons/Backup/cron.php`: скрипт создаёт копию,
      только когда подошло время очередного запуска.
* Ручные операции (создание копии, выгрузка, восстановление) работают и без воркера: задание выполняется запросом из
  браузера с индикатором прогресса. Лимит времени PHP модуль снимает сам для каждой задачи.

### Для восстановления через скрипт `restore.php`:

* **Расширение PHP `Phar`**: Должно быть включено в конфигурации PHP.
* **Для резервного копирования/восстановления MongoDB**:
    * Функция `shell_exec` должна быть включена в конфигурации PHP.
    * Утилиты `mongodump` и `mongorestore` должны быть установлены на сервере и доступны через PATH.

---

## Установка

1. Скопируйте папку `Backup` из этого репозитория в директорию `your_cockpit_root/addons/`.
   Русский перевод встроен в модуль (`addons/Backup/i18n/ru.php`) — отдельно его копировать не нужно.
   Ваша структура папок должна выглядеть примерно так:
   ```
   your_project_root/
   ├── cockpit/
   │   └── addons/
   │   │   └── Backup/
   │   │       ├── Controller/
   │   │       ├── Helper/
   │   │       │   └── Storage/
   │   │       ├── i18n/
   │   │       │   └── ru.php
   │   │       ├── views/
   │   │       ├── admin.php
   │   │       ├── bootstrap.php
   │   │       ├── cron.php
   │   │       ├── icon.svg
   │   │       ├── info.json
   │   │       └── restore.php
   ```
2. Войдите в админ-панель Cockpit.
3. Перейдите в `Настройки` -> `Резервное копирование`.

---

## Конфигурация

Конфигурация модуля осуществляется через админ-панель Cockpit:

1. В админ-панели перейдите в `Настройки` -> `Резервное копирование`.
2. На вкладке **"Настройки резервного копирования"**:
    * **Конфигурация резервного копирования**: Выберите, какие части системы будут включены в резервную копию (Ядро
      Cockpit, Файлы сайта, База данных).
    * **Исключенные пути**: Укажите пути (относительно корня сайта) для исключения из резервной копии. Например:
      `my_temp_folder`, `cockpit/cache/some_large_files`. Кнопка **"Добавить исключение"** (нижняя панель вкладки)
      добавляет пустую строку в список; пути вступают в силу после **"Сохранить настройки"**.
      **Дополнительная настройка пути для сохранения резервных копий (через файл `cockpit/config/config.php`):**
      По умолчанию резервные копии сохраняются в `your_cockpit_root/backups`. Вы можете изменить это, добавив следующую
      секцию
      в `cockpit/config/config.php`:

```php
<?php
return [
    'backup' => [
        'config' => [
            'backup_path' => '/path_to_your_custom_backups_folder',
        ],
    ],
];
```

3. На вкладке **"Хранилище"** (требуется право `backup/storage`) — опционально, выгрузка копии каждой резервной копии
   в удалённое хранилище:
    * **Тип хранилища**: `S3` или `FTP / FTPS / SFTP`. Недоступные типы (нет расширения PHP или библиотеки) помечаются
      бейджем и не могут быть выбраны.
    * **Подключение**:
        * *S3*: Endpoint (**обязательное поле**; для Amazon S3 укажите `https://s3.<region>.amazonaws.com`, для
          S3-совместимого хранилища — его URL), Регион, Бакет, Ключ доступа, Секретный ключ, Префикс (папка внутри
          бакета).
        * *FTP*: Хост, Порт, Пользователь, Пароль, Путь, **Шифрование** (`FTP — без шифрования`,
          `FTPS — FTP поверх TLS/SSL` или `SFTP — поверх SSH`; стандартный порт выбранного вида подставляется сам),
          Пассивный режим. Для SFTP вкладка дополнительно показывает **Ключ сервера**: ключ запоминается автоматически
          при первом успешном подключении (trust on first use), и при смене ключа на сервере следующие подключения
          отклоняются. После намеренной смены ключа на сервере нажмите **"Забыть ключ"**.
    * **Правила выгрузки**: два независимых переключателя — **Автовыгрузка резервных копий по расписанию**
      (включён по умолчанию) и **Автовыгрузка ручных копий** (выключен по умолчанию). Копии тех видов, у которых
      переключатель выключен, выгружаются кнопкой **"Выгрузить в хранилище"** в списке.
    * **Проверить соединение** проверяет доступы и право записи, выгружая и удаляя небольшой пробный файл.
    * Ключи доступа, секретные ключи и пароли хранятся на сервере и никогда не передаются в браузер. Оставьте поле
      пустым, чтобы сохранить текущее значение.

    **Примечание по безопасности:** FTPS в PHP (`ftp_ssl_connect`) шифрует данные, но не проверяет сертификат сервера.
    По возможности используйте SFTP.

    **Примечание для nginx:** папка с копиями (по умолчанию `your_cockpit_root/backups`) защищена файлом
    `.htaccess`, который nginx игнорирует. Закройте папку в конфигурации сервера, например:

    ```nginx
    location ~ ^/cockpit/backups/ {
        deny all;
        return 404;
    }
    ```

4. На вкладке **"Расписание"** — автоматическое создание копий и правила хранения:
    * **Автоматические резервные копии**: переключатель включает расписание. Ниже — **режим запуска**: **Воркер
      очереди** (задание уходит в очередь Cockpit; вкладка показывает команду запуска и предупреждение, если воркер
      не запущен) или **Системный cron** (вкладка показывает строку для crontab
      `*/5 * * * * php /path/to/cockpit/addons/Backup/cron.php`; скрипт создаёт копию, только когда подошло время
      очередного запуска). Периодичность — **Каждые N минут** (от 5 до 1440), **Ежедневно**, **Еженедельно** (день
      недели) или **Ежемесячно** (день месяца 1–28), с указанием времени и часового пояса. Блок **"Статус"** показывает
      следующий запуск, последний запуск и его ошибку или предупреждение.
    * **Хранение**: сколько копий хранить и их максимальный возраст — отдельно для локальных копий и для копий
      в хранилище (второй блок виден только при настроенном хранилище). Правила действуют на все копии — и созданные
      по расписанию, и вручную — и работают только при включённом расписании. `0` отключает правило.

---

## Использование

### Создание и управление резервными копиями

1. Перейдите в `Настройки` -> `Резервное копирование`.
2. На вкладке **"Список резервных копий"**:
    * Вы увидите единый список всех копий. Две колонки-статуса (требуются право `backup/storage` и настроенное
      хранилище) показывают, где есть каждая копия: **"Локально"** и **"В хранилище"** — галочка, если копия есть,
      прочерк, если её нет (наведите на значок, чтобы увидеть подробности).
    * Для копии, которая есть на этом сервере:
        * **Скачать** (`download`): Скачивает архив резервной копии на ваш компьютер.
        * **Восстановить** (`restore`): Запускает процесс восстановления с текущего сервера. **ВНИМАНИЕ:** Это
          перезапишет существующие файлы и базу данных.
        * **Удалить** (`delete`): Удаляет локальный файл резервной копии.
        * **Выгрузить в хранилище** (`cloud_upload`): Выгружает архив в настроенное удалённое хранилище (требуются право
          `backup/storage` и настроенное хранилище); скрыта для копий, уже находящихся в хранилище.
    * Для копии, которая есть только в хранилище (локальный файл был удалён) — требуются право `backup/storage`:
        * **Скачать на сервер** (`cloud_download`): Скачивает копию на этот сервер как обычную резервную копию (задание
          с прогрессом). Копия остаётся в хранилище, в обеих колонках появляется галочка.
        * **Восстановить** (`restore`): Сначала скачивает копию на сервер, затем показывает обычное подтверждение
          восстановления. Скачанная копия остаётся на сервере даже при отказе.
        * **Удалить из хранилища** (`delete`): Удаляет копию только из хранилища.
    * Кнопка **"Создать резервную копию"** запускает процесс создания новой резервной копии в соответствии с текущими
      настройками.
    * Список обновляется автоматически после каждой операции и при открытии вкладки.

### Восстановление через админ-панель

Восстанавливает текущий сервер из копии, которая находится на нём. Требуется право `backup/restore`.

1. На вкладке **"Список резервных копий"** нажмите **Восстановить** (`restore`) у нужной копии. Для копии, которая есть
   только в хранилище, модуль сначала скачивает её на сервер (задание с индикатором прогресса), затем показывает то же
   подтверждение; скачанная копия остаётся на сервере, даже если вы откажетесь.
2. Прочитайте предупреждение в диалоге: **все текущие файлы будут перезаписаны версией из копии, действие необратимо**;
   для MongoDB — база данных будет удалена и заменена данными из архива. Подтвердите.
3. Восстановление выполняется как задание (с воркером очереди — в воркере, без воркера — запросом из браузера с
   индикатором прогресса). На время процесса сайт недоступен, не закрывайте страницу.

Что восстанавливается, определяет сама копия, а не текущие настройки: восстанавливаются части, сохранённые в копии
(ядро Cockpit, сайт, база данных — Mongolite копированием файлов, MongoDB через `mongorestore` по пути из настроек).
Папка модуля, копии, `storage/data`, временная папка и пути, исключённые из копии, не затрагиваются. После
восстановления модуль очищает кэш Cockpit.

Если восстановление не удалось, модуль откатывает уже заменённые файлы к предыдущему состоянию и показывает ошибку
(в том числе ошибку подключения к MongoDB). Если не удался и откат, предыдущие файлы остаются в папке `rollback_*`
внутри папки модуля — сообщение называет её.

### Восстановление на пустой сервер (используя `restore.php`)

Этот метод предназначен для случаев, когда Cockpit CMS не функционирует или устанавливается на новом сервере.
**ВАЖНО:**

1. **Размещение скрипта `restore.php`**:
    * Скачайте файл `restore.php` из админ-панели: вкладка **"Список резервных копий"**, карточка **"Скрипт
      восстановления"**, ссылка **"Файл скрипта для восстановления из резервной копии: restore.php"**.
    * **Загрузите этот `restore.php` в КОРНЕВУЮ ДИРЕКТОРИЮ ВАШЕГО САЙТА**.
    * Например, если ваш домен `example.com` указывает на `public_html/`, то `restore.php` должен быть в `public_html/`.
      Папка `cockpit` после восстановления будет в `public_html/cockpit`.
2. **Размещение файла резервной копии**:
    * Загрузите ваш `.tar.gz` файл резервной копии в **ту же директорию**, что и скрипт `restore.php`.
3. **Запуск процесса восстановления**:
    * Откройте `restore.php` в браузере (например, `https://yourdomain.ru/restore.php`).
    * Скрипт автоматически обнаружит файлы резервных копий в текущей директории и выберет самый свежий.
    * На странице подтверждения восстановления:
        * Проверьте детали резервной копии.
        * **Убедитесь, что пути к установке Cockpit CMS и папке данных Mongolite указаны корректно.** Скрипт попытается
          предложить пути по умолчанию на основе своего расположения, но они могут потребовать корректировки.
        * Для копии с MongoDB укажите строку подключения к MongoDB: пароль не хранится в копии, поэтому строка в копии
          скрыта (`***`) — замените маску на пароль.
        * Нажмите **"Начать восстановление"**.
    * Скрипт выполнит следующие действия:
        * Извлечет архив во временную директорию.
        * Удалит существующие файлы в целевых директориях (Cockpit, файлы проекта) перед копированием из резервной
          копии.
        * Скопирует файлы ядра Cockpit и файлы проекта.
        * **Установит необходимые права доступа** для всех восстановленных файлов и директорий (папка `config` сохраняет
          права, заданные хостингом).
        * Восстановит базу данных (Mongolite копированием файлов, MongoDB через `mongorestore`).
        * Очистит кэш Cockpit CMS.
        * Удалит временные файлы.
    * После успешного восстановления на странице появится:
        * Ссылка **"Начать сначала"**.
        * Кнопка **"Завершить"** — удаляет файл резервной копии и `restore.php` и открывает сайт.

**ПРЕДУПРЕЖДЕНИЕ:**

* **После успешного восстановления ВЫ ДОЛЖНЫ НЕМЕДЛЕННО УДАЛИТЬ файл `restore.php` с сервера.** Это мощный инструмент,
  который может быть использован злоумышленниками для полного перезаписывания вашего сайта. Используйте кнопку
  **"Завершить"** для безопасной очистки. Если автоматическое удаление не удалось, удалите файлы вручную.

---

## Лицензия

Модуль распространяется под
лицензией [GNU Affero General Public License v3 (AGPLv3)](https://www.gnu.org/licenses/agpl-3.0.html).


---

## Контакты

Автор: Yuriy Plotnikov  
Сайт: https://yuriyplotnikovv.ru
