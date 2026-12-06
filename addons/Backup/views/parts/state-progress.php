<div class="kiss-padding-larger kiss-align-center animated fadeIn" v-if="state.view === 'progress'">
    <div class="kiss-margin">
        <app-loader v-if="!state.isFinished"></app-loader>

        <icon class="kiss-color-danger" size="large" v-else-if="state.outcome === 'error'">
            error
        </icon>

        <icon class="kiss-color-success" size="large" v-else-if="state.outcome === 'success'">
            check_circle
        </icon>

        <icon class="kiss-color-muted" size="large" v-else>
            info
        </icon>
    </div>

    <div class="kiss-size-large kiss-margin-small-bottom">
        {{ state.message }}
    </div>

    <div class="kiss-size-small kiss-color-muted" v-if="state.details">
        {{ state.details }}
    </div>

    <div class="kiss-margin-small-top" v-if="state.upload && state.upload.status === 'running'">
        <div class="kiss-position-relative kiss-margin-auto kiss-margin-small-bottom"
             style="max-width: 420px; height: 6px; border-radius: 3px;"
             :class="state.upload.total > 0 && !state.upload.indeterminate ? 'kiss-bgcolor-contrast' : ''"
             v-if="!state.upload.indeterminate"
        >
            <div class="kiss-bgcolor-primary kiss-position-absolute kiss-position-top-left kiss-position-bottom-left"
                 style="border-radius: 3px; transition: width 1s linear;"
                 :style="{width: uploadPercent + '%'}"
                 v-if="state.upload.total > 0"
            ></div>
        </div>

        <app-loader v-else-if="state.upload.indeterminate"></app-loader>

        <div class="kiss-size-small kiss-color-muted" v-if="state.upload.indeterminate">
            {{ t('Transferring the copy...') }} ({{ formatSize(state.upload.total) }})
        </div>

        <div class="kiss-size-small kiss-color-muted" v-else-if="state.upload.total > 0">
            {{ uploadPercent }}% — {{ formatSize(state.upload.bytes) }} {{ t('of') }} {{ formatSize(state.upload.total) }}
        </div>

        <div class="kiss-size-small kiss-color-muted" v-else>
            {{ state.upload.type === 'ftp' && state.upload.secure !== 'sftp' ? t('The progress is not available for FTP.') : t('Preparing...') }}
        </div>
    </div>

    <div class="kiss-size-small kiss-color-warning kiss-margin-small-top" v-for="(warning, index) in state.warnings"
         :key="index"
    >
        {{ warning }}
    </div>
</div>
