# Arranque en Codex (Windows / PowerShell)

1. Extraer el ZIP en una carpeta nueva. Revisar que solo contenga documentación pública; el documento maestro debe revisarse por si hubiese información privada antes de publicar.
2. Abrir PowerShell en esa carpeta (donde está AGENTS.md). Instalar Git y GitHub CLI si faltan: `winget install --id Git.Git -e` y `winget install --id GitHub.cli -e`. Reabrir terminal. Ejecutar `gh auth login --hostname github.com` y `gh auth status`. No pegar tokens en chat.
3. Verificar `gh api user --jq .login` devuelve `cdiazbu`. Comprobar `gh repo view cdiazbu/moodle-cdassessment360`: si existe, detenerse y revisar; no sobreescribirlo. Si no existe y se ha confirmado acceso, ejecutar estos comandos uno por uno, comprobando que cada uno termina bien:

```powershell
git init -b main
git add .
git diff --cached --stat
git diff --cached
git commit -m "docs: initialize CD Assessment 360 AI project"
gh repo create cdiazbu/moodle-cdassessment360 --public --source=. --remote=origin --push --description "AI-assisted self, peer and teacher assessment for Moodle"
git switch -c develop
git push -u origin develop
```

Si falla un paso, no ejecutar los restantes; diagnosticar. Si el repo ya existe, clonarlo en otra carpeta y conciliar contenidos; no forzar push. Abrir la carpeta local del nuevo repo en Codex (desktop/IDE/CLI) o seleccionar el nuevo repo en Codex web una vez conectado GitHub. En web, habilitar acceso al repo y configurar entorno de pruebas; en local, usar clon Moodle aislado. No usar producción. Codex puede clonar el origen en carpeta hermana de solo lectura: `git clone https://github.com/cdiazbu/moodle-local_rubricaia.git ../moodle-local_rubricaia-audit`. No añadirlo como submódulo sin ADR.

## Primer encargo (copiar a Codex)

Lee AGENTS.md y las secciones 8–12 del documento maestro. Verifica los remotos y la rama, crea una rama audit/initial-review desde develop. Audita el repositorio origen sin modificarlo. Registra el SHA, versiones, licencia, estructura, funcionalidades, permisos, privacidad, APIs IA, esquema, migración y pruebas existentes. Investiga soluciones Moodle y GitHub con el protocolo OPEN_SOURCE_REUSE.md; puntúa candidatos y documenta evidencias, sin copiar hasta verificar licencia y seguridad. Completa ADR-0001 con alternativas y decisión propuesta, inventario de reutilización y plan de pruebas. Crea issues A01–A11 sin duplicar existentes. Ejecuta las pruebas disponibles en entorno aislado y documenta limitaciones. Haz commit y push de documentación, abre PR a develop; no merges automáticos, releases, ni cambios en producción. Si no hay entorno o acceso, registra bloqueo y no inventes resultados. Solo después de que el ADR esté aprobado, empieza A05 en una rama separada. No amplíes alcance a Studio.

## Siguientes encargos

«Lee AGENTS.md, BACKLOG.md, último ADR y TESTING.md. Implementa únicamente el siguiente issue desbloqueado, investiga reutilización pertinente antes de programar, ejecuta sus pruebas, actualiza docs, crea commit y PR a develop. Informa de SHA, pruebas y bloqueos. No publiques releases.»

Nivel de razonamiento alto para auditoría/arquitectura y seguridad; medio para tareas rutinarias. Evitar repetir auditorías y leer archivos grandes innecesariamente. GitHub es fuente de verdad.
