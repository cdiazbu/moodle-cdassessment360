# CD Assessment 360 AI

Proyecto libre para evaluar con una rúbrica común desde las perspectivas del estudiante, sus compañeros y el docente. Las propuestas de IA serán opcionales y revisables.

**Candidata de desarrollo para Moodle 4.5.** Incluye evaluación docente, autoevaluación, coevaluación, evaluación cooperativa, propuestas de IA sobre un caso ficticio, comparación por criterio, reevaluación y publicación docente de notas. El paquete instalable de ensayo y sus comprobaciones se describen en la [guía de verificación](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/docs/CANDIDATA.md). [Pruebas](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/TESTING.md) · [Backlog](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/BACKLOG.md)

- [Auditoría de CD Rubric AI 1.1.1](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/docs/AUDIT.md) y [matriz de reutilización](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/docs/REUSE_AUDIT.md).
- [Arquitectura y plan de implementación](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/ARCHITECTURE.md), [ADR y estrategia de migración](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/docs/adr/0001-component-and-migration.md) y [roadmap](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/ROADMAP.md).
- [Documento maestro](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/docs/CD_Assessment_360_AI_Traspaso.md), [reglas del repositorio](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/AGENTS.md) y [guía para Codex](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/CODEX_START.md).
- [Procedimiento de reutilización](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/docs/OPEN_SOURCE_REUSE.md), [procedencia](docs/THIRD_PARTY.md) y [seguridad](https://github.com/cdiazbu/moodle-cdassessment360/blob/develop/SECURITY.md).

Licencia de las aportaciones propias: GPL-3.0-or-later. [Licencia](LICENSE)

## Vincular una Tarea y preparar la rúbrica

Crea una Tarea de Moodle con la consigna y las entregas. En los ajustes de CD Assessment 360 AI, selecciona **Tarea vinculada** o deja **Actividad independiente** para una exposición presencial. Quien tenga acceso a la Tarea podrá abrirla desde la cabecera de 360. La publicación de la nota de 360 sigue dirigida a su propia columna. Si está instalado CD Rubric AI, el docente con permisos en Tarea también puede abrir su diseñador nativo desde **Editar rúbrica**.

Con la IA habilitada en sitio y actividad, abre **Editar rúbrica**, escribe una consigna ficticia y elige de uno a seis criterios. **Generar rúbrica con IA** prepara un borrador de tres niveles por criterio en el idioma de Moodle. El docente puede corregirlo, descartarlo o pulsar **Publicar versión de la rúbrica**. Solo se envían la consigna confirmada, el idioma y el número de criterios. El borrador pendiente se conserva en la sesión docente. El diseñador permite tres solicitudes por actividad y sesión en una hora. **Propuestas de IA** sigue siendo el ensayo independiente del puente.

## Primera evaluación manual

En un Moodle 4.5 de pruebas, instalar el árbol del plugin en `mod/cdassessment360` y completar la instalación desde la administración de Moodle. Abrir un curso con docentes y estudiantes ficticios y añadir una actividad CD Assessment 360 AI.

1. Como profesor editor, abrir **Editar rúbrica**, completar de uno a seis criterios con tres descriptores por criterio y publicar la primera versión.
2. Seleccionar un estudiante, elegir un nivel por criterio y pulsar **Cerrar evaluación docente**.
3. Consultar el historial del estudiante desde la actividad. Editar la rúbrica crea una nueva versión. El historial conserva los descriptores exactos de cada valoración.
4. Como estudiante, guardar un borrador o enviar la autoevaluación. El envío cierra la edición y ofrece un historial propio.
5. Como docente, abrir el historial del estudiante y pulsar **Publicar evaluación docente** para que la vea el destinatario. Para registrar la nota oficial, revisar la vista previa y pulsar **Enviar nota al libro de calificaciones**. Cada criterio pesa lo mismo y la nota docente se expresa sobre 100. **Abrir la siguiente ronda** permite reevaluar a todo el grupo con los mismos descriptores y consultar los resultados anteriores.

La valoración manual guarda niveles y autoría docente dentro de la actividad. El flujo funciona sin proveedor de IA. La importación de rúbricas nativas de Tarea queda pendiente del ensayo previsto en el ADR.

## Coevaluación individual

Publicar una rúbrica y abrir **Asignaciones de coevaluación**. Como docente, elegir un revisor y un destinatario. El revisor abre su asignación y envía un nivel por criterio. En **Detalles de coevaluación**, el docente puede publicar, devolver con motivo o excluir. El destinatario consulta solo las coevaluaciones publicadas. El historial docente conserva los envíos y las decisiones.

En **Objeto de la coevaluación**, elige **Contribución individual al equipo** para valorar cómo ha participado un compañero. Ambos deben compartir un grupo del agrupamiento de la actividad. La misma pareja puede valorar también el trabajo individual con un envío y una decisión docente independientes.

## Producto colectivo

En **Productos colectivos**, el docente elige el grupo y un nivel por criterio, adjunta un extracto del producto en texto plano UTF-8 (hasta 64 KiB) y confirma que ha retirado los datos identificativos. **Valorar producto colectivo** conserva esa versión para el equipo. **Publicar resultado del equipo** habilita el resultado y la descarga para sus integrantes actuales. Una nueva versión de la rúbrica permite una nueva valoración.

El archivo se descarga como `evidence.txt`. Su contenido lo revisa el docente: el módulo descarta el nombre y los metadatos originales, pero una firma escrita en el texto seguiría siendo legible. Al cambiar de grupo se pierde el acceso en Moodle al historial anterior y se adquiere el del nuevo equipo. Los archivos ya descargados permanecen en el dispositivo.

## Propuestas de IA en el sitio de pruebas

Activa **Habilitar diseño de rúbricas y propuestas de IA con material ficticio** en los ajustes del módulo y en la actividad. Publica una rúbrica ficticia y, como docente, abre **Propuestas de IA**. Comprueba los descriptores y las dos observaciones del ensayo de un puente de papel antes de solicitar una propuesta. Moodle necesita un proveedor de generación de texto habilitado y la aceptación de su política de IA por el docente.

Cada criterio muestra el nivel sugerido o la abstención, la justificación, una limitación y, cuando hay nivel, una cita literal con su referencia. El docente puede aceptar, elegir otro nivel o descartar. Una decisión cerrada permanece junto a la propuesta original en el historial privado. La generación y la revisión funcionan independientemente de las valoraciones humanas y del libro de calificaciones.

## Comparar perspectivas

Como docente, selecciona un estudiante y pulsa **Abrir evaluación** y **Comparar perspectivas**. Cada estudiante dispone del mismo enlace para su propio trabajo. Cada tabla corresponde a una versión de la rúbrica y a una ronda de evaluación. Una celda pendiente indica que todavía no hay una valoración visible. Un nivel 0 sí cuenta.

Por criterio se muestran la autoevaluación enviada, la media y el número de coevaluaciones publicadas y el nivel docente. La diferencia entre las perspectivas disponibles ayuda a comentar los descriptores con ejemplos. La contribución al equipo tiene su propia columna. En **Propuestas de IA**, el docente puede desplegar la comparación entre la sugerencia y su revisión del caso ficticio del puente.

## Primera sesión del piloto

Busca **Próximos pasos** al abrir 360. En una coevaluación a distancia, selecciona el fragmento del trabajo que el revisor necesita y pégalo en **Extracto del trabajo para revisar** al asignar la pareja. El alumno lo leerá junto a los criterios. Antes del primer envío puedes corregir el texto repitiendo la asignación con la misma pareja y el mismo objeto. Para una observación presencial puedes dejarlo en blanco. La nota publicada muestra su columna de destino antes del envío al libro.

[Prueba de primera sesión y tres consignas ficticias](docs/PILOTO.md).
