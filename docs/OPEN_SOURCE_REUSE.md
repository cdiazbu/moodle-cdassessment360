# Protocolo de búsqueda y reutilización abierta

Antes de implementar una función relevante, buscar en Moodle core 4.5, Moodle Marketplace y GitHub. Revisar 3–5 candidatos pertinentes cuando existan; usar `gh search repos` por función y `gh repo view OWNER/REPO --json nameWithOwner,stargazerCount,forkCount,pushedAt,isArchived,licenseInfo,url` para metadatos. Examinar releases, issues, workflows, tests y código real; guardar fecha, SHA y evidencia. Los datos no verificables no reciben puntuación por defecto. No confundir estrellas con calidad.

## Filtros obligatorios
Licencia compatible con distribución GPL del plugin; comprobar archivo LICENSE y encabezados de los archivos concretos. Sin permiso claro, no copiar ni incorporar. Excluir dependencias inseguras/no mantenibles, secretos, scripts no revisados, código que modifica core, o que no pueda adaptarse a los permisos y APIs. Una referencia de diseño no obliga a instalar dependencia.

## Puntuación (0–100)
Cada dimensión se valora 0–5 con evidencia: 0 no verificado/inadecuado, 1 muy débil, 2 insuficiente, 3 aceptable, 4 bueno, 5 excelente. Multiplicar por peso/5. Compatibilidad e integración Moodle 25; calidad técnica, seguridad y privacidad 25; mantenimiento 20; pruebas/documentación 15; relevancia 10; adopción y comunidad 5. ≥85 muy buena, 70–84 buena, 50–69 revisión especial, <50 descartar reutilización directa. Preferir ≥70, sin omitir filtros. Si ningún candidato los supera, usar APIs nativas o implementar lo mínimo. No usar umbral absoluto de estrellas: Moodle es especializado.

## Candidatos semilla (sin puntuación ni aprobación todavía)
- https://github.com/moodle/moodle — rama MOODLE_405_STABLE: Taller, rúbricas, calificaciones y APIs; referencia primaria.
- https://github.com/junpataleta/moodle-mod_threesixo — feedback 360, asignaciones, anonimato, publicación y CI.
- https://github.com/amandadoughty/moodle-mod_peerwork — contribuciones y evaluación grupal; confirmar repositorio/versión actual con Marketplace https://marketplace.moodle.com/plugins/mod_peerwork.
- https://github.com/brickfield/moodle-gradereport_rubrics — informes y exportaciones; declara Moodle 4.5 entre versiones soportadas.
- https://github.com/catalyst/moodle-gradingform_rubrix — extensión de criterios y penalizaciones.
- https://github.com/ucl-isd/moodle-mod_coursework — flujos de corrección.
- https://github.com/BM373/moodle-mod_videoassessment — perspectivas de evaluación.
- https://github.com/moodlehq/moodle-plugin-ci — calidad y pruebas.

Referencias oficiales: https://moodledev.io/docs/4.5/apis ; https://moodledev.io/docs/4.5/apis/subsystems/ai ; https://moodledev.io/general/community/plugincontribution/checklist ; https://moodledev.io/general/license .

## Registro por candidato
Función | repositorio/URL | fecha | SHA/tag | licencia y evidencia | estrellas/forks/adopción | compatibilidad | seguridad | mantenimiento | tests | relevancia | total | decisión y justificación. Registrar reutilización real en THIRD_PARTY.md con rutas, copyright, licencia, modificaciones y tests. Conservar atribuciones y avisos, documentar cambios en readme_moodle.txt cuando proceda. No importar código hasta verificarlo.

La primera evaluación con SHA, evidencias, puntuaciones y decisiones está en [la matriz del sprint](REUSE_AUDIT.md).
