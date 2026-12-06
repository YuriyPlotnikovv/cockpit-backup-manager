<?php $timezones = $this->module('backup')->scheduleHelper()->getTimezones(); ?>

<tab class="kiss-margin kiss-margin-bottom animated fadeIn" caption="<?= t('Schedule') ?>" name="schedule">
    <div class="kiss-margin-small-bottom">
        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
            <icon class="kiss-margin-small-right kiss-color-primary">
                schedule
            </icon>

            <div class="kiss-text-bold">
                <?= t('Automatic backups') ?>
            </div>
        </div>

        <div class="kiss-color-muted">
            <?= t('Backups created by the schedule are stored with the "auto_backup_" prefix. The retention rules below apply to all backups, scheduled and manual.') ?>
        </div>
    </div>

    <div class="kiss-margin-bottom">
        <kiss-card theme="shadowed">
            <label class="kiss-padding kiss-margin-remove-bottom kiss-bgcolor-contrast kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-color-primary@hover kiss-transition">
                <input type="checkbox" v-model="schedule.enabled" name="scheduleEnabled" hidden>

                <div class="kiss-flex kiss-flex-middle kiss-flex-1">
                    <div class="kiss-size-small">
                        <?= t('Run backups automatically') ?>
                    </div>
                </div>

                <div class="kiss-badge kiss-size-xsmall kiss-text-leading-relaxed kiss-transition"
                     :class="schedule.enabled ? '' : 'kiss-badge-outline'"
                >
                    {{ schedule.enabled ? t('On') : t('Off') }}
                </div>
            </label>
        </kiss-card>
    </div>

    <div class="kiss-flex kiss-flex-column kiss-margin-bottom" v-if="schedule.enabled">
        <kiss-card class="kiss-padding kiss-bgcolor-contrast kiss-margin-bottom" theme="shadowed">
            <div class="kiss-flex kiss-flex-middle kiss-flex-wrap" gap="medium">
                <label class="kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-margin-remove" gap="small">
                    <input class="kiss-margin-remove" type="radio" v-model="schedule.mode" value="worker">

                    <span class="kiss-size-small">
                        <?= t('Queue worker') ?>
                    </span>
                </label>

                <label class="kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-margin-remove" gap="small">
                    <input class="kiss-margin-remove" type="radio" v-model="schedule.mode" value="cron">

                    <span class="kiss-size-small">
                        <?= t('System cron') ?>
                    </span>
                </label>
            </div>
        </kiss-card>

        <template v-if="schedule.mode === 'worker'">
            <kiss-card class="kiss-padding kiss-bgcolor-contrast" theme="shadowed">
                <div class="kiss-color-muted">
                    <?= t('The backup job goes to the Cockpit queue. Start the worker once as a permanent process (systemd, supervisor or nohup):') ?>
                </div>

                <code class="kiss-display-block kiss-text-monospace kiss-size-small kiss-text-bold kiss-margin-small">
                    php {{ workerPath }} app:worker:start
                    <br>
                    nohup php {{ workerPath }} app:worker:start > /dev/null 2>&1 &
                </code>

                <div class="kiss-color-muted">
                    <?= t('Run exactly one worker and do not start it from cron: the command does not detect an already running one, and a second worker would try to repeat a backup that is still in progress.') ?>
                </div>

                <div class="kiss-color-warning kiss-margin-small-top" v-if="scheduleStatus.workerAvailable === false">
                    <icon class="kiss-margin-small-right">
                        warning
                    </icon>

                    <?= t('No queue worker is running: the scheduled job will wait until one is started.') ?>
                </div>
            </kiss-card>
        </template>

        <template v-else>
            <kiss-card class="kiss-padding kiss-bgcolor-contrast" theme="shadowed">
                <div class="kiss-color-muted">
                    <?= t('A cron job starts the backup script every 5 minutes; the script creates a backup only when the scheduled time has come. Add this line to the crontab of the user that owns the Cockpit files:') ?>
                </div>

                <code class="kiss-display-block kiss-text-monospace kiss-size-small kiss-text-bold kiss-margin-small">
                    */5 * * * * php {{ cronPath }}
                </code>

                <div class="kiss-color-muted">
                    <?= t('Replace "php" with the path to the PHP CLI binary if it is not in PATH.') ?>
                </div>

                <div class="kiss-color-warning kiss-margin-small-top" v-if="scheduleStatus.cronPending">
                    <icon class="kiss-margin-small-right">
                        warning
                    </icon>

                    <?= t('The scheduled time has come, but the backup has not been run yet: check that the cron job is set up.') ?>
                </div>
            </kiss-card>
        </template>
    </div>

    <div class="kiss-margin-bottom" v-if="schedule.enabled">
        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
            <icon class="kiss-margin-small-right kiss-color-primary">
                history
            </icon>

            <div class="kiss-text-bold">
                <?= t('Frequency') ?>
            </div>
        </div>

        <kiss-card class="kiss-padding kiss-bgcolor-contrast" theme="shadowed">
            <div class="kiss-flex kiss-flex-wrap kiss-margin-bottom" gap="medium">
                <div class="kiss-flex-1" style="min-width: 150px;">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Repeat') ?>
                    </label>

                    <select class="kiss-input" name="scheduleFrequency" v-model="schedule.frequency">
                        <option value="interval">
                            <?= t('Every N minutes') ?>
                        </option>

                        <option value="daily">
                            <?= t('Daily') ?>
                        </option>

                        <option value="weekly">
                            <?= t('Weekly') ?>
                        </option>

                        <option value="monthly">
                            <?= t('Monthly') ?>
                        </option>
                    </select>
                </div>

                <div class="kiss-flex-1" style="min-width: 150px;" v-if="schedule.frequency === 'interval'">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Interval') ?>
                    </label>

                    <input class="kiss-input"
                           type="number"
                           name="scheduleInterval"
                           v-model.number="schedule.intervalMinutes"
                           min="5"
                           max="1440"
                           step="5"
                    >
                </div>

                <div class="kiss-flex-1" style="min-width: 150px;" v-if="schedule.frequency === 'weekly'">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Day') ?>
                    </label>

                    <select class="kiss-input" name="scheduleWeekday" v-model.number="schedule.weekday">
                        <option v-for="(label, index) in weekdays" :key="index" :value="index + 1">
                            {{ label }}
                        </option>
                    </select>
                </div>

                <div class="kiss-flex-1" style="min-width: 150px;" v-if="schedule.frequency === 'monthly'">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Day of month') ?>
                    </label>

                    <input class="kiss-input"
                           type="number"
                           name="scheduleMonthDay"
                           v-model.number="schedule.monthDay"
                           min="1"
                           max="28"
                    >
                </div>

                <div class="kiss-flex-1" style="min-width: 150px;" v-if="schedule.frequency !== 'interval'">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Time') ?>
                    </label>

                    <input class="kiss-input" type="time" name="scheduleTime" v-model="schedule.time">
                </div>
            </div>

            <div class="kiss-flex kiss-flex-wrap" gap="medium">
                <div class="kiss-flex-1" style="min-width: 150px;">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Time zone') ?>
                    </label>

                    <select class="kiss-input" name="scheduleTimezone" v-model="schedule.timezone">
                        <?php foreach ($timezones as $timezone): ?>
                            <option value="<?= $this->escape($timezone) ?>">
                                <?= $this->escape($timezone) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </kiss-card>
    </div>

    <div class="kiss-margin-bottom" v-if="schedule.enabled">
        <div class="kiss-margin-small-bottom">
            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                <icon class="kiss-margin-small-right kiss-color-primary">
                    dns
                </icon>

                <div class="kiss-text-bold">
                    <?= t('Retention') ?>
                </div>
            </div>

            <div class="kiss-color-muted">
                <?= t('How many backups to keep and when to delete them by age. The rules apply to all copies, scheduled and manual, and work only while the schedule is enabled. 0 disables the rule.') ?>
            </div>
        </div>

        <kiss-card class="kiss-padding kiss-bgcolor-contrast kiss-margin-small-bottom" theme="shadowed">
            <div class="kiss-text-bold kiss-margin-small-bottom">
                <?= t('Copies locally') ?>
            </div>

            <div class="kiss-flex kiss-flex-wrap" gap="medium">
                <div class="kiss-flex-1" style="min-width: 150px;">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Keep count') ?>
                    </label>

                    <input class="kiss-input"
                           type="number"
                           name="retentionLocalCount"
                           v-model.number="schedule.retentionLocalCount"
                           min="0"
                           max="1000"
                    >
                </div>

                <div class="kiss-flex-1" style="min-width: 150px;">
                    <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                        <?= t('Max age, days') ?>
                    </label>

                    <input class="kiss-input"
                           type="number"
                           name="retentionLocalDays"
                           v-model.number="schedule.retentionLocalDays"
                           min="0"
                           max="3650"
                    >
                </div>
            </div>

            <template v-if="storage.type !== 'none'">
                <div class="kiss-text-bold kiss-margin-small-bottom kiss-margin-top">
                    <?= t('Copies in the storage') ?>
                </div>

                <div class="kiss-flex kiss-flex-wrap" gap="medium">
                    <div class="kiss-flex-1" style="min-width: 150px;">
                        <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                            <?= t('Keep count') ?>
                        </label>

                        <input class="kiss-input"
                               type="number"
                               name="retentionRemoteCount"
                               v-model.number="schedule.retentionRemoteCount"
                               min="0"
                               max="1000"
                        >
                    </div>

                    <div class="kiss-flex-1" style="min-width: 150px;">
                        <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                            <?= t('Max age, days') ?>
                        </label>

                        <input class="kiss-input"
                               type="number"
                               name="retentionRemoteDays"
                               v-model.number="schedule.retentionRemoteDays"
                               min="0"
                               max="3650"
                        >
                    </div>
                </div>
            </template>
        </kiss-card>
    </div>

    <div class="kiss-margin-top" v-if="schedule.enabled">
        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
            <icon class="kiss-margin-small-right kiss-color-primary">
                info
            </icon>

            <div class="kiss-text-bold">
                <?= t('Status') ?>
            </div>
        </div>

        <table class="kiss-table">
            <tbody>
            <tr>
                <td width="50%" class="kiss-size-xsmall">
                    <?= t('Next run') ?>
                </td>

                <td class="kiss-size-small kiss-color-muted">
                    {{ scheduleStatus.nextRunAt ? formatDate(scheduleStatus.nextRunAt) : t('Not scheduled') }}
                </td>
            </tr>

            <tr>
                <td width="50%" class="kiss-size-xsmall">
                    <?= t('Last run') ?>
                </td>

                <td class="kiss-size-small kiss-color-muted">
                    <span v-if="!scheduleStatus.lastRun">
                        <?= t('No runs yet') ?>
                    </span>

                    <span class="kiss-flex kiss-flex-middle kiss-flex-inline" gap="small" v-else>
                        <span>
                            {{ formatDate(scheduleStatus.lastRun.slot || scheduleStatus.lastRun.finishedAt) }}
                        </span>

                        <span class="kiss-badge kiss-size-xsmall"
                              :class="runStatusClass(scheduleStatus.lastRun.status)"
                        >
                            {{ runStatusLabel(scheduleStatus.lastRun.status) }}
                        </span>
                    </span>
                </td>
            </tr>

            <tr v-if="scheduleStatus.lastRun && scheduleStatus.lastRun.error">
                <td width="50%" class="kiss-size-xsmall">
                    <?= t('Error') ?>
                </td>

                <td class="kiss-size-small kiss-color-danger">
                    {{ scheduleStatus.lastRun.error }}
                </td>
            </tr>

            <tr v-if="schedule.mode === 'worker' && scheduleStatus.workerAvailable && scheduleStatus.workerWaiting > 120">
                <td width="50%" class="kiss-size-xsmall">
                    <?= t('Warning') ?>
                </td>

                <td class="kiss-size-small kiss-color-warning">
                    <icon class="kiss-margin-small-right">
                        warning
                    </icon>

                    <?= t('The scheduled job has been waiting for a worker for more than 2 minutes. Start the worker using the command above.') ?>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</tab>
