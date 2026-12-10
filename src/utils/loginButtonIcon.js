import { t } from '@nextcloud/l10n'

export const ICON_ALLOWED_TYPES = [
	'image/png',
	'image/jpeg',
	'image/gif',
	'image/webp',
	'image/svg+xml',
]

/** Maximum size of the selected file before processing */
const ICON_MAX_FILE_SIZE = 2 * 1024 * 1024

/** Maximum length of the resulting data-url (keep in sync with SettingsService::LOGIN_BUTTON_ICON_MAX_LENGTH) */
const ICON_MAX_DATA_URL_LENGTH = 102400

/** Raster images larger than this (in px) are scaled down. The icon is displayed at up to 64px, this is 2x for high-dpi displays. */
const ICON_MAX_DIMENSION = 128

/** Same pattern as SettingsService::LOGIN_BUTTON_ICON_PATTERN */
const ICON_DATA_URL_PATTERN =
	/^data:image\/(png|jpeg|gif|webp|svg\+xml);base64,[A-Za-z0-9+/]+={0,2}$/

export class IconValidationError extends Error {}

/**
 * @param {File} file the file to read
 * @return {Promise<string>}
 */
function readAsDataUrl(file) {
	return new Promise((resolve, reject) => {
		const reader = new FileReader()
		reader.onload = () => resolve(reader.result)
		reader.onerror = () => reject(reader.error)
		reader.readAsDataURL(file)
	})
}

/**
 * @param {string} src image source
 * @return {Promise<HTMLImageElement>}
 */
function loadImage(src) {
	return new Promise((resolve, reject) => {
		const image = new Image()
		image.onload = () => resolve(image)
		image.onerror = () => reject(new Error('Image could not be loaded'))
		image.src = src
	})
}

/**
 * @param {HTMLImageElement} image the image to scale
 * @return {string} the scaled image as png data-url
 */
function scaleDown(image) {
	const scale =
		ICON_MAX_DIMENSION / Math.max(image.naturalWidth, image.naturalHeight)
	const canvas = document.createElement('canvas')
	canvas.width = Math.max(1, Math.round(image.naturalWidth * scale))
	canvas.height = Math.max(1, Math.round(image.naturalHeight * scale))

	const context = canvas.getContext('2d')
	context.imageSmoothingQuality = 'high'
	context.drawImage(image, 0, 0, canvas.width, canvas.height)

	return canvas.toDataURL('image/png')
}

/**
 * Validates the given file and converts it into a data-url usable as login button icon.
 * Raster images are scaled down if they are larger than needed.
 *
 * @param {File} file the selected file
 * @return {Promise<string>} the data-url
 * @throws {IconValidationError} if the file is not a valid icon
 */
export async function convertIconToDataUrl(file) {
	if (!ICON_ALLOWED_TYPES.includes(file.type)) {
		throw new IconValidationError(
			t(
				appName,
				'Unsupported image type. Allowed types are PNG, JPEG, GIF, WebP and SVG.',
			),
		)
	}

	if (file.size > ICON_MAX_FILE_SIZE) {
		throw new IconValidationError(
			t(appName, 'The image must not be larger than {size} MB.', {
				size: ICON_MAX_FILE_SIZE / 1024 / 1024,
			}),
		)
	}

	let dataUrl = await readAsDataUrl(file)

	let image
	try {
		image = await loadImage(dataUrl)
	} catch {
		throw new IconValidationError(t(appName, 'The file is not a valid image.'))
	}

	const isSvg = file.type === 'image/svg+xml'
	if (!isSvg && (image.naturalWidth === 0 || image.naturalHeight === 0)) {
		throw new IconValidationError(t(appName, 'The file is not a valid image.'))
	}

	if (
		!isSvg
		&& Math.max(image.naturalWidth, image.naturalHeight) > ICON_MAX_DIMENSION
	) {
		dataUrl = scaleDown(image)
	}

	if (dataUrl.length > ICON_MAX_DATA_URL_LENGTH) {
		throw new IconValidationError(
			t(
				appName,
				'The image is too large. Please use a smaller or simpler image.',
			),
		)
	}

	if (!ICON_DATA_URL_PATTERN.test(dataUrl)) {
		throw new IconValidationError(t(appName, 'The file is not a valid image.'))
	}

	return dataUrl
}
