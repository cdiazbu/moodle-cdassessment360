<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aiabstained'] = 'Evidencia insuficiente';
$string['aiaccept'] = 'Aceptar nivel propuesto';
$string['aiconfirm'] = 'He comprobado que la rúbrica es ficticia y carece de datos personales.';
$string['aidisabled'] = 'Las propuestas de IA están desactivadas en esta actividad o sitio.';
$string['aidiscard'] = 'Descartar propuesta';
$string['aiedit'] = 'Guardar nivel editado';
$string['aienable'] = 'Habilitar diseño de rúbricas y propuestas de IA con material ficticio';
$string['aigenerate'] = 'Solicitar propuesta de IA';
$string['aiinputlimit'] = 'Acorta la rúbrica antes de solicitar una propuesta.';
$string['aiinterrupted'] = 'Ha pasado una hora sin respuesta registrada.';
$string['aiinvalidresponse'] = 'El proveedor devolvió una propuesta inválida o una evidencia que no se pudo verificar.';
$string['aiinvalidreview'] = 'Elige una decisión y un nivel válidos para este criterio.';
$string['ailevel'] = 'Nivel editado';
$string['aipolicy'] = 'Acepta la política de IA de Moodle antes de solicitar una propuesta.';
$string['aiproposals'] = 'Propuestas de IA';
$string['aiprovidererror'] = 'El proveedor no pudo completar la solicitud.';
$string['aiquota'] = 'Se ha alcanzado el límite por hora. Inténtalo más tarde.';
$string['aireview'] = 'Decisión docente';
$string['airubric'] = 'Rúbrica que se enviará con esta solicitud';
$string['aiscope'] = 'Se envían al proveedor de IA del sitio únicamente las observaciones ficticias del puente y la rúbrica. Solo el docente solicitante ve las propuestas.';
$string['aiunavailable'] = 'La generación de texto no está disponible en este contexto.';
$string['aiusage'] = 'El diseñador envía la consigna confirmada al proveedor del sitio. El ensayo del puente envía las observaciones ficticias y la rúbrica.';
$string['allocatefirst'] = 'Asignar los primeros revisores';
$string['alreadyclosed'] = 'Esta evaluación ya está cerrada para esta versión.';
$string['assignpeer'] = 'Asignar coevaluación';
$string['backtoassessment'] = 'Volver a la actividad';
$string['busy'] = 'La actividad está ocupada. Inténtalo de nuevo.';
$string['cdassessment360:addinstance'] = 'Añadir una actividad CD Assessment 360';
$string['cdassessment360:besubject'] = 'Participar como estudiante evaluado';
$string['cdassessment360:evaluate'] = 'Registrar y consultar evaluaciones docentes';
$string['cdassessment360:managerubric'] = 'Publicar versiones de rúbrica';
$string['cdassessment360:view'] = 'Ver la actividad';
$string['choose'] = 'Selecciona un estudiante';
$string['chooselevel'] = 'Selecciona un nivel';
$string['closeassessment'] = 'Cerrar evaluación docente';
$string['closed'] = 'Evaluación cerrada.';
$string['closedteacher'] = 'Evaluación docente pendiente de publicación';
$string['compareagreestudent'] = 'Las perspectivas disponibles coinciden. Identifica un ejemplo de ese nivel en tu trabajo.';
$string['compareagreeteacher'] = 'Las perspectivas disponibles coinciden. Pide una evidencia que respalde ese nivel.';
$string['compareaicase'] = 'Comparar la propuesta del puente ficticio y la revisión docente';
$string['comparedescriptors'] = 'Descriptores de nivel para {$a}';
$string['comparedifference'] = 'Diferencia absoluta de niveles';
$string['comparefeedback'] = 'Retroalimentación';
$string['comparegapstudent'] = 'Diferencia de {$a} niveles. Busca un ejemplo en tu trabajo y comenta qué descriptor se ajusta mejor.';
$string['comparegapteacher'] = 'Diferencia de {$a} niveles. Contrasta los descriptores y pide evidencias antes de orientar la mejora.';
$string['comparelimitedstudent'] = 'Cuando haya otra perspectiva, compárala con las evidencias de tu trabajo.';
$string['comparelimitedteacher'] = 'Hace falta una segunda perspectiva sobre este trabajo para comentar una diferencia.';
$string['comparemean'] = '{$a->mean} · Valoraciones publicadas: {$a->count}';
$string['comparenotapplicable'] = 'No aplicable';
$string['comparepeers'] = 'Coevaluación del trabajo individual';
$string['comparepending'] = 'Pendiente';
$string['comparescale'] = 'Los niveles van de 0 a 2. Las celdas de coevaluación muestran la media aritmética y el número de valoraciones publicadas. La diferencia es el mayor valor menos el menor entre las perspectivas disponibles del trabajo individual. La contribución al equipo se valora aparte.';
$string['compareteacher'] = 'Evaluación docente';
$string['comparetitle'] = 'Comparar perspectivas';
$string['confirmbrief'] = 'Confirmo que la consigna es ficticia, carece de datos personales y se puede enviar al proveedor de IA del sitio.';
$string['criterion'] = 'Criterio {$a}';
$string['criterioncount'] = 'Número de criterios';
$string['criterionname'] = 'Nombre del criterio';
$string['deliverwork'] = 'Entregar mi trabajo';
$string['designbrief'] = '¿Qué producto elaborará el alumnado y qué quieres valorar?';
$string['designlink'] = 'Diseñar rúbrica con IA';
$string['discarddraft'] = 'Descartar borrador';
$string['doself'] = 'Completar mi autoevaluación';
$string['draftchanged'] = 'El borrador ha cambiado. Vuelve a cargar la página para continuar.';
$string['draftinstructions'] = 'Completa entre uno y seis criterios, con tres descriptores distintos por criterio. Deja en blanco las filas que no utilices.';
$string['draftlanguage'] = 'El proveedor ha mezclado idiomas en la rúbrica. Revisa la consigna y genera otro borrador.';
$string['draftsaved'] = 'Borrador guardado.';
$string['edithistory'] = 'Una versión nueva conserva todas las evaluaciones cerradas.';
$string['editrubric'] = 'Editar rúbrica';
$string['evaluate'] = 'Evaluación docente';
$string['excerpthelp'] = 'Pega el fragmento revisado sin nombres. Dentro de la actividad lo ven el revisor asignado y el profesorado autorizado. Opcional para observaciones presenciales.';
$string['excerptlocked'] = 'La evidencia está cerrada porque la coevaluación ya se ha enviado.';
$string['excerpttoolong'] = 'Usa un máximo de 8000 caracteres.';
$string['generatedraft'] = 'Generar rúbrica con IA';
$string['gradecolumn'] = 'Columna del libro de calificaciones:';
$string['gradefailed'] = 'Moodle no pudo guardar la nota. Comprueba el libro de calificaciones y vuelve a intentarlo.';
$string['gradeissued'] = 'Nota enviada al libro de calificaciones.';
$string['gradepreview'] = 'Nota docente: {$a} / 100 (igual peso por criterio).';
$string['gradeprotected'] = 'Moodle no pudo aceptar la nota. Comprueba los bloqueos, las sobrescrituras manuales y la configuración del elemento.';
$string['gradespending'] = 'Notas pendientes de envío en esta ronda: {$a}';
$string['gradestale'] = 'Selecciona la valoración docente publicada más reciente de este participante.';
$string['history'] = 'Evaluaciones cerradas';
$string['invalidassignment'] = 'Elige una Tarea accesible de este curso.';
$string['invalidbrief'] = 'Escribe una consigna de hasta 1600 caracteres y elige de uno a seis criterios.';
$string['invaliddraft'] = 'El proveedor no devolvió una rúbrica válida. Puedes volver a intentarlo o escribir los criterios manualmente.';
$string['invalidevidence'] = 'Utiliza texto plano UTF-8 de hasta 64 KiB con contenido.';
$string['invalidlevels'] = 'Selecciona un nivel válido para cada criterio.';
$string['invalidpeerdecision'] = 'Selecciona un motivo para devolver o excluir una coevaluación.';
$string['invalidpeerpair'] = 'Elige dos participantes. Para contribuciones o grupos separados deben compartir grupo.';
$string['invalidpeerreview'] = 'Esta coevaluación no está disponible.';
$string['invalidrubric'] = 'Usa nombres de criterio distintos (hasta 100 caracteres) y tres descriptores distintos por criterio (hasta 500 caracteres cada uno).';
$string['invalidsubject'] = 'Este estudiante no está disponible en esta actividad.';
$string['invalidteam'] = 'El grupo no está disponible.';
$string['learnerpath'] = 'Consulta la consigna y la rúbrica. Completa tu autoevaluación y las coevaluaciones que tengas asignadas.';
$string['level'] = 'Nivel {$a}';
$string['linkedassignment'] = 'Tarea vinculada';
$string['linkedassignment_help'] = 'Elige la Tarea donde el alumnado consulta la consigna y entrega el trabajo. Evalúa aquí las distintas perspectivas. Cada actividad conserva su propia calificación.';
$string['moderatenext'] = 'Moderar la coevaluación enviada';
$string['modulename'] = 'CD Assessment 360 AI';
$string['modulename_help'] = 'Evalúa con una rúbrica compartida desde la perspectiva del estudiante, sus compañeros y el docente. Puedes vincular una Tarea del curso o valorar una actuación en el aula.';
$string['modulenameplural'] = 'Actividades CD Assessment 360';
$string['nativedesigner'] = 'Editar la rúbrica de Tarea en Rubric AI';
$string['newround'] = 'Abrir la siguiente ronda';
$string['nextactions'] = 'Próximos pasos';
$string['nopeerallocations'] = 'No tienes asignaciones de coevaluación en esta ronda.';
$string['norubric'] = 'La rúbrica está pendiente de publicación.';
$string['openevaluations'] = 'Abrir las evaluaciones del alumnado';
$string['peeraction2'] = 'Publicar coevaluación';
$string['peeraction3'] = 'Devolver para revisión';
$string['peeraction4'] = 'Excluir coevaluación';
$string['peerallocations'] = 'Asignaciones de coevaluación';
$string['peerassigned'] = 'Coevaluación asignada.';
$string['peerchoosereason'] = 'Selecciona un motivo para devolver o excluir';
$string['peercontribution'] = 'Contribución individual al equipo';
$string['peerexcerpt'] = 'Extracto del trabajo para revisar';
$string['peerexcluded'] = 'Coevaluación excluida';
$string['peerfocus'] = 'Objeto de la coevaluación';
$string['peerindividual'] = 'Trabajo individual';
$string['peermoderated'] = 'Decisión registrada.';
$string['peerpublished'] = 'Coevaluación publicada';
$string['peerreason'] = 'Motivo de moderación';
$string['peerreasonconduct'] = 'Incumplimiento de las reglas de evaluación del aula';
$string['peerreasoncriteria'] = 'Aplicación incoherente de los criterios';
$string['peerreasonevidence'] = 'Evidencia insuficiente para los niveles seleccionados';
$string['peerreceived'] = 'Coevaluaciones recibidas';
$string['peerrecipient'] = 'Estudiante evaluado';
$string['peerreturned'] = 'Coevaluación devuelta';
$string['peerreviewchanged'] = 'La coevaluación ha cambiado. Vuelve a abrirla para continuar.';
$string['peerreviewdetail'] = 'Detalles de coevaluación';
$string['peerreviewer'] = 'Estudiante evaluador';
$string['peersubmit'] = 'Enviar coevaluación';
$string['peersubmitted'] = 'Coevaluación enviada';
$string['pending'] = 'Esperando respuesta del proveedor';
$string['pluginadministration'] = 'Administración de CD Assessment 360';
$string['pluginname'] = 'CD Assessment 360 AI';
$string['preparerubric'] = 'Preparar la rúbrica';
$string['privacy:metadata:airun'] = 'Solicitudes de IA y decisiones docentes.';
$string['privacy:metadata:airun:decisions'] = 'Decisiones docentes, niveles seleccionados y fechas de revisión.';
$string['privacy:metadata:airun:proposal'] = 'Propuestas validadas del modelo, referencias y limitaciones.';
$string['privacy:metadata:core_ai'] = 'Moodle procesa las solicitudes y registra el uso de IA asociado a la cuenta solicitante.';
$string['privacy:metadata:core_grades'] = 'El libro de calificaciones de Moodle almacena las notas enviadas.';
$string['privacy:metadata:peer'] = 'Asignaciones manuales de coevaluación.';
$string['privacy:metadata:peer:contribution'] = 'Indica si se valora la contribución individual a un equipo compartido.';
$string['privacy:metadata:peer:timecreated'] = 'Momento de asignación de la coevaluación.';
$string['privacy:metadata:peerevent'] = 'Envíos de coevaluación y decisiones de moderación.';
$string['privacy:metadata:peerevent:actorid'] = 'Usuario que envió o moderó la coevaluación.';
$string['privacy:metadata:peerevent:reason'] = 'Motivo de devolución o exclusión.';
$string['privacy:metadata:peerevent:timecreated'] = 'Momento de registro del envío o decisión.';
$string['privacy:metadata:result'] = 'Evaluaciones docentes cerradas y su autoría.';
$string['privacy:metadata:result:evaluatorid'] = 'Docente que cerró la evaluación.';
$string['privacy:metadata:result:gradeissued'] = 'Fecha del primer envío de la nota al libro de calificaciones.';
$string['privacy:metadata:result:gradeissuer'] = 'Docente que envió la nota.';
$string['privacy:metadata:result:perspective'] = 'Indica si es una evaluación docente o una autoevaluación.';
$string['privacy:metadata:result:selections'] = 'Niveles seleccionados por el docente.';
$string['privacy:metadata:result:state'] = 'Indica si la evaluación está en borrador, enviada o publicada.';
$string['privacy:metadata:result:subjectid'] = 'Estudiante evaluado.';
$string['privacy:metadata:result:timecreated'] = 'Momento de cierre de la evaluación.';
$string['privacy:metadata:team'] = 'Valoraciones y evidencias del producto colectivo.';
$string['privacy:metadata:team:groupid'] = 'Grupo cuyo producto se ha valorado.';
$string['publishedteacher'] = 'Evaluación docente publicada';
$string['publishpending'] = 'Evaluaciones pendientes de publicación: {$a}';
$string['publishrubric'] = 'Publicar versión de la rúbrica';
$string['ready'] = 'Propuesta de IA disponible para revisión';
$string['releaseresult'] = 'Publicar evaluación docente';
$string['resultpublished'] = 'Evaluación docente publicada.';
$string['reviewdraft'] = 'Borrador de IA. Revisa y edita los criterios que aparecen a continuación. Cuando estén listos, publica la rúbrica.';
$string['reviewnext'] = 'Revisar el trabajo asignado';
$string['roundlabel'] = 'Ronda {$a}';
$string['roundnotice'] = 'Abrir una ronda inicia la reevaluación de toda la actividad con los mismos criterios. Las valoraciones anteriores se conservan en el historial.';
$string['rubricchanged'] = 'La versión de la rúbrica ha cambiado. Vuelve a cargar la actividad y revisa la rúbrica actual.';
$string['rubricsaved'] = 'Versión de la rúbrica guardada.';
$string['savedraft'] = 'Guardar borrador';
$string['selfassessment'] = 'Autoevaluación';
$string['selfinstructions'] = 'Guarda un borrador para continuar más tarde o selecciona todos los niveles y envía la autoevaluación para cerrarla.';
$string['selfsubmitted'] = 'Autoevaluación enviada';
$string['sendgrade'] = 'Enviar nota al libro de calificaciones';
$string['standalone'] = 'Actividad independiente';
$string['studentlanding'] = 'El docente gestiona la evaluación en esta actividad.';
$string['submitself'] = 'Enviar autoevaluación';
$string['teacherpath'] = 'Prepara la rúbrica, recoge la autoevaluación y la coevaluación, y revisa las evidencias antes de publicar la nota docente.';
$string['teamassess'] = 'Valorar producto colectivo';
$string['teamdownload'] = 'Descargar evidencia revisada';
$string['teamempty'] = 'No hay productos colectivos para mostrar.';
$string['teamevidence'] = 'Evidencia revisada (.txt)';
$string['teamproducts'] = 'Productos colectivos';
$string['teampublish'] = 'Publicar resultado del equipo';
$string['teampublished'] = 'Resultado del equipo publicado';
$string['teamreviewed'] = 'He revisado el texto y he eliminado nombres y otros datos identificativos.';
$string['versionlabel'] = 'Versión {$a} de la rúbrica';
$string['viewassessment'] = 'Abrir evaluación';
$string['workspace'] = 'Evaluación del trabajo';
