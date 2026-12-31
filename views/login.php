<?php
/**
 * Форма входа.
 *
 * @var array<int, string> $errors
 * @var array<string, mixed> $old
 */
$errors = $errors ?? [];
$old = $old ?? [];
$loginType = ($old['login_type'] ?? 'phone') === 'email' ? 'email' : 'phone';
$phoneLogin = $loginType === 'phone' ? (string) ($old['login'] ?? '+7') : '+7';
$emailLogin = $loginType === 'email' ? (string) ($old['login'] ?? '') : '';
?>
<section class="section">
    <div class="container">
        <h1>Вход</h1>
        <p class="lead">Войдите в личный кабинет, чтобы управлять записями.</p>
        <div class="card">

            <?php if (!empty($errors)): ?>
                <div class="form-errors" role="alert">
                    <strong>Пожалуйста, исправьте ошибки:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('/login')) ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="login_type" id="login-type" value="<?= e($loginType) ?>">

                <div class="field-group" id="login-phone-field"<?= $loginType === 'email' ? ' hidden' : '' ?>>
                    <label for="login-phone">Номер телефона</label>
                    <input type="tel" name="login" id="login-phone" placeholder="+7 (900) 000-00-00" value="<?= e($phoneLogin) ?>" inputmode="tel" autocomplete="username"<?= field_aria($errors, 'login', 'err-login') ?><?= $loginType === 'email' ? ' disabled' : '' ?>>
                </div>
                <div class="field-group" id="login-email-field"<?= $loginType === 'phone' ? ' hidden' : '' ?>>
                    <label for="login-email">Email</label>
                    <input type="email" name="login" id="login-email" placeholder="you@example.com" value="<?= e($emailLogin) ?>" autocomplete="username"<?= field_aria($errors, 'login', 'err-login') ?><?= $loginType === 'phone' ? ' disabled' : '' ?>>
                </div>
                <?php if ($err = field_error($errors, 'login')): ?><p class="field-error" id="err-login"><?= e($err) ?></p><?php endif; ?>
                <button type="button" class="auth-link" data-login-switch data-phone-label="Вход по email" data-email-label="Вход по телефону"><?= $loginType === 'phone' ? 'Вход по email' : 'Вход по телефону' ?></button>

                <div class="field-group">
                    <label for="password">Пароль</label>
                    <input type="password" name="password" id="password" placeholder="Ваш пароль" autocomplete="current-password"<?= field_aria($errors, 'password', 'err-password') ?>>
                    <?php if ($err = field_error($errors, 'password')): ?><p class="field-error" id="err-password"><?= e($err) ?></p><?php endif; ?>
                </div>

                <div class="field-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" value="1">
                        <span class="checkbox-ui" aria-hidden="true"></span>
                        Запомнить меня
                    </label>
                </div>

                <button type="submit" class="btn btn-accent">Войти</button>
            </form>

            <p>Нет аккаунта? <a class="auth-link" href="<?= e(url('/register')) ?>">Зарегистрироваться</a></p>
        </div>
    </div>
</section>
