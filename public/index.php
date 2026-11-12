<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Dengue\{Csrf, Db, Entrada, Evaluacion, RuleRepository, View};

$pdo       = Db::pdo();
$errores   = [];
$valores   = [];
$errorAviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::valido($_POST['csrf'] ?? null)) {
        View::error(403, 'La solicitud no es válida o la sesión expiró. Vuelva al inicio e intente de nuevo.');
        exit;
    }
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'aceptar') {                       // RF-01
        if (($_POST['acepto'] ?? '') === '1') {
            $_SESSION['consentimiento'] = true;
            header('Location: index.php');
            exit;
        }
        http_response_code(422);
        $errorAviso = 'Para continuar debe aceptar el tratamiento de sus respuestas.';
    } elseif ($accion === 'evaluar') {
        if (empty($_SESSION['consentimiento'])) {
            View::error(403, 'Primero debe aceptar el aviso de privacidad.');
            exit;
        }
        $t0 = hrtime(true);
        $r  = Entrada::validar($_POST);
        if ($r['datos'] === null) {
            http_response_code(422);                    // RF-02 a RF-04: no se avanza sin responder
            $errores = $r['errores'];
            foreach (array_merge(['dias_fiebre', 'riesgo'], Entrada::SIGNOS) as $k) {
                if (isset($_POST[$k]) && is_string($_POST[$k])) {
                    $valores[$k] = $_POST[$k];
                }
            }
        } else {
            $clf = RuleRepository::cargar($pdo);
            $res = $clf->clasificar($r['datos']['presentes']);
            $ms  = (hrtime(true) - $t0) / 1e6;
            Evaluacion::registrar($pdo, $r['datos'], $res['id_clase'], $clf->versionId(), $ms);   // RF-10
            $_SESSION['resultado'] = ['res' => $res, 'dias' => $r['datos']['dias_fiebre'], 'riesgo' => $r['datos']['riesgo']];
            header('Location: resultado.php');
            exit;
        }
    }
}

$csrf = Csrf::token();

// ---------- Pantalla 1: aviso de privacidad (RF-01) ----------
if (empty($_SESSION['consentimiento'])) {
    View::cabecera('Aviso de privacidad');
    ?>
<section class="tarjeta">
  <h1>Antes de empezar</h1>
  <p><strong>Finalidad.</strong> Esta herramienta le orienta sobre cuándo consultar si usted, o una persona a su cuidado, tiene fiebre compatible con dengue. <strong>No diagnostica.</strong></p>
  <ul>
    <li>No le pedimos nombre, cédula, dirección, teléfono ni correo.</li>
    <li>Sus respuestas son <strong>anónimas y voluntarias</strong>; solo se guardan las señales marcadas, sin ningún dato que lo identifique, ni su dirección IP.</li>
    <li>No compartimos datos con terceros. Los datos de salud son sensibles (Ley 1581 de 2012): usted puede dejar de responder en cualquier momento.</li>
  </ul>
  <form method="post" action="index.php" novalidate>
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>">
    <input type="hidden" name="accion" value="aceptar">
    <?php if ($errorAviso): ?><p class="error" role="alert"><?= View::e($errorAviso) ?></p><?php endif; ?>
    <p class="check"><input type="checkbox" id="acepto" name="acepto" value="1">
       <label for="acepto">Acepto el tratamiento de mis respuestas con esta finalidad.</label></p>
    <button class="boton" type="submit">Continuar</button>
  </form>
</section>
<?php
    View::pie();
    exit;
}

// ---------- Pantallas 2 a 4: formulario por pasos ----------
$signos = RuleRepository::signos($pdo);
$alarma = array_values(array_filter($signos, static fn($s) => $s['tipo'] === 'alarma'));
$grave  = array_values(array_filter($signos, static fn($s) => $s['tipo'] === 'gravedad'));

/** Grupo de pregunta sí/no accesible (fieldset + legend + radios). */
function preguntaSiNo(string $name, string $texto, array $valores, array $errores): void
{
    $v = $valores[$name] ?? '';
    $e = $errores[$name] ?? '';
    echo '<fieldset class="pregunta' . ($e ? ' con-error' : '') . '" data-grupo="' . View::e($name) . '">';
    echo '<legend>' . View::e($texto) . '</legend><div class="opciones">';
    foreach (['si' => 'Sí', 'no' => 'No'] as $val => $et) {
        $id = $name . '_' . $val;
        echo '<span class="op"><input type="radio" id="' . $id . '" name="' . View::e($name) . '" value="' . $val . '"' . ($v === $val ? ' checked' : '') . '>'
           . '<label for="' . $id . '">' . $et . '</label></span>';
    }
    echo '</div>';
    if ($e) {
        echo '<p class="error" role="alert">' . View::e($e) . '</p>';
    }
    echo '</fieldset>';
}

View::cabecera('Evaluación');
?>
<section class="tarjeta">
  <h1>Evaluación de la persona con fiebre</h1>
  <p>Responda por usted o por la persona a su cuidado (por ejemplo, un niño). Son tres pasos cortos.</p>
  <?php if ($errores): ?>
    <p class="error resumen-error" role="alert">Faltan respuestas. Revise los campos marcados.</p>
  <?php endif; ?>
  <p class="progreso" id="progreso" aria-live="polite" hidden></p>
  <form id="form-evaluacion" method="post" action="index.php" novalidate>
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>">
    <input type="hidden" name="accion" value="evaluar">

    <div class="paso" data-paso="1" data-titulo="Datos básicos">
      <h2>Paso 1 · Datos básicos</h2>
      <fieldset class="pregunta<?= isset($errores['dias_fiebre']) ? ' con-error' : '' ?>" data-grupo="dias_fiebre">
        <legend>¿Cuántos días lleva con fiebre?</legend>
        <div class="opciones">
        <?php foreach (['1-2' => '1 a 2 días', '3-7' => '3 a 7 días', '8+' => '8 días o más'] as $val => $et): ?>
          <span class="op"><input type="radio" id="dias_<?= View::e($val) ?>" name="dias_fiebre" value="<?= View::e($val) ?>"<?= ($valores['dias_fiebre'] ?? '') === $val ? ' checked' : '' ?>>
          <label for="dias_<?= View::e($val) ?>"><?= View::e($et) ?></label></span>
        <?php endforeach; ?>
        </div>
        <?php if (isset($errores['dias_fiebre'])): ?><p class="error" role="alert"><?= View::e($errores['dias_fiebre']) ?></p><?php endif; ?>
      </fieldset>
      <?php preguntaSiNo('riesgo', '¿Está embarazada, es bebé menor de un año, tiene 65 años o más o una enfermedad crónica?', $valores, $errores); ?>
      <div class="nav"><button type="button" class="boton" data-accion="siguiente" hidden>Siguiente</button></div>
    </div>

    <div class="paso" data-paso="2" data-titulo="Señales de alarma">
      <h2>Paso 2 · Señales de alarma</h2>
      <?php foreach ($alarma as $s) { preguntaSiNo($s['codigo'], $s['descripcion_usuario'], $valores, $errores); } ?>
      <div class="nav">
        <button type="button" class="boton sec" data-accion="atras" hidden>Atrás</button>
        <button type="button" class="boton" data-accion="siguiente" hidden>Siguiente</button>
      </div>
    </div>

    <div class="paso" data-paso="3" data-titulo="Señales de gravedad">
      <h2>Paso 3 · Señales de gravedad</h2>
      <?php foreach ($grave as $s) { preguntaSiNo($s['codigo'], $s['descripcion_usuario'], $valores, $errores); } ?>
      <div class="nav">
        <button type="button" class="boton sec" data-accion="atras" hidden>Atrás</button>
        <button type="submit" class="boton">Ver resultado</button>
      </div>
    </div>
    <p class="error mensaje-paso" id="mensaje-paso" role="alert" hidden></p>
  </form>
</section>
<?php
View::pie();
