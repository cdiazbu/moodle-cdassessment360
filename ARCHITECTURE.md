# Arquitectura — provisional

Estado: pendiente de auditoría. No fijar componente, esquema ni dependencia con Rubric AI antes de ADR-0001. Alternativas: núcleo local, actividad propia mod_, integración mediante API/plugintype nativo; comparar migración, gradebook, permisos, backup/restore y experiencia docente. El repositorio nuevo no obliga a cambiar el componente Moodle.

Capas propuestas: dominio de rúbricas/versiones/evaluaciones; servicios de asignación, comparación y moderación; integraciones Moodle; adaptador IA opcional; presentación accesible. Modelo conceptual: instrumento, versión inmutable, criterio/nivel/peso, proceso/ronda/sujeto, asignación, evaluación por criterio, evidencia, propuesta IA separada, decisión/feedback/publicación. Definir invariantes y transiciones en ADR antes de implementar. Ausencias no equivalen a cero; comparar versiones compatibles. IA no escribe notas oficiales. Ver documento maestro, §§8–9.
