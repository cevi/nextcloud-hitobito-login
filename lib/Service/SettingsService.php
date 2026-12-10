<?php

namespace OCA\HitobitoLogin\Service;

use OCA\HitobitoLogin\AppInfo\Application;
use OCP\HintException;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\IURLGenerator;

class SettingsService {
	public const GENERAL_OPTIONS = 'options';
	public const GENERAL_BASE_URL = 'base_url';
	public const GENERAL_CLIENT_ID = 'client_id';
	public const GENERAL_CLIENT_SECRET = 'client_secret';
	public const GENERAL_LOGIN_BUTTON_TEXT = 'login_button_text';

	public const GENERAL_OPTION_PRUNE_GROUPS = 'prune_groups';
	public const GENERAL_OPTION_BLOCK_UNMAPPED = 'block_unmapped';
	public const GENERAL_OPTION_EMAIL_LOOKUP = 'email_lookup';
	public const GENERAL_OPTION_ENABLE_EVENT_MAPPING = 'enable_event_mapping';
	public const GENERAL_OPTION_USE_AS_DEFAULT_LOGIN = 'use_as_default_login';

	public const KNOWN_GENERAL_OPTIONS = [
		self::GENERAL_OPTION_PRUNE_GROUPS,
		self::GENERAL_OPTION_BLOCK_UNMAPPED,
		self::GENERAL_OPTION_EMAIL_LOOKUP,
		self::GENERAL_OPTION_ENABLE_EVENT_MAPPING,
		self::GENERAL_OPTION_USE_AS_DEFAULT_LOGIN,
	];

	public const LOGIN_BUTTON_STYLE_CONFIG_KEY = 'login_button_style';

	public const LOGIN_BUTTON_PRESET = 'preset';
	public const LOGIN_BUTTON_BACKGROUND_COLOR = 'background_color';
	public const LOGIN_BUTTON_TEXT_COLOR = 'text_color';
	public const LOGIN_BUTTON_PADDING_TOP = 'padding_top';
	public const LOGIN_BUTTON_PADDING_RIGHT = 'padding_right';
	public const LOGIN_BUTTON_PADDING_BOTTOM = 'padding_bottom';
	public const LOGIN_BUTTON_PADDING_LEFT = 'padding_left';
	public const LOGIN_BUTTON_ICON = 'icon';
	public const LOGIN_BUTTON_ICON_SIZE = 'icon_size';

	public const LOGIN_BUTTON_PRESET_DEFAULT = 'default';
	public const LOGIN_BUTTON_PRESET_CUSTOM = 'custom';

	/**
	 * Presets for the login button. A preset value of null means that the Nextcloud default styling is used.
	 * The values are only ever emitted from this constant and therefore may contain css variables.
	 */
	public const LOGIN_BUTTON_PRESETS = [
		self::LOGIN_BUTTON_PRESET_DEFAULT => null,
		'cevidb' => [
			self::LOGIN_BUTTON_BACKGROUND_COLOR => '#80a945',
			self::LOGIN_BUTTON_TEXT_COLOR => '#ffffff',
			self::LOGIN_BUTTON_PADDING_TOP => 2,
			self::LOGIN_BUTTON_PADDING_RIGHT => 12,
			self::LOGIN_BUTTON_PADDING_BOTTOM => 2,
			self::LOGIN_BUTTON_PADDING_LEFT => 12,
			self::LOGIN_BUTTON_ICON => 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNCIgaGVpZ2h0PSIyNCIgeG1sbnM6dj0iaHR0cHM6Ly92ZWN0YS5pby9uYW5vIj48cGF0aCBmaWxsPSIjZmZmZmZmIiBkPSJNMTEgMkM2LjU4IDIgMyAzLjggMyA2djEwYzAgMi4wNzYgMy4xNzggMy43ODMgNy4yMjcgMy45OThhNy4wNDggNy4wMzggMCAwIDEtMS4wMDYtMi4xMzVDNi40ODcgMTcuNDg4IDUgMTYuNDE4IDUgMTZ2LTIuMjNjMS4xNC41NTUgMi41MzQuOTEyIDQuMDU3IDEuMDg0YTcuMDQ4IDcuMDM4IDAgMCAxIC42MDktMS45MzJDNy43NyAxMi43NDcgNi4wNiAxMi4yMjIgNSAxMS40NXYtMi44QzYuNDcgOS40NyA4LjYgMTAgMTEgMTBhMTUuMTUgMTUuMTUgMCAwIDAgMS40MjQtLjA3NCA3LjA0OCA3LjAzOCAwIDAgMSAzLjU4OC0uOTggNy4wNDggNy4wMzggMCAwIDEgLjMyOC4wMDggNi4wMSA2LjAxIDAgMCAwIC42Ni0uMzEydi4zNzNhNy4wNDggNy4wMzggMCAwIDEgMiAuNTk0VjZjMC0yLjItMy41OC00LTgtNHptMCAyYzMuODcgMCA2IDEuNSA2IDJzLTIuMTMgMi02IDItNi0xLjUtNi0yIDIuMTMtMiA2LTJ6bTYuNTczIDE0LjY2Yy0uODA3LjIzMi0xLjYxNi4zNzYtMi4zOC40MzNsMi44NTggMi44NTQgMS4wMTUtMy43ODUtMS40OTIuNDk4em0yLjU0NC00LjcyYy0xLjA0LjY4LTIuMzE2IDEuMjY1LTMuNSAxLjYwNi0xLjYzLjQ3LTMuMy42MTQtNC41NTguNEwxMC4xMiAxNGwxMC43NS0yLjl6Ii8+PHBhdGggZmlsbD0iI2ZmZmZmZiIgZD0iTTEwLjE4IDE0Ljc2Yy0uMDE1LS4wNTUtLjAyNC0uMTEyLS4wMy0uMTdsMS4xNTMgMS4xNWMtLjYyMy0uMjIyLTEuMDEtLjU2LTEuMTI0LS45ODJ6bTExLjUxMyAxLjIxOGMtLjgxNC45OTYtMi4xMiAxLjcxMi00LjIyNyAyLjMxOC0yLjE1LjYxOC00LjI5NS42LTUuNDY1LS4wNS0uNDEyLS4yMjgtLjY3LS41MTYtLjc2Ny0uODU1bC0uNjE3LTEuNTMuMDcuMDRjMS4yNjIuNyAzLjYzLjcwNCA2LjAzMy4wMTMgMS45MjMtLjU1MyAzLjk0LTEuNjcyIDQuOTczLTIuNzV2Mi44MTJ6TTE4LjA1IDExLjQ5bC03LjUxIDIuMDA2Yy43NzMtMS4xMDMgMi41ODctMi4xODggNC42ODYtMi43OTIuNi0uMTcgMS45MDctLjM4MiAyLjgyMy0uMzQ4eiIvPjwvc3ZnPgo=',
			self::LOGIN_BUTTON_ICON_SIZE => 24,
		],
		'midata' => [
			self::LOGIN_BUTTON_BACKGROUND_COLOR => '#521d3a',
			self::LOGIN_BUTTON_TEXT_COLOR => '#ffffff',
			self::LOGIN_BUTTON_PADDING_TOP => 8,
			self::LOGIN_BUTTON_PADDING_RIGHT => 12,
			self::LOGIN_BUTTON_PADDING_BOTTOM => 8,
			self::LOGIN_BUTTON_PADDING_LEFT => 12,
			self::LOGIN_BUTTON_ICON => 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiIHZpZXdCb3g9IjAgMCA2OSA2OSIgZmlsbC1ydWxlPSJub256ZXJvIiBzdHJva2UtbGluZWpvaW49InJvdW5kIiBzdHJva2UtbWl0ZXJsaW1pdD0iMiIgZmlsbD0iI2ZmZiIgeG1sbnM6dj0iaHR0cHM6Ly92ZWN0YS5pby9uYW5vIj48cGF0aCBkPSJNMjMuMTY3IDM0LjU2MWMwLTUuMTE1LTEuOTQ4LTkuNTk3LTQuODctMTIuMDk5LTIuOTIxIDIuNTAzLTQuODcgNi45ODQtNC44NyAxMi4wOTlzMS45NDggOS41OTYgNC44NyAxMi4wOThjMi45MjEtMi41MDMgNC44Ny02Ljk4NCA0Ljg3LTEyLjA5OHptLTEyLjM4NSA5LjY0M2ExMC40MyAxMC40MyAwIDAgMC0yLjQ2Ny0xLjM5NiA3LjQ2IDcuNDYgMCAwIDAtMi42OTMtLjQzNCA4LjMgOC4zIDAgMCAwLS45NzEuMDg0bC0uMjUzIDMuNjkzYTkuOCA5LjggMCAwIDEgMi43OTEtLjIwM2MxLjI5Ni4xMTMgMi41NjYuNDMxIDMuNzY0Ljk0MSAxLjIzOC41MjcgMi40MjcgMS4xNjUgMy41NTMgMS45MDQtLjkzNi0xLjc1NC0yLjE5OS0zLjMxMi0zLjcyMy00LjU4OXptLS4yNTcgMTIuOTU2YzIuMDQ3LS4wNDIgMy43MTktMS43MTMgMy43Ni0zLjc2LTIuMDQ3LjA0MS0zLjcxOSAxLjcxMi0zLjc2IDMuNzZ6bTcuNzAxIDQuMzJhNS4xNCA1LjE0IDAgMCAwIDAtNy4wODkgNS4xNCA1LjE0IDAgMCAwIDAgNy4wODl6bTM3LjQ4Ni0zNC4zNTJsLjAzMy0uMTc4Yy4wMTUtLjA5OC4wMjItLjIxMi4wMy0uMzI0bC4wMjEtLjI0Mi4wMDEtLjA3NWMwLTEuMzc3LTEuMTMzLTIuNTEtMi41MS0yLjUxaC0uMDQ2Yy0xLjA5NC0uMDA1LTIuNTAzLjgwOS00LjQxNSAyLjQwNWwtNC4yIDMuNDAyIDQuMiAzLjQwMWMxLjkxMiAxLjU5NiAzLjMyMSAyLjQxIDQuNDE1IDIuNDA1bC4wNDUuMDAxYzEuMzc4IDAgMi41MTEtMS4xMzQgMi41MTEtMi41MTFsLS4wMDEtLjA3NWMwLS4wODItLjAxNi0uMTYxLS4wMjEtLjI0MWwtLjAzLS4zMjUtLjAzMy0uMTc4LS4yMTktLjk3NGExMC4xNyAxMC4xNyAwIDAgMSAwLTMuMDA3Yy4wNi0uMzU2LjE1Mi0uNjQ1LjIxOS0uOTc1ek0yNS45MjUgNTcuMTZjLS4wNDEtMi4wNDctMS43MTItMy43MTktMy43NTktMy43Ni4wNDEgMi4wNDcgMS43MTMgMy43MTggMy43NTkgMy43NnptMTQuNjI0LTQxLjdsLS4yLS4wMzdjLS4xMS0uMDE3LS4yMzgtLjAyNS0uMzY1LS4wMzNsLS4yNzEtLjAyNS0uMDgzLS4wMDFhMi44MyAyLjgzIDAgMCAwLTIuODE3IDIuODE3di4wNTFjLS4wMDUgMS4yMjcuOTA5IDIuODA4IDIuNjk4IDQuOTUzbDMuODE3IDQuNzExIDMuODE3LTQuNzExYzEuNjMzLTEuOTU2IDIuNTI4LTMuNDQgMi42NjktNC42MTdsLTMuNzY2LTMuMDkzLTEuMDMzLjIzMWExMS40NCAxMS40NCAwIDAgMS0zLjM3MyAwYy0uNC0uMDY2LS43MjMtLjE3LTEuMDk0LS4yNDV6bS03LjEzMyA4LjMzOWMtLjAxNSAwLS4wMy0uMDAxLS4wNDYtLjAwMS0xLjM3NyAwLTIuNTExIDEuMTM0LTIuNTExIDIuNTExbC4wMDIuMDc1YzAgLjA4Mi4wMTYuMTYxLjAyMS4yNDFsLjAzLjMyNS4wMzMuMTc4LjIxOS45NzRhMTAuMTcgMTAuMTcgMCAwIDEgMCAzLjAwN2MtLjA2LjM1Ni0uMTUyLjY0NS0uMjE5Ljk3NWwtLjAzMy4xNzhjLS4wMTUuMDk4LS4wMjIuMjEyLS4wMy4zMjRsLS4wMjEuMjQyLS4wMDIuMDc1YzAgMS4zNzcgMS4xMzQgMi41MSAyLjUxMSAyLjUxaC4wNDZjMS4wOTQuMDA1IDIuNTAzLS44MDkgNC40MTUtMi40MDVsNC4yLTMuNDAxLTQuMi0zLjQwMmMtMS45MTItMS41OTYtMy4zMjEtMi40MS00LjQxNS0yLjQwNXptLTQuMDEgMjIuMTQ5YzEuMjgxLS4wOTcgMi41NjkuMDY2IDMuNzg1LjQ4LjkwNi4yNzEgMS43NjcuNjczIDIuNTU4IDEuMTkzYTMuOTIgMy45MiAwIDAgMC0uNTktMy4zMzJjLS45NzYtMS4zMS0yLjU1Ny0yLjAzMy00LjE4Ni0xLjkxNWE3LjQ2IDcuNDYgMCAwIDAtMi42OTMuNDM0IDEwLjQzIDEwLjQzIDAgMCAwLTIuNDY3IDEuMzk2IDE1LjUzIDE1LjUzIDAgMCAwLTMuNzIzIDQuNTg5IDIyLjY3IDIyLjY3IDAgMCAxIDMuNTU0LTEuOTA0YzEuMTk3LS41MSAyLjQ2Ny0uODI3IDMuNzYzLS45NDF6Ii8+PHBhdGggZD0iTTU4LjI2NCAyNi41ODJsLS4yNTkgMS4xNTljLS4xMDcuNjE2LS4xNTQgMS4yNC0uMTM4IDEuODY1di4wMDFjLS4wMTYuNjI1LjAzIDEuMjQ5LjEzOCAxLjg2NS4wNzMuNDM5LjE4Ni43OTMuMjY4IDEuMmwuMDQxLjIyYy4wMTkuMTIxLjAyNy4yNi4wMzcuMzk5bC4wMjcuMjk3Yy4xMDEgMi4wNzYtMS41MTcgMy44Ny0zLjU5MyAzLjk4My0uNzEgMC0xLjY5Ny4wNTktNC4xMDEtMS44MzMtLjYzMy0uNDk5LTYuMDU0LTYuMTI4LTYuMDU3LTYuMTMxaDB2LS4wMDFoMGw2LjA1Ny02LjEzYy44Mi0uNzA4IDEuNzU4LTEuMjY2IDIuNzcxLTEuNjUxbC0yLjI4NS0yLjA3NC0uOTYzIDEuMzVjLS41NTguNzEtNi44NzQgNi43OTItNi44NzggNi43OTV2LjAwMWgwdi0uMDAxYy0uMDA0LS4wMDMtNi4zMi02LjA4NS02Ljg3OC02Ljc5NS0yLjEyMi0yLjY5NS0yLjA1Ny0zLjgwMi0yLjA1Ny00LjU5OVYxNi41YTQuMjkgNC4yOSAwIDAgMSA0LjQ2Ny00LjAzYy4xMTQgMCAuMjIyLjAyMi4zMzQuMDNsLjQ0OS4wNDEuMjQ1LjA0NiAxLjM0Ni4zMDFhMTAuOTIgMTAuOTIgMCAwIDAgMS41OTYuMTU0QzM1LjM2MiA3LjQ3NSAyNy4wODkgMy4wNzggMTguMjk3IDAgMTMuMjI1IDguMjAyIDkuMTE2IDE4Ljc4MiA2LjUxOCAzMC40MTJjLS43MzQgMy4zMDgtMS4yODYgNi42NTQtMS42NTQgMTAuMDIzLjM1Mi0uMDM0LjcwNi0uMDQ0IDEuMDYtLjAzMiAyLjI1Mi4xNDggNC4zNDQgMS4yMjQgNS43NzMgMi45NzEgMS4zNDcgMS41NjIgMi4zMDkgMy40MTggMi44MDcgNS40MTlhMTkuOTkgMTkuOTkgMCAwIDAtMy42NTQtMS4wNCAxNi4wNSAxNi4wNSAwIDAgMC0zLjY2NS0uMTQyIDguNTUgOC41NSAwIDAgMC0yLjg1Ny43NDRjLS4wOTcgMy45MzcuMDYgNy44NzUuNDc0IDExLjc5MWExMDYuMjcgMTA2LjI3IDAgMCAwIDEyLjIxIDQuNTIxIDcuMDkgNy4wOSAwIDAgMS0xLjYzMy00LjU4MiA2Ljg5IDYuODkgMCAwIDEgMi44NDctNS42OTNjMS44MjEgMS4zMTggMi44ODUgMy40NDcgMi44NDYgNS42OTNhNyA3IDAgMCAxLTIuMTYzIDUuMTM5YzMuMjMyLjg5NyA2LjUwNyAxLjYyOCA5LjgxMyAyLjE4OWExMDYuMzcgMTA2LjM3IDAgMCAwIDI1LjUzNiAxLjM0MiAxMDkuMDcgMTA5LjA3IDAgMCAwIDkuMDgtMjUuNjRjLjY2MS0yLjk1NCAxLjE5OC01Ljg4MiAxLjYxOC04Ljc2My0yLjAzMy0yLjYxNi00LjI2OS01LjIxNi02LjY5Mi03Ljc2OXptLTQ3LjA4MyA1Ljg0NGExNy4yMiAxNy4yMiAwIDAgMSA3LjExNi0xNC4yMzQgMTcuMjIgMTcuMjIgMCAwIDEgNy4xMTcgMTQuMjM0IDE3LjIyIDE3LjIyIDAgMCAxLTcuMTE3IDE0LjIzMyAxNy4yMiAxNy4yMiAwIDAgMS03LjExNi0xNC4yMzNoMHptMS41OTQgMjUuNTA0Yy0xLjE3MSAxLjIxMi0yLjg2NSAxLjc3Ni00LjUyOSAxLjUwOWE1LjQyIDUuNDIgMCAwIDEtLjA1My0uNzU0YzAtMi45MjggMi40MDktNS4zMzkgNS4zMzgtNS4zMzkuMjUyIDAgLjUwNS4wMTguNzU1LjA1NGE1LjE3IDUuMTcgMCAwIDEtMS41MSA0LjUyOXptNS41MTgtNS42NzFjLTEuNTUuMDY5LTMuMDcxLS40MzgtNC4yNjktMS40MjRhNi4yOCA2LjI4IDAgMCAxIDQuMjY5LTEuNDIzIDYuMjggNi4yOCAwIDAgMSA0LjI3IDEuNDIzIDYuMjggNi4yOCAwIDAgMS00LjI3IDEuNDI0em05LjkxMiA3LjE4YTUuMjcgNS4yNyAwIDAgMS0uNzU0LjA1M2MtMi45MjggMC01LjMzOS0yLjQwOS01LjMzOS01LjMzOGE1LjI3IDUuMjcgMCAwIDEgLjA1NC0uNzU0Yy4yNS0uMDM2LjUwMi0uMDU0Ljc1NS0uMDU0IDIuOTI3IDAgNS4zMzcgMi40MSA1LjMzNyA1LjMzOCAwIC4yNTMtLjAxNy41MDUtLjA1My43NTV6bTkuMzk4LTEwLjE2MWExMi4xIDEyLjEgMCAwIDEtLjgzMiAxLjc0N2wtMS4yMTEtLjg5NWExNS42NyAxNS42NyAwIDAgMC0yLjg1OC0xLjU4N2MtMS4wMjgtLjUxOC0yLjE0Ni0uODM1LTMuMjkzLS45MzNhMTYuMDUgMTYuMDUgMCAwIDAtMy42NjUuMTQyYy0xLjI0OC4yMy0yLjQ3MS41NzgtMy42NTQgMS4wNC40OTktMiAxLjQ2LTMuODU3IDIuODA3LTUuNDE5IDEuNDI5LTEuNzQ2IDMuNTIyLTIuODIzIDUuNzc0LTIuOTcxIDEuMTU1LS4wNDcgMi4zMDguMTQ3IDMuMzg1LjU2OGE2LjczIDYuNzMgMCAwIDEgMi44MzEgMi4yYzEuMjUgMS43ODMgMS41MiA0LjA4MS43MTYgNi4xMDZoMHptNC40MjgtMTkuNjcxaDBsLTYuMDU3IDYuMTNjLTIuNDAyIDEuODkyLTMuMzg5IDEuODM0LTQuMSAxLjgzNGgtLjAwMWEzLjgyIDMuODIgMCAwIDEtMy41OTItMy45ODJjMC0uMTAyLjAyLS4xOTguMDI2LS4yOTguMDA5LS4xMzkuMDE4LS4yNzguMDM3LS40LjAxMS0uMDczLjAyNi0uMTQ2LjA0MS0uMjE5LjA4Mi0uNDA3LjE5NS0uNzYxLjI2OC0xLjE5OWE5LjQ1IDkuNDUgMCAwIDAgLjEzOC0xLjg2NnYtLjAwMWMuMDE2LS42MjUtLjAzLTEuMjQ5LS4xMzgtMS44NjUtLjA3My0uNDM5LS4xODYtLjc5My0uMjY4LTEuMi0uMDE1LS4wNzMtLjAzLS4xNDYtLjA0MS0uMjItLjAxOS0uMTIxLS4wMjctLjI2LS4wMzYtLjM5OS0uMDA3LS4xLS4wMjctLjE5Ni0uMDI3LS4yOTdhMy44MiAzLjgyIDAgMCAxIDMuNTkyLTMuOTgzYy43MSAwIDEuNjk3LS4wNTkgNC4xMDEgMS44MzMuNjMzLjQ5OSA2LjA1NCA2LjEyOCA2LjA1NyA2LjEzMWgwdi4wMDF6bTEuMzc3IDEzLjU4NmExNC4yMSAxNC4yMSAwIDAgMS0xLjMxOS02LjU5NWMtLjA5NC0yLjI3My4zNTgtNC41MzQgMS4zMTktNi41OTYuOTYxIDIuMDYyIDEuNDEzIDQuMzIzIDEuMzE5IDYuNTk2YTE0LjIxIDE0LjIxIDAgMCAxLTEuMzE5IDYuNTk1eiIvPjwvc3ZnPg==',
			self::LOGIN_BUTTON_ICON_SIZE => 24,
		],
	];

	public const LOGIN_BUTTON_PADDING_MIN = 0;
	public const LOGIN_BUTTON_PADDING_MAX = 64;
	public const LOGIN_BUTTON_ICON_SIZE_MIN = 8;
	/** Keep in sync with ICON_MAX_DIMENSION in src/utils/loginButtonIcon.js (which is 2x for high-dpi displays) */
	public const LOGIN_BUTTON_ICON_SIZE_MAX = 64;
	/** Maximum length of the icon data-url (keep in sync with src/utils/loginButtonIcon.js) */
	public const LOGIN_BUTTON_ICON_MAX_LENGTH = 102400;
	public const LOGIN_BUTTON_ICON_PATTERN = '/^data:image\/(png|jpeg|gif|webp|svg\+xml);base64,[A-Za-z0-9+\/]+={0,2}$/D';
	public const LOGIN_BUTTON_COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/D';

	public const DEFAULT_LOGIN_BUTTON_STYLE = [
		self::LOGIN_BUTTON_PRESET => self::LOGIN_BUTTON_PRESET_DEFAULT,
		self::LOGIN_BUTTON_BACKGROUND_COLOR => '#0082c9',
		self::LOGIN_BUTTON_TEXT_COLOR => '#ffffff',
		self::LOGIN_BUTTON_PADDING_TOP => 1,
		self::LOGIN_BUTTON_PADDING_RIGHT => 12,
		self::LOGIN_BUTTON_PADDING_BOTTOM => 0,
		self::LOGIN_BUTTON_PADDING_LEFT => 12,
		self::LOGIN_BUTTON_ICON => '',
		self::LOGIN_BUTTON_ICON_SIZE => 20,
	];

	protected array $generalSettings = [];

	public function __construct(
		private IConfig $config,
		private IAppConfig $appConfig,
		private IURLGenerator $urlGenerator,
	) {
		$this->generalSettings = (array)$this->config->getSystemValue(Application::APP_ID);
	}

	public function getGeneralSetting(string $key): mixed {
		if (empty($this->generalSettings[$key])) {
			return null;
		}

		return $this->generalSettings[$key];
	}

	public function hasGeneralOption(string $option): bool {
		if (empty($this->generalSettings[self::GENERAL_OPTIONS]) || !is_array($this->generalSettings[self::GENERAL_OPTIONS])) {
			return false;
		}

		return in_array($option, $this->generalSettings[self::GENERAL_OPTIONS]);
	}

	/**
	 * @throws HintException
	 */
	public function saveGeneralSettings(array $updatedGeneralSettings): bool {
		$saveGeneralSettings = [];

		if (empty($updatedGeneralSettings)) {
			return false;
		}

		if (!empty($updatedGeneralSettings[self::GENERAL_OPTIONS])) {
			foreach ($updatedGeneralSettings[self::GENERAL_OPTIONS] as $key => $option) {
				if (!in_array($option, self::KNOWN_GENERAL_OPTIONS)) {
					return false;
				}
			}

			$saveGeneralSettings[self::GENERAL_OPTIONS] = $updatedGeneralSettings[self::GENERAL_OPTIONS];
		} else {
			$saveGeneralSettings[self::GENERAL_OPTIONS] = [];
		}

		if (
			!isset($updatedGeneralSettings[self::GENERAL_BASE_URL])
			|| !is_string($updatedGeneralSettings[self::GENERAL_BASE_URL])
			|| empty(trim($updatedGeneralSettings[self::GENERAL_BASE_URL]))
			|| !filter_var(trim($updatedGeneralSettings[self::GENERAL_BASE_URL]), FILTER_VALIDATE_URL)
		) {
			return false;
		}
		$saveGeneralSettings[self::GENERAL_BASE_URL] = trim($updatedGeneralSettings[self::GENERAL_BASE_URL]);

		if (
			!isset($updatedGeneralSettings[self::GENERAL_CLIENT_ID])
			|| !is_string($updatedGeneralSettings[self::GENERAL_CLIENT_ID])
			|| empty(trim($updatedGeneralSettings[self::GENERAL_CLIENT_ID]))
		) {
			return false;
		}
		$saveGeneralSettings[self::GENERAL_CLIENT_ID] = trim($updatedGeneralSettings[self::GENERAL_CLIENT_ID]);

		if (
			!isset($updatedGeneralSettings[self::GENERAL_CLIENT_SECRET])
			|| !is_string($updatedGeneralSettings[self::GENERAL_CLIENT_SECRET])
			|| empty(trim($updatedGeneralSettings[self::GENERAL_CLIENT_SECRET]))
		) {
			return false;
		}
		$saveGeneralSettings[self::GENERAL_CLIENT_SECRET] = trim($updatedGeneralSettings[self::GENERAL_CLIENT_SECRET]);

		if (
			!isset($updatedGeneralSettings[self::GENERAL_LOGIN_BUTTON_TEXT])
			|| !is_string($updatedGeneralSettings[self::GENERAL_LOGIN_BUTTON_TEXT])
			|| empty(trim($updatedGeneralSettings[self::GENERAL_LOGIN_BUTTON_TEXT]))
		) {
			return false;
		}
		$saveGeneralSettings[self::GENERAL_LOGIN_BUTTON_TEXT] = trim($updatedGeneralSettings[self::GENERAL_LOGIN_BUTTON_TEXT]);

		$this->config->setSystemValue(Application::APP_ID, $saveGeneralSettings);

		$this->generalSettings = (array)$this->config->getSystemValue(Application::APP_ID);

		return true;
	}

	/**
	 * Returns the stored login button style. Invalid stored values are replaced by their defaults.
	 */
	public function getLoginButtonStyle(): array {
		$storedStyle = $this->appConfig->getValueArray(Application::APP_ID, self::LOGIN_BUTTON_STYLE_CONFIG_KEY, [],
			true);

		$style = self::DEFAULT_LOGIN_BUTTON_STYLE;
		foreach ($style as $key => $defaultValue) {
			if (array_key_exists($key, $storedStyle) && $this->isValidLoginButtonStyleValue($key, $storedStyle[$key])) {
				$style[$key] = $storedStyle[$key];
			}
		}

		return $style;
	}

	public function saveLoginButtonStyle(mixed $updatedStyle): bool {
		if (!is_array($updatedStyle)) {
			return false;
		}

		$saveStyle = [];
		foreach (array_keys(self::DEFAULT_LOGIN_BUTTON_STYLE) as $key) {
			if (!array_key_exists($key, $updatedStyle) || !$this->isValidLoginButtonStyleValue($key,
				$updatedStyle[$key])) {
				return false;
			}

			$saveStyle[$key] = $updatedStyle[$key];
		}

		// lazy, so the (possibly large) icon is not loaded on every request
		$this->appConfig->setValueArray(Application::APP_ID, self::LOGIN_BUTTON_STYLE_CONFIG_KEY, $saveStyle, true);

		return true;
	}

	private function isValidLoginButtonStyleValue(string $key, mixed $value): bool {
		return match ($key) {
			self::LOGIN_BUTTON_PRESET => is_string($value)
				&& ($value === self::LOGIN_BUTTON_PRESET_CUSTOM || array_key_exists($value,
					self::LOGIN_BUTTON_PRESETS)),

			self::LOGIN_BUTTON_BACKGROUND_COLOR,
			self::LOGIN_BUTTON_TEXT_COLOR => is_string($value) && preg_match(self::LOGIN_BUTTON_COLOR_PATTERN,
				$value) === 1,

			self::LOGIN_BUTTON_PADDING_TOP,
			self::LOGIN_BUTTON_PADDING_RIGHT,
			self::LOGIN_BUTTON_PADDING_BOTTOM,
			self::LOGIN_BUTTON_PADDING_LEFT => is_int($value)
				&& $value >= self::LOGIN_BUTTON_PADDING_MIN
				&& $value <= self::LOGIN_BUTTON_PADDING_MAX,

			self::LOGIN_BUTTON_ICON_SIZE => is_int($value)
				&& $value >= self::LOGIN_BUTTON_ICON_SIZE_MIN
				&& $value <= self::LOGIN_BUTTON_ICON_SIZE_MAX,

			self::LOGIN_BUTTON_ICON => is_string($value) && (
				$value === ''
				|| (strlen($value) <= self::LOGIN_BUTTON_ICON_MAX_LENGTH && preg_match(self::LOGIN_BUTTON_ICON_PATTERN,
					$value) === 1)
			),

			default => false,
		};
	}

	/**
	 * Generates the css for the login button on the login page or null if the default styling should be used.
	 */
	public function generateLoginButtonCss(string $cssClass): ?string {
		$style = $this->getLoginButtonStyle();
		$preset = $style[self::LOGIN_BUTTON_PRESET];

		// custom values are validated, preset values are constants
		$values = $preset === self::LOGIN_BUTTON_PRESET_CUSTOM ? $style : self::LOGIN_BUTTON_PRESETS[$preset];
		if (empty($values)) {
			// Nextcloud default
			return null;
		}

		$backgroundColor = $values[self::LOGIN_BUTTON_BACKGROUND_COLOR];
		$textColor = $values[self::LOGIN_BUTTON_TEXT_COLOR];
		$icon = $values[self::LOGIN_BUTTON_ICON] ?? '';
		$iconSize = (int)($values[self::LOGIN_BUTTON_ICON_SIZE] ?? self::DEFAULT_LOGIN_BUTTON_STYLE[self::LOGIN_BUTTON_ICON_SIZE]);

		// only set the padding if all sides are defined, otherwise the default padding of the button is kept
		$paddings = [
			$values[self::LOGIN_BUTTON_PADDING_TOP] ?? null,
			$values[self::LOGIN_BUTTON_PADDING_RIGHT] ?? null,
			$values[self::LOGIN_BUTTON_PADDING_BOTTOM] ?? null,
			$values[self::LOGIN_BUTTON_PADDING_LEFT] ?? null,
		];
		$padding = in_array(null, $paddings, true) ? null : vsprintf('%dpx %dpx %dpx %dpx', $paddings);

		$selector = ".button-vue.$cssClass";
		$paddingDeclaration = $padding !== null ? "\n\tpadding: $padding !important;" : '';

		$rules = [];
		$rules[] = <<<CSS
			$selector {
				background-color: $backgroundColor !important;
				border-color: $backgroundColor !important;
				color: $textColor !important;$paddingDeclaration
			}
			CSS;
		$rules[] = <<<CSS
			$selector:hover {
				filter: brightness(0.9);
			}
			CSS;
		$rules[] = <<<CSS
			$selector * {
				color: $textColor;
			}
			CSS;

		if ($icon !== '') {
			$rules[] = <<<CSS
				$selector .button-vue__wrapper::before {
					content: '';
					flex: 0 0 auto;
					width: {$iconSize}px;
					height: {$iconSize}px;
					margin-inline-end: 4px;
					background: url("$icon") center / contain no-repeat;
				}
				CSS;
		}

		return implode("\n\n", $rules) . "\n";
	}

	public function isAppSetup(): bool {
		if (count($this->generalSettings) === 0) {
			return false;
		}

		if (
			empty($this->generalSettings[self::GENERAL_BASE_URL])
			|| empty($this->generalSettings[self::GENERAL_CLIENT_ID])
			|| empty($this->generalSettings[self::GENERAL_CLIENT_SECRET])
			|| empty($this->generalSettings[self::GENERAL_LOGIN_BUTTON_TEXT])
		) {
			return false;
		}

		return true;
	}

	public function generateAuthUrl(?string $originUrl): ?string {
		if (!$this->isAppSetup()) {
			throw new \LogicException('Application is not setup');
		}

		$baseUrl = $this->generalSettings[self::GENERAL_BASE_URL];
		$clientId = $this->generalSettings[self::GENERAL_CLIENT_ID];

		$redirectUriParams = '';
		if ($originUrl) {
			$redirectUriParams = '?' . http_build_query(['originUrl' => $originUrl]);
		}
		$redirectUri = urlencode($this->urlGenerator->linkToRouteAbsolute(Application::APP_ID . '.login.oauth') . $redirectUriParams);
		$scopes = ['with_roles'];
		if ($this->hasGeneralOption(self::GENERAL_OPTION_ENABLE_EVENT_MAPPING)) {
			$scopes[] = 'event_participations';
		}
		$scope = implode('%20', $scopes);

		return "$baseUrl/oauth/authorize?response_type=code&client_id=$clientId&redirect_uri=$redirectUri&scope=$scope";
	}
}
