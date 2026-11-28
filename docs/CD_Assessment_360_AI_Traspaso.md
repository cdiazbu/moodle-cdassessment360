# CD Assessment 360 AI
## Documento maestro de traspaso · Definición de producto y plan de publicación
**Fecha:** 28 de noviembre de 2026 · **Estado:** propuesta de producto, pendiente de auditoría técnica.

**Posicionamiento:** AI-assisted Self, Peer and Teacher Assessment for Moodle.

**Lema propuesto:** Different perspectives. Better feedback. Better learning.

**Principio de distribución:** Free · Open Source · AI Optional.

### 1. Contexto y decisiones de partida
- El usuario desea publicar primero un producto centrado fundamentalmente en distintos modos de evaluación asistidos por IA, antes de desarrollar CD Assessment Studio en toda su extensión.
- CD Rubric AI es el proyecto de origen, orientado al diseño de rúbricas. En la conversación se mencionaron la versión 1.1.1 y el componente `local_rubricaia`; son datos de partida que deben verificarse en el repositorio. No se ha comprobado el código, la versión instalada ni el estado de publicación.
- CD Assessment 360 AI es el nombre de trabajo propuesto para el producto intermedio. El usuario ha adoptado este nombre para identificar el proyecto en el traspaso; no se ha verificado su disponibilidad ni se ha aprobado un identificador técnico definitivo.
- La distribución gratuita es una decisión expresada por el usuario. Se propone software abierto, sin suscripción obligatoria, con proveedores de IA opcionales configurados por cada centro. Los servicios externos pueden tener costes.
- Se preservará la continuidad con la familia CD Educational Tools, sin establecer dependencias con CD Exam Focus o CD Live Exam Control.

### 2. Misión y propuesta de valor
Facilitar en Moodle el diseño, la realización, la comparación y la mejora de evaluaciones desde diferentes perspectivas mediante una rúbrica común y asistencia de inteligencia artificial configurable. La evaluación debe producir retroalimentación útil, no limitarse a generar una nota.

Objetivos: reducir la carga docente; implicar al alumnado en su aprendizaje; facilitar evaluación presencial y digital; aportar evidencias trazables; contrastar perspectivas; detectar discrepancias; generar planes de mejora; conservar el control humano; funcionar sin IA cuando no esté disponible.

El producto no pretende sustituir el libro de calificaciones, el Taller de Moodle ni las rúbricas nativas. Debe aprovechar sus posibilidades antes de duplicarlas y aportar una experiencia de evaluación multidimensional más directa, transparente y fácil de utilizar.

**Alcance del traspaso:** este documento recoge acuerdos y propuestas de la conversación, no funcionalidades certificadas como existentes. Las especificaciones adicionales se identifican como recomendaciones para el desarrollo.

<!-- PAGE -->
## 3. Perspectivas y modalidades de evaluación
Las cuatro perspectivas comparten criterios y niveles comparables, pero mantienen su autoría y resultados separados. La evaluación cooperativa es una modalidad organizativa que puede combinar las tres perspectivas humanas; la IA no es un evaluador institucional autónomo.

| Perspectiva | Responsable | Asistencia de IA propuesta |
|---|---|---|
| Autoevaluación | El propio estudiante | Comprensión de criterios, reflexión y preguntas orientadoras. |
| Coevaluación | Compañeros asignados | Redacción constructiva y síntesis de comentarios. |
| Heteroevaluación | Docente u otro evaluador autorizado | Propuestas de niveles, evidencias y feedback. |
| Propuesta independiente de IA | Modelo configurado | Análisis de entregas y valoración provisional justificada. |

### 3.1 Autoevaluación guiada
- Selección de nivel por criterio, justificación y evidencias; reflexión sobre fortalezas, errores y próximos pasos. Posibilidad de autoevaluación previa a la entrega definitiva, cuando la actividad lo permita.
- Descriptores comprensibles, ejemplos y adaptación lingüística sin alterar el criterio evaluado. La IA orienta con preguntas, sin resolver el trabajo ni sugerir una nota que el alumno deba copiar.
- Comparación con las otras perspectivas una vez publicadas; histórico y reevaluación tras mejorar. Se recomienda ocultar resultados ajenos hasta cerrar la valoración inicial para reducir anclaje.

### 3.2 Coevaluación inteligente
- Asignación manual o automática; múltiples evaluadores por trabajo; selección por grupos y agrupamientos; evaluación entre grupos, intragrupal o individual; anonimato configurable según contexto y permisos.
- Valoración por criterios, comentarios constructivos y justificación obligatoria configurable. Moderación docente, posibilidad de excluir o devolver valoraciones justificadamente y revisión de discrepancias.
- Calibración opcional mediante trabajos de ejemplo y referencia docente. La IA puede ayudar a redactar comentarios o sintetizarlos, sin atribuirlos falsamente ni revelar identidades protegidas.

### 3.3 Heteroevaluación y evaluación cooperativa
- Evaluación manual, rápida y matricial; interfaz para tablet y actividades en directo; banco de comentarios; evidencias por criterio; evaluación múltiple docente o por tribunal autorizado.
- Posible evaluación por lotes de niveles o comentarios, con confirmación y registro de cambios. Diferenciar trabajo grupal y contribución individual: participación, responsabilidad, colaboración y cumplimiento de tareas.
- Las valoraciones de compañeros son información complementaria, no prueba concluyente del desempeño individual. Las propuestas de IA se conservan separadas de la decisión docente.

<!-- PAGE -->
## 4. Catálogo funcional del producto
| Área | Capacidades propuestas |
|---|---|
| Diseñador inteligente | Crear, editar, duplicar, importar, exportar, adaptar, traducir y auditar rúbricas; aprovechar código de CD Rubric AI que se confirme reutilizable. |
| Motor de evaluación | Configurar modalidades, participantes, plazos, criterios, justificación y publicación; guardar borradores y enviar valoraciones. |
| Autoevaluación | Reflexión, evidencias, comparación y planes de mejora. |
| Coevaluación | Asignación, anonimato, moderación, evaluaciones múltiples y cooperativas. |
| Evaluación docente | Corrección manual, rápida, matricial, en directo y asistida por IA. |
| Análisis de trabajos | Extracción de evidencias verificables, propuestas por criterio y abstención si faltan datos. |
| Comparador 360 | Resultados por perspectiva, diferencias por criterio y visualización individual/grupal. |
| Feedback inteligente | Comentarios, síntesis, fortalezas, errores y recomendaciones accionables. |
| Mejora y reevaluación | Objetivos, acciones, evidencias de mejora y nuevas rondas. |
| Biblioteca | Rúbricas personales y compartidas dentro del centro, reutilización y versiones. |
| Administración IA | Proveedores, modelos, permisos, límites de consumo, trazabilidad y disponibilidad. |

### 4.1 Rúbricas y evidencias
Una rúbrica versionada define criterios, niveles, descriptores, puntuaciones y pesos. Puede vincularse a una actividad Moodle existente o a un proceso presencial independiente, dependiendo de la arquitectura validada. Cada evaluación debe referenciar la versión exacta utilizada. Una edición posterior no modifica retrospectivamente resultados ya cerrados.

Evidencias iniciales: observaciones, archivos ya entregados en Moodle, referencias a fragmentos o páginas y comentarios por criterio. Reutilizar archivos mediante APIs nativas cuando sea viable, evitando copias innecesarias. El portafolio multimedia longitudinal se reserva para Assessment Studio.

### 4.2 Auditor y biblioteca
El auditor debe señalar descriptores ambiguos, criterios redundantes, saltos entre niveles, falta de observabilidad y pesos incoherentes. Las recomendaciones se revisan por el docente; no se presenta una puntuación de calidad como medida científicamente validada. La biblioteca personal es prioritaria; compartir en el centro exige permisos, autoría y control de versiones.

<!-- PAGE -->
## 5. Inteligencia artificial: modos de intervención
El administrador habilita proveedores y funciones; el profesor elige el nivel de asistencia dentro de los límites autorizados. No disponer de IA no impide crear rúbricas manuales ni realizar evaluaciones humanas.

| Modo | Alcance |
|---|---|
| Manual | Sin llamadas a IA; diseño y evaluación humana. |
| Asistente de diseño | Generación, adaptación y revisión de rúbricas. |
| Asistente de feedback | Ayuda a redactar comentarios basados en evaluaciones humanas. |
| Evaluación asistida | Propone niveles de logro con evidencias para revisión docente. |
| Evaluación independiente | Genera una valoración separada para comparar con las humanas. |
| Evaluación integral | Combina diseño, análisis, feedback y plan de mejora, según permisos. |

### 5.1 Contrato de la evaluación asistida
Para cada criterio, la salida debería incluir identificador de criterio y nivel sugerido, justificación, referencia verificable a evidencia, limitaciones y estado de evidencia suficiente/insuficiente. Si no puede comprobar un criterio (por ejemplo, participación presencial a partir de un PDF), debe abstenerse en vez de inventar observaciones. No se requiere que el modelo produzca una probabilidad de confianza artificialmente precisa.

El docente puede aceptar, editar o rechazar cada propuesta y registrar la decisión. Una nueva ejecución no sobrescribe propuestas anteriores ni una evaluación docente validada. La propuesta de IA permanece identificada como tal incluso cuando se incorpora parcialmente al feedback final.

### 5.2 Integración, coste y robustez
- Auditar el mecanismo IA de CD Rubric AI. Valorar el subsistema nativo de IA de Moodle 4.5 en adelante y adaptadores compatibles; confirmar versiones, APIs y acciones disponibles antes de elegir.
- Configurar modelos autorizados, límites por centro/curso/usuario cuando proceda, longitud de entrada, estimación de consumo y registros sin datos innecesarios. Reutilizar resultados solo cuando coincidan versión, entrada, configuración y permisos.
- Proponer tareas en segundo plano para lotes grandes, cancelación, reintentos controlados, tratamiento de límites del proveedor y estado visible. Ante error, conservar el trabajo manual y no generar notas ficticias.
- Validar respuestas estructuradas del modelo; tratar documentos y comentarios como datos no fiables, no como instrucciones. Evitar que una entrega manipule la rúbrica, las herramientas o el acceso a información ajena.

### 5.3 Límites y privacidad
No publicar calificaciones de IA automáticamente ni considerar al modelo una referencia objetiva. Minimizar y seudonimizar datos cuando sea posible; evitar envíos externos sin autorización y garantías institucionales. Revisar tratamiento de datos de menores, retención y obligaciones regulatorias aplicables antes de habilitar análisis de entregas reales.

<!-- PAGE -->
## 6. Comparación, calificación y retroalimentación
La funcionalidad diferencial es el informe comparativo por criterio y perspectiva. Solo se comparan directamente criterios equivalentes, con escalas y versiones compatibles. No se imputan ceros por valoraciones ausentes: se muestran pendientes o no aplicables y se indica el número de evaluaciones válidas.

### 6.1 Ejemplo de informe 360°
Ejemplo ficticio de un proyecto científico con cinco criterios de igual peso, todos sobre 10. Los valores se corresponden con la media aritmética de cada columna.

| Criterio | Auto | Coev. | Docente | IA |
|---|---|---|---|---|
| Contenido | 10 | 9 | 8 | 8 |
| Metodología | 9 | 7 | 5 | 6 |
| Análisis | 9 | 8 | 7 | 8 |
| Presentación | 8 | 8 | 8 | 8 |
| Conclusiones | 8 | 7 | 6 | 6 |
| Media | 8,8 | 7,8 | 6,8 | 7,2 |

Mayor discrepancia alumno-docente: metodología (4 puntos). Se recomienda revisar las variables de control y las evidencias del trabajo. No se deduce automáticamente que el alumno esté equivocado o que el profesor o la IA tengan razón.

Visualizaciones: tabla, gráfico comparativo por criterio, avisos de discrepancia configurables y, en una fase posterior, mapa de calor de grupo. Los colores deben ir acompañados de etiquetas textuales. Los avisos invitan a revisar, no penalizan.

### 6.2 Reglas de calificación propuestas
- Por defecto, la calificación oficial procede de la evaluación docente validada (100 %); autoevaluación y coevaluación tienen peso calificativo del 0 % y finalidad formativa. La IA no aporta peso automático.
- El profesor puede configurar pesos humanos si la normativa y el contexto lo permiten. Ejemplo: 10 % autoevaluación, 20 % coevaluación, 70 % docente. Definir escalas, redondeo, tratamiento de ausencias, agregación de evaluaciones múltiples y mínimos antes de iniciar el proceso.
- Evaluar la calidad de la reflexión puede ser más apropiado que premiar la nota que se asigna el propio alumno. No penalizar discrepancias por sí solas; conservar moderación y justificaciones.
- Solo una acción autorizada publica o actualiza el resultado en el libro de calificaciones; debe existir control de conflictos, historial y trazabilidad.

### 6.3 Feedback y mejora
Feedback consolidado: fortalezas, dificultades, evidencias y acciones concretas ligadas a criterios. Permitir consulta, reflexión del estudiante, objetivos, entrega de mejoras y reevaluación. Conservar ambas rondas y distinguir el resultado inicial del definitivo. La publicación diferida de notas es una opción, no una obligación.

<!-- PAGE -->
## 7. Experiencia de usuario y flujo de trabajo
### 7.1 Asistente de nueva evaluación
1. Seleccionar curso, actividad o evaluación presencial; crear o reutilizar una rúbrica.
2. Activar autoevaluación, coevaluación, heteroevaluación, propuesta independiente de IA y/o modalidad cooperativa.
3. Configurar participantes, evaluadores por trabajo, grupos, plazos, anonimato, evidencias, visibilidad y reglas de calificación.
4. Elegir modo de IA autorizado, comparador y plan de mejora; validar incompatibilidades (por ejemplo, propuesta IA sin proveedor habilitado).
5. Revisar configuración y publicar instrucciones y rúbrica. Guardar borrador si faltan datos.

### 7.2 Flujo de evaluación
Diseñar → configurar → recoger evidencias → evaluar → comparar → validar → retroalimentar → mejorar → reevaluar, si procede.

Se propone un ciclo de estados: borrador, abierto, cerrado a nuevas entregas, en moderación, validado, publicado y archivado. Las rondas de mejora se modelan aparte. La edición y la visibilidad dependen del estado y del rol. Los cambios de configuración que afecten a evaluaciones iniciadas requieren control explícito.

| Pantalla | Función principal |
|---|---|
| Panel docente | Cursos, evaluaciones pendientes, filtros por alumno/grupo/estado y acciones rápidas. |
| Editor de rúbricas | Criterios, niveles, pesos, previsualización, auditoría y versiones. |
| Configurador | Modalidades, asignación, plazos, asistencia IA y publicación. |
| Evaluación individual | Niveles, justificaciones, evidencias, comentarios y borrador. |
| Evaluación en directo | Interfaz rápida para tablet; vista matricial y navegación entre alumnos. |
| Moderación | Revisar valoraciones múltiples, discrepancias y propuestas de IA. |
| Informe 360 | Comparación, validación, feedback y exportación. |
| Espacio del estudiante | Tareas de auto/coevaluación, resultados publicados y acciones de mejora. |
| Administración | Configuración de IA, permisos, consumo y funciones habilitadas. |

### 7.3 Perfiles
Alumno: solo sus tareas asignadas, evidencias autorizadas y resultados publicados. Profesor: diseño y evaluación dentro de su contexto, moderación y publicación. Evaluador autorizado: acceso limitado a asignaciones. Jefatura/departamento: biblioteca compartida si se habilita. Administrador: permisos, proveedores, límites y mantenimiento, según capacidades Moodle.

Diseño progresivo, responsive, accesible mediante teclado, lectores de pantalla y etiquetas claras. Priorizar una interfaz simple para quien solo desea evaluar manualmente; evitar menús y dashboards innecesarios.

<!-- PAGE -->
## 8. Arquitectura y continuidad técnica
**Decisión pendiente:** determinar si se trata de una actualización del plugin de origen, un componente nuevo o un conjunto pequeño de componentes interoperables. Desde el punto de vista del usuario debe ser un producto coherente, sin duplicar motores de rúbricas, evaluación ni IA.

| Capa | Responsabilidad propuesta |
|---|---|
| Dominio | Instrumentos, criterios, niveles, versiones, evaluaciones, asignaciones, evidencias y feedback. |
| Servicios | Asignación, validación, agregación, comparación, moderación, publicación y reevaluación. |
| Integraciones | Actividades, calificaciones, archivos, grupos, roles, eventos y notificaciones Moodle. |
| IA | Adaptadores/proveedor nativo, tareas, validación de resultados, límites y registros. |
| Presentación | Paneles, formularios, plantillas, traducciones y componentes accesibles. |

### 8.1 Modelo de datos conceptual
- Instrumento y versión inmutable; criterios, niveles y ponderaciones vinculados a la versión.
- Proceso de evaluación: curso/contexto, actividad opcional, modalidad, reglas, estado y fechas; ronda y sujeto evaluado (usuario o grupo).
- Asignación: evaluador, evaluado, modalidad, estado y contexto. Evaluación: cabecera, valores por criterio, autoría, fechas y justificaciones; evidencias con referencias seguras.
- Propuesta IA: entrada/versiones, proveedor/modelo cuando esté disponible, estado, respuesta validada, evidencias y revisión humana; no equivale a evaluación oficial.
- Decisión final, feedback, acciones de mejora y evento de publicación; registro de cambios según política de retención. Los nombres de tablas se decidirán tras inspeccionar el código.

### 8.2 Integración y migración Moodle
Comprobar si `local_rubricaia` existe realmente y qué funcionalidades ofrece. Valorar un núcleo local, una actividad propia `mod_*` si se necesita calificación independiente y extensiones especializadas de tareas o calificación avanzada solo cuando aporten una integración justificada. Los identificadores `local_cdassessment`, `mod_cdassessment` y otros se propusieron para Studio, no están aprobados para este producto.

Cambiar nombre visible no equivale a cambiar el componente Frankenstyle. Si existen instalaciones previas, preservar actualizaciones y datos o diseñar una migración explícita, probada y reversible. Auditar dependencias, esquema, versiones, licencias, pruebas, versiones de Moodle/PHP/BD soportadas y compatibilidad con el entorno Moodle 4.5 antes de fijar requisitos.

No modificar el núcleo de Moodle. Utilizar las APIs de seguridad, archivos, grupos, privacidad, copias/restauración y calificaciones que resulten aplicables. No tocar producción ni publicar sin autorización.

<!-- PAGE -->
## 9. Seguridad, privacidad y calidad
Recomendaciones de diseño y criterios de aceptación transversales; deben implementarse desde la primera fase, no al final.

- Permisos por capacidad y contexto en servidor; validar pertenencia a grupo, asignación y acceso a archivos. No confiar en controles de interfaz. Proteger formularios y acciones frente a CSRF, XSS, inyección y acceso directo a registros ajenos.
- Anonimato configurable y explicado: ocultar identidad en vistas, exportaciones y comentarios donde sea viable; los docentes autorizados pueden moderar. No prometer anonimato absoluto si las entregas permiten identificar a sus autores.
- Privacidad desde el diseño: minimización, protección de claves, política de tratamiento/retención, exportación y eliminación de datos personales, copias de seguridad y restauración según APIs de Moodle. No registrar claves ni texto íntegro del alumnado innecesariamente.
- IA: salidas estructuradas, datos no confiables, revisión humana, evidencia comprobable, tratamiento de errores y costes. Evaluar riesgos de sesgo, alucinación y sobredependencia de la automatización.
- Accesibilidad y traducciones: contraste, teclado, foco, nombres accesibles, mensajes de error, idioma español/inglés como punto de partida propuesto, diseño responsive y sin depender solo del color.
- Calidad técnica: estándares de Moodle, pruebas de unidad e integración, pruebas funcionales y de permisos, compatibilidad de actualización, carga y errores. Verificar instalación limpia, actualización desde versiones soportadas y restauración.

### 9.1 Criterios de aceptación mínimos
| Prueba | Resultado esperado |
|---|---|
| Rúbrica versionada | Editarla no altera resultados cerrados. |
| Autoevaluación | El alumno valora solo su trabajo y ve resultados cuando se autoriza. |
| Coevaluación | Asignaciones válidas, sin acceso a trabajos no asignados; moderación trazable. |
| Heteroevaluación | Docente autorizado guarda, revisa y valida resultados manuales. |
| IA desactivada | Flujo humano completo sin peticiones externas. |
| IA sin evidencias/error | Abstención o error visible; nunca puntuación inventada ni publicación automática. |
| Comparador | Distingue pendientes, versiones y perspectivas; cálculos reproducibles. |
| Calificaciones | Solo acción autorizada actualiza el libro, sin sobrescritura silenciosa. |
| Privacidad y grupos | Sin acceso cruzado no autorizado; exportación/eliminación probadas. |
| Migración y restauración | Datos y relaciones conservados en escenarios soportados y documentados. |

<!-- PAGE -->
## 10. Hoja de ruta hacia la primera publicación
Numeración orientativa, no compromisos de versión. Las etapas pueden combinarse tras auditar el código. Pruebas, privacidad, accesibilidad e integración Moodle acompañan cada etapa.

| Versión | Entregable previsto |
|---|---|
| 0.1 | Auditoría del origen, alcance, arquitectura común y estrategia de migración. |
| 0.2 | Motor de evaluación, versiones de rúbrica y heteroevaluación manual. |
| 0.3 | Autoevaluación guiada, evidencias y visibilidad. |
| 0.4 | Coevaluación, asignaciones, moderación y evaluación cooperativa básica. |
| 0.5 | IA asistida e independiente sobre evidencias, validación y controles. |
| 0.6 | Comparador multidimensional y discrepancias. |
| 0.7 | Retroalimentación inteligente, reflexión y planes de mejora. |
| 0.8 | Consolidación de integración con actividades y calificaciones. |
| 0.9 | Estabilización, auditoría, accesibilidad, pruebas de actualización y documentación. |
| 1.0 | Primera versión estable candidata a publicación en el directorio Moodle. |

### 10.1 Alcance mínimo recomendado para 1.0
Rúbricas reutilizables, cuatro perspectivas configurables (la cuarta es propuesta IA), asignación sencilla de pares, moderación docente, feedback asistido, comparador por criterio, evidencias básicas y publicación controlada. Sin IA, deben funcionar las tres modalidades humanas. La evaluación cooperativa básica y reevaluación se incorporan si el núcleo y las pruebas están consolidados; las interfaces matriciales avanzadas pueden posponerse.

### 10.2 Publicación y documentación
Preparar README, instalación, configuración, guía docente y de estudiante, privacidad, licencia, notas de versión, requisitos compatibles confirmados, capturas reales de los flujos principales, pruebas y paquete ZIP correcto. Redactar la descripción en inglés con estilo Moodle Plugins Directory, sin anunciar capacidades pendientes ni hacer promesas de precisión de IA.

Propuesta de posicionamiento futuro: “CD Assessment 360 AI helps educators design rubrics, combine self, peer and teacher assessment, compare results and provide actionable feedback with optional AI-assisted tools.” Ajustar la descripción a la versión realmente publicada.

### 10.3 Indicadores de éxito a medir
Tiempo necesario para configurar y evaluar, finalización de auto/coevaluaciones, uso del feedback, discrepancias revisadas, fiabilidad de cálculos, errores, accesibilidad, consumo de IA por evaluación y funcionamiento sin IA. No establecer objetivos numéricos sin línea de base ni afirmar mejoras pedagógicas sin evidencia.

<!-- PAGE -->
## 11. Relación con CD Assessment Studio y límites del producto
CD Rubric AI → CD Assessment 360 AI → CD Assessment Studio. Es una evolución de alcance, no una obligación de mantener tres plugins independientes o renombrar automáticamente el componente técnico. Debe evitarse la duplicación del código, de las rúbricas y de los datos de evaluación.

| CD Assessment 360 AI | Reservado para CD Assessment Studio |
|---|---|
| Rúbricas como instrumento principal | Listas de cotejo, escalas, diarios y otros instrumentos. |
| Evaluación multidimensional y comparador | Analítica longitudinal e institucional avanzada. |
| Evidencias vinculadas a la evaluación | Portafolio multimedia y transversal completo. |
| Feedback y planes de mejora básicos | Ecosistema de mejora y seguimiento competencial. |
| Biblioteca personal y compartida básica | Repositorio internacional y gobernanza de recursos. |
| Auditoría básica de rúbricas | Análisis estadístico avanzado de calidad. |
| IA centrada en modos de evaluación | IA transversal en ocho módulos y diseño curricular. |

Quedan fuera inicialmente: gestión integral de currículos, seguimiento de competencias entre materias, informes avanzados para familias, generación de situaciones de aprendizaje, diseño inverso completo y analítica institucional. Reservar puntos de extensión razonables, sin implementar funcionalidades no necesarias para la primera publicación.

### 11.1 Riesgos y decisiones pendientes
- Alcance excesivo: priorizar un flujo completo y estable sobre múltiples módulos incompletos.
- Duplicación con Moodle Taller: verificar capacidades nativas y justificar el valor de la integración con actividades existentes y de la comparación de perspectivas.
- Migración y empaquetado: confirmar identificadores, instalaciones existentes y estrategia antes de renombrar o crear repositorios.
- IA: falta de evidencias, costes variables, errores y privacidad. Establecer controles y pruebas con datos ficticios antes de datos reales.
- Calificación: definir agregación, mínimos, pendientes, moderación, visibilidad, anonimato y reglas de publicación. Evitar incentivos de sobrevaloración o represalias.
- Mantenimiento: decidir versiones soportadas, dependencias, licencias, recursos de prueba y criterios de aceptación. No hay estimación verificada de esfuerzo ni fecha de publicación.

### 11.2 Identidad propuesta
Nombre: CD Assessment 360 AI. Alternativas consideradas: CD Assessment 360, CD Rubric 360 AI, CD Smart Assessment, CD MultiAssess AI y CD Assessment AI. Se reserva CD Assessment Studio para la suite completa. Identidad visual sugerida: tres perspectivas humanas alrededor de un núcleo 360° con asistencia IA, gama azul marino con acentos diferenciados. No constituye un logotipo definitivo.

<!-- PAGE -->
## 12. Continuidad en el nuevo proyecto
### 12.1 Instrucciones de traspaso listas para copiar
Este proyecto está dedicado al diseño, desarrollo y publicación de CD Assessment 360 AI, un plugin de Moodle gratuito, de código abierto y con inteligencia artificial opcional. Su objetivo es facilitar la autoevaluación, coevaluación, heteroevaluación y la comparación con propuestas independientes de IA, usando rúbricas y evidencias, con validación docente y retroalimentación orientada a la mejora.

Utiliza CD_Assessment_360_AI_Traspaso.md como documento maestro. Mantén este producto separado de la visión completa de CD Assessment Studio, aunque ambos compartan una arquitectura evolutiva. No amplíes el alcance con módulos reservados para Studio sin autorización.

Actúa como arquitecto de software, desarrollador especializado en Moodle, asesor pedagógico y responsable de calidad. Prioriza integración nativa, modularidad, accesibilidad, privacidad, seguridad, eficiencia del consumo de IA y facilidad de mantenimiento. No des por implementada una funcionalidad sin inspeccionar el código y verificar pruebas. No publiques versiones ni modifiques producción sin autorización.

Mantén actualizados el plan de desarrollo, las decisiones arquitectónicas, el backlog, los cambios y las pruebas. Indica expresamente qué está verificado, qué es propuesta y qué está bloqueado. Trabaja por entregables pequeños, con criterios de aceptación y pruebas reproducibles. Aprovecha el código anterior solo después de comprobarlo.

### 12.2 Primer sprint propuesto: comprobar antes de construir
1. Localizar repositorio y rama de CD Rubric AI; identificar versión, componente, licencia y estado de publicación. Registrar el commit de referencia.
2. Auditar funcionalidades existentes, esquema de datos, APIs, integración de IA, pruebas y compatibilidad. Documentar qué se reutiliza, adapta o reemplaza.
3. Definir la arquitectura mínima y decidir empaquetado/migración; crear un registro de decisiones arquitectónicas. Confirmar el alcance de la 1.0.
4. Crear o actualizar README, AGENTS.md, especificación funcional, roadmap, backlog, plan de pruebas y registro de cambios en el repositorio, si se autoriza.
5. Implementar una primera porción vertical: rúbrica versionada, evaluación docente manual y almacenamiento por criterio, con permisos y pruebas. Si ya existe, verificarla y corregir únicamente lo necesario.
6. Entregar resumen de cambios, pruebas ejecutadas, resultados, bloqueos y próximo paso. Trabajar en rama de desarrollo y entorno de pruebas; no publicar todavía.

### 12.3 Estado al cierre de este documento
Se ha recopilado la definición conceptual, la relación con los otros proyectos y la hoja de ruta. No se ha inspeccionado el repositorio, ejecutado pruebas del plugin, validado las APIs contra código real, comprobado disponibilidad del nombre ni preparado una versión instalable. Las propuestas técnicas, valores por defecto y prioridades adicionales quedan sujetas a revisión. El Word es una copia de consulta; se recomienda utilizar Markdown como fuente principal del proyecto.
