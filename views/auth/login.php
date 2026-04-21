<div class="login-page">
    <h2>Iniciar sesión</h2>
    <p class="auth-lead">Acceda con su código o correo según su perfil.</p>

    <div class="login-tabs">
        <button type="button" class="login-tab login-tab-active" data-tab="student">Estudiante</button>
        <button type="button" class="login-tab" data-tab="teacher">Docente</button>
        <button type="button" class="login-tab" data-tab="external">Externo</button>
    </div>

    <form id="login-form" class="auth-form">
        <input type="hidden" name="type" id="login-type" value="student">

        <div class="login-credentials-row">
            <div id="pin-keypad-wrap" class="pin-keypad-wrap" aria-hidden="true">
                <div id="pin-keypad" class="pin-keypad" role="group" aria-label="Teclado numérico seguro"></div>
            </div>

            <div class="login-fields-col">
                <div class="form-group">
                    <label id="login-ident-label" for="login-identifier">Código Universitario</label>
                    <input id="login-identifier" name="identifier" type="text" required placeholder="Ej: 2020012345">
                </div>

                <div class="form-group">
                    <label for="login-password">Clave</label>
                    <input id="login-password" name="password" type="password" required autocomplete="off">
                    <p class="pin-hint" id="pin-length-hint">Ingrese 6 dígitos con el teclado.</p>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="captcha-row">
                <img id="captcha-img" alt="Captcha numérico">
                <div class="captcha-input-inline">
                    <label for="login-captcha">Ingresar captcha</label>
                    <input id="login-captcha" name="captcha" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                </div>
                <button type="button" id="captcha-reload" class="btn btn-ghost captcha-reload-icon" aria-label="Recargar captcha" title="Recargar captcha">&#x21bb;</button>
            </div>
            <input type="hidden" name="captcha_id" value="">
        </div>

        <button type="submit" class="btn btn-primary">Ingresar</button>
    </form>

    <div id="login-external-links" class="auth-footer-links" style="display:none;">
        <p>Usuario externo</p>
        <a href="#/registro">Registrar usuario</a>
        ·
        <a href="#/recuperar-clave">Recuperar contraseña</a>
    </div>
</div>
