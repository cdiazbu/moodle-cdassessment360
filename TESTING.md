# Plan y registro de pruebas

Estado inicial: no se ha ejecutado ninguna prueba del plugin. No hay código instalable en este paquete.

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
