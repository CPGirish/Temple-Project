<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\FamilyMember;
use App\Services\PortalEmailService;
use App\Services\SessionService;

final class FamilyController extends BaseController
{
    public function __construct(
        array $config,
        private readonly SessionService $sessionService,
        private readonly FamilyMember $familyMembers,
        private readonly AuditLog $audit,
        private readonly array $nakshatras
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

        $members = $this->familyMembers->listForUser((int) $user['id']);
        $old = $_SESSION['_family_old'] ?? [];
        $errors = $_SESSION['_family_errors'] ?? [];
        unset($_SESSION['_family_old'], $_SESSION['_family_errors']);

        $this->renderPortal('family/index', $user, 'family', [
            'pageTitle' => 'My Family',
            'breadcrumb' => 'My Family',
            'members' => $members,
            'nakshatras' => $this->nakshatras,
            'old' => $old,
            'errors' => $errors,
            'rashis' => $this->loadRashis(),
        ]);
    }

    public function add(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $rashis = $this->loadRashis();
        $validated = Validator::validateFamilyMember($_POST, $this->nakshatras, $rashis);
        if ($validated['errors'] !== []) {
            $_SESSION['_family_old'] = [
                'member_name'  => (string) ($_POST['member_name'] ?? ''),
                'relationship' => (string) ($_POST['relationship'] ?? ''),
                'birth_star'   => (string) ($_POST['birth_star'] ?? ''),
                'gothra'       => (string) ($_POST['gothra'] ?? ''),
                'rashi'        => (string) ($_POST['rashi'] ?? ''),
            ];
            $_SESSION['_family_errors'] = $validated['errors'];
            $this->redirect('/my-family');
            return;
        }

        $memberId = $this->familyMembers->createForUser((int) $user['id'], $validated['data']);
        $this->audit->record((int) $user['id'], 'family_member_added', 'family_member', $memberId);

        // Send confirmation email with newly added member + complete saved family table
        $allMembers = $this->familyMembers->listForUser((int) $user['id']);
        $this->createPortalMailer()->sendFamilyUpdateNotification(
            $user,
            $allMembers,
            'added',
            $validated['data'],
            $rashis
        );

        $this->flash('success', $validated['data']['member_name'] . ' has been added to your family.');
        $this->redirect('/my-family');
    }

    public function remove(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $memberId = (int) ($_POST['member_id'] ?? 0);
        if ($memberId <= 0) {
            $this->flash('error', 'Invalid family member selection.');
            $this->redirect('/my-family');
            return;
        }

        $deleted = $this->familyMembers->deleteForUser($memberId, (int) $user['id']);
        if ($deleted) {
            $this->audit->record((int) $user['id'], 'family_member_removed', 'family_member', $memberId);

            // Send updated family summary email after removal
            $allMembers = $this->familyMembers->listForUser((int) $user['id']);
            $this->createPortalMailer()->sendFamilyUpdateNotification(
                $user,
                $allMembers,
                'updated',
                null,
                $this->loadRashis()
            );

            $this->flash('success', 'Family member removed.');
        } else {
            $this->flash('error', 'Family member not found.');
        }

        $this->redirect('/my-family');
    }

    private function createPortalMailer(): PortalEmailService
    {
        return new PortalEmailService(array_merge($this->config['mail'] ?? [], [
            'portal_url'         => $this->config['app']['url'] ?? '',
            'temple_website_url' => $this->config['portal']['temple_website_url'] ?? '',
        ]));
    }

    private function loadRashis(): array
    {
        $file = dirname(__DIR__, 2) . '/config/rashis.php';
        return is_file($file) ? require $file : [];
    }
}