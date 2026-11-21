<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Dengue\{Db, View};

$version = null;
try {
    $version = Db::pdo()->query('SELECT id_version_reglas, fecha_vigencia, fuente FROM version_reglas WHERE activa = 1 ORDER BY id_version_reglas DESC LIMIT 1')->fetch();
} catch (\Throwable $e) {
    $version = null;
}

View::cabecera('Acerca de');
?>
<section class="tarjeta acerca">
  <h1>Acerca de esta herramienta</h1>
  <p>Es un prototipo académico que ayuda a una persona, o a quien cuida de ella, a decidir <strong>cuándo consultar</strong> cuando hay fiebre compatible con dengue. <strong>Orienta; no diagnostica</strong> ni reemplaza la valoración de un profesional de la salud.</p>

  <h2>De dónde salen las reglas</h2>
  <p>La clasificación sigue el protocolo de vigilancia en salud pública del dengue del Instituto Nacional de Salud (INS, 2024) y las guías de la Organización Panamericana de la Salud (OPS, 2022). No usa inteligencia artificial: aplica reglas explícitas guardadas en una tabla, de modo que cada resultado se puede explicar y revisar.</p>
  <?php if ($version): ?>
  <p class="pequeno">Versión de reglas en uso: <strong><?= (int) $version['id_version_reglas'] ?></strong>, vigente desde el <?= View::e((string) $version['fecha_vigencia']) ?>. Fuente registrada: <?= View::e((string) $version['fuente']) ?>.</p>
  <?php endif; ?>

  <h2>Cómo se decide el resultado</h2>
  <table class="tabla-acerca">
    <caption class="pequeno">Resumen de las tres orientaciones</caption>
    <thead><tr><th scope="col">Si hay…</th><th scope="col">Orientación</th></tr></thead>
    <tbody>
      <tr><td>Al menos un signo de gravedad</td><td>Dengue grave: acudir de inmediato a urgencias o llamar al 123.</td></tr>
      <tr><td>Signos de alarma y ninguno de gravedad</td><td>Dengue con signos de alarma: acudir hoy a un centro de salud.</td></tr>
      <tr><td>Ningún signo</td><td>Dengue sin signos de alarma: hidratación, reposo y vigilancia. Con una condición de riesgo, consultar con un profesional.</td></tr>
    </tbody>
  </table>
  <p>La edad, el embarazo y las enfermedades crónicas no cambian la clase, pero sí el mensaje cuando no hay señales.</p>

  <h2>Qué datos se guardan</h2>
  <ul>
    <li>No se pide nombre, documento, dirección, barrio, teléfono ni correo.</li>
    <li>De la edad solo se guarda el grupo (0 a 4, 5 a 14, 15 a 64, 65 o más).</li>
    <li>Se guarda el municipio, la zona y si hay agua estancada, solo para mostrar conteos agrupados en el panel.</li>
    <li>El panel oculta las categorías con menos de 5 evaluaciones y <strong>no representa casos confirmados</strong>.</li>
  </ul>

  <h2>Límites</h2>
  <p>El resultado depende de que las respuestas sean exactas. Los textos de recomendación son orientaciones informativas y están pendientes de revisión por un profesional de la salud. Si la persona empeora, consulte sin esperar.</p>

  <h2>Quiénes la desarrollan</h2>
  <p>Brayner Stedyn Peralta Cobo y Nayelis Daniela Mejia Barranco, estudiantes de Ingeniería de Sistemas de la Universidad Nacional Abierta y a Distancia (UNAD), como proyecto de grado.</p>
  <p><a class="boton" href="evaluar.php">Comenzar la evaluación</a></p>
</section>
<?php
View::pie();
