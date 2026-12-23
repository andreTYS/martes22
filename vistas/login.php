<section>
    <h1>Iniciar sesión</h1>
    <?php if ($error): ?><p><strong><?= $e($error) ?></strong></p><?php endif ?>
    <form method="post" action="/login">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <label>Usuario <input name="usuario" required autocomplete="username"></label>
        <label>Contraseña <input type="password" name="password" required autocomplete="current-password"></label>
        <button>Entrar</button>
    </form>
</section>
