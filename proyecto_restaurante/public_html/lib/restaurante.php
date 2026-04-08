<?php
// Parte 3, punto 5: Iniciamos sesión al principio del archivo de biblioteca
if (session_status() === PHP_SESSION_NONE)
    session_start();

/*------------------------------------------------------------------*/
/**
 * @brief Genera el código HTML de un botón para regresar al inicio.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Cadena de texto con el botón HTML.
 * @pre Ninguna.
 * @post El botón redirige a la opción raíz mediante JavaScript.
 */
function fn_boton_menu_principal($conn)
/*--------------------------------------------------------------------*/
{
    // Parte 3, punto 5: se debe enviar el token del usuario siempre
    // o si no, el sistema desconectará al usuario.
    $token = fn_cargar_token_activo($conn);
    $scr_menu = "window.open('?opcion=menu_opciones&token=$token', '_top');";
    $retorno = "<button onClick=\"$scr_menu\">Menu del programa</button>";
    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Parte 3, punto 5: Obtiene y valida el token presente en la petición actual.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string El token si es válido, de lo contrario termina la ejecución.
 * @pre El usuario debe estar autenticado en la sesión.
 * @post Retorna el token activo o redirige al login ante cualquier irregularidad.
 */
function fn_cargar_token_activo($conn)
/*--------------------------------------------------------------------*/
{
    $token_recibido = $_REQUEST['token'] ?? '';
    $user_id = $_SESSION['usuario_id'] ?? 0;

    // Consultamos el token real almacenado en la base de datos para este usuario
    $sql = "SELECT token FROM usuarios WHERE id = $user_id";
    $res = procesar_query($sql, $conn);
    $token_real = $res->datos[0]['token'] ?? '';

    // Si el token es inválido, destruimos la sesión y forzamos reingreso
    if ($token_recibido === '' || $token_recibido !== $token_real) {
        session_destroy();
        header('Location: ?opcion=menu_opciones');
        exit;
    }

    return $token_recibido;
}

/*------------------------------------------------------------------*/
/**
 * @brief Parte 3, punto 5: Despliega el formulario de autenticación.
 * @return string Cadena de texto con el formulario HTML de inicio de sesión.
 * @pre Ninguna.
 * @post El formulario enviará los datos mediante POST a la opción menu_opciones.
 */
function fn_formulario_login()
/*--------------------------------------------------------------------*/
{
    return "
    <form method='POST' action='?opcion=menu_opciones' class='FRM_RESERVAS'>
        <h2>Ingreso al Sistema</h2>
        <label>Usuario (login):</label><br/>
        <input type='text' name='login' required /><br/><br/>
        <label>Contraseña:</label><br/>
        <input type='password' name='clave' required /><br/><br/>
        <input type='submit' value='Ingresar' />
    </form>";
}

/*------------------------------------------------------------------*/
/**
 * @brief Parte 3, punto 5: Verifica en la base de datos si un usuario posee un rol determinado.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @param int $usuario_id Identificador único del usuario.
 * @param string $nombre_rol Nombre del rol a validar (maitre, mesero, cocinero, administrador).
 * @return bool True si el rol existe para el usuario, False en caso contrario.
 * @pre Las tablas roles y actuaciones deben existir y estar relacionadas.
 * @post Realiza una consulta JOIN para validar el privilegio.
 */
function fn_validar_rol_db($conn, $usuario_id, $nombre_rol)
/*--------------------------------------------------------------------*/
{
    $usuario_id = (int) $usuario_id;
    $nombre_rol = pg_escape_string($conn, strtolower($nombre_rol));
    $sentencia = "
        SELECT COUNT(*) AS total
        FROM actuaciones a
        JOIN roles r ON a.rol_id = r.id
        WHERE a.usuario_id = $usuario_id
          AND LOWER(r.nombre) = '$nombre_rol'
    ";
    $resultado = procesar_query($sentencia, $conn);
    return ($resultado->datos[0]['total'] > 0);
}

/*------------------------------------------------------------------*/
/**
 * @brief Parte 3, punto 5: Obtiene el ID del usuario asociado a un token de sesión activo.
 * @param resource $conn Recurso de conexión a PostgreSQL.
 * @param string $token El token de la sesión actual.
 * @return int|null El ID del usuario o null si la sesión no es válida.
 */
function fn_obtener_id_usuario_por_token($conn, $token)
/*--------------------------------------------------------------------*/
{
    $retorno = null;
    if ($token == '') return null;
    $token_escapado = pg_escape_string($conn, $token);
    $sql = "SELECT id FROM usuarios WHERE token = '$token_escapado'";
    $res = procesar_query($sql, $conn);
    if ($res->cantidad > 0)
        $retorno = (int) $res->datos[0]['id'];
    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Parte 3, punto 5: Genera la interfaz de usuario filtrando opciones según roles asignados.
 * @param resource $conn Recurso de conexión a la base de datos PostgreSQL.
 * @param string $token Token de seguridad validado contra la base de datos.
 * @return string Fragmento HTML con los botones permitidos para el usuario actual.
 * @pre El usuario debe tener una sesión activa y el token debe ser el recibido por REQUEST.
 * @post Retorna el menú de opciones personalizado inyectando el token en cada enlace.
 */
function fn_generar_interfaz_por_rol($conn, $token)
/*--------------------------------------------------------------------*/
{
    $uid = $_SESSION['usuario_id'];
    $opcion = $_REQUEST['opcion'] ?? '';

    // --- 1. PROCESAMIENTO DE LA ACCIÓN SELECCIONADA ---
    // Si el usuario ya eligió una opción (clic en un botón), la ejecutamos.
    $autorizado = false;
    $funcion = "fn_".$opcion;
    switch ($opcion) {
        case 'desplegar_menu':         $autorizado = true; break;
        case 'gestion_reservas':       $autorizado = fn_validar_rol_db($conn, $uid, 'maitre'); break;
        case 'realizar_pedidos':       $autorizado = fn_validar_rol_db($conn, $uid, 'mesero'); break;
        case 'entregas':               $autorizado = fn_validar_rol_db($conn, $uid, 'mesero'); break;
        case 'cocina':                 $autorizado = fn_validar_rol_db($conn, $uid, 'cocinero'); break;
        case 'reporte_estadistico':    $autorizado = fn_validar_rol_db($conn, $uid, 'maitre')
                                                  || fn_validar_rol_db($conn, $uid, 'administrador'); break;
        case 'admin':                  $autorizado = fn_validar_rol_db($conn, $uid, 'administrador'); break;
    }
    if ($autorizado && is_callable($funcion))
        return $funcion($conn);

    // --- 2. GENERACIÓN DEL MENÚ DE BOTONES ---
    // Si no se ha seleccionado ninguna opción válida, mostramos el tablero principal.
    $nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
    $retorno = "<h1>Bienvenido, ".htmlspecialchars($nombre)."</h1><div class='MENU_OPCIONES'>";

    // Botón Público: Desplegar Menú
    $scr_menu = "window.open('?opcion=desplegar_menu&token=$token', '_top');";
    $retorno .= "<button onClick=\"$scr_menu\">Desplegar Menu</button>";

    // Botones para el Administrador
    if (fn_validar_rol_db($conn, $uid, 'administrador')) {
        $scr = "window.open('?opcion=admin&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Administración</button>";
        $scr = "window.open('?opcion=reporte_estadistico&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Reporte Estadístico</button>";
    }

    // Botones para el Maitre
    if (fn_validar_rol_db($conn, $uid, 'maitre')) {
        $scr = "window.open('?opcion=gestion_reservas&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Gestión Reservas</button>";
        $scr = "window.open('?opcion=reporte_estadistico&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Reporte Estadístico</button>";
    }

    // Botones para el Mesero
    if (fn_validar_rol_db($conn, $uid, 'mesero')) {
        $scr = "window.open('?opcion=realizar_pedidos&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Realizar Pedidos</button>";
        $scr = "window.open('?opcion=entregas&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Entregas</button>";
    }

    // Botón para el Cocinero
    if (fn_validar_rol_db($conn, $uid, 'cocinero')) {
        $scr = "window.open('?opcion=cocina&token=$token', '_top');";
        $retorno .= "<button onClick=\"$scr\">Cocina</button>";
    }

    // Salida del sistema
    $uereele = "?opcion=menu_opciones&token=$token&accion=salir";
    $retorno .= "</div><br><a href='$uereele'>Cerrar Sesión</a>";

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Parte 3, punto 5: Controlador centralizado de navegación y seguridad.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Interfaz HTML (Login o Menú) basada en validación de Token y Roles.
 * @pre La tabla usuarios debe poseer las columnas login y token.
 * @post Solo retorna el menú si el token enviado coincide con el de la base de datos.
 */
function fn_menu_opciones($conn)
/*--------------------------------------------------------------------*/
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $retorno = "";
    $mostrar_login = false;

    //----------------------------------------
    // 1. Manejo de Salida (Logout)
    //----------------------------------------
    if (isset($_REQUEST['accion']) && $_REQUEST['accion'] == 'salir') {
        if (isset($_SESSION['usuario_id'])) {
            $uid = (int) $_SESSION['usuario_id'];
            pg_query($conn, "UPDATE usuarios SET token = NULL WHERE id = $uid");
        }
        session_destroy();
        $mostrar_login = true;
    }

    //----------------------------------------
    // 2. Procesamiento de Intento de Login
    //----------------------------------------
    if (!$mostrar_login && !isset($_SESSION['usuario_id']) && isset($_POST['login'])) {
        $login = pg_escape_string($conn, $_POST['login']);
        $clave_plana = $_POST['clave'] ?? '';
        $clave_escapada = pg_escape_string($conn, $clave_plana);

        $sql = "SELECT id, nombre FROM usuarios
                WHERE login = '$login'
                  AND clave = digest('$clave_escapada', 'sha256')";
        $res = procesar_query($sql, $conn);

        if ($res->cantidad > 0) {
            $usuario = $res->datos[0];
            $_SESSION['usuario_id']     = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];

            // Generar y guardar nuevo token de sesión (13 caracteres)
            $token = substr(md5(uniqid(rand(), true)), 0, 13);
            $uid   = (int) $usuario['id'];
            pg_query($conn, "UPDATE usuarios SET token = '$token' WHERE id = $uid");
        } else {
            $mostrar_login = true;
            $retorno .= "<p class='ALERTA'>Usuario o contraseña incorrectos.</p>";
        }
    }

    //----------------------------------------
    // 3. Validación de Seguridad y Delegación
    //----------------------------------------
    if (!$mostrar_login && isset($_SESSION['usuario_id'])) {
        $uid = (int) $_SESSION['usuario_id'];
        $res = procesar_query("SELECT token FROM usuarios WHERE id = $uid", $conn);
        $token = $res->datos[0]['token'] ?? '';

        if ($token == null || $token == '') {
            $mostrar_login = true;
        } else {
            $retorno = fn_generar_interfaz_por_rol($conn, $token);
        }
    } else if (!$mostrar_login) {
        $mostrar_login = true;
    }

    //----------------------------------------
    // 4. Formulario de ingreso si el usuario
    // no se ha autenticado.
    //----------------------------------------
    if ($mostrar_login)
        $retorno .= fn_formulario_login();

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Panel de administración del restaurante – mesas, usuarios y especialidades.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string HTML con los formularios de gestión agrupados por sección.
 * @pre Sesión activa con rol administrador.
 * @post Permite agregar/editar/eliminar mesas, registrar usuarios y asignar especialidades.
 */
function fn_admin($conn)
/*--------------------------------------------------------------------*/
{
    $token   = fn_cargar_token_activo($conn);
    $uid     = (int) $_SESSION['usuario_id'];
    $retorno = fn_boton_menu_principal($conn)."<br />";

    if (!fn_validar_rol_db($conn, $uid, 'administrador'))
        return $retorno."<p class='ALERTA'>Acceso denegado: se requiere rol Administrador.</p>";

    $seccion = $_REQUEST['seccion_adm'] ?? 'mesas';
    $accion  = $_REQUEST['accion_adm']  ?? '';

    // ====================================================
    // PROCESAMIENTO DE ACCIONES
    // ====================================================

    //----------------------------------------
    // MESAS: agregar
    //----------------------------------------
    if ($accion == 'mesa_nueva' && isset($_POST['sillas'])) {
        $sillas = (int) $_POST['sillas'];
        if ($sillas > 0) {
            pg_query($conn, "INSERT INTO mesas(sillas) VALUES ($sillas)");
            $retorno .= "<p class='REGISTRADO'>Mesa agregada con $sillas sillas.</p>";
        } else {
            $retorno .= "<p class='ALERTA'>El número de sillas debe ser mayor a 0.</p>";
        }
        $seccion = 'mesas';
    }

    //----------------------------------------
    // MESAS: editar
    //----------------------------------------
    if ($accion == 'mesa_editar' && isset($_POST['mesa_id']) && isset($_POST['sillas'])) {
        $mesa_id = (int) $_POST['mesa_id'];
        $sillas  = (int) $_POST['sillas'];
        if ($sillas > 0) {
            pg_query($conn, "UPDATE mesas SET sillas = $sillas WHERE id = $mesa_id");
            $retorno .= "<p class='REGISTRADO'>Mesa #$mesa_id actualizada a $sillas sillas.</p>";
        } else {
            $retorno .= "<p class='ALERTA'>El número de sillas debe ser mayor a 0.</p>";
        }
        $seccion = 'mesas';
    }

    //----------------------------------------
    // MESAS: eliminar
    //----------------------------------------
    if ($accion == 'mesa_eliminar' && isset($_REQUEST['mesa_id'])) {
        $mesa_id = (int) $_REQUEST['mesa_id'];
        $en_uso  = procesar_query("
            SELECT COUNT(*) AS cnt FROM horarios
            WHERE mesa_id = $mesa_id
              AND inicio >= CURRENT_DATE
        ", $conn);
        if ((int) $en_uso->datos[0]['cnt'] > 0) {
            $retorno .= "<p class='ALERTA'>No se puede eliminar: la mesa #$mesa_id tiene reservaciones futuras.</p>";
        } else {
            pg_query($conn, "DELETE FROM mesas WHERE id = $mesa_id");
            $retorno .= "<p class='REGISTRADO'>Mesa #$mesa_id eliminada.</p>";
        }
        $seccion = 'mesas';
    }

    //----------------------------------------
    // USUARIOS: registrar nuevo
    //----------------------------------------
    if ($accion == 'usuario_nuevo' && isset($_POST['nombre_usr'])) {
        $nombre_usr = pg_escape_string($conn, trim($_POST['nombre_usr']));
        $login_usr  = pg_escape_string($conn, trim($_POST['login_usr']));
        $clave_usr  = pg_escape_string($conn, $_POST['clave_usr']);
        $rol_id     = (int) $_POST['rol_id'];

        if ($nombre_usr == '' || $login_usr == '' || $clave_usr == '') {
            $retorno .= "<p class='ALERTA'>Nombre, login y contraseña son obligatorios.</p>";
        } else {
            // Verificar que el login no esté en uso
            $dup = procesar_query("SELECT COUNT(*) AS cnt FROM usuarios WHERE login = '$login_usr'", $conn);
            if ((int) $dup->datos[0]['cnt'] > 0) {
                $retorno .= "<p class='ALERTA'>El login '$login_usr' ya está en uso.</p>";
            } else {
                pg_query($conn, "BEGIN");
                $r = pg_query($conn,
                    "INSERT INTO usuarios(nombre, login, clave, fecha_clave)
                     VALUES ('$nombre_usr', '$login_usr', digest('$clave_usr', 'sha256'), NOW())
                     RETURNING id");
                $new_uid = (int) pg_fetch_result($r, 0, 'id');
                pg_query($conn, "INSERT INTO actuaciones(rol_id, usuario_id) VALUES ($rol_id, $new_uid)");
                pg_query($conn, "COMMIT");
                $retorno .= "<p class='REGISTRADO'>Usuario '$nombre_usr' registrado con éxito (ID: $new_uid).</p>";
            }
        }
        $seccion = 'usuarios';
    }

    //----------------------------------------
    // ESPECIALIDADES: asignar plato a cocinero
    //----------------------------------------
    if ($accion == 'esp_asignar' && isset($_POST['cocinero_id']) && isset($_POST['plato_id'])) {
        $cocinero_id = (int) $_POST['cocinero_id'];
        $plato_id    = (int) $_POST['plato_id'];
        $existe = procesar_query("
            SELECT COUNT(*) AS cnt FROM especialidades
            WHERE cocinero_id = $cocinero_id AND plato_id = $plato_id
        ", $conn);
        if ((int) $existe->datos[0]['cnt'] > 0) {
            $retorno .= "<p class='ALERTA'>Esa especialidad ya estaba asignada.</p>";
        } else {
            pg_query($conn, "INSERT INTO especialidades(cocinero_id, plato_id) VALUES ($cocinero_id, $plato_id)");
            $retorno .= "<p class='REGISTRADO'>Especialidad asignada correctamente.</p>";
        }
        $seccion = 'especialidades';
    }

    //----------------------------------------
    // ESPECIALIDADES: quitar plato de cocinero
    //----------------------------------------
    if ($accion == 'esp_quitar' && isset($_REQUEST['cocinero_id']) && isset($_REQUEST['plato_id'])) {
        $cocinero_id = (int) $_REQUEST['cocinero_id'];
        $plato_id    = (int) $_REQUEST['plato_id'];
        pg_query($conn, "DELETE FROM especialidades WHERE cocinero_id = $cocinero_id AND plato_id = $plato_id");
        $retorno .= "<p class='REGISTRADO'>Especialidad removida.</p>";
        $seccion = 'especialidades';
    }

    // ====================================================
    // PESTAÑAS DE NAVEGACIÓN
    // ====================================================
    $secciones = ['mesas' => 'Mesas', 'menu' => 'Menú', 'usuarios' => 'Usuarios', 'especialidades' => 'Especialidades'];
    $retorno .= "<h1>Administración</h1><nav>";
    foreach ($secciones as $key => $label) {
        $clase = ($seccion == $key) ? 'PESTANHA ACTIVA' : 'PESTANHA';
        $retorno .= "<a class='$clase' href='?opcion=admin&token=$token&seccion_adm=$key'>$label</a>";
    }
    $retorno .= "</nav>";

    // ====================================================
    // PROCESAMIENTO: MENÚ – agregar / editar / eliminar platos
    // ====================================================
    if ($accion == 'plato_nuevo' && isset($_POST['nombre_plato'])) {
        $nombre_plato = pg_escape_string($conn, trim($_POST['nombre_plato']));
        $desc_plato   = pg_escape_string($conn, trim($_POST['desc_plato']));
        $precio_plato = (float) $_POST['precio_plato'];
        $tiempo_plato = pg_escape_string($conn, trim($_POST['tiempo_plato']));
        $tipo_id_plato= (int) $_POST['tipo_id'];
        if ($nombre_plato == '' || $precio_plato < 0) {
            $retorno .= "<p class='ALERTA'>Nombre y precio son obligatorios.</p>";
        } else {
            pg_query($conn, "INSERT INTO platos(tipo_id, nombre, descripcion, tiempo, precio)
                VALUES ($tipo_id_plato, '$nombre_plato', '$desc_plato',
                        '$tiempo_plato'::interval, $precio_plato)");
            $retorno .= "<p class='REGISTRADO'>Plato '$nombre_plato' agregado.</p>";
        }
        $seccion = 'menu';
    }
    if ($accion == 'plato_editar' && isset($_POST['plato_id'])) {
        $plato_id     = (int) $_POST['plato_id'];
        $nombre_plato = pg_escape_string($conn, trim($_POST['nombre_plato']));
        $desc_plato   = pg_escape_string($conn, trim($_POST['desc_plato']));
        $precio_plato = (float) $_POST['precio_plato'];
        $tiempo_plato = pg_escape_string($conn, trim($_POST['tiempo_plato']));
        $tipo_id_plato= (int) $_POST['tipo_id'];
        pg_query($conn, "UPDATE platos SET tipo_id=$tipo_id_plato, nombre='$nombre_plato',
            descripcion='$desc_plato', tiempo='$tiempo_plato'::interval, precio=$precio_plato
            WHERE id=$plato_id");
        $retorno .= "<p class='REGISTRADO'>Plato #$plato_id actualizado.</p>";
        $seccion = 'menu';
    }
    if ($accion == 'plato_eliminar' && isset($_REQUEST['plato_id'])) {
        $plato_id = (int) $_REQUEST['plato_id'];
        $en_uso = procesar_query("SELECT COUNT(*) AS cnt FROM ordenes WHERE plato_id=$plato_id", $conn);
        if ((int) $en_uso->datos[0]['cnt'] > 0) {
            $retorno .= "<p class='ALERTA'>No se puede eliminar: el plato tiene órdenes registradas.</p>";
        } else {
            pg_query($conn, "DELETE FROM especialidades WHERE plato_id=$plato_id");
            pg_query($conn, "DELETE FROM platos WHERE id=$plato_id");
            $retorno .= "<p class='REGISTRADO'>Plato #$plato_id eliminado.</p>";
        }
        $seccion = 'menu';
    }

    // ====================================================
    // SECCIÓN: MESAS
    // ====================================================
    if ($seccion == 'mesas') {
        $mesas = procesar_query("SELECT id, sillas FROM mesas ORDER BY id", $conn);
        $cupo  = procesar_query("SELECT COALESCE(SUM(sillas),0) AS total FROM mesas", $conn);

        $retorno .= "<h2>Gestión de Mesas</h2>";
        $retorno .= "<p class='NOTA_PIE'>Cupo total del restaurante: <strong>".$cupo->datos[0]['total']." asientos</strong></p>";

        // Tabla de mesas existentes
        $retorno .= "<table class='RESERVAS'>
            <tr><th>#</th><th>Sillas</th><th>Editar</th><th>Eliminar</th></tr>";
        foreach ($mesas->datos as $m) {
            $retorno .= "<tr>
                <td>".$m['id']."</td>
                <td>
                    <form method='POST' action='?opcion=admin&token=$token&seccion_adm=mesas' style='display:inline'>
                        <input type='hidden' name='accion_adm' value='mesa_editar' />
                        <input type='hidden' name='mesa_id'    value='".$m['id']."' />
                        <input type='number' name='sillas' value='".$m['sillas']."' min='1' style='width:60px' />
                        <input type='submit' value='Guardar' />
                    </form>
                </td>
                <td><a href='?opcion=admin&token=$token&seccion_adm=mesas&accion_adm=mesa_eliminar&mesa_id=".$m['id']."'
                       onclick=\"return confirm('¿Eliminar mesa ".$m['id']."?')\">Eliminar</a></td>
            </tr>";
        }
        $retorno .= "</table><br/>";

        // Formulario para nueva mesa
        $retorno .= "<div class='FRM_RESERVAS'><h3>Agregar Mesa</h3>
            <form method='POST' action='?opcion=admin&token=$token&seccion_adm=mesas'>
                <input type='hidden' name='accion_adm' value='mesa_nueva' />
                <label>Número de sillas: </label>
                <input type='number' name='sillas' min='1' value='4' required />
                <input type='submit' value='Agregar Mesa' />
            </form></div>";
    }

    // ====================================================
    // SECCIÓN: MENÚ
    // ====================================================
    if ($seccion == 'menu') {
        $tipos_menu = procesar_query("SELECT id, nombre FROM tipos ORDER BY id", $conn);
        $platos_menu = procesar_query("
            SELECT p.id, p.nombre, p.descripcion, p.precio, p.tiempo, t.nombre AS tipo, t.id AS tipo_id
            FROM platos p JOIN tipos t ON p.tipo_id = t.id
            ORDER BY t.id, p.nombre
        ", $conn);

        $retorno .= "<h2>Gestión del Menú</h2>";
        $retorno .= "<table class='RESERVAS'>
            <tr><th>#</th><th>Tipo</th><th>Nombre</th><th>Descripción</th><th>Precio</th><th>Tiempo</th><th>Editar</th><th>Eliminar</th></tr>";
        foreach ($platos_menu->datos as $p) {
            $retorno .= "<tr>
                <td>".$p['id']."</td>
                <td>".htmlspecialchars($p['tipo'])."</td>
                <td><form method='POST' action='?opcion=admin&token=$token&seccion_adm=menu' style='display:inline'>
                    <input type='hidden' name='accion_adm' value='plato_editar' />
                    <input type='hidden' name='plato_id'   value='".$p['id']."' />
                    <select name='tipo_id'>";
            foreach ($tipos_menu->datos as $t)
                $retorno .= "<option value='".$t['id']."'".($t['id']==$p['tipo_id']?' selected':'').">".
                            htmlspecialchars($t['nombre'])."</option>";
            $retorno .= "</select></td>
                <td><input type='text' name='nombre_plato' value='".htmlspecialchars($p['nombre'])."' /></td>
                <td><input type='text' name='desc_plato'   value='".htmlspecialchars($p['descripcion'])."' /></td>
                <td><input type='number' step='0.01' name='precio_plato' value='".$p['precio']."' style='width:80px' /></td>
                <td><input type='text' name='tiempo_plato' value='".htmlspecialchars($p['tiempo'])."' style='width:80px' />
                    <input type='submit' value='Guardar' /></form></td>
                <td><a href='?opcion=admin&token=$token&seccion_adm=menu&accion_adm=plato_eliminar&plato_id=".$p['id']."'
                       onclick=\"return confirm('¿Eliminar plato \"".$p['nombre']."\"?')\">Eliminar</a></td>
            </tr>";
        }
        $retorno .= "</table><br/>";

        // Formulario para nuevo plato
        $retorno .= "<div class='FRM_RESERVAS'><h3>Agregar Plato</h3>
            <form method='POST' action='?opcion=admin&token=$token&seccion_adm=menu'>
                <input type='hidden' name='accion_adm' value='plato_nuevo' />
                <label>Tipo: </label>
                <select name='tipo_id'>";
        foreach ($tipos_menu->datos as $t)
            $retorno .= "<option value='".$t['id']."'>".htmlspecialchars($t['nombre'])."</option>";
        $retorno .= "</select><br/><br/>
                <label>Nombre: </label>
                <input type='text' name='nombre_plato' required /><br/><br/>
                <label>Descripción: </label>
                <input type='text' name='desc_plato' /><br/><br/>
                <label>Precio: </label>
                <input type='number' step='0.01' name='precio_plato' min='0' required /><br/><br/>
                <label>Tiempo de prep. (ej: 30 minutes): </label>
                <input type='text' name='tiempo_plato' value='30 minutes' /><br/><br/>
                <input type='submit' value='Agregar Plato' />
            </form></div>";
    }

    // ====================================================
    // SECCIÓN: USUARIOS
    // ====================================================
    if ($seccion == 'usuarios') {
        $usuarios = procesar_query("
            SELECT u.id, u.nombre, u.login, STRING_AGG(r.nombre, ', ') AS roles
            FROM usuarios u
            LEFT JOIN actuaciones a ON u.id = a.usuario_id
            LEFT JOIN roles r ON a.rol_id = r.id
            GROUP BY u.id, u.nombre, u.login
            ORDER BY u.nombre
        ", $conn);

        $retorno .= "<h2>Gestión de Usuarios</h2>";
        $retorno .= "<table class='RESERVAS'>
            <tr><th>#</th><th>Nombre</th><th>Login</th><th>Roles</th></tr>";
        foreach ($usuarios->datos as $u) {
            $retorno .= "<tr>
                <td>".$u['id']."</td>
                <td>".htmlspecialchars($u['nombre'])."</td>
                <td>".htmlspecialchars($u['login'])."</td>
                <td>".htmlspecialchars($u['roles'] ?? '—')."</td>
            </tr>";
        }
        $retorno .= "</table><br/>";

        // Formulario para nuevo usuario
        $roles = procesar_query("SELECT id, nombre FROM roles ORDER BY id", $conn);
        $retorno .= "<div class='FRM_RESERVAS'><h3>Registrar Usuario</h3>
            <form method='POST' action='?opcion=admin&token=$token&seccion_adm=usuarios'>
                <input type='hidden' name='accion_adm' value='usuario_nuevo' />
                <label>Nombre completo: </label>
                <input type='text' name='nombre_usr' required /><br/><br/>
                <label>Login: </label>
                <input type='text' name='login_usr' required /><br/><br/>
                <label>Contraseña: </label>
                <input type='password' name='clave_usr' required /><br/><br/>
                <label>Rol: </label>
                <select name='rol_id'>";
        foreach ($roles->datos as $rol)
            $retorno .= "<option value='".$rol['id']."'>".htmlspecialchars($rol['nombre'])."</option>";
        $retorno .= "</select><br/><br/>
                <input type='submit' value='Registrar Usuario' />
            </form></div>";
    }

    // ====================================================
    // SECCIÓN: ESPECIALIDADES
    // ====================================================
    if ($seccion == 'especialidades') {
        $retorno .= "<h2>Especialidades por Cocinero</h2>";

        $cocineros = procesar_query("
            SELECT u.id, u.nombre
            FROM usuarios u
            JOIN actuaciones a ON u.id = a.usuario_id
            JOIN roles r ON a.rol_id = r.id
            WHERE LOWER(r.nombre) = 'cocinero'
            ORDER BY u.nombre
        ", $conn);

        $platos = procesar_query("
            SELECT p.id, p.nombre, t.nombre AS tipo
            FROM platos p
            JOIN tipos t ON p.tipo_id = t.id
            ORDER BY t.id, p.nombre
        ", $conn);

        // Tabla de especialidades actuales
        $especialidades = procesar_query("
            SELECT e.cocinero_id, e.plato_id, u.nombre AS cocinero, p.nombre AS plato
            FROM especialidades e
            JOIN usuarios u ON e.cocinero_id = u.id
            JOIN platos p ON e.plato_id = p.id
            ORDER BY u.nombre, p.nombre
        ", $conn);

        $retorno .= "<table class='RESERVAS'>
            <tr><th>Cocinero</th><th>Plato</th><th>Acción</th></tr>";
        foreach ($especialidades->datos as $e) {
            $url = "?opcion=admin&token=$token&seccion_adm=especialidades&accion_adm=esp_quitar"
                 . "&cocinero_id=".$e['cocinero_id']."&plato_id=".$e['plato_id'];
            $retorno .= "<tr>
                <td>".htmlspecialchars($e['cocinero'])."</td>
                <td>".htmlspecialchars($e['plato'])."</td>
                <td><a href='$url' onclick=\"return confirm('¿Quitar especialidad?')\">Quitar</a></td>
            </tr>";
        }
        $retorno .= "</table><br/>";

        // Formulario para asignar nueva especialidad
        $retorno .= "<div class='FRM_RESERVAS'><h3>Asignar Especialidad</h3>
            <form method='POST' action='?opcion=admin&token=$token&seccion_adm=especialidades'>
                <input type='hidden' name='accion_adm' value='esp_asignar' />
                <label>Cocinero: </label>
                <select name='cocinero_id'>";
        foreach ($cocineros->datos as $c)
            $retorno .= "<option value='".$c['id']."'>".htmlspecialchars($c['nombre'])."</option>";
        $retorno .= "</select><br/><br/>
                <label>Plato: </label>
                <select name='plato_id'>";
        foreach ($platos->datos as $p)
            $retorno .= "<option value='".$p['id']."'>".
                        htmlspecialchars($p['tipo'])." – ".htmlspecialchars($p['nombre'])."</option>";
        $retorno .= "</select><br/><br/>
                <input type='submit' value='Asignar Especialidad' />
            </form></div>";
    }

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Consulta y visualiza la carta de platos agrupados por tipo.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Lista HTML (ul) con las secciones y platos del restaurante.
 * @pre Debe existir la tabla platos y tipos con datos íntegros.
 * @post Genera la visualización estructurada del menú.
 */
function fn_desplegar_menu($conn)
/*--------------------------------------------------------------------*/
{
    $sentencia = "
    SELECT platos.id
         , platos.nombre
         , tipos.nombre AS tipo
         , descripcion
         , precio
    FROM platos
    LEFT JOIN tipos ON platos.tipo_id = tipos.id
        ORDER BY tipos.id, platos.nombre
        ;";
    $resultado = procesar_query($sentencia, $conn);
    $retorno = fn_boton_menu_principal($conn)."<br />";
    $tipo = "<div class='SECCION'>";
    foreach ($resultado->datos AS $plato) {
        if ($tipo != $plato['tipo']) {
            $retorno.= "</div><div class='SECCION'><h2>".$plato['tipo']."</h2>";
            $tipo = $plato['tipo'];
        }
        $retorno.= "<div class='PLATO'>"
                 .     "<span class='NOMBRE'>".$plato['nombre']."</span>"
                 .     "<span class='DESCRIPCION'>".$plato['descripcion']."</span>"
                 .     "<span class='PRECIO'>$".$plato['precio']."</span>"
                 . "</div>";
    }
    $retorno .= "</div>";
    $retorno = "<ul>$retorno</ul>";
    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Punto 1: Gestiona las reservaciones – lista, crea, cancela y modifica.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string HTML con la interfaz de gestión de reservas.
 * @pre Sesión activa con rol maitre.
 * @post Permite al maitre administrar reservaciones validando cupo y cruces de horario.
 */
function fn_gestion_reservas($conn)
/*--------------------------------------------------------------------*/
{
    $token   = fn_cargar_token_activo($conn);
    $uid     = (int) $_SESSION['usuario_id'];
    $retorno = fn_boton_menu_principal($conn)."<br />";

    if (!fn_validar_rol_db($conn, $uid, 'maitre'))
        return $retorno."<p class='ALERTA'>Acceso denegado: se requiere rol Maitre.</p>";

    $accion = $_REQUEST['accion_res'] ?? '';

    //----------------------------------------
    // Procesar cancelación
    //----------------------------------------
    if ($accion == 'cancelar' && isset($_REQUEST['res_id'])) {
        $res_id = (int) $_REQUEST['res_id'];
        pg_query($conn,
            "UPDATE reservaciones SET estado = 'cancelada' WHERE id = $res_id");
        $retorno .= "<p class='REGISTRADO'>Reservación #$res_id cancelada.</p>";
    }

    //----------------------------------------
    // Mostrar formulario de modificación
    //----------------------------------------
    if ($accion == 'modificar' && isset($_REQUEST['res_id'])) {
        $res_id = (int) $_REQUEST['res_id'];
        $res = procesar_query("
            SELECT r.id, r.cliente_id, r.cantidad, r.estado
                 , h.mesa_id, h.inicio, h.id AS horario_id
            FROM reservaciones r
            JOIN horarios h ON h.reservacion_id = r.id
            WHERE r.id = $res_id
        ", $conn);

        if ($res->cantidad > 0) {
            $d        = $res->datos[0];
            $ini_val  = date('Y-m-d\TH:i', strtotime($d['inicio']));
            $clientes = procesar_query("
                SELECT u.id, u.nombre FROM usuarios u
                JOIN actuaciones a ON u.id = a.usuario_id
                JOIN roles r ON a.rol_id = r.id
                WHERE LOWER(r.nombre) = 'cliente' ORDER BY u.nombre
            ", $conn);
            $mesas = procesar_query("SELECT id, sillas FROM mesas ORDER BY id", $conn);

            $retorno .= "<div class='FRM_RESERVAS'><h2>Modificar Reservación #$res_id</h2>
            <form method='POST' action='?opcion=gestion_reservas&token=$token'>
                <input type='hidden' name='accion_res'  value='guardar_modificacion' />
                <input type='hidden' name='res_id'      value='$res_id' />
                <input type='hidden' name='horario_id'  value='".$d['horario_id']."' />
                <label>Cliente: </label>
                <select name='cliente_id'>";
            foreach ($clientes->datos as $c) {
                $sel = ($c['id'] == $d['cliente_id']) ? 'selected' : '';
                $retorno .= "<option value='".$c['id']."' $sel>".htmlspecialchars($c['nombre'])."</option>";
            }
            $retorno .= "</select><br/><br/>
                <label>Mesa: </label>
                <select name='mesa_id'>";
            foreach ($mesas->datos as $m) {
                $sel = ($m['id'] == $d['mesa_id']) ? 'selected' : '';
                $retorno .= "<option value='".$m['id']."' $sel>Mesa ".$m['id']." (".$m['sillas']." sillas)</option>";
            }
            $retorno .= "</select><br/><br/>
                <label>Personas: </label>
                <input type='number' name='cantidad' min='1' value='".$d['cantidad']."' /><br/><br/>
                <label>Inicio (fecha y hora): </label>
                <input type='datetime-local' name='inicio' value='$ini_val' required /><br/><br/>
                <input type='submit' value='Guardar Cambios' />
            </form></div><br/>";
        }
    }

    //----------------------------------------
    // Guardar modificación de reservación
    //----------------------------------------
    if ($accion == 'guardar_modificacion' && isset($_POST['res_id'])) {
        $res_id     = (int) $_POST['res_id'];
        $horario_id = (int) $_POST['horario_id'];
        $cliente_id = (int) $_POST['cliente_id'];
        $mesa_id    = (int) $_POST['mesa_id'];
        $cantidad   = (int) $_POST['cantidad'];
        $inicio_str = pg_escape_string($conn, $_POST['inicio']);

        // Verificar conflicto en la nueva mesa excluyendo el horario actual
        $conflicto = procesar_query("
            SELECT COUNT(*) AS cnt
            FROM horarios
            WHERE mesa_id = $mesa_id
              AND id <> $horario_id
              AND '$inicio_str'::timestamp < (inicio + duracion)
              AND ('$inicio_str'::timestamp + INTERVAL '2 hours') > inicio
        ", $conn);

        $sillas_mesa = procesar_query("SELECT sillas FROM mesas WHERE id = $mesa_id", $conn);
        $sillas_disp = $sillas_mesa->cantidad > 0 ? (int) $sillas_mesa->datos[0]['sillas'] : 0;

        if ((int) $conflicto->datos[0]['cnt'] > 0) {
            $retorno .= "<p class='ALERTA'>Error: La mesa $mesa_id ya está ocupada en ese horario.</p>";
        } elseif ($cantidad > $sillas_disp) {
            $retorno .= "<p class='ALERTA'>Error: La mesa $mesa_id solo tiene $sillas_disp sillas.</p>";
        } else {
            pg_query($conn, "BEGIN");
            pg_query($conn, "UPDATE reservaciones SET cliente_id = $cliente_id, cantidad = $cantidad WHERE id = $res_id");
            pg_query($conn, "UPDATE horarios SET mesa_id = $mesa_id, inicio = '$inicio_str' WHERE id = $horario_id");
            pg_query($conn, "COMMIT");
            $retorno .= "<p class='REGISTRADO'>Reservación #$res_id modificada con éxito.</p>";
        }
    }

    //----------------------------------------
    // Procesar nueva reservación
    //----------------------------------------
    if ($accion == 'nueva' && isset($_POST['cliente_id'])) {
        $cliente_id  = (int) $_POST['cliente_id'];
        $mesa_id     = (int) $_POST['mesa_id'];
        $cantidad    = (int) $_POST['cantidad'];
        $inicio_str  = pg_escape_string($conn, $_POST['inicio']);

        // Verificar conflicto de horario en la misma mesa
        $conflicto = procesar_query("
            SELECT COUNT(*) AS cnt
            FROM horarios
            WHERE mesa_id = $mesa_id
              AND '$inicio_str'::timestamp < (inicio + duracion)
              AND ('$inicio_str'::timestamp + INTERVAL '2 hours') > inicio
        ", $conn);

        // Verificar cupo total del restaurante en ese horario
        $ocupados = procesar_query("
            SELECT COALESCE(SUM(m.sillas), 0) AS ocupadas
            FROM horarios h
            JOIN mesas m ON h.mesa_id = m.id
            WHERE '$inicio_str'::timestamp < (h.inicio + h.duracion)
              AND ('$inicio_str'::timestamp + INTERVAL '2 hours') > h.inicio
        ", $conn);
        $cupo_total = procesar_query("SELECT COALESCE(SUM(sillas),0) AS total FROM mesas", $conn);
        $sillas_mesa = procesar_query("SELECT sillas FROM mesas WHERE id = $mesa_id", $conn);

        $hay_conflicto = (int) $conflicto->datos[0]['cnt'] > 0;
        $total_ocupadas = (int) $ocupados->datos[0]['ocupadas'];
        $cupo_rest     = (int) $cupo_total->datos[0]['total'];
        $sillas_disp   = $sillas_mesa->cantidad > 0 ? (int) $sillas_mesa->datos[0]['sillas'] : 0;

        if ($hay_conflicto) {
            $retorno .= "<p class='ALERTA'>Error: La mesa $mesa_id ya tiene una reservación en ese horario.</p>";
        } elseif ($cantidad > $sillas_disp) {
            $retorno .= "<p class='ALERTA'>Error: La mesa $mesa_id solo tiene $sillas_disp sillas.</p>";
        } elseif (($total_ocupadas + $sillas_disp) > $cupo_rest) {
            $retorno .= "<p class='ALERTA'>Error: Se superaría el cupo total del restaurante ($cupo_rest asientos).</p>";
        } else {
            pg_query($conn, "BEGIN");
            $r = pg_query($conn,
                "INSERT INTO reservaciones(cliente_id, cantidad, estado)
                 VALUES ($cliente_id, $cantidad, 'reservada') RETURNING id");
            $res_id = pg_fetch_result($r, 0, 'id');
            pg_query($conn,
                "INSERT INTO horarios(mesa_id, reservacion_id, inicio)
                 VALUES ($mesa_id, $res_id, '$inicio_str')");
            pg_query($conn, "COMMIT");
            $retorno .= "<p class='REGISTRADO'>Reservación creada con éxito (ID: $res_id).</p>";
        }
    }

    //----------------------------------------
    // Formulario de nueva reservación
    //----------------------------------------
    $fecha_actual = date('Y-m-d');
    $hora_actual  = date('H:i');

    $clientes = procesar_query("
        SELECT u.id, u.nombre
        FROM usuarios u
        JOIN actuaciones a ON u.id = a.usuario_id
        JOIN roles r ON a.rol_id = r.id
        WHERE LOWER(r.nombre) = 'cliente'
        ORDER BY u.nombre
    ", $conn);

    $mesas = procesar_query("SELECT id, sillas FROM mesas ORDER BY id", $conn);

    $retorno .= "<div class='FRM_RESERVAS'><h2>Nueva Reservación</h2>
    <form method='POST' action='?opcion=gestion_reservas&token=$token'>
        <input type='hidden' name='accion_res' value='nueva' />
        <label>Cliente: </label>
        <select name='cliente_id'>";
    foreach ($clientes->datos as $c)
        $retorno .= "<option value='".$c['id']."'>".htmlspecialchars($c['nombre'])."</option>";
    $retorno .= "</select><br/><br/>
        <label>Mesa: </label>
        <select name='mesa_id'>";
    foreach ($mesas->datos as $m)
        $retorno .= "<option value='".$m['id']."'>Mesa ".$m['id']." (".$m['sillas']." sillas)</option>";
    $retorno .= "</select><br/><br/>
        <label>Personas: </label>
        <input type='number' name='cantidad' min='1' value='2' /><br/><br/>
        <label>Inicio (fecha y hora): </label>
        <input type='datetime-local' name='inicio' value='{$fecha_actual}T{$hora_actual}' required /><br/><br/>
        <input type='submit' value='Reservar' />
    </form></div><br/>";

    //----------------------------------------
    // Listado de reservaciones del día con auto-refresco
    //----------------------------------------
    $retorno .= "<h2>Reservaciones del día</h2>";
    $retorno .= "<div id='LSTRESERVAS'>Cargando...</div>";
    $retorno .= "<script>fn_refrescar_automatico('ver_reservas', 'LSTRESERVAS', '$token', '');</script>";

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Devuelve la tabla HTML de reservaciones (usada con plano=1 para AJAX).
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Tabla HTML con las reservaciones vigentes.
 */
function fn_ver_reservas($conn)
/*--------------------------------------------------------------------*/
{
    $token = fn_cargar_token_activo($conn);

    $resultado = procesar_query("
        SELECT r.id
             , u.nombre AS cliente
             , m.id AS mesa
             , m.sillas
             , r.cantidad
             , h.inicio
             , h.inicio + h.duracion AS fin
             , r.estado
        FROM reservaciones r
        JOIN usuarios u ON r.cliente_id = u.id
        JOIN horarios h ON h.reservacion_id = r.id
        JOIN mesas m ON h.mesa_id = m.id
        WHERE r.estado NOT IN ('cancelada','liberada')
          AND h.inicio >= CURRENT_DATE
        ORDER BY h.inicio
    ", $conn);

    if ($resultado->cantidad == 0)
        return "<p class='RESALTADO'>No hay reservaciones vigentes.</p>";

    $html = "<table class='RESERVAS'>
        <tr>
            <th>#</th>
            <th>Cliente</th>
            <th>Mesa</th>
            <th>Sillas</th>
            <th>Personas</th>
            <th>Inicio</th>
            <th>Fin</th>
            <th>Estado</th>
            <th>Acción</th>
        </tr>";
    foreach ($resultado->datos as $r) {
        $url_cancelar = "?opcion=gestion_reservas&token=$token&accion_res=cancelar&res_id=".$r['id'];
        $url_modificar    = "?opcion=gestion_reservas&token=$token&accion_res=modificar&res_id=".$r['id'];
        $acciones         = "<a href='$url_cancelar'>Cancelar</a> "
                          . "<a href='$url_modificar'>Modificar</a>";
        $html .= "<tr>
            <td>".$r['id']."</td>
            <td>".htmlspecialchars($r['cliente'])."</td>
            <td class='MESA'>".$r['mesa']."</td>
            <td>".$r['sillas']."</td>
            <td>".$r['cantidad']."</td>
            <td>".date('d/m/Y H:i', strtotime($r['inicio']))."</td>
            <td>".date('d/m/Y H:i', strtotime($r['fin']))."</td>
            <td>".htmlspecialchars($r['estado'])."</td>
            <td>$acciones</td>
        </tr>";
    }
    $html .= "</table>";

    // Cupo total del restaurante
    $cupo = procesar_query("SELECT COALESCE(SUM(sillas),0) AS total FROM mesas", $conn);
    $html .= "<p class='NOTA_PIE'>Cupo total del restaurante: ".$cupo->datos[0]['total']." asientos</p>";

    return $html;
}

/*------------------------------------------------------------------*/
/**
 * @brief Punto 2: Registra pedidos de clientes – selección de mesa, platos y guardado.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string HTML con el formulario de pedidos en tres pasos.
 * @pre Sesión activa con rol mesero.
 * @post Crea pedido con sus órdenes en la base de datos.
 */
function fn_realizar_pedidos($conn)
/*--------------------------------------------------------------------*/
{
    $token   = fn_cargar_token_activo($conn);
    $uid     = (int) $_SESSION['usuario_id'];
    $retorno = fn_boton_menu_principal($conn)."<br />";

    if (!fn_validar_rol_db($conn, $uid, 'mesero'))
        return $retorno."<p class='ALERTA'>Acceso denegado: se requiere rol Mesero.</p>";

    if (isset($_REQUEST['mesa_id']))
        $accion = "pedido_mesa";
    else
        $accion = "listar_mesas";

    if (isset($_POST['confirmar_pedido']))
        $accion = "guardar_pedido";

    switch ($accion) {

    //----------------------------------------
    // Paso 1: Listado de mesas
    //----------------------------------------
    case 'listar_mesas':
        $resultado = procesar_query("
            SELECT m.id
                 , m.sillas
                 , h.inicio
                 , u.nombre AS nombre_usr
            FROM mesas AS m
            LEFT JOIN horarios      AS h  ON m.id = h.mesa_id
            LEFT JOIN reservaciones AS r  ON r.id = h.reservacion_id
            LEFT JOIN usuarios      AS u  ON u.id = r.cliente_id
            WHERE h.inicio BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '1 day'
              AND r.estado = 'reservada'
            ORDER BY m.id
        ", $conn);

        $retorno .= "<h2>Seleccione una Mesa</h2><div class='MENU_OPCIONES'>";
        foreach ($resultado->datos as $mesa) {
            $script = "window.open('?opcion=realizar_pedidos&mesa_id=".$mesa['id']."&token=$token', '_top');";
            $retorno .= "<button class='BTN_MESA' onClick=\"$script\">Mesa ".$mesa['id']."<br/>"
                      . htmlspecialchars($mesa['nombre_usr'] ?? 'Sin reserva')."</button>";
        }
        $retorno .= "</div>";
        break;

    //----------------------------------------
    // Paso 2: Selección de platos para la mesa
    //----------------------------------------
    case 'pedido_mesa':
        $mesa_id = (int) $_REQUEST['mesa_id'];

        // Obtener cliente asociado a la reservación activa de esa mesa
        $res_cliente = procesar_query("
            SELECT u.id, u.nombre
            FROM reservaciones r
            JOIN horarios h ON h.reservacion_id = r.id
            JOIN usuarios u ON u.id = r.cliente_id
            WHERE h.mesa_id = $mesa_id
              AND r.estado = 'reservada'
              AND h.inicio <= NOW()
              AND (h.inicio + h.duracion) > NOW()
            LIMIT 1
        ", $conn);

        $cliente_id   = $res_cliente->cantidad > 0 ? (int) $res_cliente->datos[0]['id'] : 0;
        $cliente_nome = $res_cliente->cantidad > 0 ? $res_cliente->datos[0]['nombre']    : 'Sin asignar';

        // Obtener menú agrupado por tipo con tiempo de preparación
        $platos = procesar_query("
            SELECT p.id, p.nombre, p.descripcion, p.precio, p.tiempo, t.nombre AS tipo, t.id AS tipo_id
            FROM platos p
            JOIN tipos t ON p.tipo_id = t.id
            ORDER BY t.id, p.nombre
        ", $conn);

        $retorno .= "<h2>Pedido – Mesa $mesa_id</h2>";
        $retorno .= "<p>Cliente: <strong>".htmlspecialchars($cliente_nome)."</strong></p>";
        $retorno .= "<form method='POST' action='?opcion=realizar_pedidos&token=$token'>";
        $retorno .= "<input type='hidden' name='mesa_id'     value='$mesa_id' />";
        $retorno .= "<input type='hidden' name='cliente_id'  value='$cliente_id' />";
        $retorno .= "<input type='hidden' name='confirmar_pedido' value='1' />";

        $retorno .= "<table class='TBL_PEDIDOS'>";
        $tipo_actual = '';
        foreach ($platos->datos as $p) {
            if ($tipo_actual != $p['tipo']) {
                $retorno .= "<tr class='TIPO_PLT'><td colspan='4'>".$p['tipo']."</td></tr>";
                $retorno .= "<tr class='ENCB_PLT'>
                    <td>Plato</td><td>Descripción</td>
                    <td class='DERECHA'>Precio</td>
                    <td class='CENTRADO'>Cant.</td></tr>";
                $tipo_actual = $p['tipo'];
            }
            $retorno .= "<tr>
                <td>".htmlspecialchars($p['nombre'])."</td>
                <td>".htmlspecialchars($p['descripcion'])."</td>
                <td class='DERECHA'>$".$p['precio']."</td>
                <td class='CENTRADO'>
                    <input type='number' name='plato_".$p['id']."' value='0' min='0' max='20'
                           onchange='fn_actualizar_total()' />
                </td>
            </tr>";
        }
        $retorno .= "</table>";
        $retorno .= "<div class='CONT_TOTAL'>Total: $<span id='SPAN_TOTAL'>0.00</span></div>";
        $retorno .= "<button type='submit' class='BTN_PEDIDOS'>Registrar Pedido</button>";
        $retorno .= "</form>";

        // Script para calcular total en tiempo real
        $precios_js = "var precios = {";
        foreach ($platos->datos as $p)
            $precios_js .= $p['id'].":".$p['precio'].",";
        $precios_js .= "};";
        $retorno .= "<script>
        $precios_js
        function fn_actualizar_total() {
            var total = 0;
            for (var id in precios) {
                var input = document.querySelector('input[name=\"plato_' + id + '\"]');
                if (input) total += parseFloat(input.value || 0) * precios[id];
            }
            document.getElementById('SPAN_TOTAL').innerHTML = total.toFixed(2);
        }
        </script>";
        break;

    //----------------------------------------
    // Paso 3: Guardar pedido en PostgreSQL
    //----------------------------------------
    case 'guardar_pedido':
        $mesa_id    = (int) $_POST['mesa_id'];
        $cliente_id = (int) $_POST['cliente_id'];
        $mesero_id  = $uid;

        // Recolectar cantidades del formulario
        $items = [];
        foreach ($_POST as $key => $val) {
            if (strpos($key, 'plato_') === 0 && (int)$val > 0) {
                $plato_id = (int) str_replace('plato_', '', $key);
                $items[$plato_id] = (int) $val;
            }
        }

        if (empty($items)) {
            $retorno .= "<p class='ALERTA'>Debe seleccionar al menos un plato.</p>";
            break;
        }

        pg_query($conn, "BEGIN");

        // Crear pedido
        $r = pg_query($conn,
            "INSERT INTO pedidos(cliente_id, mesero_id)
             VALUES ($cliente_id, $mesero_id) RETURNING id");
        $pedido_id = (int) pg_fetch_result($r, 0, 'id');

        // Actualizar reservación a ocupada
        pg_query($conn,
            "UPDATE reservaciones SET estado = 'ocupada'
             WHERE id = (
                 SELECT r2.id FROM reservaciones r2
                 JOIN horarios h ON h.reservacion_id = r2.id
                 WHERE h.mesa_id = $mesa_id AND r2.estado = 'reservada'
                 LIMIT 1)");

        // Insertar órdenes por cada plato
        foreach ($items as $plato_id => $cantidad) {
            pg_query($conn,
                "INSERT INTO ordenes(plato_id, pedido_id, estado, cantidad)
                 VALUES ($plato_id, $pedido_id, 'solicitado', $cantidad)");
        }

        pg_query($conn, "COMMIT");
        $retorno .= "<div class='REGISTRADO'>Pedido #$pedido_id registrado con éxito para la Mesa $mesa_id.</div>";
        break;
    }

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Panel de entregas del mesero – lista órdenes 'preparado' listas para servir.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string HTML con el panel de entregas y auto-refresco cada 10 segundos.
 * @pre Sesión activa con rol mesero.
 * @post Muestra órdenes preparadas con botón para marcarlas como entregadas.
 */
function fn_entregas($conn)
/*--------------------------------------------------------------------*/
{
    $token = fn_cargar_token_activo($conn);
    $uid   = (int) $_SESSION['usuario_id'];

    if (!fn_validar_rol_db($conn, $uid, 'mesero')) {
        if (!isset($_REQUEST['plano']))
            return fn_boton_menu_principal($conn)."<p class='ALERTA'>Acceso denegado: se requiere rol Mesero.</p>";
        return "<p class='ALERTA'>Acceso denegado.</p>";
    }

    // Obtener tabla de entregas pendientes vía fn_ver_entregas
    $tabla = fn_ver_entregas($conn);

    // Si es llamada AJAX (plano=1) devolver sólo la tabla
    if (isset($_REQUEST['plano']))
        return $tabla;

    $retorno  = fn_boton_menu_principal($conn)."<br />";
    $retorno .= "<h2>Entregas Pendientes</h2>";
    $retorno .= "<div id='DIV_ENTREGAS'>$tabla</div>";
    $retorno .= "<script>fn_refrescar_automatico('entregas', 'DIV_ENTREGAS', '$token', '');</script>";

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Devuelve la tabla HTML de órdenes en estado 'preparado' (usada con plano=1 para AJAX).
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Tabla HTML con las órdenes listas para entregar.
 * @pre Sesión activa con rol mesero.
 * @post Permite al mesero marcar cada orden como 'entregado'.
 */
function fn_ver_entregas($conn)
/*--------------------------------------------------------------------*/
{
    $token = fn_cargar_token_activo($conn);
    $uid   = (int) $_SESSION['usuario_id'];

    // Solo las órdenes de pedidos que atiende este mesero.
    // DISTINCT ON (o.id) evita duplicados cuando el cliente tiene varias reservaciones.
    // Se filtra por estado='ocupada' porque ese es el estado que queda al registrar el pedido.
    $resultado = procesar_query("
        SELECT DISTINCT ON (o.id)
               o.id         AS orden_id
             , p.nombre     AS plato
             , o.cantidad
             , o.solicitado
             , h.mesa_id
             , u.nombre     AS cliente
        FROM ordenes o
        JOIN platos p    ON o.plato_id     = p.id
        JOIN pedidos ped ON o.pedido_id    = ped.id
        JOIN usuarios u  ON ped.cliente_id = u.id
        JOIN reservaciones res ON res.cliente_id = ped.cliente_id
                               AND res.estado    = 'ocupada'
        JOIN horarios h  ON h.reservacion_id = res.id
        WHERE o.estado       = 'preparado'
          AND ped.mesero_id  = $uid
        ORDER BY o.id, o.solicitado ASC
    ", $conn);

    if ($resultado->cantidad == 0)
        return "<p class='RESALTADO'>No hay órdenes listas para entregar en este momento.</p>";

    $html = "<table class='TBL_COCINA'>
        <tr class='ENCABEZADO'>
            <th class='MESA'>Orden</th>
            <th class='MESA'>Mesa</th>
            <th>Cliente</th>
            <th>Plato</th>
            <th class='CENTRADO'>Cant.</th>
            <th>Solicitado</th>
            <th>Acción</th>
        </tr>";

    foreach ($resultado->datos as $o) {
        $hora = date('H:i', strtotime($o['solicitado']));
        $html .= "<tr class='DATOS'>
            <td class='MESA'>".$o['orden_id']."</td>
            <td class='MESA'>".$o['mesa_id']."</td>
            <td>".htmlspecialchars($o['cliente'])."</td>
            <td>".htmlspecialchars($o['plato'])."</td>
            <td class='CENTRADO'>".$o['cantidad']."</td>
            <td class='CENTRADO'>$hora</td>
            <td class='CENTRADO'>
                <button onclick=\"fn_marcar_entregado(".$o['orden_id'].", '$token', 'DIV_ENTREGAS')\">Entregar</button>
            </td>
        </tr>";
    }
    $html .= "</table>";
    $html .= "<p class='NOTA_PIE'>Actualización automática cada 10 segundos</p>";

    return $html;
}

/*------------------------------------------------------------------*/
/**
 * @brief Genera la tabla HTML con las órdenes de cocina pendientes.
 * @param array  $datos Array de órdenes de la consulta.
 * @param string $token Token de sesión del usuario autenticado.
 * @return string Tabla HTML con el estilo TBL_COCINA.
 * @pre $datos debe venir de una consulta sobre ordenes con platos y pedidos.
 * @post Retorna tabla con botón para marcar orden como preparada.
 */
function fn_generar_tabla_cocina($datos, $token)
/*--------------------------------------------------------------------*/
{
    if (empty($datos))
        return "<p class='RESALTADO'>No hay órdenes pendientes.</p>";

    $html = "<table class='TBL_COCINA'>
        <tr class='ENCABEZADO'>
            <th class='MESA'>Orden</th>
            <th class='MESA'>Mesa</th>
            <th>Plato</th>
            <th>Tiempo</th>
            <th class='CENTRADO'>Cant.</th>
            <th>Estado</th>
            <th>Acción</th>
        </tr>";

    foreach ($datos as $orden) {
        $estado_txt = $orden['estado'];
        $preparado  = ($estado_txt == 'preparado');
        $html .= "<tr class='DATOS'>
            <td class='MESA'>".$orden['orden_id']."</td>
            <td class='MESA'>".$orden['mesa_id']."</td>
            <td>".htmlspecialchars($orden['plato'])."</td>
            <td class='CENTRADO'>".htmlspecialchars($orden['tiempo'])."</td>
            <td class='CENTRADO'>".$orden['cantidad']."</td>
            <td class='CENTRADO'>".($preparado
                ? "<b class='PREPARADO'>preparado</b>"
                : htmlspecialchars($estado_txt))."</td>
            <td class='CENTRADO'>";
        if (!$preparado)
            $html .= "<button onclick=\"fn_marcar_preparado(".$orden['orden_id'].", '$token', 'DIV_COCINA')\">Listo</button>";
        else
            $html .= "—";
        $html .= "</td></tr>";
    }
    $html .= "</table>";
    $html .= "<p class='NOTA_PIE'>Actualización automática cada 10 segundos</p>";

    return $html;
}

/*------------------------------------------------------------------*/
/**
 * @brief Punto 3: Panel de cocina en tiempo real para cocineros.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string HTML con la tabla de órdenes filtrando por especialidad del cocinero.
 * @pre Sesión activa con rol cocinero.
 * @post Muestra sólo los platos que el cocinero sabe preparar, ordenados por tiempo.
 */
function fn_cocina($conn)
/*--------------------------------------------------------------------*/
{
    $token = fn_cargar_token_activo($conn);
    $uid   = (int) $_SESSION['usuario_id'];

    if (!fn_validar_rol_db($conn, $uid, 'cocinero')) {
        if (!isset($_REQUEST['plano']))
            return fn_boton_menu_principal($conn)."<p class='ALERTA'>Acceso denegado: se requiere rol Cocinero.</p>";
        return "<p class='ALERTA'>Acceso denegado.</p>";
    }

    // Consultar órdenes pendientes de los platos que el cocinero puede preparar
    // Ordenadas por tiempo de preparación descendente (los más largos de primero)
    $resultado = procesar_query("
        SELECT o.id AS orden_id
             , p.nombre AS plato
             , p.tiempo
             , o.cantidad
             , o.estado
             , h.mesa_id
        FROM ordenes o
        JOIN platos p ON o.plato_id = p.id
        JOIN especialidades e ON e.plato_id = p.id AND e.cocinero_id = $uid
        JOIN pedidos ped ON o.pedido_id = ped.id
        JOIN reservaciones r ON r.cliente_id = ped.cliente_id
        JOIN horarios h ON h.reservacion_id = r.id
        WHERE o.estado IN ('solicitado')
        ORDER BY p.tiempo DESC, o.id ASC
    ", $conn);

    $tabla = fn_generar_tabla_cocina($resultado->datos, $token);

    // Si es una llamada AJAX (plano=1), devolver sólo la tabla
    if (isset($_REQUEST['plano']))
        return $tabla;

    // Para la carga inicial, envolver con el div de refresco automático
    $retorno  = fn_boton_menu_principal($conn)."<br />";
    $retorno .= "<h2>Panel de Cocina</h2>";
    $retorno .= "<div id='DIV_COCINA'>$tabla</div>";
    $retorno .= "<script>fn_refrescar_automatico('cocina', 'DIV_COCINA', '$token', '');</script>";

    return $retorno;
}

/*------------------------------------------------------------------*/
/**
 * @brief Marca una orden como "preparado" (acción del cocinero).
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Tabla de cocina actualizada.
 */
function fn_marcar_orden_preparada($conn)
/*--------------------------------------------------------------------*/
{
    $token    = fn_cargar_token_activo($conn);
    $uid      = (int) $_SESSION['usuario_id'];
    $orden_id = (int) ($_REQUEST['orden_id'] ?? 0);

    if (!fn_validar_rol_db($conn, $uid, 'cocinero'))
        return "<p class='ALERTA'>Acceso denegado.</p>";

    if ($orden_id > 0) {
        pg_query($conn, "UPDATE ordenes SET estado = 'preparado' WHERE id = $orden_id");
        // Registrar en Preparaciones: qué cocinero preparó la orden
        pg_query($conn, "INSERT INTO preparaciones(cocinero_id, orden_id) VALUES ($uid, $orden_id)");
    }

    // Retornar la tabla actualizada para reemplazar el div
    return fn_cocina($conn);
}

/*------------------------------------------------------------------*/
/**
 * @brief Marca una orden como "entregado" (acción del mesero).
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string Confirmación en HTML.
 */
function fn_marcar_orden_entregada($conn)
/*--------------------------------------------------------------------*/
{
    $token    = fn_cargar_token_activo($conn);
    $uid      = (int) $_SESSION['usuario_id'];
    $orden_id = (int) ($_REQUEST['orden_id'] ?? 0);

    if (!fn_validar_rol_db($conn, $uid, 'mesero'))
        return "<p class='ALERTA'>Acceso denegado.</p>";

    if ($orden_id > 0)
        pg_query($conn, "UPDATE ordenes SET estado = 'entregado' WHERE id = $orden_id");

    return "<p class='REGISTRADO'>Orden #$orden_id marcada como entregada.</p>";
}

/*------------------------------------------------------------------*/
/**
 * @brief Punto 4: Reporte estadístico del restaurante.
 * @param resource $conn Recurso de conexión a la base de datos.
 * @return string HTML con estadísticas de reservaciones, pedidos y ventas.
 * @pre Sesión activa con rol maitre o administrador.
 * @post Muestra reportes por día, semana o mes según selección.
 */
function fn_reporte_estadistico($conn)
/*--------------------------------------------------------------------*/
{
    $token = fn_cargar_token_activo($conn);
    $uid   = (int) $_SESSION['usuario_id'];

    if (!fn_validar_rol_db($conn, $uid, 'maitre') && !fn_validar_rol_db($conn, $uid, 'administrador'))
        return fn_boton_menu_principal($conn)."<p class='ALERTA'>Acceso denegado.</p>";

    $periodo = pg_escape_string($conn, $_REQUEST['periodo'] ?? 'dia');
    $retorno  = fn_boton_menu_principal($conn)."<br/>";
    $retorno .= "<h2>Reporte Estadístico</h2>";

    // Selector de período
    $retorno .= "<form method='GET' action='?opcion=reporte_estadistico&token=$token'>
        <input type='hidden' name='opcion' value='reporte_estadistico' />
        <input type='hidden' name='token' value='$token' />
        <label>Período: </label>
        <select name='periodo' onchange='this.form.submit()'>
            <option value='dia'   ".($periodo=='dia'   ?'selected':'').">Hoy</option>
            <option value='semana'".($periodo=='semana' ?'selected':'').">Esta semana</option>
            <option value='mes'   ".($periodo=='mes'   ?'selected':'').">Este mes</option>
        </select>
    </form><br/>";

    // Definir filtro de fecha según período
    switch ($periodo) {
        case 'semana': $filtro_fecha = "DATE_TRUNC('week', NOW())"; break;
        case 'mes':    $filtro_fecha = "DATE_TRUNC('month', NOW())"; break;
        default:       $filtro_fecha = "CURRENT_DATE"; break;
    }

    $retorno .= "<div class='REPORTE'>";

    //--- 1. Reservaciones por período ---
    $res_reservas = procesar_query("
        SELECT DATE(h.inicio) AS fecha
             , COUNT(r.id) AS total_reservas
        FROM reservaciones r
        JOIN horarios h ON r.id = h.reservacion_id
        WHERE h.inicio >= $filtro_fecha
        GROUP BY DATE(h.inicio)
        ORDER BY fecha
    ", $conn);

    $retorno .= "<h3>Reservaciones por Día</h3>";
    if ($res_reservas->cantidad == 0) {
        $retorno .= "<div class='SIN_DATOS'>Sin reservaciones en el período.</div>";
    } else {
        $retorno .= "<table><tr class='ENCB_PLT'><th>Fecha</th><th>Cantidad</th></tr>";
        foreach ($res_reservas->datos as $fila)
            $retorno .= "<tr>
                <td class='NOMBRE'>".date('d/m/Y', strtotime($fila['fecha']))."</td>
                <td class='DATO'>".$fila['total_reservas']."</td>
            </tr>";
        $retorno .= "</table>";
    }

    //--- 2. Platos más solicitados ---
    $res_platos = procesar_query("
        SELECT p.nombre
             , COUNT(o.id) AS cantidad
        FROM ordenes o
        JOIN platos p ON o.plato_id = p.id
        WHERE o.solicitado >= $filtro_fecha
        GROUP BY p.nombre
        ORDER BY cantidad DESC
        LIMIT 10
    ", $conn);

    $retorno .= "<h3>Platos Más Solicitados</h3>";
    if ($res_platos->cantidad == 0) {
        $retorno .= "<div class='SIN_DATOS'>Sin pedidos en el período.</div>";
    } else {
        $retorno .= "<table><tr class='ENCB_PLT'><th>Plato</th><th>Cantidad</th></tr>";
        foreach ($res_platos->datos as $fila)
            $retorno .= "<tr>
                <td class='NOMBRE'>".htmlspecialchars($fila['nombre'])."</td>
                <td class='DATO'>".$fila['cantidad']."</td>
            </tr>";
        $retorno .= "</table>";
    }

    //--- 3. Ventas totales ---
    $res_ventas = procesar_query("
        SELECT DATE(o.solicitado) AS fecha
             , SUM(p.precio * o.cantidad) AS total_ventas
        FROM ordenes o
        JOIN platos p ON o.plato_id = p.id
        WHERE o.solicitado >= $filtro_fecha
          AND o.estado IN ('preparado', 'entregado')
        GROUP BY DATE(o.solicitado)
        ORDER BY fecha
    ", $conn);

    $total_global = procesar_query("
        SELECT COALESCE(SUM(p.precio * o.cantidad), 0) AS gran_total
        FROM ordenes o
        JOIN platos p ON o.plato_id = p.id
        WHERE o.solicitado >= $filtro_fecha
          AND o.estado IN ('preparado', 'entregado')
    ", $conn);

    $retorno .= "<h3>Ventas por Día</h3>";
    if ($res_ventas->cantidad == 0) {
        $retorno .= "<div class='SIN_DATOS'>Sin ventas en el período.</div>";
    } else {
        $retorno .= "<table><tr class='ENCB_PLT'><th>Fecha</th><th>Total</th></tr>";
        foreach ($res_ventas->datos as $fila)
            $retorno .= "<tr>
                <td class='NOMBRE'>".date('d/m/Y', strtotime($fila['fecha']))."</td>
                <td class='DATO'>$".number_format($fila['total_ventas'], 2)."</td>
            </tr>";
        $retorno .= "</table>";
        $retorno .= "<div class='CONT_TOTAL'>Gran total: $"
                  . number_format($total_global->datos[0]['gran_total'], 2)."</div>";
    }

    $retorno .= "</div>";

    return $retorno;
}
?>
