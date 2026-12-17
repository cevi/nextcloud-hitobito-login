<?php

declare(strict_types=1);

namespace OCA\HitobitoLogin\Controller;

use OCA\HitobitoLogin\AlternativeLogin\HitobitoLogin;
use OCA\HitobitoLogin\AppInfo\Application;
use OCA\HitobitoLogin\Service\SettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;

class LoginButtonController extends Controller {
	public function __construct(
		IRequest $request,
		private SettingsService $settingsService,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/login-button.css')]
	public function css(): DataDisplayResponse {
		$css = $this->settingsService->generateLoginButtonCss(HitobitoLogin::CSS_CLASS) ?? '';

		$response = new DataDisplayResponse($css, Http::STATUS_OK, ['Content-Type' => 'text/css; charset=utf-8']);
		$response->cacheFor(60 * 60 * 24 * 7, false, true);

		return $response;
	}
}
