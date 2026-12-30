<?php
// Conexión con la base de datos y todas las funciones que la usan

const BD_SERVIDOR = 'localhost';
const BD_USUARIO = 'root';
const BD_CLAVE = '';
const BD_NOMBRE = 'epd09';

function abrirConexion()
{
    try {
        $con = mysqli_connect(BD_SERVIDOR, BD_USUARIO, BD_CLAVE, BD_NOMBRE);
        mysqli_set_charset($con, 'utf8mb4');
        return $con;
    } catch (mysqli_sql_exception $e) {
        die('No se ha podido conectar con la base de datos.');
    }
}

function cerrarConexion()
{
    global $con;
    mysqli_close($con);
}

$con = abrirConexion();

// Ejecuta una sentencia preparada, para evitar inyecciones SQL.
// $tipos lleva una letra por parámetro: "i" si es un entero y "s" si es una cadena.
function consulta($sql, $tipos = '', $parametros = [])
{
    global $con;
    $stmt = mysqli_prepare($con, $sql);
    if ($parametros) {
        // Los ... pasan cada elemento del array como un argumento distinto
        mysqli_stmt_bind_param($stmt, $tipos, ...$parametros);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// Ejecuta una consulta y devuelve solo los registros de la página pedida
function paginar($sql, $tipos, $parametros, $pagina)
{
    // 1. Contar los registros para saber cuántas páginas hay
    $resultado = consulta($sql, $tipos, $parametros);
    $paginas = ceil(mysqli_num_rows($resultado) / POR_PAGINA);
    if ($paginas < 1) {
        $paginas = 1;
    }

    // 2. Si la página pedida no existe, usar la primera o la última
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($pagina > $paginas) {
        $pagina = $paginas;
    }

    // 3. Pedir solo los registros de esa página
    $inicio = ($pagina - 1) * POR_PAGINA;
    $resultado = consulta("$sql LIMIT $inicio, " . POR_PAGINA, $tipos, $parametros);
    $filas = mysqli_fetch_all($resultado, MYSQLI_ASSOC);

    return ['filas' => $filas, 'pagina' => $pagina, 'paginas' => $paginas];
}

// ---------- Log ----------

// Guarda una acción. En los accesos al sistema no se indica tabla ni id
function registrarLog($usuario, $accion, $tabla = '', $id = 0)
{
    $rol = $usuario['rol'] ?? 'Sin asignar';
    $texto = $usuario['nombre'] . ' ' . $usuario['apellidos'] . ' (id: ' . $usuario['id_usuario'] . ", Rol: $rol) "
        . $accion . ' el ' . date('d/m/Y') . ' a las ' . date('H:i') . 'h';
    if ($tabla !== '') {
        $texto .= " el registro identificado por el id $id de la tabla \"$tabla\"";
    }
    $sql = 'INSERT INTO log (fecha_hora_accion, descripcion) VALUES (?, ?)';
    consulta($sql, 'ss', [date('Y-m-d H:i:s'), $texto . '.']);
}

// ---------- Usuarios ----------

// Lista los usuarios que puede ver $yo según su rol
function listarUsuarios($yo, $buscar, $pagina)
{
    $miId = $yo['id_usuario'];
    $texto = "%$buscar%";

    if ($yo['id_rol'] == ROL_ADMIN) {
        // El administrador ve todos los usuarios
        $sql = "SELECT u.*, r.nombre AS rol
                FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol
                WHERE CONCAT(u.nombre, ' ', u.apellidos, ' ', u.correo_e) LIKE ?
                ORDER BY u.id_usuario";
        return paginar($sql, 's', [$texto], $pagina);
    }

    if ($yo['id_rol'] == ROL_COACH) {
        // El coach se ve a sí mismo y a los clientes con los que tiene algún hábito
        $sql = "SELECT u.*, r.nombre AS rol
                FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol
                WHERE (u.id_usuario = ?
                       OR (u.id_rol = ? AND u.id_usuario IN (SELECT id_cliente FROM habito WHERE id_coach = ?)))
                  AND CONCAT(u.nombre, ' ', u.apellidos, ' ', u.correo_e) LIKE ?
                ORDER BY u.id_usuario";
        return paginar($sql, 'iiis', [$miId, ROL_CLIENTE, $miId, $texto], $pagina);
    }

    // El cliente solo se ve a sí mismo
    $sql = "SELECT u.*, r.nombre AS rol
            FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol
            WHERE u.id_usuario = ?
              AND CONCAT(u.nombre, ' ', u.apellidos, ' ', u.correo_e) LIKE ?
            ORDER BY u.id_usuario";
    return paginar($sql, 'is', [$miId, $texto], $pagina);
}

// Las funciones "obtener" devuelven null si no existe el registro
function obtenerUsuario($id)
{
    $sql = 'SELECT u.*, r.nombre AS rol
            FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol
            WHERE u.id_usuario = ?';
    return mysqli_fetch_assoc(consulta($sql, 'i', [$id]));
}

function obtenerUsuarioPorCorreo($correo)
{
    $sql = 'SELECT u.*, r.nombre AS rol
            FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol
            WHERE u.correo_e = ?';
    return mysqli_fetch_assoc(consulta($sql, 's', [$correo]));
}

// Un cliente es de un coach si tiene algún hábito con él
function esClienteDe($idCliente, $idCoach)
{
    $sql = 'SELECT id_habito FROM habito WHERE id_cliente = ? AND id_coach = ?';
    return mysqli_num_rows(consulta($sql, 'ii', [$idCliente, $idCoach])) > 0;
}

// Devuelve un array id => nombre completo, para los desplegables
function usuariosPorRol($idRol)
{
    $resultado = consulta('SELECT * FROM usuario WHERE id_rol = ? ORDER BY nombre, apellidos', 'i', [$idRol]);
    $usuarios = [];
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $usuarios[$fila['id_usuario']] = $fila['nombre'] . ' ' . $fila['apellidos'];
    }
    return $usuarios;
}

// Devuelve el id del nuevo usuario
function crearUsuario($datos)
{
    global $con;
    $hash = password_hash($datos['contrasenya'], PASSWORD_DEFAULT);
    $sql = 'INSERT INTO usuario (nombre, apellidos, correo_e, contrasenya, id_rol) VALUES (?, ?, ?, ?, ?)';
    consulta($sql, 'ssssi', [$datos['nombre'], $datos['apellidos'], $datos['correo_e'], $hash, $datos['id_rol']]);
    return mysqli_insert_id($con);
}

function actualizarUsuario($id, $datos)
{
    $sql = 'UPDATE usuario SET nombre = ?, apellidos = ?, correo_e = ?, id_rol = ? WHERE id_usuario = ?';
    consulta($sql, 'sssii', [$datos['nombre'], $datos['apellidos'], $datos['correo_e'], $datos['id_rol'], $id]);

    // Si la contraseña se deja en blanco, se conserva la que tenía
    if ($datos['contrasenya'] !== '') {
        $hash = password_hash($datos['contrasenya'], PASSWORD_DEFAULT);
        consulta('UPDATE usuario SET contrasenya = ? WHERE id_usuario = ?', 'si', [$hash, $id]);
    }
}

// Devuelve false si el usuario tiene hábitos asociados (lo impide la clave foránea)
function eliminarUsuario($id)
{
    try {
        consulta('DELETE FROM usuario WHERE id_usuario = ?', 'i', [$id]);
        return true;
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}

// ---------- Hábitos ----------

// Lista los hábitos que puede ver $yo según su rol
function listarHabitos($yo, $buscar, $pagina)
{
    $miId = $yo['id_usuario'];
    $texto = "%$buscar%";

    if ($yo['id_rol'] == ROL_ADMIN) {
        // El administrador ve todos los hábitos
        $sql = "SELECT h.*, t.nombre AS tipo, CONCAT(cl.nombre, ' ', cl.apellidos) AS cliente,
                       CONCAT(co.nombre, ' ', co.apellidos) AS coach
                FROM habito h
                JOIN tipo t ON t.id_tipo = h.id_tipo
                JOIN usuario cl ON cl.id_usuario = h.id_cliente
                JOIN usuario co ON co.id_usuario = h.id_coach
                WHERE CONCAT(h.descripcion, ' ', t.nombre, ' ', cl.nombre, ' ', cl.apellidos) LIKE ?
                ORDER BY h.id_habito";
        return paginar($sql, 's', [$texto], $pagina);
    }

    if ($yo['id_rol'] == ROL_COACH) {
        // El coach ve los hábitos que gestiona
        $sql = "SELECT h.*, t.nombre AS tipo, CONCAT(cl.nombre, ' ', cl.apellidos) AS cliente,
                       CONCAT(co.nombre, ' ', co.apellidos) AS coach
                FROM habito h
                JOIN tipo t ON t.id_tipo = h.id_tipo
                JOIN usuario cl ON cl.id_usuario = h.id_cliente
                JOIN usuario co ON co.id_usuario = h.id_coach
                WHERE h.id_coach = ?
                  AND CONCAT(h.descripcion, ' ', t.nombre, ' ', cl.nombre, ' ', cl.apellidos) LIKE ?
                ORDER BY h.id_habito";
        return paginar($sql, 'is', [$miId, $texto], $pagina);
    }

    // El cliente ve los hábitos que tiene asignados
    $sql = "SELECT h.*, t.nombre AS tipo, CONCAT(cl.nombre, ' ', cl.apellidos) AS cliente,
                   CONCAT(co.nombre, ' ', co.apellidos) AS coach
            FROM habito h
            JOIN tipo t ON t.id_tipo = h.id_tipo
            JOIN usuario cl ON cl.id_usuario = h.id_cliente
            JOIN usuario co ON co.id_usuario = h.id_coach
            WHERE h.id_cliente = ?
              AND CONCAT(h.descripcion, ' ', t.nombre, ' ', cl.nombre, ' ', cl.apellidos) LIKE ?
            ORDER BY h.id_habito";
    return paginar($sql, 'is', [$miId, $texto], $pagina);
}

function obtenerHabito($id)
{
    return mysqli_fetch_assoc(consulta('SELECT * FROM habito WHERE id_habito = ?', 'i', [$id]));
}

// Devuelve un array id => nombre, para los desplegables
function obtenerTipos()
{
    $resultado = consulta('SELECT * FROM tipo ORDER BY nombre');
    $tipos = [];
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $tipos[$fila['id_tipo']] = $fila['nombre'];
    }
    return $tipos;
}

// Comprueba si el cliente ya tiene otro hábito de ese tipo
function existeHabito($idCliente, $idTipo, $idHabito)
{
    $sql = 'SELECT id_habito FROM habito WHERE id_cliente = ? AND id_tipo = ? AND id_habito <> ?';
    return mysqli_num_rows(consulta($sql, 'iii', [$idCliente, $idTipo, $idHabito])) > 0;
}

// Devuelve el id del nuevo hábito
function crearHabito($datos)
{
    global $con;
    $sql = 'INSERT INTO habito (id_tipo, descripcion, periodicidad, frecuencia, fecha_comienzo, id_cliente, id_coach)
            VALUES (?, ?, ?, ?, ?, ?, ?)';
    consulta($sql, 'issisii', [$datos['id_tipo'], $datos['descripcion'], $datos['periodicidad'],
        $datos['frecuencia'], $datos['fecha_comienzo'], $datos['id_cliente'], $datos['id_coach']]);
    return mysqli_insert_id($con);
}

function actualizarHabito($id, $datos)
{
    $sql = 'UPDATE habito SET id_tipo = ?, descripcion = ?, periodicidad = ?, frecuencia = ?,
            fecha_comienzo = ?, id_cliente = ?, id_coach = ? WHERE id_habito = ?';
    consulta($sql, 'issisiii', [$datos['id_tipo'], $datos['descripcion'], $datos['periodicidad'],
        $datos['frecuencia'], $datos['fecha_comienzo'], $datos['id_cliente'], $datos['id_coach'], $id]);
}

function eliminarHabito($id)
{
    consulta('DELETE FROM habito WHERE id_habito = ?', 'i', [$id]);
}

// Guarda en la base de datos las operaciones pendientes. Usa una transacción para que se hagan
// todas o ninguna: si alguna falla, se deshacen las anteriores y devuelve false.
function aplicarOperaciones($yo, $operaciones)
{
    global $con;
    mysqli_begin_transaction($con);
    try {
        foreach ($operaciones as $operacion) {
            $id = $operacion['id'];

            if ($operacion['accion'] === 'crear') {
                $id = crearHabito($operacion['datos']);
                registrarLog($yo, 'ha creado', 'habito', $id);
                continue;
            }

            // El hábito puede haber cambiado desde que se añadió la operación
            if (!puedeGestionarHabito($yo, obtenerHabito($id))) {
                mysqli_rollback($con);
                return false;
            }

            if ($operacion['accion'] === 'editar') {
                actualizarHabito($id, $operacion['datos']);
                registrarLog($yo, 'ha actualizado', 'habito', $id);
            } else {
                eliminarHabito($id);
                registrarLog($yo, 'ha borrado', 'habito', $id);
            }
        }
        mysqli_commit($con);
        return true;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($con);
        return false;
    }
}
