#!/usr/bin/env python3
# ======================================================================
# HOOK: PreToolUse (Edit | Write | NotebookEdit)
# PROPÓSITO: impedir ediciones directas sobre `main`
#            EN ARCHIVOS DE ESTE REPOSITORIO.
#
# Por qué existe:
#   Una regla que no se puede diluir no va en prosa: va en un hook.
#   Traído de novocare-psp-backend, donde la regla escrita se violó dos
#   veces. En Reversso `main` es lo que se despliega a Hostinger.
#
# Por qué es Python y no bash:
#   Lee el payload de stdin para saber QUÉ archivo se edita, y así no
#   bloquea archivos fuera del repo (memoria en ~/.claude/, scratchpad).
#
# Diseño FAIL-OPEN (deliberado):
#   Solo deniega si se cumple TODO: el archivo está dentro del repo Y la
#   rama es positivamente `main`. Cualquier otra situación (fuera del
#   repo, no es repo git, git ausente, detached HEAD, error) → PERMITE.
#   Un hook que falla cerrado bloquearía todo trabajo; es peor que el
#   problema que resuelve.
#
# Escape explícito:
#   CLAUDE_ALLOW_DIRECT=1 → permite la edición directa.
# ======================================================================
import json
import os
import subprocess
import sys

PROTECTED = {"main"}

DENY_REASON = (
    "Estás en '{branch}' — rama protegida. Crea una rama de trabajo ANTES de editar:\n"
    "  • Funcionalidad, docs, refactor ... git checkout -b feature/<slug> main\n"
    "  • Arreglo urgente en producción ... git checkout -b hotfix/<slug> main\n"
    "Escape (solo si el usuario lo pide explícitamente): CLAUDE_ALLOW_DIRECT=1"
)


def allow() -> int:
    """Salida silenciosa = la herramienta procede normalmente."""
    return 0


def git(*args):
    """Ejecuta git y devuelve stdout limpio, o None si falla por cualquier razón.

    Sin anotación `str | None` a propósito: eso exige Python 3.10+ y estos
    hooks corren en la máquina de cada dev, no en el runtime de Lambda.
    """
    try:
        out = subprocess.run(
            ["git", *args],
            capture_output=True,
            text=True,
            timeout=5,
        )
    except (OSError, subprocess.SubprocessError):
        return None
    if out.returncode != 0:
        return None
    return out.stdout.strip()


def main() -> int:
    # ------------------------------------------------------------------
    # 1. Escape explícito del usuario — se respeta sin preguntar.
    # ------------------------------------------------------------------
    if os.environ.get("CLAUDE_ALLOW_DIRECT"):
        return allow()

    # ------------------------------------------------------------------
    # 2. Resolver la raíz del repositorio. Si no hay repo, no hay nada
    #    que proteger.
    # ------------------------------------------------------------------
    repo_root = git("rev-parse", "--show-toplevel")
    if not repo_root:
        return allow()
    repo_root = os.path.realpath(repo_root)

    # ------------------------------------------------------------------
    # 3. ¿El archivo objetivo pertenece a este repositorio?
    #    Este es el fix: antes se bloqueaba cualquier edición estando en
    #    main, incluso de archivos ajenos al repo.
    # ------------------------------------------------------------------
    try:
        payload = json.load(sys.stdin)
    except Exception:
        payload = {}

    target = (payload.get("tool_input") or {}).get("file_path") or ""

    if target:
        target_abs = os.path.realpath(os.path.abspath(target))
        # os.path.commonpath evita el falso positivo de startswith() con
        # nombres de directorio que comparten prefijo (p.ej. /repo-viejo).
        try:
            inside = os.path.commonpath([target_abs, repo_root]) == repo_root
        except ValueError:
            # Rutas en volúmenes distintos → no comparables → fuera.
            inside = False
        if not inside:
            return allow()

    # Sin file_path (no debería pasar con Edit/Write/NotebookEdit): se cae
    # al chequeo de rama, que es la postura protectora para el repo.

    # ------------------------------------------------------------------
    # 4. Denegar solo en las ramas protegidas.
    #    `--show-current` devuelve vacío en detached HEAD, que es el
    #    estado durante un `git flow release/hotfix finish`.
    # ------------------------------------------------------------------
    branch = git("branch", "--show-current")
    if not branch or branch not in PROTECTED:
        return allow()

    print(
        json.dumps(
            {
                "hookSpecificOutput": {
                    "hookEventName": "PreToolUse",
                    "permissionDecision": "deny",
                    "permissionDecisionReason": DENY_REASON.format(branch=branch),
                }
            }
        )
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
