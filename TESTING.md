# Plan y registro de pruebas

Los criterios T01–T12 corresponden al producto 360. La cobertura de A05 y la línea base de Rubric AI se registran por separado.

| ID | Prueba | Criterio |
|---|---|---|
| T01 | Instalación/actualización/restauración | Datos y relaciones conservados |
| T02 | Rúbrica versionada | Edición no altera evaluaciones cerradas |
| T03 | Heteroevaluación | Guarda niveles por criterio; control servidor |
| T04 | Auto/coevaluación | Solo asignaciones y evidencias autorizadas |
| T05 | Grupos y anonimato | Sin fugas por vistas, URLs o exportaciones |
| T06 | IA desactivada | Flujo humano íntegro sin peticiones externas |
| T07 | IA insuficiente/error/inyección | Abstención o error; sin nota inventada |
| T08 | Comparador | Cálculo reproducible; pendientes y versiones correctos |
| T09 | Gradebook | Publicación explícita, sin sobrescrituras silenciosas |
| T10 | Privacidad | Exportación, eliminación y retención verificadas |
| T11 | Accesibilidad | Teclado, foco, contraste, lector de pantalla |
| T12 | Rendimiento | Lotes, límites y concurrencia con datos ficticios |

Configurar PHPUnit, Behat y PHPCS/Moodle Plugin CI tras decidir componente. Usar Moodle 4.5 aislado y verificar versiones PHP/BD. No habilitar CI ficticio. Registro por ejecución: fecha, commit, entorno, comando exacto, resultado, salida relevante, limitación y enlace al run.

## Línea base del sprint · 29 de noviembre de 2026 (Europe/Madrid)

El workflow del destino instaló el origen `c8dd85f496bb7e80588086eb42f842e67008c016` y Moodle `b6b90b5d19ece6023872a652a457d110ae032f6c` en dos runners Ubuntu 24.04. Datos sintéticos generados por los tests, sin proveedor IA configurado. Se verificó el SHA instalado de Moodle antes de ejecutar las comprobaciones. [Workflow exacto](https://github.com/cdiazbu/moodle-cdassessment360/blob/c6861e983f781afbab4d63e7ce18a3d732de031a/.github/workflows/audit-baseline.yml) · [Ejecución con los dos trabajos y sus logs](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46202287805)

| Core | PHP | BD | PHPUnit | Resultado |
|---|---|---|---|---|
| 4.5.16+ (20261124) | 8.3.37 | PostgreSQL 17.12 | 9.6.34 | 6 pruebas, 16 aserciones, correcto |
| 4.5.16+ (20261124) | 8.3.37 | MariaDB 10.11.20 | 9.6.34 | 6 pruebas, 16 aserciones, correcto |

En cada entorno pasaron los siguientes comandos del paso de comprobación:

```sh
node --check plugin/ui.js
ci/bin/moodle-plugin-ci phplint
ci/bin/moodle-plugin-ci phpcs --max-warnings 0
ci/bin/moodle-plugin-ci phpdoc
ci/bin/moodle-plugin-ci mustache
ci/bin/moodle-plugin-ci phpunit
```

Cuatro casos ejercitaron edición parcial, rechazo de puntuación duplicada, rechazo de una salida IA incompleta y decodificación con puntuación docente. Dos casos crearon una Tarea ficticia y comprobaron orden y puntos, definición lista y protección frente a repetir la publicación. Los tests del publicador usan usuario administrador. La suite no acredita todavía permisos de usuarios ordinarios, navegabilidad, backup/restore, migración ni evaluación o comparación 360. El origen también tiene [una ejecución previa en 4.5 y 5.3](https://github.com/cdiazbu/moodle-local_rubricaia/actions/runs/46172379307).

**Reproducción.** Desde la página de la ejecución se pueden relanzar todos los trabajos. El workflow recoge los parámetros exactos del instalador y las referencias auditadas. Las imágenes de las BD y las revisiones parche de PHP pueden avanzar si se repite. Antes de A05, dedicar la suite del nuevo componente a sus propios casos. Mantener separada la línea base del origen.

**Matriz oficial de referencia.** Moodle 4.5 requiere PHP de 64 bits, mínimo 8.1, sodium y max_input_vars ≥ 5000. Admite PHP 8.3. Los mínimos de BD son PostgreSQL 13, MariaDB 10.6.7, MySQL/Aurora MySQL 8.0, SQL Server 2017 y Oracle 19c. La cobertura ejecutada se limita a las dos filas anteriores. [Requisitos oficiales de Moodle 4.5](https://moodledev.io/general/releases/4.5)

**Verificación local de entrega.** Se revisaron el inventario y el diff, rutas de enlaces Markdown, patrones habituales de claves, configuración privada y correo en los archivos de destino. Se comprobó la sintaxis de ui.js con Node y el estado limpio del clon del origen. Los controles de formato y de enlaces se pueden repetir en una copia limpia. No se instalaron servicios locales.

## A05 · Evaluación docente manual · 29 de noviembre de 2026

La PR ejecutó el commit de código `7be7225fb946abe9d4c6001fb4dd58f86e005cdc` sobre Moodle 4.5.16+ (`b6b90b5d19ece6023872a652a457d110ae032f6c`), PHP 8.3.37 y PHPUnit 9.6.34, con datos ficticios y sin proveedor IA. [Ejecución de la PR](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46252468250)

| Entorno | PHPUnit | Behat en Chrome |
|---|---|---|
| PostgreSQL 17.12 | 5 pruebas y 20 aserciones correctas | 1 escenario y 19 pasos correctos |
| MariaDB 10.11.20 | 5 pruebas y 20 aserciones correctas | Se ejecuta en PostgreSQL |

En ambos entornos pasaron `ci/bin/moodle-plugin-ci phplint`, `phpcs --max-warnings 0`, `phpdoc`, `mustache` y `phpunit`. La comprobación de navegador usó `ci/bin/moodle-plugin-ci behat --profile chrome`. El comando de instalación y las referencias están en [el workflow](.github/workflows/moodle.yml).

- **T02 y T03.** Publicación de dos versiones, conservación de los niveles y descriptores históricos, reintento idéntico, prohibición de cierre para el alumno y separación entre actividades. Behat comprueba publicación de rúbrica, selección de estudiante, cierre, historial y vista de alumno.
- **Cobertura parcial de T01, T05, T06 y T10.** Instalación limpia en CI, duplicación sin usuarios, docente restringido en un curso que fuerza grupos separados, recorrido sin proveedor IA y borrado solicitado por el evaluador.
- **Pendientes.** Restauración con usuarios, traslado de rúbricas existentes, comprobación de exportación de todos los datos personales y revisión de accesibilidad con teclado y lector de pantalla. El libro de calificaciones se integra en A10.

La [primera ejecución con la suite ampliada](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46252246110) detectó formato PHP y dos fallos de aserción. Se ajustaron el formato, la representación de IDs entre motores y la configuración de la prueba de grupos. Los resultados de la tabla corresponden al código corregido.

## A06 · Autoevaluación y visibilidad · 29 de noviembre de 2026

El código `1c30044` pasó en Moodle 4.5.16+, PHP 8.3.37, PostgreSQL 17.12 y MariaDB 10.11.20. En ambos motores se ejecutaron `phplint`, `phpcs --max-warnings 0`, `phpdoc`, `mustache` y `phpunit` mediante Moodle Plugin CI. PHPUnit pasó ocho pruebas y 34 aserciones en cada BD. Chrome pasó un escenario y 33 pasos con `ci/bin/moodle-plugin-ci behat --profile chrome`. [CI del código](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46254778488)

Las pruebas cubren borrador privado, envío cerrado, reintento idéntico, rechazo de una edición desactualizada, separación entre estudiantes y acceso al informe antes y después de publicar la valoración docente. La publicación exige permisos docentes. El recorrido de Chrome inicia sesión con cuentas ficticias y vuelve a abrir el informe desde la actividad.

**Actualización real A05 a A06.** El workflow instaló el commit A05 `160dc1a` en un sitio de CI, creó una valoración sintética mediante DML y ejecutó `php moodle/admin/cli/upgrade.php --non-interactive` con el código A06. En ambas bases se conservó la selección original y el estado sin publicar, y se pudo insertar una autoevaluación para el mismo estudiante y versión. [Procedimiento](.github/workflows/moodle.yml)

La restauración con usuarios y la publicación al libro de calificaciones mantienen su alcance previsto en el backlog. Las primeras ejecuciones detectaron dos avisos de formato Moodle, corregidos antes de la validación final.

## A07 · Asignación manual de pares · 29 de noviembre de 2026

En Moodle 4.5.16+, PHP 8.3.37, PostgreSQL 17.12 y MariaDB 10.11.20, PHPUnit pasó diez pruebas y 46 aserciones por motor. Chrome completó dos escenarios y 53 pasos. La asignación se probó con reintentos, cambio de versión, visibilidad del revisor y del destinatario, borrado de datos personales, rechazo entre grupos separados y retirada de un miembro del grupo compartido. Los comandos reproducibles están en [el workflow](.github/workflows/moodle.yml). [CI del código](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46255814375)

El ensayo de upgrade desde A05 vuelve a comprobar que la valoración anterior conserva el nivel y sigue privada. Las primeras ejecuciones detectaron un error de formato en una aserción de privacidad. La corrección solo reformateó esa aserción. [Primera ejecución con 46 aserciones](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46255657907)

Pendientes en A07: envío de coevaluaciones, decisiones de moderación, trabajo grupal y contribuciones, autorización de archivos y validación de restauración con usuarios. La página de asignaciones no da acceso a entregas ni a informes de valoración.

## A07 · Envío y moderación de coevaluaciones · 29 de noviembre de 2026

El commit `4a50733` ejecutó PHP lint, Moodle PHPCS, PHPDoc, Mustache y PHPUnit en Moodle 4.5.16+, PHP 8.3.37, PostgreSQL 17.12 y MariaDB 10.11.20. Cada BD pasó 13 pruebas y 69 aserciones. Behat en Chrome pasó dos escenarios y 84 pasos. [CI del código](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46286172146)

La suite verifica la invisibilidad antes de publicar, la devolución motivada, el reenvío con conservación del original, la exclusión, el acceso por rol y la omisión de identidad en la vista del destinatario. Verifica el borrado de eventos del participante y la anonimización del moderador. El ensayo de copia con usuarios restauró el envío y su decisión en otro curso, conservó al revisor y mantuvo anonimizado al moderador. Las pruebas usan datos ficticios. La prueba de actualización del workflow conserva la evaluación docente de A05.

La primera ejecución en MariaDB detectó un alias de columna incorrecto en la subconsulta de borrado. Se corrigió para la interfaz DML común y se repitió la matriz. [Ejecución inicial](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46285834327)

Quedan pendientes el trabajo cooperativo, la autorización de archivos y el ensayo de restauración de esos futuros tipos de datos. La vista del destinatario oculta nombres, fechas e identificadores, pero en grupos pequeños el alumnado podría deducir quién evaluó por el contexto.

## A07 · Contribución individual al equipo · 30 de noviembre de 2026

La suite de A07 comprueba que una pareja puede tener ambas asignaciones, que la valoración intragrupal requiere pertenencia compartida y que una restauración conserva el tipo de valoración. Behat recorre el envío, la devolución y la publicación de una contribución.

El commit `9d776d6` pasó PHP lint, PHPCS sin avisos, PHPDoc, Mustache y PHPUnit en PostgreSQL y MariaDB (14 pruebas, 76 aserciones por motor). Chrome completó 2 escenarios y 88 pasos en PostgreSQL. En ambos motores, la actualización por CLI conservó una evaluación docente de A05 y una asignación ordinaria de A07, y permitió añadir una contribución para la misma pareja. [Registro de GitHub Actions](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46464383221)

## A07 · Producto colectivo y evidencia

PHPUnit comprueba la coexistencia con una valoración individual, los cambios de grupo, el archivo canónico, la exportación y el borrado por privacidad, y la restauración en otro curso con remapeo de grupo. Behat usa dos grupos ficticios y solicita la misma URL de Moodle con las sesiones del docente, de un integrante y de un alumno externo. Comprueba el estado HTTP, el nombre de descarga y los bytes publicados.

En el commit `a1dcf8c`, Moodle 4.5 y PHP 8.3 pasaron 16 pruebas PHPUnit y 97 aserciones por motor (PostgreSQL y MariaDB). Chrome completó 3 escenarios y 120 pasos. El mismo enlace devolvió HTTP 200 al docente y al integrante tras la publicación, y HTTP 404 al integrante antes de publicar y al otro equipo tras publicar. También pasaron sintaxis, PHPCS, PHPDoc, Mustache y actualización por CLI. La primera ejecución detectó que faltaba la etiqueta de carga de archivo en el escenario de Behat y una anotación en PHP. [Ejecución verificada](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46485366331)

## A08 · Propuestas ficticias de IA

La suite ai_proposals_test usa un proveedor en memoria y el caso del puente. Comprueba desactivación de sitio y actividad, errores, límites, referencias y citas inválidas, abstenciones, aislamiento entre docentes, reintentos y las tres decisiones independientes por criterio. La prueba de Chrome abre una propuesta ficticia por la interfaz habitual, edita el nivel y comprueba la conservación del original. No se utilizan claves de proveedores externos.

El commit `55c80e6` pasó en Moodle 4.5 con PHP 8.3 las 21 pruebas PHPUnit y 142 aserciones en cada motor, PostgreSQL y MariaDB. Chrome completó cuatro escenarios y 138 pasos. También pasaron la actualización desde A05 y A07, la sintaxis PHP, PHPCS, PHPDoc y Mustache. [Matriz de la PR #19](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46489597640)

La prueba del adaptador usó el gestor nativo de Moodle y simuló la respuesta del proveedor. Verificó la disponibilidad de la acción, la aceptación de la política y el registro de uso. La restauración conservó la propuesta y la decisión docente con la IA desactivada en el destino. Las pruebas usaron el caso ficticio del puente y no realizaron llamadas a un proveedor externo.

## A09 · Comparador por criterio

PHPUnit cubre dos versiones con un criterio del mismo nombre, borradores, ceros, publicación docente, aislamiento entre estudiantes y grupos, y coevaluaciones publicadas, excluidas y devueltas. Dos revisiones ordinarias de niveles 0 y 1 dan una media de 0,50. Frente a un nivel docente 2, el rango es 1,50. La contribución al equipo no interviene en ese cálculo. Behat recorre los enlaces del docente y del estudiante y la tabla del caso ficticio de A08 en Chrome.

El commit e20b300 pasó 24 pruebas PHPUnit y 168 aserciones en cada motor (PostgreSQL y MariaDB, Moodle 4.5 y PHP 8.3). Chrome pasó cuatro escenarios y 151 pasos, incluidos los descriptores desplegables y la comparación privada de IA. La actualización por CLI también pasó. PHPCS detectó una línea de 136 caracteres en la vista de IA. La corrección divide esa expresión en dos líneas. [Ejecución inicial](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46617633282) · [Comprobaciones finales de la PR #20](https://github.com/cdiazbu/moodle-cdassessment360/pull/20/checks)

## A10 · Reevaluación, notas y conservación

La matriz de Moodle 4.5 ejecuta PHPUnit con PostgreSQL y MariaDB. El caso test_round_grade_and_privacy comprueba reintentos, nota cero, bloqueo de actividad y de participante, sobrescritura manual, exportación y supresión del emisor. Los casos de copia y restauración cubren rondas con y sin usuarios. El escenario de Chrome recorre la publicación docente, el envío al libro y la apertura de la segunda ronda. La actualización desde A05 y A07 comprueba que las notas históricas permanecen sin emitir.

En la [primera ejecución](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46633220945) Chrome completó cuatro escenarios y 163 pasos. La prueba de duplicación se corrigió para admitir las filas vacías que Moodle crea en el libro del curso y exigir que ninguna contenga nota bruta, nota final o comentario. En PostgreSQL se aisló la prueba que provoca reversiones intencionadas por bloqueo de nota. También se corrigió el formato de llamadas indicado por PHPCS.

En el commit afba6fa, MariaDB completó 25 pruebas y 204 aserciones. Se comprobó además la eliminación de las notas e historial mediante el proveedor de privacidad de Moodle y que una resincronización posterior no los recrea. Comandos de la matriz: moodle-plugin-ci phplint, phpcs, phpdoc, mustache, phpunit y behat con el perfil chrome, además de admin/cli/upgrade.php. [Resultados por paso](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46633968823) · [Comprobaciones del último commit de la PR](https://github.com/cdiazbu/moodle-cdassessment360/pull/21/checks)

## A11 · Verificación de la candidata

La [guía reproducible](docs/CANDIDATA.md) describe la matriz, el paquete de prueba, los permisos, la restauración y el recorrido de teclado con lector de pantalla. El workflow conserva por separado el ZIP instalable y la evidencia del comparador.

La primera matriz de la [PR #22](https://github.com/cdiazbu/moodle-cdassessment360/pull/22) verificó en MariaDB 25 pruebas y 204 aserciones, ambas instalaciones, los dos esquemas XMLDB, la conservación de la rúbrica nativa y la emisión de 50/100. En Chrome pasó la navegación Tab y Enter. La sesión inicial de Orca no anunció el foco en el escritorio virtual y el trabajo de PostgreSQL falló. Se añadió un gestor de ventanas y se sincronizó el inicio con el lector. El ensayo exige su salida hablada antes de darlo por válido. [Primera matriz](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46636958395)

La matriz del commit c17c6d5 verificó Moodle 4.5.16+ (build 20261124) con PHP 8.3. En PostgreSQL 17 y MariaDB 10.11 pasaron las instalaciones limpias del ZIP, las actualizaciones desde A05 pasando por A07, la comparación de esquemas y 25 pruebas PHPUnit con 204 aserciones por motor. Tras actualizar, la rúbrica nativa de Tarea y la nota 75 conservaron su huella. La actividad emitió 50/100 tanto en limpio como después de la migración. También pasaron las pruebas de aislamiento, descarga y restauración con y sin usuarios. [PostgreSQL](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46676078358/job/142744163030) · [MariaDB](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46676078358/job/142744163652)

Chrome pasó cuatro escenarios y 167 pasos. En la tabla del alumno ficticio, Orca 46.1 con Chrome 158.0.8127.36 anunció «Level descriptors for Argument toggle button collapsed.» al recibir el foco y «expanded» al abrir los descriptores con Enter. El archivo comprimido de ensayo contenía 43 archivos contrastados con Git. [Transcripción y captura](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46676078358/artifacts/15504810046) · [Comprobaciones del último commit de la PR #22](https://github.com/cdiazbu/moodle-cdassessment360/pull/22/checks)

Una ejecución paralela recibió un HTTP 503 al descargar dos paquetes del sistema de voz. La instalación de dependencias del runner admite reintentos. La guía y los avisos de procedencia del ZIP enlazan con la documentación publicada en GitHub.

## Diseñador y Tarea vinculada

La suite incluye generación mediante Moodle con transporte simulado, edición y publicación independiente, respuesta inválida, IA desactivada, visibilidad y pertenencia de las tareas al curso. El ZIP incorpora el monologo de Moodle y los estilos de la actividad.

La candidata del piloto verifica el extracto por asignación, su restauración con usuarios, los cambios antes y después del envío, los enlaces por rol y la columna del libro. El trabajo manual del workflow permite repetir tres generaciones reales con Qwen2.5 en el runner; la prueba con tres docentes se registra aparte en [PILOTO](docs/PILOTO.md).

En la [prueba de la candidata 5e395ee](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46741742022/job/142980473439), MariaDB completó 27 pruebas y 224 aserciones, instalación limpia y actualización desde 2026120102 con nota 50/100. El primer arranque del ensayo de inferencia devolvió una conexión reiniciada mientras el contenedor inicializaba el servidor. El ensayo espera ahora la respuesta del servicio antes de descargar el modelo.

El [primer ensayo completo con Qwen2.5](https://github.com/cdiazbu/moodle-cdassessment360/actions/runs/46745614653/job/142994381225) produjo tres borradores con tres criterios y niveles. El del puente mezcló inglés y chino. La nueva prueba usa tres consignas en español y generación determinista. Se pide evidencia observable en el idioma de Moodle y se prueba el rechazo de descriptores escritos enteramente en caracteres chinos o japoneses en una rúbrica española o inglesa con consigna monolingüe. La revisión docente sigue siendo necesaria para detectar vocabulario vago y otros cambios de idioma.
El rediseño reutiliza los escenarios de navegación por teclado, lector de pantalla y capturas del espacio docente, el extracto y la nota. La promoción a main también ejecuta la matriz Moodle 4.5 en ambos motores.
