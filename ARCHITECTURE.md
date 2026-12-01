# Arquitectura propuesta para CD Assessment 360 AI

El [ADR-0001](docs/adr/0001-component-and-migration.md) adopta una actividad Moodle de curso con un contexto de módulo que reúne las perspectivas de una ronda. El alumno podrá valorar su trabajo o el de sus pares asignados; el docente podrá valorar, moderar y publicar. Cada acción tendrá una capacidad y una comprobación de alcance sobre el registro. [Evidencia del origen](docs/AUDIT.md) · [APIs y proyectos comparados](docs/REUSE_AUDIT.md)

| Elemento | Responsabilidad y regla verificable |
|---|---|
| Instrumento y versión | Crear manualmente una rúbrica o importar una definición nativa ya revisada. Fijar criterio, descriptor, orden, puntuación y regla de cálculo en una versión. Editar una versión en uso crea otra. |
| Actividad, ronda y asignación | Una ronda usa una versión concreta. Identificar por separado al evaluador, el sujeto (usuario o grupo) y la perspectiva. Comprobar pertenencia al mismo módulo y acceso al grupo en el servidor. Una asignación cooperativa distingue producción grupal de contribución individual. |
| Valoración humana | Un nivel por criterio perteneciente a su versión. Transiciones de borrador a enviada y, tras revisión, publicada o devuelta. Conservar el envío anterior y la decisión de moderación. Usar transacciones, restricciones de unicidad y control de revisión para reintentos y ediciones simultáneas. |
| Propuesta de IA | Adaptador de `core_ai` con política de sitio y activación por actividad. Procesar en una acción explícita. Validar criterio, nivel y referencia de evidencia autorizada, registrar abstención y conservar decisión docente por separado. Pruebas con proveedor simulado, cuotas y errores. |
| Comparador y feedback | Filtrar por destinatario, publicación, ronda y versión antes de agregar. Mostrar valor ausente o no aplicable y número de evaluadores válidos. Indicar revisiones o exclusiones. Tabla navegable por teclado con texto para discrepancias. |
| Calificación | La nota oficial deriva por defecto de la valoración docente validada. Configurar la política y presentar la nota antes de publicarla. Una acción autorizada usa Gradebook API para el ítem propio. Comprobar bloqueo, override y repetición. |
| Evidencia, privacidad y copias | File API para áreas propias y comprobación de acceso en cada lectura. Un enlace a una entrega mantiene las restricciones de la actividad de origen. Separar identidad reservada para moderación de la vista del alumnado, exportación y restauración. Incorporar Privacy API y backup con cada nuevo tipo de dato. |

## Secuencia de implementación

1. **A01–A04.** Verificar el origen, las APIs de Moodle 4.5, las opciones de empaquetado y la línea base. A03 resuelve la decisión de componente. [ADR y migración](docs/adr/0001-component-and-migration.md)
2. **A05.** Crear el módulo mínimo, una rúbrica manual versionada y una valoración docente con niveles por criterio, en/es y controles de acceso. Guardar y cerrar sin IA. Probar edición posterior y dos actividades del mismo curso. El importador opcional tendrá pruebas de equivalencia antes de habilitar su uso.
3. **A06–A07.** Añadir autoevaluación con visibilidad por estado; después, pares, grupos separados, moderación y contribución individual. Incluir pruebas por rol, descarga y exportación.
4. **A08–A09.** Añadir propuestas de IA revisables y el comparador. El comparador también funcionará con perspectivas exclusivamente humanas. Cubrir discrepancias, evidencias insuficientes y resultados pendientes.
5. **A10–A11.** Incorporar reevaluación y publicación explícita en el libro, completar exportación, borrado y restauración y verificar coexistencia y migración con datos ficticios. Revisar teclado, lector de pantalla y paquete antes de decidir su publicación.

El [backlog](BACKLOG.md) enlaza cada entrega con sus criterios de aceptación y dependencias. A05 implementa la actividad, versiones de rúbrica y valoraciones cerradas. Cada valoración se vincula a una versión y un estudiante. En A06 cada versión publicada abre una ronda inicial. El estudiante edita su borrador de la ronda activa y el envío fija esa valoración. El informe docente excluye borradores. El informe del estudiante siempre se limita al usuario de la sesión y requiere publicación explícita para la valoración docente. Si se publica otra versión, el borrador anterior deja de ser editable y se conserva para la gestión de datos personales. Las rondas independientes de la versión se prevén con la reevaluación.

### Primera parte de A07

La dirección de una asignación es evaluador → estudiante evaluado. El docente elige ambos dentro de su ámbito y la asignación queda vinculada a la versión activa. En grupos separados, ambos deben compartir un grupo del agrupamiento configurado. Se comprueba de nuevo al mostrar el destinatario. Cada estudiante ve únicamente las asignaciones salientes de su sesión. El destinatario carece de acceso a la identidad del evaluador desde este recorrido. Una nueva versión abre otra ronda y oculta las asignaciones anteriores de la vista operativa.

El revisor envía un nivel por criterio. El docente publica, devuelve o excluye el último envío de la ronda activa. Los envíos y decisiones se registran como eventos sucesivos y la revisión evita sobrescribir acciones concurrentes. Devolver o excluir requiere un motivo de una lista cerrada. La devolución habilita un nuevo envío. La publicación y la exclusión cierran la asignación.

El destinatario recibe solo los criterios y niveles de la revisión publicada, sin nombres, fechas ni identificadores de asignación. El ordinal de presentación depende del contenido, para evitar que el orden interno de asignación revele al revisor. Un grupo pequeño todavía puede permitir deducir quién evaluó. El registro docente conserva actor, fecha, decisión y niveles previos. La supresión de un docente anonimiza su actuación y la del participante elimina su asignación y eventos asociados.

La modalidad cooperativa distinguirá sujeto grupal y contribución individual. El acceso a evidencias y archivos necesita su propia comprobación de autorización y anonimato antes de habilitarse.

El producto colectivo se identifica por grupo y versión de rúbrica. Su registro conserva la autoría docente. El servidor resuelve la pertenencia y el agrupamiento actuales en cada consulta y descarga. Se conserva una copia canónica en texto plano en el contexto del módulo para que el resultado cerrado sea reproducible. El exportador de privacidad asocia la evidencia revisada al docente autor. La pertenencia de los estudiantes se consulta en Moodle sin duplicar la lista en el producto.

## A08 · Contrato de evidencia del piloto

El caso ficticio inmutable bridge-v1 contiene dos observaciones (E1 y E2). El docente confirma una versión de rúbrica ficticia. La petición contiene sus descriptores y esas observaciones; el módulo no lee entregas, archivos ni nombres de estudiantes. El proveedor recibe una instrucción fija y los datos JSON por separado dentro de la acción de generación de texto de Moodle. El módulo comprueba estructura, orden y número de criterios, rango de niveles, referencia permitida y cita literal. La suficiencia pedagógica de la cita corresponde al docente. Una abstención debe tener nivel, referencia y cita nulos.

Ambos interruptores parten desactivados. Se reservan hasta tres llamadas por docente y doce por actividad en una hora móvil, con petición de hasta 12 000 bytes y respuesta de hasta 16 000 bytes. Cada envío tiene una clave para reconocer reintentos. Un fallo consume un intento. Se guarda un estado de error local sin la respuesta inválida ni el detalle del proveedor. El subsistema IA de Moodle mantiene sus propios registros. Cada ejecución pertenece a su docente; cada criterio admite una decisión final. Restaurar una copia con usuarios recupera el historial sin activar IA en el destino. El piloto no procesa trabajos reales.

## A09 · Cálculo y visibilidad del comparador

La consulta agrupa por actividad, destinatario, identificador de versión y posición de criterio. La versión actual aparece aunque esté pendiente y las anteriores aparecen si contienen datos visibles. Dos criterios con el mismo nombre en distintas versiones nunca se agregan. Se conserva el cero y las ausencias quedan sin valor. Cada envío de coevaluación ordinaria publicado aporta una observación; se recupera el envío inmediatamente anterior a la decisión de publicación. La media se calcula sin redondeo intermedio. El rango entre autoevaluación enviada, media de pares y docente es máximo menos mínimo y requiere al menos dos perspectivas. La pantalla redondea a dos decimales.

La visibilidad reutiliza las comprobaciones de matrícula, grupo, publicación y destinatario de A05–A07. El informe del docente incluye su perspectiva cerrada que aún espera publicación; el del estudiante solo muestra la publicada. Las contribuciones individuales al equipo se agregan aparte. El producto colectivo tiene otro destinatario. A08 evalúa un caso ficticio y se compara con su revisión en la vista privada del docente, por ejecución. Se indica si falta nivel comparable por abstención, descarte o revisión pendiente. Estas consultas no crean nuevas valoraciones ni llaman al proveedor.

## Reevaluación y libro de calificaciones

Cada versión de rúbrica empieza en la ronda 1. Abrir la siguiente crea otra instantánea con los mismos descriptores para toda la actividad. Las respuestas y asignaciones siguen vinculadas a la instantánea original. Editar los criterios crea una nueva versión. El comparador distingue versión y ronda.

Publicar la valoración dentro de la actividad y enviar la nota al libro son dos decisiones docentes. La segunda requiere permiso de edición de notas y acceso al participante. El valor sobre 100 corresponde a la media de niveles docentes normalizados. La resincronización recupera la última ronda enviada, incluso si hay otra publicada en la actividad pendiente de envío. El módulo conserva la fecha y el responsable del primer envío. La supresión del responsable que solo envió la nota anonimiza esa autoría. Moodle gestiona las notas oficiales, su historial y su política de conservación mediante core_grades.
