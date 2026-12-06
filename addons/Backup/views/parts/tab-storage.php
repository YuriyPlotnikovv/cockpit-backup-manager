<tab class="kiss-margin kiss-margin-bottom animated fadeIn" caption="<?= t('Storage') ?>" name="storage">
    <div class="kiss-margin-small-bottom">
        <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
            <icon class="kiss-margin-small-right kiss-color-primary">
                cloud_upload
            </icon>

            <div class="kiss-text-bold">
                <?= t('Remote storage') ?>
            </div>
        </div>

        <div class="kiss-color-muted">
            <?= t('Upload a copy of a backup to a remote storage. Kinds of backups to upload automatically are set by the rules below.') ?>
        </div>
    </div>

    <div class="kiss-margin-bottom">
        <kiss-card theme="shadowed">
            <label class="kiss-padding kiss-margin-remove-bottom kiss-bgcolor-contrast kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-color-primary@hover kiss-transition">
                <input type="checkbox" v-model="storageEnabled" name="storageEnabled" hidden>

                <div class="kiss-flex kiss-flex-middle kiss-flex-1">
                    <div class="kiss-size-small">
                        <?= t('Upload backups to a remote storage') ?>
                    </div>
                </div>

                <div class="kiss-badge kiss-size-xsmall kiss-text-leading-relaxed kiss-transition"
                     :class="storageEnabled ? '' : 'kiss-badge-outline'"
                >
                    {{ storageEnabled ? t('On') : t('Off') }}
                </div>
            </label>
        </kiss-card>
    </div>

    <div class="kiss-flex kiss-flex-column kiss-margin-bottom" v-if="storageEnabled">
        <kiss-card class="kiss-padding kiss-bgcolor-contrast" theme="shadowed">
            <div class="kiss-flex kiss-flex-middle kiss-flex-wrap" gap="medium">
                <label class="kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-margin-remove" gap="small">
                    <input class="kiss-margin-remove"
                           type="radio"
                           v-model="storage.type"
                           value="s3"
                           :disabled="!storageAvailability.s3"
                    >

                    <span class="kiss-size-small">
                        <?= t('S3') ?>
                    </span>
                </label>

                <label class="kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-margin-remove" gap="small">
                    <input class="kiss-margin-remove"
                           type="radio"
                           v-model="storage.type"
                           value="ftp"
                           :disabled="!storageAvailability.ftp"
                    >

                    <span class="kiss-size-small">
                        <?= t('FTP / FTPS / SFTP') ?>
                    </span>
                </label>
            </div>

            <div class="kiss-flex kiss-flex-middle kiss-flex-wrap kiss-margin-top"
                 gap="medium"
                 v-if="!storageAvailability.s3 || !storageAvailability.ftp"
            >
                <icon class="kiss-color-warning" size="large">
                    warning
                </icon>

                <span class="kiss-size-small kiss-color-muted">
                    <template v-if="!storageAvailability.s3 && !storageAvailability.ftp">
                        <?= t('Neither the AWS SDK nor the PHP ftp extension is available on this server: the remote storage cannot be used.') ?>
                    </template>

                    <template v-else-if="!storageAvailability.s3">
                        <?= t('S3 storage is not available: the AWS SDK is missing on this server.') ?>
                    </template>

                    <template v-else>
                        <?= t('FTP is not available: the PHP ftp extension is missing on this server.') ?>
                    </template>
                </span>
            </div>
        </kiss-card>

        <div class="kiss-margin-top">
            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                <icon class="kiss-margin-small-right kiss-color-primary">
                    key
                </icon>

                <div class="kiss-text-bold">
                    <?= t('Connection') ?>
                </div>
            </div>

            <kiss-card class="kiss-padding kiss-bgcolor-contrast" theme="shadowed">
                <template v-if="storage.type === 's3'">
                    <div class="kiss-flex kiss-flex-wrap kiss-margin-bottom" gap="medium">
                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Endpoint') ?>
                            </label>

                            <input class="kiss-input kiss-text-monospace"
                                   type="text"
                                   name="s3Endpoint"
                                   v-model="storage.s3.endpoint"
                                   placeholder="https://s3.example.com"
                                   autocomplete="off"
                            >
                        </div>

                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Region') ?>
                            </label>

                            <input class="kiss-input"
                                   type="text"
                                   name="s3Region"
                                   v-model="storage.s3.region"
                                   placeholder="us-east-1"
                            >
                        </div>
                    </div>

                    <div class="kiss-flex kiss-flex-wrap kiss-margin-bottom" gap="medium">
                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Bucket') ?>
                            </label>

                            <input class="kiss-input kiss-text-monospace"
                                   type="text"
                                   name="s3Bucket"
                                   v-model="storage.s3.bucket"
                                   autocomplete="off"
                            >
                        </div>

                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Prefix') ?>
                            </label>

                            <input class="kiss-input kiss-text-monospace"
                                   type="text"
                                   name="s3Prefix"
                                   v-model="storage.s3.prefix"
                                   placeholder="backups"
                            >
                        </div>
                    </div>

                    <div class="kiss-flex kiss-flex-wrap" gap="medium">
                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Access key') ?>
                            </label>

                            <div class="kiss-position-relative">
                                <input class="kiss-input kiss-padding-larger-end kiss-text-monospace"
                                       :type="showSecrets ? 'text' : 'password'"
                                       name="s3AccessKey"
                                       v-model="storage.s3.accessKey"
                                       :placeholder="storage.s3.hasAccessKey ? t('Leave empty to keep the current one') : '********'"
                                       autocomplete="new-password"
                                >

                                <button class="kiss-color-muted kiss-button-blank kiss-position-absolute kiss-cursor-pointer kiss-transition kiss-position-top-right kiss-color-primary@hover"
                                        type="button"
                                        style="padding:0.8rem"
                                        @click="showSecrets = !showSecrets"
                                        :title="showSecrets ? t('Hide') : t('Show')"
                                >
                                    <icon size="larger">
                                        {{ showSecrets ? 'visibility_off' : 'visibility' }}
                                    </icon>
                                </button>
                            </div>
                        </div>

                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Secret key') ?>
                            </label>

                            <div class="kiss-position-relative">
                                <input class="kiss-input kiss-padding-larger-end kiss-text-monospace"
                                       :type="showSecrets ? 'text' : 'password'"
                                       name="s3SecretKey"
                                       v-model="storage.s3.secretKey"
                                       :placeholder="storage.s3.hasSecretKey ? t('Leave empty to keep the current one') : '********'"
                                       autocomplete="new-password"
                                >

                                <button class="kiss-color-muted kiss-button-blank kiss-position-absolute kiss-cursor-pointer kiss-transition kiss-position-top-right kiss-color-primary@hover"
                                        type="button"
                                        style="padding:0.8rem"
                                        @click="showSecrets = !showSecrets"
                                        :title="showSecrets ? t('Hide') : t('Show')"
                                >
                                    <icon size="larger">
                                        {{ showSecrets ? 'visibility_off' : 'visibility' }}
                                    </icon>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <template v-else>
                    <div class="kiss-flex kiss-flex-wrap kiss-margin-bottom" gap="medium">
                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Host') ?>
                            </label>

                            <input class="kiss-input kiss-text-monospace"
                                   type="text"
                                   name="ftpHost"
                                   v-model="storage.ftp.host"
                                   placeholder="ftp.example.com"
                                   autocomplete="off"
                            >
                        </div>

                        <div style="width: 100px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Port') ?>
                            </label>

                            <input class="kiss-input"
                                   type="number"
                                   name="ftpPort"
                                   v-model.number="storage.ftp.port"
                                   min="1"
                                   max="65535"
                                   :placeholder="String(ftpPortTypes[storage.ftp.secure])"
                            >
                        </div>

                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Security') ?>
                            </label>

                            <select class="kiss-input" name="ftpSecure" v-model="storage.ftp.secure">
                                <option value="none" :disabled="!storageAvailability.ftp">
                                    <?= t('FTP — without encryption') ?>
                                </option>

                                <option value="ssl" :disabled="!storageAvailability.ftps">
                                    <?= t('FTPS — FTP over TLS/SSL') ?>
                                </option>

                                <option value="sftp" :disabled="!storageAvailability.sftp">
                                    <?= t('SFTP — over SSH') ?>
                                </option>
                            </select>

                            <div class="kiss-size-xsmall kiss-color-muted kiss-margin-small-top"
                                 v-if="!storageAvailability.sftp"
                            >
                                <?= t('The phpseclib library is missing in Cockpit') ?>
                            </div>

                            <div class="kiss-size-xsmall kiss-color-muted kiss-margin-small-top"
                                 v-else-if="!storageAvailability.ftps"
                            >
                                <?= t('PHP ftp or openssl extension is missing') ?>
                            </div>
                        </div>
                    </div>

                    <div class="kiss-flex kiss-flex-wrap kiss-margin-bottom" gap="medium">
                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('User') ?>
                            </label>

                            <input class="kiss-input kiss-text-monospace"
                                   type="text"
                                   name="ftpUser"
                                   v-model="storage.ftp.user"
                                   autocomplete="off"
                            >
                        </div>

                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Password') ?>
                            </label>

                            <div class="kiss-position-relative">
                                <input class="kiss-input kiss-padding-larger-end"
                                       :type="showSecrets ? 'text' : 'password'"
                                       name="ftpPassword"
                                       v-model="storage.ftp.password"
                                       :placeholder="storage.ftp.hasPassword ? t('Leave empty to keep the current one') : '********'"
                                       autocomplete="new-password"
                                >

                                <button class="kiss-color-muted kiss-button-blank kiss-position-absolute kiss-cursor-pointer kiss-transition kiss-position-top-right kiss-color-primary@hover"
                                        type="button"
                                        style="padding:0.8rem"
                                        @click="showSecrets = !showSecrets"
                                        :title="showSecrets ? t('Hide') : t('Show')"
                                >
                                    <icon size="larger">
                                        {{ showSecrets ? 'visibility_off' : 'visibility' }}
                                    </icon>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="kiss-flex kiss-flex-wrap kiss-margin-bottom" gap="medium">
                        <div class="kiss-flex-1" style="min-width: 150px;">
                            <label class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Path') ?>
                            </label>

                            <input class="kiss-input kiss-text-monospace"
                                   type="text"
                                   name="ftpPath"
                                   v-model="storage.ftp.path"
                                   placeholder="backups"
                            >
                        </div>
                    </div>

                    <div class="kiss-flex kiss-flex-middle kiss-flex-between kiss-flex-wrap kiss-margin-bottom"
                         gap="medium"
                         v-if="storage.ftp.secure === 'sftp'"
                    >
                        <div>
                            <div class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Server key') ?>
                            </div>

                            <div class="kiss-text-monospace kiss-size-small"
                                 v-if="storage.ftp.hostKey"
                            >
                                {{ storage.ftp.hostKey }}
                            </div>

                            <div class="kiss-size-xsmall kiss-color-muted"
                                 v-else
                            >
                                <?= t('Not remembered yet: the key shown by the server will be remembered at the first successful connection.') ?>
                            </div>
                        </div>

                        <button class="kiss-button kiss-button-outline kiss-button-small"
                                type="button"
                                @click="forgetHostKey"
                                v-if="storage.ftp.hostKey"
                        >
                            <?= t('Forget the key') ?>
                        </button>
                    </div>

                    <label class="kiss-flex kiss-flex-middle kiss-flex-between kiss-cursor-pointer"
                           v-if="storage.ftp.secure !== 'sftp'"
                    >
                        <div>
                            <div class="kiss-size-small kiss-text-bold kiss-color-muted kiss-margin-small-bottom">
                                <?= t('Passive mode') ?>
                            </div>

                            <div class="kiss-size-xsmall kiss-color-muted">
                                <?= t('Data connection is opened by the client. Disable only when the FTP server requires the opposite.') ?>
                            </div>
                        </div>

                        <field-boolean v-model="storage.ftp.passive"></field-boolean>
                    </label>
                </template>
            </kiss-card>

            <div class="kiss-color-warning kiss-margin-small-top"
                 v-if="storage.type === 'ftp' && storage.ftp.secure === 'ssl'"
            >
                <icon class="kiss-margin-small-right">
                    warning
                </icon>

                <?= t('FTPS in PHP does not verify the server certificate. Prefer SFTP when possible.') ?>
            </div>

            <div class="kiss-flex kiss-flex-middle kiss-margin-small-top"
                 gap="small"
                 v-if="storage.type === 'ftp' && ftpPortMismatch"
            >
                <icon class="kiss-color-warning" size="small">
                    warning
                </icon>

                <span class="kiss-size-small kiss-color-warning">
                    {{ ftpPortMismatch }}
                </span>
            </div>
        </div>
    </div>

    <div class="kiss-flex kiss-flex-column kiss-margin-bottom" v-if="storageEnabled">
        <div class="kiss-margin-small-bottom">
            <div class="kiss-flex kiss-flex-middle kiss-margin-small-bottom">
                <icon class="kiss-margin-small-right kiss-color-primary">
                    publish
                </icon>

                <div class="kiss-text-bold">
                    <?= t('Upload rules') ?>
                </div>
            </div>

            <div class="kiss-color-muted">
                <?= t('The selected kinds of backups are uploaded to the storage right after creation.') ?>
            </div>
        </div>

        <kiss-card theme="shadowed">
            <label class="kiss-padding kiss-margin-remove-bottom kiss-bgcolor-contrast kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-color-primary@hover kiss-transition">
                <input type="checkbox" v-model="storage.autoUploadScheduled" name="storageAutoUploadScheduled" hidden>

                <div class="kiss-flex kiss-flex-middle kiss-flex-1">
                    <div class="kiss-size-small">
                        <?= t('Auto-upload scheduled backups') ?>
                    </div>
                </div>

                <div class="kiss-badge kiss-size-xsmall kiss-text-leading-relaxed kiss-transition"
                     :class="storage.autoUploadScheduled ? '' : 'kiss-badge-outline'"
                >
                    {{ storage.autoUploadScheduled ? t('On') : t('Off') }}
                </div>
            </label>
        </kiss-card>

        <kiss-card theme="shadowed" class="kiss-margin-small-top">
            <label class="kiss-padding kiss-margin-remove-bottom kiss-bgcolor-contrast kiss-flex kiss-flex-middle kiss-cursor-pointer kiss-color-primary@hover kiss-transition">
                <input type="checkbox" v-model="storage.autoUploadManual" name="storageAutoUploadManual" hidden>

                <div class="kiss-flex kiss-flex-middle kiss-flex-1">
                    <div class="kiss-size-small">
                        <?= t('Auto-upload manual backups') ?>
                    </div>
                </div>

                <div class="kiss-badge kiss-size-xsmall kiss-text-leading-relaxed kiss-transition"
                     :class="storage.autoUploadManual ? '' : 'kiss-badge-outline'"
                >
                    {{ storage.autoUploadManual ? t('On') : t('Off') }}
                </div>
            </label>
        </kiss-card>
    </div>
</tab>
