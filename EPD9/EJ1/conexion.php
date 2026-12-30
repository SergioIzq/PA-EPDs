<?php

// datos de la conexión local de XAMPP
const SERVIDOR = 'localhost';
const USUARIO_BD = 'root';
const CLAVE_BD = '';
const BASE = 'epd9';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $bd = mysqli_connect(SERVIDOR, USUARIO_BD, CLAVE_BD, BASE);
    mysqli_set_charset($bd, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    exit('No se pudo conectar. Comprueba MariaDB, la importación de epd9.sql y los datos de conexion.php.');
}

function cerrarConexion() {
    global $bd;
    mysqli_close($bd);
}

// cierro la conexión al terminar la página, también si se hace una redirección
register_shutdown_function('cerrarConexion');

// separo la consulta de los datos que vienen de los formularios
function consulta($sql, $datos = []) {
    global $bd;
    $sentencia = mysqli_prepare($bd, $sql);
    if ($datos) {
        // pongo una s por cada parámetro y con los tres puntos paso los valores por separado
        $tipos = str_repeat('s', count($datos));
        mysqli_stmt_bind_param($sentencia, $tipos, ...$datos);
    }
    mysqli_stmt_execute($sentencia);
    $resultado = mysqli_stmt_get_result($sentencia);
    $filas = [];
    if ($resultado) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $filas[] = $fila;
        }
        mysqli_free_result($resultado);
    }
    mysqli_stmt_close($sentencia);
    return $filas;
}

function uno($sql, $datos = []) {
    $filas = consulta($sql, $datos);
    return $filas[0] ?? null;
}

function usuarioPorId($id) {
    return uno("SELECT u.id_usuario, u.nombre, u.apellidos, u.correo_e, u.id_rol,
                COALESCE(r.nombre, 'pendiente') AS rol FROM usuario u LEFT JOIN rol r USING(id_rol)
                WHERE u.id_usuario = ?", [$id]);
}

function identificar($correo, $clave) {
    $fila = uno('SELECT id_usuario, contrasenya FROM usuario WHERE correo_e = ?', [$correo]);
    if ($fila && password_verify($clave, $fila['contrasenya'])) {
        return usuarioPorId($fila['id_usuario']);
    }
    return null;
}

function correoOcupado($correo, $id) {
    return uno('SELECT id_usuario FROM usuario WHERE correo_e = ? AND id_usuario <> ?', [$correo, $id]);
}

function anotar($actor, $accion, $tabla, $id) {
    $fecha = date('Y-m-d H:i:s');
    $texto = $actor['nombre'] . ' ' . $actor['apellidos'] . ' (usuario ' . $actor['id_usuario']
            . ', rol ' . $actor['rol'] . ') ' . $accion . ' el ' . date('d/m/Y H:i:s', strtotime($fecha))
            . '. Tabla ' . $tabla . ', registro ' . $id . '.';
    // añado los dos identificadores al final para que el vínculo no dependa del nombre ni del mensaje
    if ($tabla == 'usuario' && $accion == 'ha creado' && $actor['rol'] == 'coach') {
        $texto .= ' [alta:' . $actor['id_usuario'] . ':' . $id . ']';
    }
    consulta('INSERT INTO `log` (fecha_hora_accion, descripcion) VALUES (?, ?)', [$fecha, $texto]);
}

// si no hay hábitos, busco el alta del cliente por su id y el del coach
// la segunda condición del log reconoce las altas de la versión anterior
function filtroClientes() {
    return "u.id_rol=1 AND (
        EXISTS (SELECT 1 FROM habito h WHERE h.id_cliente=u.id_usuario AND h.id_coach=?)
        OR (NOT EXISTS (SELECT 1 FROM habito h WHERE h.id_cliente=u.id_usuario)
            AND EXISTS (
                SELECT 1 FROM `log` l
                WHERE l.descripcion LIKE CONCAT('% [alta:', ?, ':', u.id_usuario, ']')
                   OR l.descripcion LIKE CONCAT('% (usuario ', ?, ', rol coach) ha creado el ',
                       DATE_FORMAT(l.fecha_hora_accion,'%d/%m/%Y %H:%i:%s'),
                       '. Tabla usuario, registro ', u.id_usuario, '.')
            )))";
}

function esMiCliente($coach, $cliente) {
    return uno('SELECT u.id_usuario FROM usuario u WHERE u.id_usuario=? AND ' . filtroClientes(),
            [$cliente, $coach, $coach, $coach]);
}

function puedeVerUsuario($actor, $fila) {
    return $fila && ($actor['rol'] == 'administrador' || $actor['id_usuario'] == $fila['id_usuario'] || ($actor['rol'] == 'coach' && esMiCliente($actor['id_usuario'], $fila['id_usuario'])));
}

function tieneAsignaciones($id) {
    return uno('SELECT id_habito FROM habito WHERE id_cliente=? OR id_coach=? LIMIT 1', [$id, $id]);
}

// si el id es cero creo la cuenta, si ya existe la actualizo o la elimino según el valor de $borrar
function guardarUsuario($actor, $id, $datos, $rol, $borrar = false) {
    global $bd;
    // guardo los cambios y su registro en el log dentro de la misma transacción
    mysqli_begin_transaction($bd);
    try {
        $campos = [$datos['nombre'], $datos['apellidos'], $datos['correo_e'], $rol];
        if (!$id) {
            $campos[] = password_hash($datos['clave'], PASSWORD_DEFAULT);
            consulta('INSERT INTO usuario (nombre,apellidos,correo_e,id_rol,contrasenya)
                      VALUES (?,?,?,?,?)', $campos);
            $id = mysqli_insert_id($bd);
            // en el registro público el propio usuario realiza el alta
            if (!$actor) {
                $actor = usuarioPorId($id);
            }
            $accion = 'ha creado';
        } elseif ($borrar) {
            consulta('DELETE FROM usuario WHERE id_usuario=?', [$id]);
            $accion = 'ha eliminado';
        } else {
            $sql = 'UPDATE usuario SET nombre=?,apellidos=?,correo_e=?,id_rol=?';
            if ($datos['clave'] !== '') {
                $sql .= ', contrasenya=?';
                $campos[] = password_hash($datos['clave'], PASSWORD_DEFAULT);
            }
            $campos[] = $id;
            consulta($sql . ' WHERE id_usuario=?', $campos);
            $accion = 'ha actualizado';
        }
        anotar($actor, $accion, 'usuario', $id);
        mysqli_commit($bd);
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($bd);
        return $e->getCode() == 1062 ? 'El correo ya está registrado.' : 'Revisa los datos y las asignaciones del usuario.';
    }
    return '';
}

function opcionesPersonas($actor, $rol) {
    $sql = 'SELECT id_usuario, CONCAT(apellidos,", ",nombre," · ",correo_e) AS etiqueta
            FROM usuario u WHERE id_rol=?';
    $datos = [$rol];
    if ($actor['rol'] == 'coach') {
        $sql .= ' AND ' . filtroClientes();
        $datos[] = $actor['id_usuario'];
        $datos[] = $actor['id_usuario'];
        $datos[] = $actor['id_usuario'];
    }
    return array_column(consulta($sql . ' ORDER BY apellidos,nombre', $datos), 'etiqueta', 'id_usuario');
}

function tiposHabito() {
    return array_column(consulta('SELECT id_tipo,nombre FROM tipo ORDER BY nombre'), 'nombre', 'id_tipo');
}

// aplico los permisos antes de contar las filas y de paginar la búsqueda
function listado($actor, $entidad, $buscar, $pagina) {
    $id = $actor['id_usuario'];
    $filtro = '1=1';
    $datos = [];
    if ($entidad == 'usuario') {
        $columnas = "u.id_usuario,u.nombre,u.apellidos,u.correo_e,COALESCE(r.nombre,'pendiente') AS rol";
        $origen = 'usuario u LEFT JOIN rol r USING(id_rol)';
        $texto = "CONCAT_WS(' ',u.nombre,u.apellidos,u.correo_e,COALESCE(r.nombre,'pendiente'))";
        $orden = 'u.apellidos,u.nombre,u.id_usuario';
        $clave = 'id_usuario';
        if ($actor['rol'] == 'cliente') {
            $filtro = 'u.id_usuario=?';
            $datos = [$id];
        } elseif ($actor['rol'] == 'coach') {
            $filtro = '(u.id_usuario=? OR (' . filtroClientes() . '))';
            $datos = [$id, $id, $id, $id];
        }
    } else {
        $columnas = "h.id_habito,h.`descripción` AS descripcion,h.frecuencia,h.periodicidad,h.fecha_comienzo, t.nombre AS tipo, CONCAT(c.nombre,' ',c.apellidos) AS cliente,
                     CONCAT(p.nombre,' ',p.apellidos) AS coach";
        $origen = 'habito h JOIN tipo t USING(id_tipo) JOIN usuario c ON c.id_usuario=h.id_cliente
                   JOIN usuario p ON p.id_usuario=h.id_coach';
        $texto = "CONCAT_WS(' ',t.nombre,h.`descripción`,c.nombre,c.apellidos,p.nombre,p.apellidos,
                            h.fecha_comienzo,DATE_FORMAT(h.fecha_comienzo,'%d/%m/%Y'))";
        $orden = 'h.fecha_comienzo DESC,h.id_habito DESC';
        $clave = 'id_habito';
        if ($actor['rol'] != 'administrador') {
            $filtro = $actor['rol'] == 'coach' ? 'h.id_coach=?' : 'h.id_cliente=?';
            $datos = [$id];
        }
    }
    if ($buscar !== '') {
        $filtro .= " AND LOCATE(?, $texto)>0";
        $datos[] = $buscar;
    }
    $base = " FROM $origen WHERE $filtro";
    $total = uno('SELECT COUNT(*) AS n' . $base, $datos)['n'];
    $paginas = max(1, ceil($total / 5));
    $pagina = max(1, min($pagina, $paginas));
    $datos[] = ($pagina - 1) * 5;
    $filas = consulta("SELECT $columnas $base ORDER BY $orden LIMIT 5 OFFSET ?", $datos);
    // registro como leídas solo las filas que se muestran en esta página
    foreach ($filas as $fila) {
        anotar($actor, 'ha leído', $entidad, $fila[$clave]);
    }
    return [$filas, $pagina, $paginas];
}

function obtenerHabito($actor, $id, $bloquear = false) {
    $sql = 'SELECT id_habito,id_tipo,`descripción` AS descripcion,periodicidad,frecuencia,fecha_comienzo,id_cliente,id_coach FROM habito WHERE id_habito=?';
    $datos = [$id];
    if ($actor['rol'] == 'coach') {
        $sql .= ' AND id_coach=?';
        $datos[] = $actor['id_usuario'];
    } elseif ($actor['rol'] != 'administrador') {
        return null;
    }
    return uno($sql . ($bloquear ? ' FOR UPDATE' : ''), $datos);
}

function tipoRepetido($cliente, $tipo, $id) {
    return uno('SELECT id_habito FROM habito WHERE id_cliente=? AND id_tipo=? AND id_habito<>?',
            [$cliente, $tipo, $id]);
}

// si falla una operación deshago el lote para no dejar los cambios a medias
function confirmarCambios($actor, $pendientes) {
    global $bd;
    mysqli_begin_transaction($bd);
    try {
        foreach ($pendientes as $op) {
            $id = $op['id'];
            $d = $op['datos'];
            // comparo con la copia que guardé al añadir el cambio por si alguien ha modificado el hábito
            if ($id && obtenerHabito($actor, $id, true) !== $op['antes']) {
                throw new RuntimeException('El hábito ha cambiado. Retira la operación y vuelve a revisarlo.');
            }
            if ($op['accion'] == 'eliminar') {
                consulta('DELETE FROM habito WHERE id_habito=?', [$id]);
                $accion = 'ha eliminado';
            } else {
                $cliente = usuarioPorId($d['id_cliente']);
                $coach = usuarioPorId($d['id_coach']);
                if (!$cliente || $cliente['rol'] != 'cliente' || !$coach || $coach['rol'] != 'coach' || ($actor['rol'] == 'coach' && ($actor['id_usuario'] != $d['id_coach'] || !esMiCliente($actor['id_usuario'], $d['id_cliente'])))) {
                    throw new RuntimeException('La asignación ha cambiado. Revisa el cliente y el coach.');
                }
                $valores = [$d['id_tipo'], $d['descripcion'], $d['periodicidad'], $d['frecuencia'],
                    $d['fecha_comienzo'], $d['id_cliente'], $d['id_coach']];
                if ($id) {
                    $valores[] = $id;
                    consulta('UPDATE habito SET id_tipo=?,`descripción`=?,periodicidad=?,frecuencia=?,
                              fecha_comienzo=?,id_cliente=?,id_coach=? WHERE id_habito=?', $valores);
                    $accion = 'ha actualizado';
                } else {
                    consulta('INSERT INTO habito (id_tipo,`descripción`,periodicidad,frecuencia,fecha_comienzo,
                              id_cliente,id_coach) VALUES (?,?,?,?,?,?,?)', $valores);
                    $id = mysqli_insert_id($bd);
                    $accion = 'ha creado';
                }
            }
            anotar($actor, $accion, 'habito', $id);
        }
        mysqli_commit($bd);
        return '';
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($bd);
        return 'No se guardaron los cambios. Revisa si el cliente ya tiene ese tipo de hábito.';
    } catch (RuntimeException $e) {
        mysqli_rollback($bd);
        return $e->getMessage();
    }
}
