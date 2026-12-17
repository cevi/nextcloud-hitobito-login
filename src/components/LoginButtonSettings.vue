<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcColorPicker from '@nextcloud/vue/components/NcColorPicker'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import ImagePlus from 'vue-material-design-icons/ImagePlus.vue'
import ImageRemove from 'vue-material-design-icons/ImageRemove.vue'
import {
	convertIconToDataUrl,
	ICON_ALLOWED_TYPES,
	IconValidationError,
} from '../utils/loginButtonIcon.js'
import {
	getLoginButtonStyleErrors,
	isCustomLoginButtonStyle,
	isValidIconSize,
	isValidPadding,
	LOGIN_BUTTON_ICON_SIZE_MAX,
	LOGIN_BUTTON_ICON_SIZE_MIN,
	LOGIN_BUTTON_PADDING_FIELDS,
	LOGIN_BUTTON_PADDING_MAX,
	LOGIN_BUTTON_PADDING_MIN,
	LOGIN_BUTTON_PRESET_CUSTOM,
} from '../utils/loginButtonStyle.js'

/** The login button style (preset and custom values) */
const loginButtonStyle = defineModel({ type: Object, required: true })

/** The label of the login button */
const label = defineModel('label', { type: String, required: true })

const props = defineProps({
	presets: {
		type: Object,
		required: true,
	},

	/** Error message of the label, the label is validated together with the general settings */
	labelError: {
		type: String,
		default: undefined,
	},
})

const myAppName = appName

const presetLabels = {
	default: t(appName, 'Nextcloud default'),
	cevidb: t(appName, 'CeviDB'),
	midata: t(appName, 'MiData'),
	[LOGIN_BUTTON_PRESET_CUSTOM]: t(appName, 'Custom'),
}

const presetOptions = computed(() => {
	const ids = [...Object.keys(props.presets), LOGIN_BUTTON_PRESET_CUSTOM]
	return ids.map((id) => ({ id, label: presetLabels[id] ?? id }))
})

const iconInput = ref()
const iconError = ref('')

const isCustom = computed(() => isCustomLoginButtonStyle(loginButtonStyle.value))

const errors = computed(() => getLoginButtonStyleErrors(loginButtonStyle.value))

const preview = computed(() => {
	const values = isCustom.value
		? loginButtonStyle.value
		: props.presets[loginButtonStyle.value.preset]

	// no values means the Nextcloud default preset
	if (!values) {
		return { styled: false, noIcon: true, style: {} }
	}

	const style = {
		backgroundColor: values.background_color,
		borderColor: values.background_color,
		color: values.text_color,
	}

	const paddings = LOGIN_BUTTON_PADDING_FIELDS.map(({ key }) => values[key])
	if (paddings.every(isValidPadding)) {
		style.padding = paddings.map((padding) => `${padding}px`).join(' ')
	}
	if (values.icon) {
		style['--login-button-preview-icon'] = `url(${values.icon})`
	}
	if (isValidIconSize(values.icon_size)) {
		style['--login-button-preview-icon-size'] = `${values.icon_size}px`
	}

	return {
		styled: true,
		noIcon: !values.icon,
		style,
	}
})

/**
 * @param {Event} event change event of the file input
 */
async function onIconSelected(event) {
	const file = event.target.files?.[0]
	// reset, so selecting the same file again triggers a change event
	event.target.value = ''

	if (!file) {
		return
	}

	try {
		loginButtonStyle.value.icon = await convertIconToDataUrl(file)
		iconError.value = ''
	} catch (e) {
		iconError.value =
			e instanceof IconValidationError
				? e.message
				: t(appName, 'The image could not be processed.')
	}
}

function removeIcon() {
	loginButtonStyle.value.icon = ''
	iconError.value = ''
}
</script>

<template>
	<NcSettingsSection
		:name="t(myAppName, 'Login button')"
		:description="
			t(
				myAppName,
				'Customise the label and appearance of the hitobito login button on the login page',
			)
		"
		docUrl="https://github.com/cevi/nextcloud-hitobito-login#login-button">
		<NcTextField
			v-model="label"
			:label="t(myAppName, 'Login-Button text')"
			:error="!!labelError"
			:helperText="labelError" />

		<fieldset class="login-button-presets">
			<legend>{{ t(myAppName, 'Style') }}</legend>
			<NcCheckboxRadioSwitch
				v-for="option in presetOptions"
				:key="option.id"
				v-model="loginButtonStyle.preset"
				type="radio"
				:value="option.id"
				name="loginButtonPreset">
				{{ option.label }}
			</NcCheckboxRadioSwitch>
		</fieldset>

		<div v-if="isCustom" class="login-button-custom">
			<div class="login-button-custom__colors">
				<div class="login-button-custom__color">
					<NcColorPicker
						v-model="loginButtonStyle.background_color"
						advancedFields>
						<NcButton variant="secondary">
							<template #icon>
								<span
									class="color-swatch"
									:style="{
										backgroundColor:
											loginButtonStyle.background_color,
									}" />
							</template>
							{{ t(myAppName, 'Background color') }}:
							{{ loginButtonStyle.background_color }}
						</NcButton>
					</NcColorPicker>
					<p v-if="errors.background_color" class="error">
						{{ errors.background_color }}
					</p>
				</div>
				<div class="login-button-custom__color">
					<NcColorPicker
						v-model="loginButtonStyle.text_color"
						advancedFields>
						<NcButton variant="secondary">
							<template #icon>
								<span
									class="color-swatch"
									:style="{
										backgroundColor: loginButtonStyle.text_color,
									}" />
							</template>
							{{ t(myAppName, 'Font color') }}:
							{{ loginButtonStyle.text_color }}
						</NcButton>
					</NcColorPicker>
					<p v-if="errors.text_color" class="error">
						{{ errors.text_color }}
					</p>
				</div>
			</div>

			<fieldset class="login-button-custom__padding">
				<legend>{{ t(myAppName, 'Padding (px)') }}</legend>
				<NcTextField
					v-for="field in LOGIN_BUTTON_PADDING_FIELDS"
					:key="field.key"
					v-model.number="loginButtonStyle[field.key]"
					type="number"
					:min="LOGIN_BUTTON_PADDING_MIN"
					:max="LOGIN_BUTTON_PADDING_MAX"
					step="1"
					:label="field.label"
					:error="!!errors[field.key]"
					:helperText="errors[field.key]" />
			</fieldset>

			<div class="login-button-custom__icon">
				<input
					ref="iconInput"
					type="file"
					class="hidden-file-input"
					:accept="ICON_ALLOWED_TYPES.join(',')"
					@change="onIconSelected" />
				<img
					v-if="loginButtonStyle.icon"
					class="icon-preview"
					:src="loginButtonStyle.icon"
					alt="" />
				<NcButton variant="secondary" @click="iconInput.click()">
					<template #icon>
						<ImagePlus :size="20" />
					</template>
					{{
						loginButtonStyle.icon
							? t(myAppName, 'Change icon')
							: t(myAppName, 'Select icon')
					}}
				</NcButton>
				<NcButton
					v-if="loginButtonStyle.icon"
					variant="tertiary"
					@click="removeIcon()">
					<template #icon>
						<ImageRemove :size="20" />
					</template>
					{{ t(myAppName, 'Remove icon') }}
				</NcButton>
			</div>
			<p v-if="iconError" class="error">
				{{ iconError }}
			</p>
			<p class="hint">
				{{
					t(
						myAppName,
						'PNG, JPEG, GIF, WebP or SVG. The icon is displayed left of the label.',
					)
				}}
			</p>
			<NcTextField
				v-model.number="loginButtonStyle.icon_size"
				class="login-button-custom__icon-size"
				type="number"
				:min="LOGIN_BUTTON_ICON_SIZE_MIN"
				:max="LOGIN_BUTTON_ICON_SIZE_MAX"
				step="1"
				:label="t(myAppName, 'Icon size (px)')"
				:error="!!errors.icon_size"
				:helperText="errors.icon_size" />
		</div>

		<div class="login-button-preview">
			<span class="login-button-preview__title">{{
				t(myAppName, 'Preview')
			}}</span>
			<NcButton
				variant="secondary"
				wide
				:class="{
					styled: preview.styled,
					'no-icon': preview.noIcon,
				}"
				:style="preview.style"
				href="javascript:void(0);">
				{{ label }}
			</NcButton>
		</div>
	</NcSettingsSection>
</template>

<style lang="scss" scoped>
.login-button-presets {
	margin-top: calc(var(--default-grid-baseline) * 3);

	legend {
		font-weight: bold;
	}
}

.login-button-custom {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);
	margin-top: calc(var(--default-grid-baseline) * 2);

	&__colors {
		display: flex;
		flex-wrap: wrap;
		gap: calc(var(--default-grid-baseline) * 2);
	}

	&__icon {
		display: flex;
		flex-wrap: wrap;
		gap: calc(var(--default-grid-baseline) * 2);
		align-items: center;
	}

	&__padding {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
		gap: calc(var(--default-grid-baseline) * 2);
		max-width: 600px;

		legend {
			margin-bottom: var(--default-grid-baseline);
		}

		&:deep(.input-field) {
			margin-top: 0;
		}
	}

	&__icon-size {
		max-width: 200px;
	}

	.color-swatch {
		display: inline-block;
		width: 20px;
		height: 20px;
		border: 1px solid var(--color-border-dark);
		border-radius: var(--border-radius);
	}

	.hidden-file-input {
		display: none;
	}

	.icon-preview {
		width: 32px;
		height: 32px;
		object-fit: contain;
	}

	.hint {
		color: var(--color-text-maxcontrast);
	}
}

.error {
	color: var(--color-text-error, var(--color-error));
}

.login-button-preview {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline);
	max-width: 300px;
	margin-top: calc(var(--default-grid-baseline) * 4);

	&__title {
		font-weight: bold;
	}

	&:deep(> .button-vue) {
		&.styled {
			> .button-vue__wrapper {
				&::before {
					content: '';
					flex: 0 0 auto;
					margin-inline-end: 4px;
					background: var(--login-button-preview-icon) center/contain
						no-repeat;
					width: var(--login-button-preview-icon-size);
					height: var(--login-button-preview-icon-size);
				}
			}
		}

		&.no-icon {
			> .button-vue__wrapper {
				&::before {
					display: none;
				}
			}
		}

		&:hover {
			filter: brightness(0.9);
			text-decoration: underline;
		}
	}
}
</style>
