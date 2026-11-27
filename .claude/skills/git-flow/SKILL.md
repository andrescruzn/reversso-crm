---
name: git-flow
description: Flujo de ramas, commits, integración y push de Reversso CRM (main + feature/hotfix, merge --no-ff). Usar SIEMPRE antes de editar archivos del repo, y al crear rama, hacer commit, mergear, hacer push o desplegar.
allowed-tools: [Bash]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
  origen: "adaptado de novocare-psp-backend/.claude/skills/git-flow (sin develop ni tags: este repo despliega main)"
---

# Git Flow — Reversso CRM

## Ramas

| Rama | Sale de | Vuelve a | Para qué |
|---|---|---|---|
| `main` | — | — | Lo que está en producción. **Nunca se edita directo** (un hook lo bloquea) |
| `feature/<slug>` | `main` | `main` | Funcionalidad, mejora, docs, refactor |
| `hotfix/<slug>` | `main` | `main` | Arreglo urgente en producción |

Nombres en minúsculas con guiones: `feature/admin-bulk-approve`, `hotfix/login-419`.

## Flujo

```bash
git checkout main && git pull
git checkout -b feature/<slug>

# ...cambios, commits pequeños con sentido propio...
php artisan test
npm run build:css          # si cambiaron clases en vistas; public/css/crm.css se commitea

# → PREGUNTAR al usuario: "¿Cerramos la rama e integramos a main?"
git checkout main
git merge --no-ff feature/<slug>
git branch -d feature/<slug>

# → PEDIR CONFIRMACIÓN antes del push
git push origin main
```

Luego el despliegue va con el comando `/deploy`.

## Commits

Formato `tipo(ámbito): descripción en imperativo`, en español:

| Tipo | Cuándo |
|---|---|
| `feat` | Funcionalidad nueva |
| `fix` | Corrección |
| `refactor` | Cambio interno sin cambiar comportamiento |
| `test` | Tests |
| `docs` | Documentación, specs, skills |
| `chore` | Dependencias, configuración, limpieza |

Ejemplos: `fix(asistencia): impedir jornadas que se cruzan`, `docs(specs): spec de aprobación por lote`.

## Reglas duras

1. Nada se edita en `main`: primero la rama.
2. Se **pregunta** antes de cerrar (mergear) una rama.
3. **Push solo con confirmación explícita** del usuario. Nunca `--force` sobre `main`.
4. Tests en verde antes de mergear. El CI (`.github/workflows/tests.yml`) corre tests + `composer audit` en cada push.
5. Si el cambio tiene spec (`specs/`), el commit de cierre la marca como `Hecha`.

## Problemas conocidos al hacer push

- Se usa un token clásico de GitHub con permisos `repo` **y** `workflow` (sin `workflow` se rechaza cualquier push que toque `.github/workflows`).
- Si el usuario guardado en el llavero es otro: `git push https://<usuario>@github.com/andrescruzn/reversso-crm.git main`.
