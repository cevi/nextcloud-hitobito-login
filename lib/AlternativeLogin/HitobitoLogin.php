<?php

namespace OCA\HitobitoLogin\AlternativeLogin;

use OCA\HitobitoLogin\AppInfo\Application;
use OCA\HitobitoLogin\Service\SettingsService;
use OCP\Authentication\IAlternativeLogin;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\Util;

class HitobitoLogin implements IAlternativeLogin {
	public const CSS_CLASS = 'hitobitologin-login-button';

	private $label = '';
	private $link = '';
	private $cssClass = self::CSS_CLASS;

	public function __construct(
		private IRequest $request,
		private SettingsService $settingsService,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getLabel(): string {
		return $this->label;
	}

	public function getLink(): string {
		return $this->link;
	}

	public function getClass(): string {
		return $this->cssClass;
	}

	public function load(): void {
		$originUrl = $this->request->getParam('redirect_url');

		$this->label = $this->settingsService->getGeneralSetting(SettingsService::GENERAL_LOGIN_BUTTON_TEXT);
		$this->link = $this->settingsService->generateAuthUrl($originUrl);

		$css = $this->settingsService->generateLoginButtonCss(self::CSS_CLASS);
		if ($css !== null) {
			// the hash busts the cache of the stylesheet whenever the style changes
			Util::addHeader('link', [
				'rel' => 'stylesheet',
				'href' => $this->urlGenerator->linkToRoute(Application::APP_ID . '.loginButton.css', ['v' => substr(md5($css), 0, 8)]),
			]);
		}
	}
}
