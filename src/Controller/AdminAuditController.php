<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Model\AuditLog;

/**
 * Журнал действий (только администратор).
 */
class AdminAuditController
{
    public function index(): void
    {
        requireAdmin();

        $pagination = admin_pagination_state(AuditLog::count());
        $entries = AuditLog::latestPage((int) $pagination['per_page'], (int) $pagination['offset']);
        unset($pagination['offset']);

        View::renderAdmin('audit', [
            'title' => 'Журнал действий',
            'entries' => $entries,
            'pagination' => $pagination,
        ]);
    }
}
