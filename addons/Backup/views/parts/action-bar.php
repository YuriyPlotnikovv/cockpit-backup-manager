<teleport to="body">
    <app-actionbar>
        <kiss-container class="kiss-flex kiss-flex-right animated fadeIn" v-if="state.view === 'list'">
            <button class="kiss-button kiss-button-primary"
                    type="button"
                    @click="createBackup"
            >
                {{ t('Create a backup') }}
            </button>
        </kiss-container>

        <kiss-container class="kiss-flex kiss-flex-right animated fadeIn" v-else-if="state.view === 'progress'">
            <button class="kiss-button kiss-button-primary"
                    type="button"
                    @click="finishTask"
                    :disabled="!state.isFinished"
            >
                {{ state.isFinished ? t('Done') : t('Processing...') }}
            </button>
        </kiss-container>

        <kiss-container
                class="kiss-flex kiss-flex-between kiss-flex-middle kiss-flex-wrap kiss-flex-center animated fadeIn"
                v-else-if="state.view === 'settings'"
                gap="small"
        >
            <div class="kiss-flex kiss-flex-middle" v-if="hasChanges">
                <icon class="kiss-margin-small-right kiss-color-warning">
                    info
                </icon>

                <div class="kiss-color-warning">
                    <?= t('You have unsaved changes') ?>
                </div>
            </div>

            <div class="kiss-flex kiss-flex-middle kiss-margin-auto-left kiss-flex-wrap kiss-flex-center" gap="small">
                <button class="kiss-button kiss-button-outline"
                        type="button"
                        @click="addExclusion"
                >
                    <icon class="kiss-margin-small-right">
                        add
                    </icon>

                    <?= t('Add exclusion') ?>
                </button>

                <button class="kiss-button kiss-button-primary"
                        type="button" @click="saveSettings"
                        :disabled="!hasChanges || state.isSaving"
                >
                    {{ state.isSaving ? t('Saving...') : t('Save settings') }}
                </button>
            </div>
        </kiss-container>

        <kiss-container
                class="kiss-flex kiss-flex-between kiss-flex-middle kiss-flex-wrap kiss-flex-center animated fadeIn"
                v-else-if="state.view === 'storage'"
                gap="small"
        >
            <div class="kiss-flex kiss-flex-middle" v-if="hasStorageChanges">
                <icon class="kiss-margin-small-right kiss-color-warning">
                    info
                </icon>

                <div class="kiss-color-warning">
                    <?= t('You have unsaved changes') ?>
                </div>
            </div>

            <div class="kiss-flex kiss-flex-middle kiss-flex-wrap kiss-flex-center kiss-margin-auto-left" gap="small">
                <button class="kiss-button kiss-button-outline"
                        type="button"
                        @click="testStorage"
                        v-if="storageEnabled"
                        :class="storageTestClass"
                        :disabled="state.isTestingStorage"
                        :title="state.testMessage || null"
                >
                    <icon class="kiss-margin-small-right">
                        {{ storageTestIcon }}
                    </icon>

                    {{ storageTestLabel }}
                </button>

                <button class="kiss-button kiss-button-primary"
                        type="button" @click="saveStorage"
                        :disabled="!hasStorageChanges || state.isSavingStorage"
                >
                    {{ state.isSavingStorage ? t('Saving...') : t('Save storage settings') }}
                </button>
            </div>
        </kiss-container>

        <kiss-container
                class="kiss-flex kiss-flex-between kiss-flex-middle kiss-flex-wrap kiss-flex-center animated fadeIn"
                v-else-if="state.view === 'schedule'"
                gap="small"
        >
            <div class="kiss-flex kiss-flex-middle" v-if="hasScheduleChanges">
                <icon class="kiss-margin-small-right kiss-color-warning">
                    info
                </icon>

                <div class="kiss-color-warning">
                    <?= t('You have unsaved changes') ?>
                </div>
            </div>

            <div class="kiss-flex kiss-flex-middle kiss-flex-wrap kiss-flex-center kiss-margin-auto-left" gap="small">
                <button class="kiss-button kiss-button-primary"
                        type="button"
                        @click="saveSchedule"
                        :disabled="!hasScheduleChanges || state.isSavingSchedule"
                >
                    {{ state.isSavingSchedule ? t('Saving...') : t('Save schedule') }}
                </button>
            </div>
        </kiss-container>
    </app-actionbar>
</teleport>
