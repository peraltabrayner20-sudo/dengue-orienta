# Orientación temprana de casos febriles compatibles con dengue (Valledupar)

Prototipo web del proyecto de grado (Ingeniería de Sistemas, UNAD). Recibe respuestas a preguntas
cerradas sobre síntomas, aplica reglas parametrizadas derivadas del protocolo del INS (2022) y entrega una
clasificación (sin signos de alarma / con signos de alarma / dengue grave), las señales que la activaron y una
recomendación informativa. **No diagnostica ni sustituye la valoración médica.**

Metodología: CDIO + Scrum · Nivel de madurez objetivo: TRL 5 (validación funcional y de usabilidad).

## Tecnologías
HTML5, CSS3 y JavaScript (cliente) · PHP 8 con PDO (lógica y acceso a datos) · MySQL/MariaDB ·
Apache (XAMPP) · PHPUnit · Git y GitHub.

## Arquitectura (tres capas)
```
public/            Capa de presentación: index.php (asistente), resultado.php, reiniciar.php, admin/
src/               Lógica de negocio: Classifier (motor de reglas), Entrada (validación), Evaluacion, Auth, Csrf, Db
database/          schema.sql (modelo entidad-relación) y seed.sql (signos, clases y reglas)
tools/             Herramientas de validación (universo, kappa, muestra, pruebas HTTP, seguridad, rendimiento, SUS)
tests/             Pruebas unitarias y de integración (PHPUnit)
docs/              Guía de pruebas, matriz de trazabilidad y plantillas de usabilidad
```
Las reglas están en la tabla `regla` (no en el código): cambiar una regla no exige modificar el programa.

## Instalación en Windows con XAMPP
1. Instale XAMPP e inicie **Apache** y **MySQL** desde el panel de control.
2. Copie esta carpeta a `C:\xampp\htdocs\dengue-orienta` (o clone allí el repositorio).
3. Abra PowerShell en esa carpeta y cree la base de datos:
   ```
   C:\xampp\php\php.exe tools\instalar_bd.php
   ```
4. Cree el usuario administrador (la contraseña se guarda con hash):
   ```
   C:\xampp\php\php.exe tools\crear_admin.php admin
   ```
5. Abra en el navegador: `http://localhost/dengue-orienta/public/`
   Panel del administrador: `http://localhost/dengue-orienta/public/admin/login.php`

Si su MySQL tiene contraseña, copie `config/config.example.php` como `config/config.php` y ajústela
(ese archivo no se sube a GitHub).

### Alternativa sin XAMPP (PHP instalado)
```
php tools/instalar_bd.php
php tools/crear_admin.php admin
php -S 127.0.0.1:8080 -t public
```

## Pruebas
Las pruebas automáticas y el procedimiento completo de validación están en **docs/GUIA_PRUEBAS.md**.
Pruebas unitarias: `composer install` y luego `vendor\bin\phpunit` (Windows: `C:\xampp\php\php.exe vendor\bin\phpunit`).

## Pendientes de verificar contra el protocolo (Sprint 1)
- La columna `fuente_normativa` y `apartado_normativo` indican "[verificar numeral]": complete el numeral
  exacto del protocolo del INS (2022) / OPS (2022) en la matriz de trazabilidad.
- Los textos de cuidados en casa y señales de retorno (`public/resultado.php`) deben contrastarse con OPS (2016, 2022) e INS (2022).
- Las recomendaciones del prototipo son informativas; no incluyen dosis de medicamentos.
