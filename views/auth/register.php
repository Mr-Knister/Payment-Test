<h2>Registrar usuario</h2>
<p class="auth-lead">Registro para usuarios externos. Complete los datos.</p>

<form id="registro-form" class="auth-form">
    <div class="form-group">
        <label>Correo electrónico</label>
        <input type="email" name="email" required autocomplete="email">
    </div>
    <div class="form-group">
        <label>Clave</label>
        <input type="password" name="password" required autocomplete="new-password">
    </div>
    <div class="form-group">
        <label>Confirmar clave</label>
        <input type="password" name="password2" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn btn-primary">Registrarse</button>
</form>

<p class="auth-back"><a href="#/login?tab=external">← Volver al inicio de sesión</a></p>
