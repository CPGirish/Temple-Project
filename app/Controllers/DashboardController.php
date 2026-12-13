<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\SessionService;

final class DashboardController extends BaseController
{
    public function __construct(
        array $config,
        private readonly SessionService $sessionService,
        private readonly array $templeConfig
    ) {
        parent::__construct($config);
    }

    public function index(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $this->renderPortal('dashboard/index', $user, 'dashboard', [
            'pageTitle' => 'Dashboard',
            'breadcrumb' => 'Dashboard',
            'eventsIframeUrl' => $this->config['portal']['events_iframe_url'],
            'eventsIframeHeight' => $this->config['portal']['events_iframe_height'],
            'templeConfig' => $this->templeConfig,
        ]);
    }
}
