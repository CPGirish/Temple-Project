<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\SevaRequest;
use App\Models\SevaService;
use App\Services\SessionService;

final class SevaController extends BaseController
{
    public function __construct(
        array $config,
        private readonly SessionService $sessionService,
        private readonly SevaService $sevaServices,
        private readonly SevaRequest $sevaRequests,
        private readonly AuditLog $audit,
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

        $services = $this->sevaServices->listActive();

        // Issue a one-time submission token to prevent duplicate submissions on page refresh
        if (empty($_SESSION['seva_submit_token'])) {
            $_SESSION['seva_submit_token'] = Security::randomToken(16);
        }

        $submittedRequest = null;
        if (!empty($_SESSION['last_seva_reference'])) {
            $submittedRequest = $this->sevaRequests->findByReferenceForUser(
                (string) $_SESSION['last_seva_reference'],
                (int) $user['id']
            );
            unset($_SESSION['last_seva_reference']);
        }

        $reviewServices = [];
        if (!empty($_SESSION['seva_review_ids']) && is_array($_SESSION['seva_review_ids'])) {
            $reviewServices = $this->sevaServices->findActiveByIds($_SESSION['seva_review_ids']);
            unset($_SESSION['seva_review_ids']);
        }

        $this->renderPortal('seva/index', $user, 'seva', [
            'pageTitle' => 'Book Seva',
            'breadcrumb' => 'Book Seva',
            'services' => $services,
            'categories' => $this->templeConfig['seva_categories'],
            'sevaSubmitToken' => $_SESSION['seva_submit_token'],
            'reviewServices' => $reviewServices,
            'submittedRequest' => $submittedRequest,
        ]);
    }

    public function review(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $selectedIds = $_POST['service_ids'] ?? [];
        if (!is_array($selectedIds) || $selectedIds === []) {
            $this->flash('error', 'Please select at least one Pooja service to review.');
            $this->redirect('/book-seva');
            return;
        }

        $cleanIds = array_values(array_unique(array_map('intval', $selectedIds)));
        $validServices = $this->sevaServices->findActiveByIds($cleanIds);

        if (count($validServices) !== count($cleanIds) || $validServices === []) {
            $this->flash('error', 'One or more selected services are invalid or unavailable.');
            $this->redirect('/book-seva');
            return;
        }

        $_SESSION['seva_review_ids'] = array_map(static fn (array $s): int => (int) $s['id'], $validServices);
        $this->redirect('/book-seva');
    }

    public function submit(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        // Prevent duplicate submissions on refresh/double-click
        $submittedToken = (string) ($_POST['seva_submit_token'] ?? '');
        $expectedToken = (string) ($_SESSION['seva_submit_token'] ?? '');
        if ($expectedToken === '' || !hash_equals($expectedToken, $submittedToken)) {
            $this->flash('info', 'This Seva request was already submitted or expired. Please review your selections before submitting again.');
            $this->redirect('/book-seva');
            return;
        }

        $rawIds = $_POST['service_ids'] ?? [];
        if (!is_array($rawIds) || $rawIds === []) {
            $this->flash('error', 'Please select at least one Pooja service before submitting a request.');
            $this->redirect('/book-seva');
            return;
        }

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn (int $id): bool => $id > 0
        )));

        $validServices = $this->sevaServices->findActiveByIds($cleanIds);
        if ($validServices === [] || count($validServices) !== count($cleanIds)) {
            $this->flash('error', 'One or more selected services could not be validated. Please try again.');
            $this->redirect('/book-seva');
            return;
        }

        // Consume one-time submission token before database write
        $_SESSION['seva_submit_token'] = Security::randomToken(16);

        $created = $this->sevaRequests->createWithItems((int) $user['id'], $cleanIds);
        $this->audit->record((int) $user['id'], 'seva_request_submitted', 'seva_request', $created['id']);

        $_SESSION['last_seva_reference'] = $created['request_reference'];
        $this->flash(
            'success',
            'Your Seva request (' . $created['request_reference'] . ') has been saved with status Pending. This is a request submission and not a confirmed booking.'
        );
        $this->redirect('/book-seva');
    }
}
