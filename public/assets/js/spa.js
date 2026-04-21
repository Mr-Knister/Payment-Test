// SPA: routing + API + vistas PHP (layouts spa_auth / spa_dashboard)
//
// UNKNOWN_ROUTE_BEHAVIOR: 'dashboard' | 'notfound' | 'noop'
var UNKNOWN_ROUTE_BEHAVIOR = "dashboard";

var ROUTES = {
    "/login": { public: true },
    "/registro": { public: true },
    "/recuperar-clave": { public: true },
    "/dashboard": { auth: true },
    "/deudas": { auth: true, roles: ["student"] },
    "/tasas": { auth: true },
    "/cursos": { auth: true },
    "/pagos": { auth: true },
    "/contactos": { auth: true }
};

var AUTH_STORAGE_KEY = "payment_auth_v1";

$(document).ready(function () {
    $(document).on("click", "#modal-close", function () {
        $("#modal").hide();
    });

    handleRoute();
    $(window).on("hashchange", handleRoute);
});

function routeMeta(route) {
    return ROUTES[route] || null;
}

function isKnownRoute(route) {
    return ROUTES.hasOwnProperty(route);
}

function canAccessRoute(route, userRole) {
    var meta = routeMeta(route);
    if (!meta) return false;
    if (meta.public) return true;
    if (!meta.auth) return true;
    if (!userRole) return false;
    if (meta.roles && meta.roles.length) {
        return meta.roles.indexOf(userRole) !== -1;
    }
    return true;
}

function isPublicAuthRoute(route) {
    return (
        route === "/login" ||
        route === "/registro" ||
        route === "/recuperar-clave"
    );
}

function handleRoute() {
    var hash = window.location.hash || "";
    if (!hash) {
        window.location.hash = isAuthenticated() ? "#/dashboard" : "#/login";
        return;
    }

    var route = hash.replace("#", "").split("?")[0];
    if (route === "") {
        route = "/";
    }
    if (route !== "/" && route.charAt(0) !== "/") {
        route = "/" + route;
    }

    if (isAuthenticated() && isPublicAuthRoute(route)) {
        window.location.hash = "#/dashboard";
        return;
    }

    if (!isAuthenticated() && !isPublicAuthRoute(route)) {
        window.location.hash = "#/login";
        return;
    }

    if (route === "/login") {
        renderLogin();
        return;
    }
    if (route === "/registro") {
        renderRegistro();
        return;
    }
    if (route === "/recuperar-clave") {
        renderRecuperarClave();
        return;
    }

    var user = getAuth() && getAuth().user ? getAuth().user : null;
    var role = user ? user.role : null;

    if (!isKnownRoute(route)) {
        handleUnknownOrForbiddenRoute(route, false);
        return;
    }

    if (!canAccessRoute(route, role)) {
        handleUnknownOrForbiddenRoute(route, true);
        return;
    }

    renderApp(route);
}

function handleUnknownOrForbiddenRoute(route, forbidden) {
    if (!isAuthenticated()) {
        window.location.hash = "#/login";
        return;
    }

    var msg = forbidden
        ? "No tiene permiso para acceder a esta sección."
        : "La ruta no existe.";

    if (UNKNOWN_ROUTE_BEHAVIOR === "dashboard") {
        window.location.hash = "#/dashboard";
        return;
    }

    if (UNKNOWN_ROUTE_BEHAVIOR === "notfound" || UNKNOWN_ROUTE_BEHAVIOR === "noop") {
        showLoader();
        fetchSpaView("error_not_found")
            .then(function (html) {
                mount(html);
                $("#error-not-found-msg").text(msg);
                $("#error-not-found-route").text(route);
                hideLoader();
            })
            .catch(function () {
                hideLoader();
                showModal("Error", "No se pudo cargar la vista.");
            });
        return;
    }

    window.location.hash = "#/dashboard";
}

function escapeHtml(s) {
    return String(s)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

// ------------------------------
// Cargar fragmentos HTML desde PHP (layouts + vistas)
// ------------------------------

function fetchSpaView(name, extra) {
    var q = "name=" + encodeURIComponent(name);
    if (extra) {
        for (var k in extra) {
            if (extra.hasOwnProperty(k)) {
                q += "&" + encodeURIComponent(k) + "=" + encodeURIComponent(extra[k]);
            }
        }
    }
    return fetch(BASE_URL + "/api/spa/view?" + q, {
        method: "GET",
        credentials: "same-origin",
        cache: "no-store"
    }).then(function (res) {
        if (!res.ok) {
            throw new Error("view_load_failed");
        }
        return res.text();
    });
}

// ------------------------------
// UI helpers
// ------------------------------

function showLoader() {
    $("#loader").show();
}

function hideLoader() {
    $("#loader").hide();
}

function showModal(title, message) {
    $("#modal-title").text(title || "Mensaje");
    $("#modal-body").text(message || "");
    $("#modal").show();
}

function mount(html) {
    $("#app").html(html);
}

// ------------------------------
// Auth storage
// ------------------------------

function getAuth() {
    try {
        var raw = localStorage.getItem(AUTH_STORAGE_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch (e) {
        return null;
    }
}

function setAuth(auth) {
    localStorage.setItem(AUTH_STORAGE_KEY, JSON.stringify(auth));
}

function clearAuth() {
    localStorage.removeItem(AUTH_STORAGE_KEY);
}

function isAuthenticated() {
    var auth = getAuth();
    return !!(auth && auth.access_token && auth.refresh_token);
}

// ------------------------------
// API client (with refresh token)
// ------------------------------

function apiFetch(path, opts) {
    opts = opts || {};
    var auth = getAuth();
    var headers = opts.headers || {};
    headers["Content-Type"] = "application/json";

    if (auth && auth.access_token) {
        headers["Authorization"] = "Bearer " + auth.access_token;
    }

    return fetch(BASE_URL + path, {
        method: opts.method || "GET",
        headers: headers,
        body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (res) {
        if (res.status !== 401) {
            return res;
        }
        if (!auth || !auth.refresh_token) {
            return res;
        }
        return refreshAccessToken(auth.refresh_token).then(function (ok) {
            if (!ok) return res;
            var auth2 = getAuth();
            var headers2 = opts.headers || {};
            headers2["Content-Type"] = "application/json";
            headers2["Authorization"] = "Bearer " + auth2.access_token;
            return fetch(BASE_URL + path, {
                method: opts.method || "GET",
                headers: headers2,
                body: opts.body ? JSON.stringify(opts.body) : undefined
            });
        });
    });
}

function refreshAccessToken(refreshToken) {
    return fetch(BASE_URL + "/api/auth/refresh", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ refresh_token: refreshToken })
    })
        .then(function (r) {
            return r.json();
        })
        .then(function (data) {
            if (!data || !data.ok) return false;
            var auth = getAuth();
            if (!auth) return false;
            auth.access_token = data.tokens.access_token;
            auth.expires_in = data.tokens.expires_in;
            setAuth(auth);
            return true;
        })
        .catch(function () {
            return false;
        });
}

// ------------------------------
// Captcha
// ------------------------------

function loadCaptcha($img, $hidden) {
    return fetch(BASE_URL + "/api/captcha?ts=" + Date.now(), {
        method: "GET",
        credentials: "same-origin",
        cache: "no-store"
    }).then(function (res) {
        return res.json().then(function (data) {
            if (!res.ok || !data || !data.ok || !data.image) {
                throw new Error((data && data.error) ? data.error : "captcha_load_failed");
            }
            $img.attr("src", data.image);
            $img.attr("alt", "Captcha");
            $hidden.val(data.captcha_id || "");
        });
    });
}

// ------------------------------
// Vistas (PHP) + bindings
// ------------------------------

function parseLoginTabFromHash() {
    var h = window.location.hash || "";
    var q = h.indexOf("?") >= 0 ? h.split("?")[1] : "";
    if (!q) return "student";
    var params = {};
    q.split("&").forEach(function (pair) {
        var p = pair.split("=");
        if (p[0]) params[decodeURIComponent(p[0])] = decodeURIComponent(p[1] || "");
    });
    var t = params.tab || "";
    if (t === "student" || t === "teacher" || t === "external") return t;
    return "student";
}

function isLoginPinMode() {
    var t = $("#login-type").val();
    return t === "student" || t === "teacher";
}

function shuffleDigits() {
    var d = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9];
    var i;
    for (i = d.length - 1; i > 0; i--) {
        var j = Math.floor(Math.random() * (i + 1));
        var t = d[i];
        d[i] = d[j];
        d[j] = t;
    }
    return d;
}

function renderPinKeypad() {
    var $kp = $("#pin-keypad");
    if (!$kp.length) return;
    $kp.empty();
    var digits = shuffleDigits();
    var i;
    for (i = 0; i < 9; i++) {
        $kp.append(
            $("<button></button>")
                .attr("type", "button")
                .addClass("pin-keypad-btn")
                .attr("data-digit", digits[i])
                .attr("aria-label", "Dígito " + digits[i])
                .text(digits[i])
        );
    }
    $kp.append(
        $("<button></button>")
            .attr("type", "button")
            .addClass("pin-keypad-btn")
            .attr("data-digit", digits[9])
            .attr("aria-label", "Dígito " + digits[9])
            .text(digits[9])
    );
    $kp.append(
        $("<button></button>")
            .attr("type", "button")
            .addClass("pin-keypad-btn pin-keypad-clear")
            .attr("aria-label", "Borrar último dígito")
            .text("Borrar")
    );
}

function setLoginTab(type) {
    var valid = type === "teacher" || type === "external" ? type : "student";
    $("#login-type").val(valid);

    $(".login-tab").removeClass("login-tab-active");
    $('.login-tab[data-tab="' + valid + '"]').addClass("login-tab-active");

    var $label = $("#login-ident-label");
    var $input = $("#login-identifier");
    var $pw = $("#login-password");

    $pw.val("");

    if (valid === "student") {
        $label.text("Código universitario");
        $input.attr("placeholder", "Ej: 202012345");
        $input.attr("type", "text");
        $input.attr("autocomplete", "username");
        $input.attr("inputmode", "text");
    } else if (valid === "teacher") {
        $label.text("Código docente");
        $input.attr("placeholder", "Ej: DOC1001");
        $input.attr("type", "text");
        $input.attr("autocomplete", "username");
        $input.attr("inputmode", "text");
    } else {
        $label.text("Correo electrónico");
        $input.attr("placeholder", "correo@ejemplo.com");
        $input.attr("type", "email");
        $input.attr("autocomplete", "email");
        $input.attr("inputmode", "email");
    }

    var pinMode = valid === "student" || valid === "teacher";
    $(".login-credentials-row").toggleClass("pin-mode", pinMode);
    $("#pin-length-hint").toggleClass("is-visible", pinMode);
    $("#pin-keypad-wrap").attr("aria-hidden", !pinMode);

    if (pinMode) {
        $("#pin-keypad-wrap").addClass("is-active");
        $pw.attr("readonly", "readonly")
            .attr("maxlength", "6")
            .attr("inputmode", "none")
            .attr("autocomplete", "off")
            .attr("pattern", "[0-9]{6}");
        renderPinKeypad();
    } else {
        $("#pin-keypad-wrap").removeClass("is-active");
        $("#pin-keypad").empty();
        $pw.removeAttr("readonly")
            .removeAttr("maxlength")
            .removeAttr("inputmode")
            .removeAttr("pattern")
            .attr("autocomplete", "current-password");
    }

    $("#login-external-links").toggle(valid === "external");
}

function bindLoginView() {
    setLoginTab(parseLoginTabFromHash());

    $(document).off(".pinKeypad");
    $(document).on("click.pinKeypad", "#pin-keypad .pin-keypad-btn[data-digit]", function () {
        if (!isLoginPinMode()) return;
        var d = String($(this).data("digit"));
        var $pw = $("#login-password");
        var cur = $pw.val() || "";
        if (cur.length >= 6) return;
        if (!/^\d$/.test(d)) return;
        $pw.val(cur + d);
    });
    $(document).on("click.pinKeypad", "#pin-keypad .pin-keypad-clear", function () {
        if (!isLoginPinMode()) return;
        var $pw = $("#login-password");
        var cur = $pw.val() || "";
        $pw.val(cur.slice(0, -1));
    });

    $("#login-password").on("keydown.pinBlock keypress.pinBlock paste.pinBlock cut.pinBlock drop.pinBlock", function (e) {
        if (!isLoginPinMode()) return;
        e.preventDefault();
        return false;
    });
    $("#login-password").on("contextmenu.pinBlock", function (e) {
        if (isLoginPinMode()) {
            e.preventDefault();
        }
    });

    $(window).off("popstate.loginTabs").on("popstate.loginTabs", function () {
        var currentHash = (window.location.hash || "").split("?")[0];
        if (currentHash === "#/login") {
            setLoginTab(parseLoginTabFromHash());
        }
    });

    $(document).off("click", ".login-tab").on("click", ".login-tab", function () {
        var t = $(this).data("tab");
        if (t) {
            setLoginTab(t);
            if (window.history && window.history.replaceState) {
                var base =
                    window.location.href.split("#")[0] ||
                    window.location.pathname + window.location.search;
                var nextUrl = base + "#/login?tab=" + t;
                if (window.location.href !== nextUrl) {
                    window.history.pushState(null, "", nextUrl);
                }
            }
        }
    });

    var $img = $("#captcha-img");
    var $hidden = $('input[name="captcha_id"]');

    showLoader();
    loadCaptcha($img, $hidden)
        .then(hideLoader)
        .catch(function () {
            hideLoader();
            showModal("Captcha", "No se pudo cargar el captcha. Recargue la página o pulse Recargar.");
        });

    $(document).off("click", "#captcha-reload").on("click", "#captcha-reload", function () {
        showLoader();
        loadCaptcha($img, $hidden)
            .then(hideLoader)
            .catch(function () {
                hideLoader();
                showModal("Captcha", "No se pudo cargar el captcha.");
            });
    });

    $(document).off("submit", "#login-form").on("submit", "#login-form", function (e) {
        e.preventDefault();
        var pw = $("#login-password").val() || "";
        if (isLoginPinMode()) {
            if (!/^\d{6}$/.test(pw)) {
                showModal("Clave", "Ingrese exactamente 6 dígitos usando el teclado numérico.");
                return;
            }
        }

        var data = {
            type: $("#login-type").val(),
            identifier: $("#login-identifier").val(),
            password: pw,
            captcha: $("#login-captcha").val(),
            captcha_id: $('input[name="captcha_id"]').val()
        };

        showLoader();
        apiFetch("/api/auth/login", { method: "POST", body: data })
            .then(function (res) {
                return res.json();
            })
            .then(function (json) {
                hideLoader();
                if (!json || !json.ok) {
                    showModal("Error", (json && json.error) ? json.error : "Login inválido");
                    return;
                }
                setAuth({
                    access_token: json.tokens.access_token,
                    refresh_token: json.tokens.refresh_token,
                    expires_in: json.tokens.expires_in,
                    user: json.user
                });
                window.location.hash = "#/dashboard";
            })
            .catch(function () {
                hideLoader();
                showModal("Error", "Error en el servidor");
            });
    });
}

function renderLogin() {
    showLoader();
    fetchSpaView("login")
        .then(function (html) {
            mount(html);
            hideLoader();
            bindLoginView();
        })
        .catch(function () {
            hideLoader();
            showModal("Error", "No se pudo cargar el formulario de acceso.");
        });
}

function bindRegistroView() {
    $(document).off("submit", "#registro-form").on("submit", "#registro-form", function (e) {
        e.preventDefault();
        showModal("Registro", "Pendiente: conectar endpoint de registro.");
    });
}

function renderRegistro() {
    showLoader();
    fetchSpaView("registro")
        .then(function (html) {
            mount(html);
            hideLoader();
            bindRegistroView();
        })
        .catch(function () {
            hideLoader();
            showModal("Error", "No se pudo cargar el registro.");
        });
}

function bindRecuperarView() {
    $(document).off("submit", "#recuperar-form").on("submit", "#recuperar-form", function (e) {
        e.preventDefault();
        showModal("Recuperar contraseña", "Pendiente: conectar endpoint de recuperación.");
    });
}

function renderRecuperarClave() {
    showLoader();
    fetchSpaView("recuperar")
        .then(function (html) {
            mount(html);
            hideLoader();
            bindRecuperarView();
        })
        .catch(function () {
            hideLoader();
            showModal("Error", "No se pudo cargar la recuperación de clave.");
        });
}

function routeToSectionKey(route) {
    var key = route.replace(/^\//, "");
    if (key === "" || key === "dashboard") {
        return "dashboard";
    }
    return key;
}

function bindDashboardShell(currentRoute) {
    $(document).off("click", "#btn-logout").on("click", "#btn-logout", function () {
        var auth = getAuth();
        showLoader();
        apiFetch("/api/auth/logout", {
            method: "POST",
            body: { refresh_token: auth ? auth.refresh_token : "" }
        })
            .then(function () {
                hideLoader();
                clearAuth();
                window.location.hash = "#/login";
            })
            .catch(function () {
                hideLoader();
                clearAuth();
                window.location.hash = "#/login";
            });
    });
}

function loadDashboardSection(route) {
    var key = routeToSectionKey(route);
    return fetchSpaView("dashboard_section", { section: key }).then(function (html) {
        $("#dash-content").html(html);
    });
}

function renderApp(currentRoute) {
    showLoader();
    fetchSpaView("dashboard_shell")
        .then(function (html) {
            mount(html);
            return apiFetch("/api/me").then(function (res) {
                return res.json();
            });
        })
        .then(function (json) {
            if (!json || !json.ok) {
                hideLoader();
                clearAuth();
                window.location.hash = "#/login";
                return;
            }

            var user = json.user || {};
            if (getAuth()) {
                var a = getAuth();
                a.user = user;
                setAuth(a);
            }

            $("#dash-user").text(
                "Bienvenido: " + (user.name || "Usuario") + " (" + (user.role || "-") + ")"
            );

            var menu = buildMenu(user.role);
            var html = "";
            for (var i = 0; i < menu.length; i++) {
                var href = "#" + menu[i].path;
                var active = menu[i].path === currentRoute ? ' style="font-weight:bold;"' : "";
                html +=
                    '<li><a href="' +
                    href +
                    '" class="dash-nav"' +
                    active +
                    ">" +
                    menu[i].title +
                    "</a></li>";
            }
            $("#dash-menu").html(html);

            return loadDashboardSection(currentRoute);
        })
        .then(function () {
            hideLoader();
            bindDashboardShell(currentRoute);
        })
        .catch(function () {
            hideLoader();
            showModal("Error", "No se pudo cargar el panel.");
        });
}

function buildMenu(role) {
    var items = [
        { path: "/dashboard", key: "dashboard", title: "Inicio" },
        { path: "/tasas", key: "tasas", title: "Tasas" },
        { path: "/cursos", key: "cursos", title: "Cursos y seminarios" },
        { path: "/pagos", key: "pagos", title: "Listado de pagos" },
        { path: "/contactos", key: "contactos", title: "Contactos" }
    ];
    if (role === "student") {
        items.splice(1, 0, {
            path: "/deudas",
            key: "deudas",
            title: "Deudas y pensiones"
        });
    }
    return items;
}
