<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Database;
use App\Core\View;
use App\Model\AuditLog;
use App\Model\RememberToken;
use App\Model\User;
use App\Service\HolidayPromoService;

class AdminClientController
{
    /**
     * Список клиентов с количеством автомобилей и заявок.
     */
    public function index(): void
    {
        requireAdmin();

        // Автоудаление неподтверждённых клиентов старше 30 дней.
        $removed = User::deleteUnverifiedOlderThan(30);
        if ($removed > 0) {
            setFlash('Удалено неподтверждённых клиентов (старше 30 дней): ' . $removed . '.');
        }

        $roleId = (int) (Database::connection()->query("SELECT id FROM roles WHERE code = 'client'")->fetchColumn() ?: 1);
        $pagination = admin_paginate(User::findByRoleWithCounts($roleId));

        View::renderAdmin('clients', [
            'title' => 'Клиенты',
            'clients' => $pagination['items'],
            'pagination' => $pagination,
            'flash' => flash(),
        ]);
    }

    /**
     * Отметить клиента как подтверждённого администратором.
     */
    public function verify(int $id): void
    {
        requireAdmin();

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/clients');
        }

        $clientRoleId = (int) (Database::connection()->query("SELECT id FROM roles WHERE code = 'client'")->fetchColumn() ?: 1);
        $user = User::find($id);

        if ($user !== null && (int) $user['role_id'] === $clientRoleId) {
            $password = null;
            if (empty($user['verified_at'])) {
                $password = User::generateTemporaryPassword();
                User::updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
                User::setMustChangePassword($id, true);
                User::setVerified($id);
                RememberToken::deleteAllForUser($id);
            }
            AuditLog::record('client.verify', 'client', $id);
            try {
                HolidayPromoService::syncByUser($id);
            } catch (\Throwable $e) {
                error_log('Holiday sync after client verify failed: ' . $e->getMessage());
            }
            setFlash($password === null
                ? 'Клиент уже подтверждён.'
                : 'Клиент подтверждён. Временный пароль: ' . $password . ' (сообщите клиенту).');
        }

        redirect('/admin/clients');
    }

    /**
     * Сброс пароля клиента администратором: генерируем новый временный пароль
     * и требуем его смены при следующем входе.
     */
    public function resetPassword(int $id): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/clients');
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/clients');
        }

        $clientRoleId = (int) (Database::connection()->query("SELECT id FROM roles WHERE code = 'client'")->fetchColumn() ?: 1);
        $user = User::find($id);

        if ($user !== null && (int) $user['role_id'] === $clientRoleId) {
            $password = User::generateTemporaryPassword();
            User::updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
            User::setMustChangePassword($id, true);
            RememberToken::deleteAllForUser($id);
            AuditLog::record('client.password_reset', 'client', $id);
            setFlash('Пароль клиента сброшен. Новый временный пароль: ' . $password . ' (сообщите клиенту).');
        }

        redirect('/admin/clients');
    }

    /**
     * Удаление клиента (каскад в БД отвяжет заявки/отзывы и удалит автомобили).
     */
    public function delete(int $id): void
    {
        requireAdmin();

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/clients');
        }

        $clientRoleId = (int) (Database::connection()->query("SELECT id FROM roles WHERE code = 'client'")->fetchColumn() ?: 1);
        $user = User::find($id);

        if ($user !== null && (int) $user['role_id'] === $clientRoleId) {
            User::delete($id);
            AuditLog::record('client.delete', 'client', $id);
            setFlash('Клиент удалён.');
        }

        redirect('/admin/clients');
    }
}
