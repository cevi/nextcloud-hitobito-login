import { t } from '@nextcloud/l10n'

export const LOGIN_BUTTON_PRESET_CUSTOM = 'custom'
export const LOGIN_BUTTON_PADDING_MIN = 0
export const LOGIN_BUTTON_PADDING_MAX = 64
export const LOGIN_BUTTON_ICON_SIZE_MIN = 8
export const LOGIN_BUTTON_ICON_SIZE_MAX = 64
const COLOR_PATTERN = /^#[0-9a-fA-F]{6}$/

export const LOGIN_BUTTON_PADDING_FIELDS = [
	{ key: 'padding_top', label: t(appName, 'Top') },
	{ key: 'padding_right', label: t(appName, 'Right') },
	{ key: 'padding_bottom', label: t(appName, 'Bottom') },
	{ key: 'padding_left', label: t(appName, 'Left') },
]

/**
 * @param {unknown} value the value to validate
 * @param {number} min minimum (inclusive)
 * @param {number} max maximum (inclusive)
 */
function isIntegerBetween(value, min, max) {
	return Number.isInteger(value) && value >= min && value <= max
}

/**
 * @param {unknown} value the value to validate
 */
function isValidColor(value) {
	return COLOR_PATTERN.test(value ?? '')
}

/**
 * @param {unknown} value the value to validate
 */
export function isValidPadding(value) {
	return isIntegerBetween(
		value,
		LOGIN_BUTTON_PADDING_MIN,
		LOGIN_BUTTON_PADDING_MAX,
	)
}

/**
 * @param {unknown} value the value to validate
 */
export function isValidIconSize(value) {
	return isIntegerBetween(
		value,
		LOGIN_BUTTON_ICON_SIZE_MIN,
		LOGIN_BUTTON_ICON_SIZE_MAX,
	)
}

/** Validators of the custom style values (mirrors SettingsService::isValidLoginButtonStyleValue) */
export const LOGIN_BUTTON_CUSTOM_VALIDATORS = {
	background_color: isValidColor,
	text_color: isValidColor,
	padding_top: isValidPadding,
	padding_right: isValidPadding,
	padding_bottom: isValidPadding,
	padding_left: isValidPadding,
	icon_size: isValidIconSize,
}

/**
 * @param {object} style the login button style
 */
export function isCustomLoginButtonStyle(style) {
	return style?.preset === LOGIN_BUTTON_PRESET_CUSTOM
}

/**
 * Validates the custom values of the style. If a preset is selected, the (hidden) custom values are not validated.
 *
 * @param {object} style the login button style
 * @return {object} error messages by field key
 */
export function getLoginButtonStyleErrors(style) {
	const errors = {}

	if (!isCustomLoginButtonStyle(style)) {
		return errors
	}

	if (!isValidColor(style.background_color)) {
		errors.background_color = t(
			appName,
			'Background color must be a hex color like #0082c9',
		)
	}
	if (!isValidColor(style.text_color)) {
		errors.text_color = t(appName, 'Text color must be a hex color like #ffffff')
	}
	for (const { key } of LOGIN_BUTTON_PADDING_FIELDS) {
		if (!isValidPadding(style[key])) {
			errors[key] = t(
				appName,
				'Must be a whole number between {min} and {max}',
				{
					min: LOGIN_BUTTON_PADDING_MIN,
					max: LOGIN_BUTTON_PADDING_MAX,
				},
			)
		}
	}
	if (!isValidIconSize(style.icon_size)) {
		errors.icon_size = t(
			appName,
			'Must be a whole number between {min} and {max}',
			{
				min: LOGIN_BUTTON_ICON_SIZE_MIN,
				max: LOGIN_BUTTON_ICON_SIZE_MAX,
			},
		)
	}

	return errors
}
