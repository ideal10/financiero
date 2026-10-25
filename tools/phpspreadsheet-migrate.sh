#!/usr/bin/env bash
# Migrates one module of PHPSPREADSHEET-MIGRATION.md from PHPExcel to
# PhpSpreadsheet and reports what still needs a look by hand.
#
#   tools/phpspreadsheet-migrate.sh <module>          migrate + check the unticked files
#   tools/phpspreadsheet-migrate.sh <module> --check  check only, change nothing
#   tools/phpspreadsheet-migrate.sh <module> --tick   tick the module's files as done
#
# Safe to re-run: Rector leaves already-migrated code alone, and only
# unticked files are processed.
set -euo pipefail

cd "$(dirname "$0")/.."

checklist=PHPSPREADSHEET-MIGRATION.md
module=${1:?usage: $0 <module> [--check|--tick]}
mode=${2:-}

mapfile -t files < <(awk -v m="$module" '
    /^## / { inside = ($0 ~ "^## Module: " m " ") }
    inside && /^- \[ \] `/ { gsub(/^- \[ \] `|`$/, ""); print }
' "$checklist")

if [[ ${#files[@]} -eq 0 ]]; then
    echo "No unticked files in module '$module'."
    exit 0
fi

if [[ $mode == --tick ]]; then
    awk -v m="$module" '
        /^## / { inside = ($0 ~ "^## Module: " m " ") }
        inside { sub(/^- \[ \] `/, "- [x] `") }
        { print }
    ' "$checklist" > "$checklist.tmp" && mv "$checklist.tmp" "$checklist"
    echo "Ticked ${#files[@]} files in '$module'."
    exit 0
fi

echo "== $module: ${#files[@]} files"

if [[ $mode != --check ]]; then
    vendor/bin/rector process --config tools/rector/phpspreadsheet.php \
        --clear-cache --no-progress-bar "${files[@]}" | tail -n 2
    php tools/rector/phpspreadsheet-import-names.php "${files[@]}"
fi

echo "== Syntax (php $(php -r 'echo PHP_VERSION;'))"
for file in "${files[@]}"; do
    php -l "$file" > /dev/null || echo "   ^ $file"
done

echo "== Left for review by hand"
grep -nE "\bPHPExcel|ByColumnAndRow|['\"](Excel2007|Excel5)['\"]|['\"](allborders|startcolor|endcolor)['\"]" \
    "${files[@]}" | grep -vE -e '->set(Title|Subject|Description|Keywords|Category)\(' || echo "   none"

echo "== PHPStan (PhpSpreadsheet calls only)"
# Level 2 is the lowest that checks method calls on PhpSpreadsheet objects;
# the legacy pages' own errors at that level are filtered out.
phpstan=$(vendor/bin/phpstan analyse --level 2 --no-progress --error-format=raw \
    --memory-limit=4G "${files[@]}" 2>/dev/null || true)
grep -E 'PHPExcel|PhpOffice|Spreadsheet|Worksheet|Style\\|Cell\\' <<< "$phpstan" || echo "   none"
