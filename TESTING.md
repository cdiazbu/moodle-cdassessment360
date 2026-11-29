# Plan y registro de pruebas

Los criterios T01–T12 corresponden al producto 360. Continúan pendientes hasta disponer de un módulo instalable. La línea base de Rubric AI se registra debajo.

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
