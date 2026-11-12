<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Dengue\{Csrf, View};

if (empty($_SESSION['resultado'])) {
    header('Location: index.php');
    exit;
}
['res' => $res, 'dias' => $dias, 'riesgo' => $riesgo] = $_SESSION['resultado'];
$id    = (int) $res['id_clase'];
$clase = [1 => 'sin', 2 => 'alarma', 3 => 'grave'][$id] ?? 'sin';
$icono = [1 => '●', 2 => '▲', 3 => '■'][$id] ?? '●';

View::cabecera('Resultado');
?>
<section class="tarjeta" data-clase-id="<?= $id ?>">
  <?php if ($id === 3): ?>
    <div class="urgencia" role="alert"><strong>URGENCIA INMEDIATA:</strong> <?= View::e($res['recomendacion']) ?></div>   <!-- RF-07 -->
  <?php endif; ?>

  <div class="resultado r-<?= $clase ?>">
    <p class="etiqueta">Resultado de la orientación</p>
    <h1><span aria-hidden="true"><?= $icono ?></span> <?= View::e($res['nombre']) ?></h1>
    <p class="urg">Nivel de atención: <strong><?= View::e($res['urgencia']) ?></strong></p>
  </div>

  <h2>Qué hacer</h2>
  <p class="accion"><?= View::e($res['recomendacion']) ?></p>
  <?php if ($id === 1 && $riesgo && $res['mensaje_riesgo']): ?>
    <p class="accion"><?= View::e($res['mensaje_riesgo']) ?></p>
  <?php endif; ?>

  <h2>Señales que activaron este resultado</h2>   <!-- RF-06 / RNF-08 -->
  <?php if ($res['senales']): ?>
    <ul>
      <?php foreach ($res['senales'] as $s): ?><li><?= View::e($s['nombre']) ?></li><?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p>No marcó señales de alarma ni de gravedad.</p>
  <?php endif; ?>

  <?php if ($id === 1): ?>                         <!-- RF-08 -->
    <h2>Cuidados en casa</h2>
    <ul>
      <li>Tome abundantes líquidos (agua, suero oral, sopas, jugos) y descanse.</li>
      <li>Para la fiebre y el dolor use acetaminofén (paracetamol) según el empaque o la indicación de su médico. <strong>No use aspirina ni ibuprofeno</strong> u otros antiinflamatorios.</li>
      <li>Evite que lo picen mosquitos (toldillo, repelente, ropa larga) y elimine el agua estancada.</li>
    </ul>
    <?php if ($dias === '3-7' || $dias === '8+'): ?>
      <p class="aviso-dias">Cuando la fiebre empieza a bajar (hacia los días 3 a 7) es cuando más aparecen los signos de alarma: vigile con más cuidado.</p>
    <?php endif; ?>
    <h2>Vuelva a consultar de inmediato si aparece</h2>
    <ul>
      <li>Dolor de barriga fuerte que no se quita, o vómito repetido.</li>
      <li>Sangrado por encías o nariz.</li>
      <li>Mucho sueño, decaimiento o irritabilidad.</li>
      <li>Piel fría, pálida o sudorosa, dificultad para respirar, confusión o convulsiones.</li>
    </ul>
  <?php endif; ?>

  <p class="no-diagnostica"><strong>Importante:</strong> esto no es un diagnóstico. La herramienta solo orienta y no reemplaza la valoración médica.</p>   <!-- RF-09 -->

  <form method="post" action="reiniciar.php">     <!-- RF-11 -->
    <input type="hidden" name="csrf" value="<?= View::e(Csrf::token()) ?>">
    <button class="boton" type="submit">Nueva evaluación</button>
  </form>
</section>
<?php
View::pie();
