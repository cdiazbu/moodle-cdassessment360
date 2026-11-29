# CD Assessment 360 AI

Proyecto libre para evaluar con una rúbrica común desde las perspectivas del estudiante, sus compañeros y el docente. Las propuestas de IA serán opcionales y revisables.

**Estado a 29 de noviembre de 2026.** Sprint de auditoría en revisión. La documentación inicial está en `main` y `develop`. Se ha validado una línea base de CD Rubric AI en Moodle 4.5.16+ con dos bases de datos. CD Assessment 360 AI todavía carece de versión instalable. [Pruebas](TESTING.md) · [Backlog](BACKLOG.md)

- [Auditoría de CD Rubric AI 1.1.1](docs/AUDIT.md) y [matriz de reutilización](docs/REUSE_AUDIT.md).
- [Arquitectura y plan de implementación](ARCHITECTURE.md), [ADR y estrategia de migración](docs/adr/0001-component-and-migration.md) y [roadmap](ROADMAP.md).
- [Documento maestro](docs/CD_Assessment_360_AI_Traspaso.md), [reglas del repositorio](AGENTS.md) y [guía para Codex](CODEX_START.md).
- [Procedimiento de reutilización](docs/OPEN_SOURCE_REUSE.md), [procedencia](docs/THIRD_PARTY.md) y [seguridad](SECURITY.md).

Licencia de las aportaciones propias: GPL-3.0-or-later. [Licencia](LICENSE)

## Primera evaluación manual

En un Moodle 4.5 de pruebas, instalar el árbol del plugin en `mod/cdassessment360` y completar la instalación desde la administración de Moodle. Abrir un curso con docentes y estudiantes ficticios y añadir una actividad CD Assessment 360 AI.

1. Como profesor editor, abrir **Editar rúbrica**, completar de uno a seis criterios con tres descriptores por criterio y publicar la primera versión.
2. Seleccionar un estudiante, elegir un nivel por criterio y pulsar **Cerrar evaluación docente**.
3. Consultar el historial del estudiante desde la actividad. Editar la rúbrica crea una nueva versión. El historial conserva los descriptores exactos de cada valoración.
4. Como estudiante, abrir la actividad para ver su página inicial. La publicación al estudiante y la publicación de notas en el libro se abordan en A06 y A10.

La valoración manual guarda niveles y autoría docente dentro de la actividad. El flujo funciona sin proveedor de IA. La importación de rúbricas nativas de Tarea queda pendiente del ensayo previsto en el ADR.
