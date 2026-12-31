<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Model\AuditLog;
use App\Model\HolidayAmountRange;
use App\Model\HolidayCertificate;
use App\Model\HolidayGiftCertificate;
use App\Model\HolidayParticipant;
use App\Model\HolidaySetting;
use App\Service\HolidayPromoService;

class AdminHolidayController
{
    private const TABS = ['settings', 'participants', 'registered', 'certificates', 'redeem'];

    public function index(): void
    {
        requireAdmin();
        $tab = (string) ($_GET['tab'] ?? 'settings');
        if (!in_array($tab, self::TABS, true)) {
            $tab = 'settings';
        }

        $lookupNumber = '';
        $lookupCertificate = null;
        if ($tab === 'redeem') {
            $lookupNumber = trim((string) ($_GET['public_number'] ?? ''));
            if (ctype_digit($lookupNumber)) {
                $lookupCertificate = HolidayGiftCertificate::findByPublicNumberWithOwner((int) $lookupNumber);
            }
        }

        $this->render($tab, $lookupNumber, $lookupCertificate);
    }

    public function saveSettings(): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=settings');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=settings');
        }

        $old = [
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'title' => trim((string) ($_POST['title'] ?? '')),
            'text' => trim((string) ($_POST['text'] ?? '')),
            'min_amount' => trim((string) ($_POST['min_amount'] ?? '0')),
            'certificate_limit' => trim((string) ($_POST['certificate_limit'] ?? '7')),
            'starts_at' => trim((string) ($_POST['starts_at'] ?? '')),
            'ends_at' => trim((string) ($_POST['ends_at'] ?? '')),
            'gifts_open_at' => trim((string) ($_POST['gifts_open_at'] ?? '')),
        ];

        $errors = [];
        if ($old['title'] === '') {
            $errors[] = 'Укажите заголовок акции.';
        } elseif (mb_strlen($old['title']) > 255) {
            $errors[] = 'Заголовок не должен быть длиннее 255 символов.';
        }
        if (mb_strlen($old['text']) > 10000) {
            $errors[] = 'Текст акции слишком длинный (максимум 10 000 символов).';
        }

        $minRaw = str_replace(',', '.', $old['min_amount']);
        $minAmount = $minRaw === '' ? 0.0 : filter_var($minRaw, FILTER_VALIDATE_FLOAT);
        if ($minAmount === false || $minAmount < 0) {
            $errors[] = 'Минимальная сумма должна быть числом не меньше 0.';
            $minAmount = 0.0;
        }

        $certificateLimit = filter_var($old['certificate_limit'], FILTER_VALIDATE_INT);
        if ($certificateLimit === false || $certificateLimit < 1 || $certificateLimit > 1000) {
            $errors[] = 'Лимит сертификатов на клиента должен быть целым числом от 1 до 1000.';
            $certificateLimit = 7;
        }

        $parseDate = static function (string $value, string $label, array &$errors): ?string {
            if ($value === '') {
                return null;
            }
            $date = \DateTime::createFromFormat('Y-m-d', $value);
            $dateErrors = \DateTime::getLastErrors();
            $clean = $dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0);
            if ($date === false || !$clean || $date->format('Y-m-d') !== $value) {
                $errors[] = $label . ' должна быть в формате ГГГГ-ММ-ДД.';
                return null;
            }
            return $value;
        };
        $startsAt = $parseDate($old['starts_at'], 'Дата начала', $errors);
        $endsAt = $parseDate($old['ends_at'], 'Дата окончания', $errors);
        $giftsOpenAt = $parseDate($old['gifts_open_at'], 'Дата открытия сертификатов', $errors);

        if ($startsAt !== null && $endsAt !== null && $startsAt > $endsAt) {
            $errors[] = 'Дата окончания не может быть раньше даты начала.';
        }
        if ($startsAt !== null && $giftsOpenAt !== null && $giftsOpenAt < $startsAt) {
            $errors[] = 'Дата открытия сертификатов не может быть раньше даты начала акции.';
        }
        if ($endsAt !== null && $giftsOpenAt !== null && $giftsOpenAt > $endsAt) {
            $errors[] = 'Дата открытия сертификатов не может быть позже даты окончания акции.';
        }

        if ($old['is_active'] === 1) {
            if ($startsAt === null || $endsAt === null) {
                $errors[] = 'Для включения акции укажите даты начала и окончания.';
            }
            if ($giftsOpenAt === null) {
                $errors[] = 'Для включения акции укажите дату открытия сертификатов.';
            }
            if ($old['title'] === '' || $old['text'] === '') {
                $errors[] = 'Для включения акции заполните заголовок и текст.';
            }
            if (HolidayCertificate::remainingTotal() <= 0) {
                $errors[] = 'Для включения акции добавьте хотя бы один доступный сертификат.';
            }
        }

        if ($errors !== []) {
            $_SESSION['holiday_errors'] = $errors;
            $_SESSION['holiday_old'] = $old;
            redirect('/admin/holiday?tab=settings');
        }

        HolidaySetting::save([
            'is_active' => $old['is_active'],
            'title' => $old['title'],
            'text' => $old['text'],
            'min_amount' => (float) $minAmount,
            'certificate_limit' => (int) $certificateLimit,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'gifts_open_at' => $giftsOpenAt,
        ]);

        AuditLog::record('holiday.settings.save', 'holiday_settings', 1, 'active=' . $old['is_active']);
        setFlash('Настройки акции сохранены.');
        redirect('/admin/holiday?tab=settings');
    }

    public function confirmParticipant(int $id): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=participants');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=participants');
        }

        $result = HolidayPromoService::confirmParticipant($id);
        if (!empty($result['ok'])) {
            setFlash('Клиент подтверждён.');
            if (!empty($result['password'])) {
                $_SESSION['holiday_temp_password'] = [
                    'phone' => (string) ($result['phone'] ?? ''),
                    'password' => (string) $result['password'],
                ];
            }
        } else {
            setFlash((string) ($result['error'] ?? 'Не удалось подтвердить клиента.'));
        }

        redirect('/admin/holiday?tab=participants');
    }

    public function addCertificate(): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=certificates');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=certificates');
        }

        $nominalRaw = str_replace(',', '.', trim((string) ($_POST['nominal'] ?? '')));
        $quantityRaw = trim((string) ($_POST['quantity'] ?? ''));
        $nominal = filter_var($nominalRaw, FILTER_VALIDATE_FLOAT);
        $quantity = filter_var($quantityRaw, FILTER_VALIDATE_INT);

        if ($nominal === false || $nominal <= 0) {
            setFlash('Укажите корректный номинал сертификата.');
            redirect('/admin/holiday?tab=certificates');
        }
        if ($quantity === false || $quantity < 1) {
            setFlash('Количество должно быть целым числом больше 0.');
            redirect('/admin/holiday?tab=certificates');
        }

        try {
            HolidayPromoService::addCertificates((float) $nominal, (int) $quantity);
            setFlash('Сертификат добавлен.');
        } catch (\Throwable $e) {
            error_log('Holiday certificate add failed: ' . $e->getMessage());
            setFlash('Не удалось добавить сертификат. Попробуйте ещё раз.');
        }

        redirect('/admin/holiday?tab=certificates');
    }

    public function deleteCertificate(int $id): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=certificates');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=certificates');
        }

        $result = HolidayPromoService::deleteCertificate($id);
        if (!empty($result['ok'])) {
            setFlash('Сертификат удалён.');
        } else {
            setFlash((string) ($result['error'] ?? 'Не удалось удалить сертификат.'));
        }

        redirect('/admin/holiday?tab=certificates');
    }

    public function addRange(): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=certificates');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=certificates');
        }

        $minRaw = str_replace(',', '.', trim((string) ($_POST['min_amount'] ?? '')));
        $countRaw = trim((string) ($_POST['certificates_count'] ?? ''));
        $minAmount = filter_var($minRaw, FILTER_VALIDATE_FLOAT);
        $count = filter_var($countRaw, FILTER_VALIDATE_INT);

        if ($minAmount === false || $minAmount < 0) {
            setFlash('Укажите корректную сумму от.');
            redirect('/admin/holiday?tab=certificates');
        }
        if ($count === false || $count < 1) {
            setFlash('Количество сертификатов должно быть целым числом больше 0.');
            redirect('/admin/holiday?tab=certificates');
        }

        try {
            HolidayAmountRange::create((float) $minAmount, (int) $count);
            AuditLog::record('holiday.range.add', 'holiday_amount_range', 0, 'min=' . $minAmount . ', count=' . $count);
            setFlash('Диапазон добавлен.');
        } catch (\PDOException $e) {
            // Уникальный min_amount: диапазон с такой суммой уже есть.
            setFlash('Диапазон с такой суммой уже существует.');
        } catch (\Throwable $e) {
            error_log('Holiday range add failed: ' . $e->getMessage());
            setFlash('Не удалось добавить диапазон. Попробуйте ещё раз.');
        }

        redirect('/admin/holiday?tab=certificates');
    }

    public function deleteRange(int $id): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=certificates');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=certificates');
        }

        $stmt = \App\Core\Database::connection()->prepare('DELETE FROM holiday_amount_ranges WHERE id = ?');
        $stmt->execute([$id]);
        AuditLog::record('holiday.range.delete', 'holiday_amount_range', $id);
        setFlash('Диапазон удалён.');

        redirect('/admin/holiday?tab=certificates');
    }

    public function redeemCertificate(): void
    {
        requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/admin/holiday?tab=redeem');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            redirect('/admin/holiday?tab=redeem');
        }

        $result = HolidayPromoService::redeemCertificate(
            (string) ($_POST['public_number'] ?? ''),
            (int) auth()['id']
        );

        if (!empty($result['ok'])) {
            setFlash(
                'Списан сертификат на ' . price((float) ($result['nominal'] ?? 0), '')
                . ' — ' . (string) ($result['client_name'] ?? '')
            );
        } else {
            setFlash((string) ($result['error'] ?? 'Не удалось списать сертификат.'));
        }

        redirect('/admin/holiday?tab=redeem');
    }

    private function render(string $tab, string $lookupNumber = '', ?array $lookupCertificate = null): void
    {
        $settings = HolidaySetting::get();
        $participants = HolidayParticipant::allWithUser();
        $registered = HolidayParticipant::registeredVerified();
        if ($tab === 'registered') {
            foreach ($registered as $participant) {
                try {
                    HolidayPromoService::ensureCertificatesReserved((int) $participant['id']);
                } catch (\Throwable $e) {
                    error_log('Holiday certificate admin reservation failed: ' . $e->getMessage());
                }
            }
        }
        $certificates = HolidayCertificate::all();
        $ranges = HolidayAmountRange::allOrdered();
        $redeemedPagination = admin_paginate(HolidayGiftCertificate::redeemedAll());

        $certCounts = [];
        foreach ($registered as $participant) {
            $certCounts[(int) $participant['id']] = count(
                HolidayGiftCertificate::forParticipant((int) $participant['id'])
            );
        }

        $viewParticipant = null;
        $viewParticipantCertificates = [];
        if ($tab === 'registered') {
            $viewParticipantId = filter_var($_GET['participant'] ?? null, FILTER_VALIDATE_INT);
            if ($viewParticipantId !== false && $viewParticipantId !== null) {
                foreach ($registered as $participant) {
                    if ((int) $participant['id'] === (int) $viewParticipantId) {
                        $viewParticipant = $participant;
                        $viewParticipantCertificates = HolidayGiftCertificate::forParticipant((int) $viewParticipantId);
                        break;
                    }
                }
            }
        }

        $errors = $_SESSION['holiday_errors'] ?? [];
        $old = $_SESSION['holiday_old'] ?? [];
        unset($_SESSION['holiday_errors'], $_SESSION['holiday_old']);

        $tempPassword = $_SESSION['holiday_temp_password'] ?? null;
        unset($_SESSION['holiday_temp_password']);

        View::renderAdmin('holiday', [
            'title' => 'Новогодняя акция',
            'tab' => $tab,
            'settings' => $settings,
            'old' => $old,
            'errors' => $errors,
            'participants' => $participants,
            'registered' => $registered,
            'certificates' => $certificates,
            'ranges' => $ranges,
            'certCounts' => $certCounts,
            'viewParticipant' => $viewParticipant,
            'viewParticipantCertificates' => $viewParticipantCertificates,
            'redeemedPagination' => $redeemedPagination,
            'lookupNumber' => $lookupNumber,
            'lookupCertificate' => $lookupCertificate,
            'counts' => [
                'confirmed' => HolidayParticipant::countConfirmed(),
                'unconfirmed' => HolidayParticipant::countUnconfirmed(),
                'active' => HolidayParticipant::countActive(),
                'cert_total' => HolidayCertificate::totalQuantity(),
                'cert_remaining' => HolidayCertificate::remainingTotal(),
                'cert_redeemed' => HolidayGiftCertificate::countRedeemed(),
                'cert_expired' => HolidayGiftCertificate::countExpired(),
            ],
            'tempPassword' => $tempPassword,
            'flash' => flash(),
        ]);
    }
}
