<script setup>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { t } from '@nextcloud/l10n'
import { computed, onMounted, ref, watch } from 'vue'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcPasswordField from '@nextcloud/vue/components/NcPasswordField'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcSettingsSelectGroup from '@nextcloud/vue/components/NcSettingsSelectGroup'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import Minus from 'vue-material-design-icons/Minus.vue'
import Plus from 'vue-material-design-icons/Plus.vue'
import LoginButtonSettings from './LoginButtonSettings.vue'
import {
	getLoginButtonStyleErrors,
	isCustomLoginButtonStyle,
	LOGIN_BUTTON_CUSTOM_VALIDATORS,
} from '../utils/loginButtonStyle.js'

const initialState = loadState(appName, 'admin_settings_state')

const myAppName = ref('')
const generalSettings = ref()
const groupMappings = ref()
const eventMappings = ref()
const loginButtonStyle = ref()

let saveSettingsTimeout

const generalSettingsErrors = computed(() => {
	const errors = {}

	if (!generalSettings.value) {
		return errors
	}

	if (!generalSettings.value.base_url.trim()) {
		errors.base_url = t(appName, 'Base-URL is required')
	} else if (!URL.canParse(generalSettings.value.base_url)) {
		errors.base_url = t(appName, 'Base-URL is not a valid URL')
	}
	if (!generalSettings.value.client_id.trim()) {
		errors.client_id = t(appName, 'Client-ID is required')
	}
	if (!generalSettings.value.client_secret.trim()) {
		errors.client_secret = t(appName, 'Client-Secret is required')
	}
	if (!generalSettings.value.login_button_text.trim()) {
		errors.login_button_text = t(appName, 'Login-Button text is required')
	}

	return errors
})

const groupMappingsErrors = computed(() => {
	const errors = {}

	if (!groupMappings.value) {
		return errors
	}

	groupMappings.value.forEach((mapping, index) => {
		if (!mapping.group.trim()) {
			errors[`group-${index}`] = t(appName, 'Group is required')
		}
		if (!mapping.role.trim()) {
			errors[`role-${index}`] = t(appName, 'Role is required')
		}
	})

	return errors
})

const eventMappingsErrors = computed(() => {
	const errors = {}

	if (!eventMappings.value) {
		return errors
	}

	eventMappings.value.forEach((mapping, index) => {
		if (!mapping.event.trim()) {
			errors[`event-${index}`] = t(appName, 'Event is required')
		}
		if (!mapping.role.trim()) {
			errors[`role-${index}`] = t(appName, 'Role is required')
		}
	})

	return errors
})

/**
 * The custom values are always sent to the server, so they are kept when switching between presets.
 * If a preset is active, invalid (hidden) custom values are replaced by the last saved ones.
 *
 * @return {object} the login button style to send to the server
 */
function getLoginButtonStylePayload() {
	const payload = { ...loginButtonStyle.value }

	if (!isCustomLoginButtonStyle(payload)) {
		for (const [key, isValid] of Object.entries(
			LOGIN_BUTTON_CUSTOM_VALIDATORS,
		)) {
			if (!isValid(payload[key])) {
				payload[key] = initialState.login_button_style[key]
			}
		}
	}

	return payload
}

function addGroupMapping() {
	groupMappings.value.push({
		group: '',
		role: '',
		targets: [],
	})
}

function addEventMapping() {
	eventMappings.value.push({
		event: '',
		role: '',
		targets: [],
	})
}

function removeGroupMapping(index) {
	groupMappings.value.splice(index, 1)
}

function removeEventMapping(index) {
	eventMappings.value.splice(index, 1)
}

function debouncedSaveSettings() {
	window.clearTimeout(saveSettingsTimeout)

	saveSettingsTimeout = window.setTimeout(() => {
		saveSettings()
	}, 1000)
}

async function saveSettings() {
	try {
		if (
			Object.keys(generalSettingsErrors.value).length > 0
			|| Object.keys(groupMappingsErrors.value).length > 0
			|| Object.keys(eventMappingsErrors.value).length > 0
			|| Object.keys(getLoginButtonStyleErrors(loginButtonStyle.value)).length
				> 0
		) {
			return
		}

		const response = await axios.put(initialState.save_admin_settings_url, {
			general_settings: generalSettings.value,
			group_mappings: groupMappings.value,
			event_mappings: eventMappings.value,
			login_button_style: getLoginButtonStylePayload(),
		})

		if (response.data.success) {
			showSuccess(t(appName, 'Settings saved successfully'))
		} else {
			throw new Error('Response not successful')
		}
	} catch (e) {
		showError(t(appName, 'Failed to save settings'))
	}
}

watch(
	generalSettings,
	(_, oldGeneralSettings) => {
		if (oldGeneralSettings === undefined) {
			return
		}

		debouncedSaveSettings()
	},
	{ deep: true },
)

watch(
	groupMappings,
	(_, oldGroupMappings) => {
		if (oldGroupMappings === undefined) {
			return
		}

		debouncedSaveSettings()
	},
	{ deep: true },
)

watch(
	eventMappings,
	(_, oldEventMappings) => {
		if (oldEventMappings === undefined) {
			return
		}

		debouncedSaveSettings()
	},
	{ deep: true },
)

watch(
	loginButtonStyle,
	(_, oldLoginButtonStyle) => {
		if (oldLoginButtonStyle === undefined) {
			return
		}

		debouncedSaveSettings()
	},
	{ deep: true },
)

onMounted(() => {
	myAppName.value = appName
	generalSettings.value = { ...initialState.general_settings }
	groupMappings.value = [...initialState.group_mappings]
	eventMappings.value = [...initialState.event_mappings]
	loginButtonStyle.value = { ...initialState.login_button_style }
})
</script>

<template>
	<NcAppContent>
		<NcSettingsSection
			v-if="generalSettings"
			:name="t(myAppName, 'General')"
			:description="
				t(myAppName, 'General options regarding the login with hitobito')
			"
			docUrl="https://github.com/cevi/nextcloud-hitobito-login#general-settings">
			<NcCheckboxRadioSwitch
				v-model="generalSettings.options"
				value="prune_groups"
				name="generalSettings">
				{{
					t(
						myAppName,
						'Remove groups assigned by this app when the mapping no longer applies',
					)
				}}
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch
				v-model="generalSettings.options"
				value="block_unmapped"
				name="generalSettings">
				{{ t(myAppName, 'Block users without a mapped group/role match') }}
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch
				v-model="generalSettings.options"
				value="email_lookup"
				name="generalSettings">
				{{ t(myAppName, 'Search for existing users by email') }}
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch
				v-model="generalSettings.options"
				value="enable_event_mapping"
				name="generalSettings">
				{{
					t(
						myAppName,
						'Enable event mapping (needs event_participations scope)',
					)
				}}
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch
				v-model="generalSettings.options"
				value="use_as_default_login"
				name="generalSettings">
				{{ t(myAppName, 'Use hitobito as default login') }}
			</NcCheckboxRadioSwitch>

			<NcTextField
				v-model="generalSettings.base_url"
				type="url"
				:label="t(myAppName, 'Base-URL')"
				:error="!!generalSettingsErrors.base_url"
				:helperText="generalSettingsErrors.base_url" />
			<NcTextField
				v-model="generalSettings.client_id"
				:label="t(myAppName, 'Client-ID')"
				:error="!!generalSettingsErrors.client_id"
				:helperText="generalSettingsErrors.client_id" />
			<NcPasswordField
				v-model="generalSettings.client_secret"
				:label="t(myAppName, 'Client-Secret')"
				:error="!!generalSettingsErrors.client_secret"
				:helperText="generalSettingsErrors.client_secret" />
		</NcSettingsSection>

		<LoginButtonSettings
			v-if="generalSettings && loginButtonStyle"
			v-model="loginButtonStyle"
			v-model:label="generalSettings.login_button_text"
			:presets="initialState.login_button_presets"
			:labelError="generalSettingsErrors.login_button_text" />

		<NcSettingsSection
			:name="t(myAppName, 'Group mapping')"
			:description="
				t(
					myAppName,
					'In this section the mapping between group/role combination with an existing Nextcloud group can be done',
				)
			"
			docUrl="https://github.com/cevi/nextcloud-hitobito-login#group-mapping">
			<ul v-if="groupMappings?.length > 0" class="group-mappings">
				<li
					v-for="(mapping, index) in groupMappings"
					:key="mapping.id"
					class="mapping">
					<NcTextField
						v-model="mapping.group"
						:label="t(myAppName, 'Hitobito-Group')"
						:error="!!groupMappingsErrors[`group-${index}`]"
						:helperText="groupMappingsErrors[`group-${index}`]" />
					<NcTextField
						v-model="mapping.role"
						:label="t(myAppName, 'Hitobito-Role')"
						:error="!!groupMappingsErrors[`role-${index}`]"
						:helperText="groupMappingsErrors[`role-${index}`]" />
					<NcSettingsSelectGroup
						v-model="mapping.targets"
						label="Test"
						:placeholder="t(myAppName, 'Groups to map to')" />
					<NcButton
						:aria-label="t(myAppName, 'Remove mapping')"
						variant="secondary"
						@click="removeGroupMapping(index)">
						<template #icon>
							<Minus :size="20" />
						</template>
					</NcButton>
				</li>
			</ul>

			<NcButton
				:aria-label="t(myAppName, 'Add new mapping')"
				variant="secondary"
				@click="addGroupMapping()">
				<template #icon>
					<Plus :size="20" />
				</template>
				<template #default>
					{{ t(myAppName, 'Add new mapping') }}
				</template>
			</NcButton>
		</NcSettingsSection>

		<NcSettingsSection
			v-if="generalSettings?.options.includes('enable_event_mapping')"
			:name="t(myAppName, 'Event mapping')"
			:description="
				t(
					myAppName,
					'In this section the mapping between event/role combination with an existing Nextcloud group can be done',
				)
			"
			docUrl="https://github.com/cevi/nextcloud-hitobito-login#event-mapping">
			<ul v-if="eventMappings?.length > 0" class="event-mappings">
				<li
					v-for="(mapping, index) in eventMappings"
					:key="mapping.id"
					class="mapping">
					<NcTextField
						v-model="mapping.event"
						:label="t(myAppName, 'Hitobito-Event')"
						:error="!!eventMappingsErrors[`event-${index}`]"
						:helperText="eventMappingsErrors[`event-${index}`]" />
					<NcTextField
						v-model="mapping.role"
						:label="t(myAppName, 'Hitobito-Event-Role')"
						:error="!!eventMappingsErrors[`role-${index}`]"
						:helperText="eventMappingsErrors[`role-${index}`]" />
					<NcSettingsSelectGroup
						v-model="mapping.targets"
						label="Test"
						:placeholder="t(myAppName, 'Groups to map to')" />
					<NcButton
						:aria-label="t(myAppName, 'Remove mapping')"
						variant="secondary"
						@click="removeEventMapping(index)">
						<template #icon>
							<Minus :size="20" />
						</template>
					</NcButton>
				</li>
			</ul>

			<NcButton
				:aria-label="t(myAppName, 'Add new mapping')"
				variant="secondary"
				@click="addEventMapping()">
				<template #icon>
					<Plus :size="20" />
				</template>
				<template #default>
					{{ t(myAppName, 'Add new mapping') }}
				</template>
			</NcButton>
		</NcSettingsSection>
	</NcAppContent>
</template>

<style lang="scss" scoped>
.group-mappings,
.event-mappings {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline);
	margin-bottom: 0.5em;

	&:deep(.input-field) {
		margin-top: 0;
	}

	&:deep(.v-select) {
		&.select {
			margin-bottom: 0;
		}
	}

	.mapping {
		display: flex;
		gap: var(--default-grid-baseline);
		align-items: flex-start;
	}
}
</style>
