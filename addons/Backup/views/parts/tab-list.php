<?php
$hasRestoreAccess = $this->helper('acl')->isAllowed('backup/restore');
$hasStorageAccess = $this->helper('acl')->isAllowed('backup/storage');
?>

<tab class="kiss-margin kiss-margin-bottom animated fadeIn" caption="<?= t('List of backups') ?>" name="list">
    <div class="kiss-margin-small-bottom kiss-flex kiss-flex-middle kiss-flex-between">
        <div class="kiss-flex kiss-flex-middle">
            <icon class="kiss-margin-small-right kiss-color-primary">
                list
            </icon>

            <div class="kiss-text-bold">
                <?= t('Backups') ?>
            </div>
        </div>

        <span class="kiss-size-small kiss-color-muted animated fadeIn" v-if="backups.length">
            {{ t('Total weight: ') }} {{ formatSize(totalSize) }}
        </span>
    </div>

    <div class="kiss-padding kiss-align-center kiss-color-muted animated fadeIn" v-if="storageUnavailable">
        <icon class="kiss-margin-small-right">
            warning
        </icon>

        <?= t('The storage is not available. The copies in the storage cannot be listed.') ?>
    </div>

    <div class="kiss-padding-larger kiss-align-center kiss-size-large kiss-color-muted animated fadeIn"
         v-if="!allBackups.length"
    >
        <?= t('Backups were not found') ?>
    </div>

    <table class="kiss-table animated fadeIn" v-if="allBackups.length">
        <thead>
        <tr>
            <th width="30" class="kiss-align-center">
                №
            </th>

            <th class="kiss-align-center">
                <?= t('File name') ?>
            </th>

            <th width="100" class="kiss-align-center">
                <?= t('Size') ?>
            </th>

            <th width="150" class="kiss-align-center">
                <?= t('Date') ?>
            </th>

            <?php if ($hasStorageAccess): ?>
                <th width="120" class="kiss-align-center" v-if="savedStorageType !== 'none'">
                    <?= t('Local') ?>
                </th>

                <th width="120" class="kiss-align-center" v-if="savedStorageType !== 'none'">
                    <?= t('In storage') ?>
                </th>
            <?php endif; ?>

            <th width="190" class="kiss-align-center">
                <?= t('Actions') ?>
            </th>
        </tr>
        </thead>

        <tbody>
        <tr class="kiss-transition animated fadeIn" v-for="(backup, index) in allBackups" :key="backup.name">
            <td class="kiss-align-center">
                {{ index + 1 }}
            </td>

            <td class="kiss-text-truncate kiss-text-monospace" :title="backup.name">
                {{ backup.name }}

                <span class="kiss-badge kiss-badge-outline kiss-size-xsmall kiss-text-monospace kiss-margin-small-left"
                      v-if="backup.auto"
                      :title="t('Created by the schedule')"
                >
                    {{ t('Auto') }}
                </span>
            </td>

            <td class="kiss-align-center">
                <div class="kiss-badge kiss-size-xsmall kiss-text-leading-relaxed">
                    {{ formatSize(backup.size) }}
                </div>
            </td>

            <td class="kiss-color-muted kiss-size-small kiss-align-center">
                {{ formatDate(backup.created) }}
            </td>

            <?php if ($hasStorageAccess): ?>
                <td class="kiss-align-center kiss-size-2" v-if="savedStorageType !== 'none'">
                    <icon class="kiss-color-primary" v-if="backup.local" :title="t('Local')">
                        check
                    </icon>

                    <span class="kiss-color-muted" v-else :title="t('Not local')">
                        —
                    </span>
                </td>

                <td class="kiss-align-center kiss-size-2" v-if="savedStorageType !== 'none'">
                    <icon class="kiss-color-primary" v-if="backup.inStorage"
                          :title="t('In storage') + (backup.uploaded ? ' (' + backup.uploaded.type.toUpperCase() + ', ' + formatDate(backup.uploaded.uploadedAt) + ')' : '')"
                    >
                        check
                    </icon>

                    <span class="kiss-color-muted" v-else :title="t('Not in storage')">
                        —
                    </span>
                </td>
            <?php endif; ?>

            <td>
                <div class="kiss-flex kiss-flex-around">
                    <a class="kiss-size-3 kiss-transition"
                       v-if="backup.local"
                       :href="$baseUrl('/backup/downloadBackup?file='+backup.name)"
                       :title="t('Download a backup')"
                       target="_blank"
                       rel="noopener noreferrer"
                    >
                        <icon>
                            download
                        </icon>
                    </a>

                    <?php if ($hasStorageAccess): ?>
                        <a class="kiss-size-3 kiss-transition"
                           href="#"
                           v-if="!backup.local"
                           @click.prevent="downloadRemoteBackup(backup.name)"
                           :title="t('Download to server')"
                        >
                            <icon>
                                cloud_download
                            </icon>
                        </a>

                        <a class="kiss-size-3 kiss-transition"
                           href="#"
                           v-if="backup.local && !backup.inStorage && savedStorageType !== 'none' && !savedAutoUploadManual"
                           @click.prevent="uploadBackup(backup.name)"
                           :title="t('Upload to storage')"
                        >
                            <icon>
                                cloud_upload
                            </icon>
                        </a>
                    <?php endif; ?>

                    <?php if ($hasRestoreAccess): ?>
                        <a class="kiss-size-3 kiss-transition"
                           href="#"
                           @click.prevent="backup.local ? restoreBackup(backup.name) : restoreRemoteBackup(backup.name)"
                           :title="t('Restore a backup')"
                        >
                            <icon>
                                history
                            </icon>
                        </a>
                    <?php endif; ?>

                    <a class="kiss-size-3 kiss-transition"
                       href="#"
                       @click.prevent="backup.local ? deleteBackup(backup.name) : deleteRemoteBackup(backup.name)"
                       :title="backup.local ? t('Delete a backup') : t('Delete from storage')"
                    >
                        <icon>
                            delete
                        </icon>
                    </a>
                </div>
            </td>
        </tr>
        </tbody>
    </table>

    <?php if ($hasRestoreAccess): ?>
        <div class="kiss-margin-top kiss-margin-small-bottom kiss-flex kiss-flex-middle kiss-flex-between">
            <div class="kiss-flex kiss-flex-middle">
                <icon class="kiss-margin-small-right kiss-color-primary">
                    script
                </icon>

                <div class="kiss-text-bold">
                    <?= t('Restore script') ?>
                </div>
            </div>
        </div>

        <kiss-card class="kiss-margin-bottom kiss-padding kiss-bgcolor-contrast kiss-color-muted"
                   theme="shadowed"
        >
            <div class="kiss-size-large kiss-margin-bottom">
                <?= t('Restore script file: ') ?>

                <a class="kiss-text-monospace kiss-transition"
                   :href="$baseUrl('/backup/downloadRestoreScript')"
                   target="_blank"
                   rel="noopener noreferrer"
                >
                    restore.php
                </a>
            </div>

            <div class="kiss-size-large">
                <?= t('Restore script usage instructions') ?>
            </div>

            <div class="kiss-padding">
                <div class="kiss-text-bold">
                    <?= t('File preparation') ?>
                </div>

                <ul>
                    <li>
                        <?= t('Download the file <span class="kiss-text-monospace">restore.php</span> and your <span class="kiss-text-monospace">.tar.gz</span> backup file.') ?>
                    </li>

                    <li>
                        <?= t('Upload BOTH files to the ROOT directory of your site (e.g., to <span class="kiss-text-monospace">/public_html</span>).') ?>
                    </li>
                </ul>

                <div class="kiss-text-bold">
                    <?= t('Starting the restoration process') ?>
                </div>

                <ul>
                    <li>
                        <?= t('Open <span class="kiss-text-monospace">restore.php</span> in your browser (e.g., <span class="kiss-text-monospace" style="word-break: break-word;">https://yourdomain.ru/restore.php</span>).') ?>
                    </li>

                    <li>
                        <?= t('The script will automatically detect backups and suggest the most recent one.') ?>
                    </li>

                    <li>
                        <?= t('Check the backup details and restoration parameters. Adjust default paths if necessary.') ?>
                    </li>

                    <li>
                        <?= t('Click') ?>
                        <span class="kiss-text-bold">"
                            <?= t('Start restoration') ?>"
                        </span>
                        .
                    </li>
                </ul>

                <div class="kiss-text-bold">
                    <?= t('Completion') ?>
                </div>

                <ul class="kiss-margin-remove-bottom">
                    <li>
                        <?= sprintf(t('After the script completes, the restoration logs and buttons "%s" and "%s" will appear on the page.'), t('Start over'), t('Finish')) ?>
                    </li>
                </ul>
            </div>
        </kiss-card>
    <?php endif; ?>
</tab>
