<?php
$moduleInfo = $this->module('backup')->getInfo();
$backups = $this->module('backup')->getBackups();
$settings = $this->module('backup')->getSettings();
$schedule = $this->module('backup')->getSchedule();
$scheduleStatus = $this->module('backup')->getScheduleStatus();
$hasRestoreAccess = $this->helper('acl')->isAllowed('backup/restore');
$hasStorageAccess = $this->helper('acl')->isAllowed('backup/storage');
$remoteBackups = $hasStorageAccess ? $this->module('backup')->getRemoteBackups() : null;
$storage = $hasStorageAccess ? $this->module('backup')->getStorageSettings() : \Backup\Helper\StorageSettings::DEFAULTS;
$storageUnavailable = $hasStorageAccess && ($storage['type'] ?? 'none') !== 'none' && $remoteBackups === null;
$storageAvailability = $this->module('backup')->storageFactory()->getAvailability();
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR;
$weekdays = array_map(static fn(string $weekday): string => t($weekday), [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday',
]);
?>

<script type="module">
    const VIEW_LIST = 'list';
    const VIEW_SETTINGS = 'settings';
    const VIEW_STORAGE = 'storage';
    const VIEW_SCHEDULE = 'schedule';
    const VIEW_ABOUT = 'about';
    const VIEW_PROGRESS = 'progress';
    const RUN_POLL_INTERVAL_MS = 2000;
    const RUN_WAIT_LIMIT_MS = 30 * 60 * 1000;
    const MAX_POLL_FAILURES = 3;
    const SYNC_START_LIMIT_MS = 15000;
    const MAX_SYNC_STARTS = 2;
    const STORAGE_RECHECK_INTERVAL_MS = 30000;
    const FTP_SECURE_LABELS = {
        none: <?= json_encode(t('FTP — without encryption'), $jsonFlags) ?>,
        ssl: <?= json_encode(t('FTPS — FTP over TLS/SSL'), $jsonFlags) ?>,
        sftp: <?= json_encode(t('SFTP — over SSH'), $jsonFlags) ?>,
    };
    const FINISHED_RUN_STATUSES = ['completed', 'failed', 'skipped', 'interrupted', 'cancelled'];
    const RUN_STATUS_LABELS = {
        completed: 'Completed',
        failed: 'Failed',
        interrupted: 'Interrupted',
        skipped: 'Skipped',
        cancelled: 'Cancelled',
        running: 'Running',
        queued: 'Queued',
    };

    export default {
        data() {
            const moduleInfo = <?= json_encode($moduleInfo, $jsonFlags) ?>;
            const settings = <?= json_encode($settings, $jsonFlags) ?>;
            const backups = <?= json_encode($backups, $jsonFlags) ?>;
            const schedule = <?= json_encode($schedule, $jsonFlags) ?>;
            const scheduleStatus = <?= json_encode($scheduleStatus, $jsonFlags) ?>;
            const scheduleDefaults = <?= json_encode(\Backup\Helper\Schedule::DEFAULTS, $jsonFlags) ?>;
            const weekdays = <?= json_encode($weekdays, $jsonFlags) ?>;
            const workerPath = <?= json_encode(str_replace('\\', '/', rtrim($this->path('#root:'), '/\\') . '/tower'), $jsonFlags) ?>;
            const cronPath = <?= json_encode(str_replace('\\', '/', $this->path('backup:cron.php')), $jsonFlags) ?>;
            const hasRestoreAccess = <?= json_encode($hasRestoreAccess, $jsonFlags) ?>;
            const hasStorageAccess = <?= json_encode($hasStorageAccess, $jsonFlags) ?>;
            const storage = <?= json_encode($storage, $jsonFlags) ?>;
            const storageAvailability = <?= json_encode($storageAvailability, $jsonFlags) ?>;
            const storageDefaults = <?= json_encode(\Backup\Helper\StorageSettings::DEFAULTS, $jsonFlags) ?>;
            const storageSftpPort = <?= json_encode(\Backup\Helper\StorageSettings::DEFAULT_SFTP_PORT, $jsonFlags) ?>;
            const storageTypePriority = ['s3', 'ftp'];
            const lastStorageType = storage.type !== 'none'
                ? storage.type
                : storageTypePriority.find(type => storageAvailability[type]) || 's3';
            let nextExclusionIdCounter = 0;
            const initialExclusions = Array.isArray(settings.exclusions)
                ? settings.exclusions
                    .filter(value => typeof value === 'string' && value.trim() !== '')
                    .map(value => ({
                        id: nextExclusionIdCounter++,
                        value: value,
                    }))
                : [];

            const tabNameMap = hasStorageAccess
                ? {0: VIEW_LIST, 1: VIEW_SETTINGS, 2: VIEW_STORAGE, 3: VIEW_SCHEDULE, 4: VIEW_ABOUT}
                : {0: VIEW_LIST, 1: VIEW_SETTINGS, 2: VIEW_SCHEDULE, 3: VIEW_ABOUT};

            return {
                backups: backups,
                remoteBackups: <?= json_encode($remoteBackups, $jsonFlags) ?>,
                storageUnavailable: <?= json_encode($storageUnavailable, $jsonFlags) ?>,
                paths: this.getValidatedPaths(settings.paths),
                exclusions: initialExclusions,
                hasRestoreAccess: hasRestoreAccess,
                hasStorageAccess: hasStorageAccess,
                nextExclusionId: nextExclusionIdCounter,
                originalData: null,
                state: {
                    view: VIEW_LIST,
                    message: '',
                    details: '',
                    warnings: [],
                    isSaving: false,
                    isSavingSchedule: false,
                    isSavingStorage: false,
                    isTestingStorage: false,
                    isCheckingTools: false,
                    testStatus: '',
                    testMessage: '',
                    storageTestRequestId: 0,
                    upload: null,
                    isFinished: false,
                    outcome: '',
                },
                tabNameMap: tabNameMap,
                mongodumpPath: settings.mongodumpPath || '',
                mongorestorePath: settings.mongorestorePath || '',
                mongoToolsStatus: settings.mongoToolsStatus || {},
                isMongoDB: settings.isMongoDB === true,
                hasSitePart: !!(settings.paths && settings.paths.Site && settings.paths.Site.active),
                moduleInfo: moduleInfo,
                schedule: schedule,
                scheduleDefaults: scheduleDefaults,
                scheduleStatus: scheduleStatus,
                originalSchedule: JSON.stringify(schedule),
                weekdays: weekdays,
                workerPath: workerPath,
                cronPath: cronPath,
                storage: storage,
                storageDefaults: storageDefaults,
                storageFtpPort: storageDefaults.ftp.port,
                storageSftpPort: storageSftpPort,
                storageAvailability: storageAvailability,
                savedStorageType: storage.type || 'none',
                savedAutoUploadManual: storage.autoUploadManual === true,
                lastStorageType: lastStorageType,
                originalStorage: JSON.stringify(storage),
                showSecrets: false,
            };
        },

        mounted() {
            this.originalData = this.getCurrentData();

            this.storageRecheckTimer = setInterval(() => {
                if (this.storageUnavailable) {
                    this.refreshBackups();
                }
            }, STORAGE_RECHECK_INTERVAL_MS);
        },

        beforeUnmount() {
            clearInterval(this.storageRecheckTimer);
        },

        watch: {
            mongodumpPath: function () {
                this.scheduleToolsCheck();
            },
            mongorestorePath: function () {
                this.scheduleToolsCheck();
            },

            'storage.type': function (type) {
                this.resetStorageTest();

                if (type !== 'none') {
                    this.lastStorageType = type;
                }
            },

            'storage.s3': {
                deep: true,
                handler() {
                    this.resetStorageTest();
                },
            },

            'storage.ftp': {
                deep: true,
                handler() {
                    this.resetStorageTest();
                },
            },

            'storage.ftp.secure': function (secure, previous) {
                if (Number(this.storage.ftp.port) === this.ftpPortTypes[previous]) {
                    this.storage.ftp.port = this.ftpPortTypes[secure];
                }
            },

            'storage.ftp.port': function (port) {
                const own = this.ftpPortTypes[this.storage.ftp.secure];

                if (Number(port) === own) {
                    return;
                }

                const secure = Object.keys(this.ftpPortTypes).find(type => this.ftpPortTypes[type] === Number(port));

                if (secure) {
                    this.storage.ftp.secure = secure;
                }
            },
        },

        computed: {
            hasChanges() {
                return JSON.stringify(this.getCurrentData()) !== JSON.stringify(this.originalData);
            },

            ftpPortTypes() {
                return {none: this.storageFtpPort, ssl: this.storageFtpPort, sftp: this.storageSftpPort};
            },

            ftpPortMismatch() {
                const port = Number(this.storage.ftp.port);
                const own = this.ftpPortTypes[this.storage.ftp.secure];
                const foreign = Object.entries(this.ftpPortTypes).find(([type, defaultPort]) => defaultPort === port && defaultPort !== own);

                if (!foreign) {
                    return '';
                }

                return App.i18n.get('Port %s is the default port of another connection type', String(port))
                    + ' (' + FTP_SECURE_LABELS[foreign[0]] + '). ' + App.i18n.get('Check the port or the security type.');
            },

            hasScheduleChanges() {
                return JSON.stringify(this.schedule) !== this.originalSchedule;
            },

            hasStorageChanges() {
                return JSON.stringify(this.storage) !== this.originalStorage;
            },

            storageEnabled: {
                get() {
                    return this.storage.type !== 'none';
                },
                set(enabled) {
                    this.storage.type = enabled ? this.lastStorageType : 'none';
                },
            },

            storageTestClass() {
                if (this.state.testStatus === 'success') {
                    return 'kiss-color-success';
                }

                if (this.state.testStatus === 'error') {
                    return 'kiss-color-danger';
                }

                return '';
            },

            storageTestIcon() {
                if (this.state.isTestingStorage) {
                    return 'electrical_services';
                }

                if (this.state.testStatus === 'success') {
                    return 'check_circle';
                }

                if (this.state.testStatus === 'error') {
                    return 'error';
                }

                return 'electrical_services';
            },

            storageTestLabel() {
                if (this.state.isTestingStorage) {
                    return App.i18n.get('Testing...');
                }

                if (this.state.testStatus === 'success') {
                    return App.i18n.get('Connected');
                }

                if (this.state.testStatus === 'error') {
                    return App.i18n.get('Connection error');
                }

                return App.i18n.get('Test connection');
            },

            uploadPercent() {
                const upload = this.state.upload;

                if (!upload || !(upload.total > 0)) {
                    return 0;
                }

                return Math.min(99, Math.floor(upload.bytes / upload.total * 100));
            },

            totalSize() {
                return this.backups.reduce((total, backup) => total + backup.size, 0);
            },

            allBackups() {
                const local = this.backups.map(backup => ({
                    name: backup.name,
                    size: backup.size,
                    created: backup.created,
                    auto: backup.auto === true,
                    local: true,
                    inStorage: !!backup.uploaded,
                    uploaded: backup.uploaded || null,
                }));

                const remote = (Array.isArray(this.remoteBackups) ? this.remoteBackups : []).map(remote => ({
                    name: remote.name,
                    size: remote.size,
                    created: remote.time,
                    auto: String(remote.name || '').startsWith('auto_backup_'),
                    local: false,
                    inStorage: true,
                    uploaded: null,
                }));

                return [...local, ...remote].sort((a, b) => (b.created || 0) - (a.created || 0));
            },
        },

        methods: {
            getCurrentData() {
                try {
                    const currentPaths = this.paths.map(path => ({
                        code: String(path?.code || ''),
                        active: Boolean(path?.active),
                    }));
                    const currentExclusions = this.exclusions
                        .map(exclusion => String(exclusion?.value || ''))
                        .filter(value => value.trim().length > 0);

                    return {
                        paths: currentPaths,
                        exclusions: currentExclusions,
                        mongodumpPath: this.mongodumpPath,
                        mongorestorePath: this.mongorestorePath,
                    };
                }
                catch (error) {
                    return {
                        paths: [],
                        exclusions: [],
                        mongodumpPath: '',
                        mongorestorePath: '',
                    };
                }
            },

            async runQueued(request, config = {}) {
                const previousView = this.state.view;
                this.state.view = VIEW_PROGRESS;
                this.state.message = config.message || '';
                this.state.details = config.details || '';
                this.state.warnings = [];
                this.state.upload = null;
                this.state.isFinished = false;
                this.state.outcome = '';

                let response;

                try {
                    response = await request();
                }
                catch (error) {
                    this.state.view = previousView;
                    throw error;
                }

                try {
                    if (response.mode === 'sync') {
                        this.startSyncJob(response.runId);
                    }

                    const result = await this.waitForRun(response.runId, config.message || '');

                    this.state.message = result.message;
                    this.state.details = result.runError || '';
                    this.state.warnings = result.runWarnings || [];
                    this.state.outcome = this.getRunOutcome(result.run.status);
                    this.state.isFinished = true;
                    await this.refreshBackups();

                    return result;
                }
                catch (error) {
                    this.state.message = error?.message || App.i18n.get('Request failed. Please try again.');
                    this.state.details = error?.details || '';
                    this.state.isFinished = true;
                    this.state.outcome = 'error';
                }
            },

            getRunOutcome(status) {
                if (status === 'failed') {
                    return 'error';
                }

                return status === 'completed' ? 'success' : 'neutral';
            },

            startSyncJob(runId) {
                return App.request('/backup/runJob', {run: runId}).catch(() => null);
            },

            async waitForRun(runId, title = '') {
                const startedAt = Date.now();
                let failures = 0;
                let syncRestarts = 0;
                let lastRestartAt = Date.now();

                while (Date.now() - startedAt < RUN_WAIT_LIMIT_MS) {
                    let response;

                    try {
                        response = await App.request('/backup/getRunStatus', {run: runId});
                        failures = 0;
                    }
                    catch (error) {
                        failures++;

                        if (failures >= MAX_POLL_FAILURES) {
                            throw error;
                        }

                        await this.delay(RUN_POLL_INTERVAL_MS);
                        continue;
                    }

                    const status = response.run?.status || '';

                    if (FINISHED_RUN_STATUSES.includes(status)) {
                        if (status === 'failed') {
                            throw {message: response.message, details: response.runError || ''};
                        }

                        return response;
                    }

                    if (status === 'queued' && response.run?.sync) {
                        if (Date.now() - lastRestartAt >= SYNC_START_LIMIT_MS) {
                            if (++syncRestarts > MAX_SYNC_STARTS) {
                                throw new Error(App.i18n.get('The job could not be started. Please try again.'));
                            }

                            lastRestartAt = Date.now();
                            this.startSyncJob(runId);
                        }
                    } else {
                        syncRestarts = 0;
                    }

                    this.state.message = title || response.message;
                    this.state.details = title && response.message && response.message !== title ? response.message : '';
                    this.state.upload = response.run?.upload || null;
                    await this.delay(RUN_POLL_INTERVAL_MS);
                }

                throw new Error(App.i18n.get('The wait limit has been reached. The job is still running in the background.'));
            },

            delay(milliseconds) {
                return new Promise(resolve => setTimeout(resolve, milliseconds));
            },

            async createBackup() {
                try {
                    await this.runQueued(() => App.request('/backup/createBackup'), {
                        message: App.i18n.get('Creating a backup... It may take a few minutes'),
                        details: App.i18n.get('Please do not close this page'),
                    });
                    await this.fetchScheduleStatus();
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            async restoreBackup(filename) {
                if (!this.hasRestoreAccess) {
                    return;
                }

                let info = null;

                try {
                    const response = await App.request('/backup/getBackupInfo', {file: filename});
                    info = response.info || null;
                }
                catch (error) {
                    this.showNotification(error);
                    return;
                }

                const confirmed = await this.confirmAction(this.getRestoreWarning(info));

                if (!confirmed) return;

                try {
                    await this.runQueued(() => App.request('/backup/restoreBackup', {file: filename}), {
                        message: App.i18n.get('Restoring from backup...'),
                        details: App.i18n.get('Your site will be unavailable during this process'),
                    });
                    await this.fetchSettings();
                    this.originalData = this.getCurrentData();
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            getRestoreWarning(info) {
                let warning = App.i18n.get('<strong>WARNING!</strong><br><br>This will overwrite all current files with the backup version. This action cannot be undone.');
                const parts = info && Array.isArray(info.parts) ? info.parts : [];

                if (info && (info.database?.type || '') === 'mongodb' && parts.includes('database')) {
                    warning += `<br><br>${App.i18n.get('The MongoDB database will be dropped and replaced by the data from the archive.')}`;
                }

                return warning;
            },

            async refreshBackups() {
                try {
                    const response = await App.request('/backup/getBackups');
                    this.backups = response.backups;
                }
                catch (error) {
                    this.showNotification(error);
                }

                if (!this.hasStorageAccess || (this.savedStorageType || 'none') === 'none') {
                    this.remoteBackups = null;
                    this.storageUnavailable = false;
                    return;
                }

                try {
                    const response = await App.request('/backup/getRemoteBackups');
                    this.remoteBackups = response.remoteBackups;
                    this.storageUnavailable = response.remoteBackups === null;
                }
                catch (error) {
                    this.storageUnavailable = false;
                }
            },

            async deleteBackup(filename) {
                const confirmed = await this.confirmAction(
                    App.i18n.get('Are you sure you want to delete this backup? This action cannot be undone.'),
                );

                if (!confirmed) return;

                try {
                    const response = await App.request('/backup/deleteBackup', {file: filename});
                    this.showNotification(response);
                    await this.refreshBackups();
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            async downloadRemoteBackup(filename) {
                try {
                    await this.runQueued(() => App.request('/backup/downloadRemoteBackup', {file: filename}), {
                        message: App.i18n.get('Downloading the copy from the storage...'),
                        details: App.i18n.get('Please do not close this page'),
                    });
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            async restoreRemoteBackup(filename) {
                if (!this.hasRestoreAccess || !this.hasStorageAccess) {
                    return;
                }

                const result = await this.runQueued(() => App.request('/backup/downloadRemoteBackup', {file: filename}), {
                    message: App.i18n.get('Downloading the copy from the storage...'),
                    details: App.i18n.get('Please do not close this page'),
                }).catch(error => {
                    this.showNotification(error);
                    return null;
                });

                if (!result || (result.run?.status || '') !== 'completed') {
                    return;
                }

                this.finishTask();
                await this.restoreBackup(filename);
            },

            async deleteRemoteBackup(filename) {
                const confirmed = await this.confirmAction(
                    App.i18n.get('Are you sure you want to delete this copy from the storage? This action cannot be undone.'),
                );

                if (!confirmed) return;

                try {
                    const response = await App.request('/backup/deleteRemoteBackup', {file: filename});
                    this.showNotification(response);
                    await this.refreshBackups();
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            addExclusion() {
                this.exclusions.push({
                    id: this.nextExclusionId++,
                    value: '',
                });

                this.$nextTick(() => {
                    const inputs = document.querySelectorAll('[name="exclusion"]');

                    if (inputs.length > 0) {
                        inputs[inputs.length - 1].focus();
                    }
                });
            },

            removeExclusion(index) {
                this.exclusions.splice(index, 1);
            },

            scheduleToolsCheck() {
                if (!this.isMongoDB) return;

                clearTimeout(this.toolsCheckTimer);
                this.toolsCheckTimer = setTimeout(() => this.checkTools(), 500);
            },

            async checkTools() {
                if (!this.isMongoDB) return;

                this.state.isCheckingTools = true;

                try {
                    const response = await App.request('/backup/checkTools', {
                        mongodumpPath: this.mongodumpPath.trim(),
                        mongorestorePath: this.mongorestorePath.trim(),
                    });
                    this.mongoToolsStatus = (response && response.mongoToolsStatus) || {};
                }
                catch (error) {
                    // The status is informational: a failed check leaves the previous badges as they are
                }
                finally {
                    this.state.isCheckingTools = false;
                }
            },

            async saveSettings() {
                this.state.isSaving = true;

                try {
                    const payload = {
                        inclusions: this.paths.filter(path => path.active).map(path => path.code),
                        exclusions: this.exclusions
                            .map(item => item.value.trim())
                            .filter(value => value),
                        mongodumpPath: this.mongodumpPath.trim(),
                        mongorestorePath: this.mongorestorePath.trim(),
                    };

                    if (payload.inclusions.length === 0) {
                        throw new Error(App.i18n.get('Please select at least one section to include in the backup'));
                    }

                    const response = await App.request('/backup/saveSettings', payload);
                    await this.fetchSettings();
                    this.originalData = this.getCurrentData();
                    this.showNotification(response);
                }
                catch (error) {
                    this.showNotification(error);
                }
                finally {
                    this.state.isSaving = false;
                }
            },

            async fetchSettings() {
                try {
                    const response = await App.request('/backup/getSettings', {});
                    if (response) {
                        this.paths = this.getValidatedPaths(response.paths);
                        let nextExclusionIdCounter = 0;
                        this.exclusions = Array.isArray(response.exclusions)
                            ? response.exclusions
                                .filter(value => typeof value === 'string' && value.trim() !== '')
                                .map(value => ({
                                    id: nextExclusionIdCounter++,
                                    value: value,
                                }))
                            : [];
                        this.nextExclusionId = nextExclusionIdCounter;
                        this.mongodumpPath = response.mongodumpPath || '';
                        this.mongorestorePath = response.mongorestorePath || '';
                        this.mongoToolsStatus = response.mongoToolsStatus || {};
                        this.isMongoDB = response.isMongoDB === true;
                        this.hasSitePart = !!(response.paths && response.paths.Site && response.paths.Site.active);
                    }
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            async saveSchedule() {
                this.state.isSavingSchedule = true;

                try {
                    const response = await App.request('/backup/saveSchedule', {...this.schedule});
                    this.setSchedule(response.schedule || this.schedule);
                    this.showNotification(response);
                    await this.fetchScheduleStatus();
                }
                catch (error) {
                    this.showNotification(error);
                }
                finally {
                    this.state.isSavingSchedule = false;
                }
            },

            async uploadBackup(filename) {
                if (!this.hasStorageAccess) {
                    return;
                }

                try {
                    await this.runQueued(() => App.request('/backup/uploadBackup', {file: filename}), {
                        message: App.i18n.get('Uploading the backup to the storage...'),
                        details: App.i18n.get('Please do not close this page'),
                    });
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            setStorage(storage) {
                this.storage = JSON.parse(JSON.stringify(storage));
                this.originalStorage = JSON.stringify(this.storage);
                this.savedStorageType = this.storage.type || 'none';
                this.savedAutoUploadManual = this.storage.autoUploadManual === true;
            },

            async saveStorage() {
                this.state.isSavingStorage = true;

                try {
                    const response = await App.request('/backup/saveStorage', {...this.storage});
                    this.setStorage(response.storage);
                    this.showNotification(response);
                }
                catch (error) {
                    this.showNotification(error);
                }
                finally {
                    this.state.isSavingStorage = false;
                }
            },

            async testStorage() {
                const requestId = ++this.state.storageTestRequestId;

                this.state.isTestingStorage = true;
                this.state.testStatus = '';
                this.state.testMessage = '';

                try {
                    const response = await App.request('/backup/testStorage', {...this.storage});

                    this.state.isTestingStorage = false;

                    if (response.hostKey) {
                        this.storage.ftp.hostKey = response.hostKey;
                        await this.$nextTick();
                    }

                    this.applyStorageTestResult(requestId, 'success', response.message);
                }
                catch (error) {
                    this.applyStorageTestResult(requestId, 'error', error?.details || error?.message || App.i18n.get('Request failed. Please try again.'));
                }
                finally {
                    if (requestId === this.state.storageTestRequestId) {
                        this.state.isTestingStorage = false;
                    }
                }
            },

            async forgetHostKey() {
                const confirmed = await this.confirmAction(
                    App.i18n.get('Are you sure you want to forget the remembered server key? It will be remembered again at the next successful connection.'),
                );

                if (!confirmed) return;

                try {
                    const response = await App.request('/backup/forgetHostKey', {});
                    this.storage.ftp.hostKey = '';
                    this.showNotification(response);
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            applyStorageTestResult(requestId, status, message) {
                if (requestId !== this.state.storageTestRequestId) {
                    return;
                }

                this.state.testStatus = status;
                this.state.testMessage = message;
            },

            resetStorageTest() {
                if (this.state.isTestingStorage) {
                    this.state.storageTestRequestId++;
                    this.state.isTestingStorage = false;
                }

                this.state.testStatus = '';
                this.state.testMessage = '';
            },

            async fetchScheduleStatus() {
                try {
                    const response = await App.request('/backup/getScheduleStatus', {});

                    if (response) {
                        this.scheduleStatus = {
                            nextRunAt: response.nextRunAt || 0,
                            lastRun: response.lastRun || null,
                            workerWaiting: response.workerWaiting || 0,
                            workerAvailable: response.workerAvailable !== false,
                            cronPending: response.cronPending === true,
                        };
                    }
                }
                catch (error) {
                    this.showNotification(error);
                }
            },

            setSchedule(schedule) {
                this.schedule = {...schedule};
                this.originalSchedule = JSON.stringify(this.schedule);
            },

            runStatusLabel(status) {
                const key = RUN_STATUS_LABELS[status] || 'Queued';

                return App.i18n.get(key);
            },

            runStatusClass(status) {
                if (status === 'completed') {
                    return 'kiss-bgcolor-success';
                }

                if (status === 'failed' || status === 'interrupted') {
                    return 'kiss-bgcolor-danger';
                }

                return 'kiss-badge-outline';
            },

            finishTask() {
                this.state.view = VIEW_LIST;
                this.state.message = '';
                this.state.details = '';
                this.state.warnings = [];
                this.state.upload = null;
                this.state.isFinished = false;
                this.state.outcome = '';
                this.refreshBackups();
            },

            showNotification(response) {
                const message = response?.message || App.i18n.get('Request failed. Please try again.');
                const type = response?.success ? 'success' : 'error';

                App.ui.notify(message, type);
            },

            async confirmAction(message) {
                return new Promise((resolve) => {
                    App.ui.confirm(message, () => resolve(true), () => resolve(false));
                });
            },

            handleTabClick(event) {
                const targetLink = event.target.closest('.kiss-tabs-nav-link');

                if (targetLink) {
                    this.switchTab(targetLink.getAttribute('index'));
                }
            },

            handleTabKeydown(event) {
                const tabsEl = event.currentTarget;
                const activeLink = tabsEl.querySelector('.kiss-tabs-nav-link[aria-selected="true"]');
                const index = activeLink ? activeLink.getAttribute('index') : null;

                this.switchTab(index);
            },

            switchTab(index) {
                if (index === null || !this.tabNameMap[index] || this.state.view === VIEW_PROGRESS) {
                    return;
                }

                if (this.state.view === VIEW_STORAGE && this.tabNameMap[index] !== VIEW_STORAGE) {
                    this.resetStorageTest();
                    this.showSecrets = false;
                }

                this.state.view = this.tabNameMap[index];

                if (this.state.view === VIEW_SCHEDULE) {
                    this.fetchScheduleStatus();
                }
            },

            formatSize(totalSize) {
                if (!Number.isFinite(totalSize) || totalSize <= 0) {
                    return '0 Bytes';
                }

                const KILOBYTE_MULTIPLIER = 1024;
                const DATA_SIZE_UNITS = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB'];

                const currentUnitIndex = Math.min(
                    Math.floor(Math.log(totalSize) / Math.log(KILOBYTE_MULTIPLIER)),
                    DATA_SIZE_UNITS.length - 1,
                );

                return parseFloat((totalSize / Math.pow(KILOBYTE_MULTIPLIER, currentUnitIndex)).toFixed(2)) + ' ' + DATA_SIZE_UNITS[currentUnitIndex];
            },

            formatDate(timestamp) {
                const date = new Date(timestamp * 1000);

                return new Intl.DateTimeFormat(undefined, {
                    year: 'numeric', month: 'numeric', day: 'numeric',
                    hour: 'numeric', minute: 'numeric', second: 'numeric',
                }).format(date);
            },

            getValidatedPaths(pathsData) {
                if (Array.isArray(pathsData)) {
                    return pathsData;
                }

                if (pathsData && typeof pathsData === 'object') {
                    return Object.values(pathsData);
                }

                return [];
            },
        },
    };
</script>
