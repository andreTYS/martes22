#!/usr/bin/env bash
# Uso: sql/restaurar.sh [escenario] [base]
# Ejemplo: MYSQL="mysql -uroot -p" sql/restaurar.sh correctiva_0910
set -euo pipefail
cd "$(dirname "$0")"
ESCENARIO="${1:-correctiva_0910}"
BASE="${2:-mantenimiento}"
MYSQL="${MYSQL:-mysql -uroot}"
cat 01_esquema.sql 02_procedimiento.sql 03_datos.sql "escenarios/$ESCENARIO.sql" \
  | $MYSQL --default-character-set=utf8mb4 "$BASE"
echo "Base '$BASE' restaurada con el escenario '$ESCENARIO'."
