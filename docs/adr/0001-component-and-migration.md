# ADR-0001 · Componente Moodle y continuidad con Rubric AI

**Aprobado por el propietario el 29 de noviembre de 2026.**

Se adopta una actividad `mod_cdassessment360` instalable en `mod/cdassessment360`, con un solo paquete y dependencia de Moodle core. La búsqueda pública por el identificador no mostró coincidencias en Moodle Marketplace. La actividad necesita contexto propio, participación en grupos, rondas, calificación docente opcional y restauración en otro curso. Una rúbrica de Tarea ya publicada existe en core y puede leerse sin cargar clases de Rubric AI. [Inventario del origen](../AUDIT.md) · [Evaluación de alternativas externas](../REUSE_AUDIT.md)

| Alternativa | Ventaja | Coste y decisión propuesta |
|---|---|---|
| Evolucionar `local_rubricaia` con el mismo identificador | Actualización directa de instalaciones existentes y diseñador disponible. | Sustituiría el paquete de los centros. Habría que construir participantes, contexto por proceso, notas y copias fuera de una actividad. Mantener la línea independiente. |
| Nuevo plugin local | Coexistencia y posible panel de curso. | Las actividades presenciales independientes y sus copias exigirían infraestructura adicional. Postergar ese panel. |
| Añadir un gradingform a Tarea o una estrategia de Taller | Reutiliza la experiencia docente, instancias de rúbrica o asignación de pares en sus contextos. | Cada extensión pertenece a una actividad y modelo de calificación determinados. Taller posee envíos, asignaciones y dos ítems de nota. No cubre por sí solo una misma ronda para las cuatro perspectivas ni el proceso presencial ajeno a un Taller. Usar sus APIs en integraciones justificadas. |
| Actividad propia con lectura de rúbrica nativa | Un cm para permisos, grupos, visibilidad y backup. Puede coexistir con Tarea, Taller y Rubric AI. | Requiere mantener snapshots, flujos, Privacy API y restauración. Limitar A05 a un recorrido manual. Elegida. |

## Migración opcional a nivel de instrumento

1. **Instalación paralela.** Las tablas del nuevo módulo se crean vacías. No hay renombre del componente, sustitución de la carpeta local ni upgrade cruzado. Los centros pueden seguir usando su diseñador. El origen carece de tablas propias que deban convertirse.
2. **Selección por el docente.** Elegir una Tarea visible del curso y la nueva actividad destino. Comprobar las capacidades en ambos contextos. Obtener la definición de rúbrica lista mediante el gestor de calificación avanzada. Mostrar título, criterios, orden, niveles, formato y puntuaciones. Si falta la definición, es de otro método, contiene material con permisos que no se puede conservar o una escala sin representación fiel, explicar el motivo y dejar el destino intacto.
3. **Importación repetible.** Confirmación con sesskey. Conservar versión del formato, origen contextual y huella del contenido normalizado. Importar descriptores, orden y puntos exactos, incluidas puntuaciones decimales admitidas. Derivar pesos solo cuando la regla de cálculo sea equivalente. Verificar opciones nativas de cálculo, incluidos mínimos, antes de ofrecer equivalencia. En Tarea no hay un campo fiable que distinga rúbricas creadas por el diseñador de otras rúbricas nativas.
4. **Escritura y concurrencia.** Dentro de una transacción, crear versión, criterios y niveles y el mapa de IDs. Clave única por actividad destino, definición de origen y huella. Un reintento devuelve la versión previa. Un cambio en Tarea abre una nueva versión con confirmación. Mantener una instantánea autosuficiente aunque más adelante desaparezca el origen.
5. **Historia, restauración y reversión.** Las sesiones, aceptaciones IA, envíos, notas, valoraciones nativas y archivos permanecen bajo su propietario Moodle. No inferir perspectivas de notas previas. La restauración reasigna IDs de curso, cm, sujetos, criterios y niveles. Una referencia ausente queda desvinculada. Conservar el snapshot y verificar la política de datos de usuario en el backup. Ante fallo del importador, hacer rollback completo. Una importación sin uso podrá descartarse explícitamente. Con evaluaciones cerradas, archivar la versión y conservar sus vínculos. En un ensayo de reversión, deshabilitar 360 y comprobar que Tarea mantiene la rúbrica y las notas.

## Pruebas que condicionan la adopción

Comparar antes y después en datos sintéticos: instalación nueva con y sin Rubric AI, tarea sin rúbrica, rúbrica lista, tarea con notas cerradas, importación repetida y simultánea, fallo entre inserciones, cambios posteriores y restauración entre cursos con/sin usuarios. Comparar contenido y puntuaciones por criterio y comprobar que la lectura/importación no modifica las tablas de origen ni las notas. Un sitio con otro build necesita inspección previa. La ejecución de PHPUnit del origen no ensaya esta migración.

A05 incorpora la base manual del componente. La importación desde Tarea sigue el plan anterior y tendrá su propio ensayo de migración antes de quedar disponible.

La actividad admite ahora un vínculo opcional a una Tarea visible del curso. Los alumnos abren la consigna y entregan allí. 360 conserva sus versiones y calificaciones independientes. Una restauración con ambos módulos remapea la relación al nuevo curso; al restaurar solo 360 queda sin asociar. El diseñador genera un borrador de tres niveles para revisión previa a la publicación en 360.
