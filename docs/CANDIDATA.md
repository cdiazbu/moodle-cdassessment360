# Verificación de la candidata A11

**Destino:** una instalación aislada de Moodle 4.5 con datos ficticios. El componente es mod_cdassessment360, versión interna 2026120101, alfa. El código de Moodle y el de Rubric AI están fijados a los commits auditados en [procedencia y licencias](THIRD_PARTY.md).

## Paquete de ensayo

En la ejecución de GitHub Actions de la PR, descargar el artefacto **cdassessment360-test-package** y extraer de él **candidate.zip**. Comparar su SHA-256 con el paso **Build and verify the installable test archive** de esa misma ejecución. Ese ZIP interior es el que se puede cargar en el instalador de plugins de un Moodle de pruebas. Si se instala desde el sistema de archivos, su única carpeta se coloca en mod/cdassessment360. Completar la instalación desde Administración del sitio y seguir el recorrido del [README](../README.md). El artefacto se conserva en Actions durante 30 días.

## Qué se comprueba

| Entorno | Comprobación y resultado esperado |
| --- | --- |
| Instalación limpia, PostgreSQL 17 y MariaDB 10.11 | Moodle 4.5 con PHP 8.3 instala el ZIP con un prefijo y directorio de datos independientes. Las tablas empiezan vacías, Rubric AI está ausente y una valoración docente de nivel intermedio produce 50/100. |
| Instalación migrada en ambos motores | Instalar A05 junto al Rubric AI auditado. Crear una Tarea con rúbrica nativa y nota 75. Actualizar a A07 y al ZIP candidato. Conservar valoración privada, ronda, asignaciones y autorías. Comparar la huella de la definición nativa, criterios, niveles y nota antes de la actualización, después y tras emitir una nota independiente de 360. |
| Integridad | Comparar el esquema instalado con XMLDB en ambos recorridos. Comprobar CRC del ZIP, nombres únicos, archivos esperados y contenido frente a los objetos Git. Revisar GPL y atribuciones. |
| Privacidad y restauración | Ejecutar las pruebas del módulo para grupos separados, expedientes de otras personas, descargas, exportación, supresión y copias con y sin usuarios. |
| Teclado y lector | Desde el enlace de vuelta del comparador, Tab lleva al control de descriptores y Enter lo despliega. En otra sesión del mismo estudiante de prueba, Orca y Chrome recorren la página en vivo. El ensayo exige el anuncio del criterio y del estado expandido. La transcripción acotada y una captura de la tabla ficticia quedan en **comparison-accessibility**. |

La prueba del lector comprueba anuncios generados por Orca en inglés y activación con teclado en una tabla. La revisión de usabilidad con participantes y la cobertura de otros lectores, sistemas operativos y pantallas quedan para una validación más amplia. La instalación paralela conserva las rúbricas de Tarea en su componente original. El importador opcional del ADR sigue pendiente y queda fuera de esta candidata.

Los [resultados y enlaces a los registros](../TESTING.md) identifican las ejecuciones comprobadas. Para reproducir la matriz se puede abrir una PR de ensayo a develop en un fork con Actions habilitado. Los scripts de .github/qa se ejecutan únicamente en los entornos desechables del workflow.
