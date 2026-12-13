#!/usr/bin/env bash
# Tiny dependency-free terminal UI toolkit for the dev setup scripts.
# Source it, don't execute it. Pure bash + ANSI.
#
# Non-interactive behaviour: when stdin is not a TTY, or UI_YES=1 (--yes),
# every prompt returns its default without asking.
#
#   ui_banner "Title" "subtitle"
#   ui_step "Doing a thing"            numbered via UI_STEP_TOTAL
#   ui_info|ui_ok|ui_warn|ui_err "msg"
#   ui_ask VAR "Prompt" default        value of VAR in the environment wins
#   ui_confirm "Question?" [y|n]       exit status 0 = yes
#   ui_choose VAR "Prompt" a b c       arrow keys / j k / 1-9, Enter to pick
#   ui_run "Label" cmd args...         spinner, log is shown on failure
#   env_get FILE KEY / env_set FILE KEY VALUE

if [ -t 1 ] && [ -z "${NO_COLOR:-}" ]; then
    C_RESET=$'\033[0m'; C_BOLD=$'\033[1m'; C_DIM=$'\033[2m'
    C_RED=$'\033[31m'; C_GREEN=$'\033[32m'; C_YELLOW=$'\033[33m'
    C_BLUE=$'\033[34m'; C_MAGENTA=$'\033[35m'; C_CYAN=$'\033[36m'
else
    C_RESET=''; C_BOLD=''; C_DIM=''; C_RED=''; C_GREEN=''
    C_YELLOW=''; C_BLUE=''; C_MAGENTA=''; C_CYAN=''
fi

UI_YES="${UI_YES:-0}"
UI_STEP_TOTAL="${UI_STEP_TOTAL:-0}"
UI_STEP_N=0

ui_interactive() { [ "$UI_YES" != 1 ] && [ -t 0 ] && [ -t 1 ]; }

ui_banner() {
    local title="$1" sub="${2:-}" w=$(( ${#1} + 6 )) pad
    [ "${#sub}" -gt "${#title}" ] && w=$(( ${#sub} + 6 ))
    local bar; bar=$(printf '─%.0s' $(seq 1 "$w"))
    printf '\n%s╭%s╮%s\n' "$C_MAGENTA" "$bar" "$C_RESET"
    pad=$(printf '%*s' $(( w - 4 - ${#title} )) '')
    printf '%s│%s  %s%s%s%s  %s│%s\n' "$C_MAGENTA" "$C_RESET" "$C_BOLD" "$title" "$C_RESET" "$pad" "$C_MAGENTA" "$C_RESET"
    if [ -n "$sub" ]; then
        pad=$(printf '%*s' $(( w - 4 - ${#sub} )) '')
        printf '%s│%s  %s%s%s%s  %s│%s\n' "$C_MAGENTA" "$C_RESET" "$C_DIM" "$sub" "$C_RESET" "$pad" "$C_MAGENTA" "$C_RESET"
    fi
    printf '%s╰%s╯%s\n\n' "$C_MAGENTA" "$bar" "$C_RESET"
}

ui_step() {
    UI_STEP_N=$(( UI_STEP_N + 1 ))
    local n="$UI_STEP_N"
    [ "$UI_STEP_TOTAL" -gt 0 ] && n="$UI_STEP_N/$UI_STEP_TOTAL"
    printf '\n%s%s▸ [%s]%s %s%s%s\n' "$C_BOLD" "$C_CYAN" "$n" "$C_RESET" "$C_BOLD" "$*" "$C_RESET"
}
ui_info() { printf '  %s•%s %s\n' "$C_BLUE" "$C_RESET" "$*"; }
ui_ok()   { printf '  %s✔%s %s\n' "$C_GREEN" "$C_RESET" "$*"; }
ui_warn() { printf '  %s!%s %s\n' "$C_YELLOW" "$C_RESET" "$*" >&2; }
ui_err()  { printf '  %s✘%s %s\n' "$C_RED" "$C_RESET" "$*" >&2; }
ui_die()  { ui_err "$*"; exit 1; }

# ui_ask VAR "Prompt" default [secret]
ui_ask() {
    local var="$1" prompt="$2" default="${3:-}" secret="${4:-}" reply=''
    if [ -n "${!var:-}" ]; then return 0; fi
    if ui_interactive; then
        printf '  %s?%s %s %s[%s]%s ' "$C_MAGENTA" "$C_RESET" "$prompt" "$C_DIM" "${default:-none}" "$C_RESET" >&2
        if [ -n "$secret" ]; then read -rs reply; echo >&2; else read -r reply; fi
    fi
    printf -v "$var" '%s' "${reply:-$default}"
}

# ui_confirm "Question?" [y|n]  → 0 for yes
ui_confirm() {
    local q="$1" def="${2:-y}" hint reply
    [ "$def" = y ] && hint='Y/n' || hint='y/N'
    if ! ui_interactive; then [ "$def" = y ]; return; fi
    printf '  %s?%s %s %s[%s]%s ' "$C_MAGENTA" "$C_RESET" "$q" "$C_DIM" "$hint" "$C_RESET" >&2
    read -r reply
    reply="${reply:-$def}"
    case "$reply" in [Yy]*) return 0 ;; *) return 1 ;; esac
}

# ui_choose VAR "Prompt" option...   (first option is the default)
ui_choose() {
    local var="$1" prompt="$2"; shift 2
    local opts=("$@") sel=0 n=$# key i
    if [ -n "${!var:-}" ]; then return 0; fi
    if ! ui_interactive; then printf -v "$var" '%s' "${opts[0]}"; return 0; fi
    printf '  %s?%s %s %s(↑/↓, Enter)%s\n' "$C_MAGENTA" "$C_RESET" "$prompt" "$C_DIM" "$C_RESET" >&2
    printf '\033[?25l' >&2
    trap 'printf "\033[?25h" >&2' RETURN
    while :; do
        for i in "${!opts[@]}"; do
            if [ "$i" -eq "$sel" ]; then printf '\r\033[K    %s❯ %s%s\n' "$C_CYAN$C_BOLD" "${opts[$i]}" "$C_RESET" >&2
            else printf '\r\033[K      %s%s%s\n' "$C_DIM" "${opts[$i]}" "$C_RESET" >&2; fi
        done
        IFS= read -rsn1 key
        case "$key" in
            $'\033') read -rsn2 -t 0.01 key
                case "$key" in '[A') sel=$(( (sel + n - 1) % n )) ;; '[B') sel=$(( (sel + 1) % n )) ;; esac ;;
            k) sel=$(( (sel + n - 1) % n )) ;;
            j) sel=$(( (sel + 1) % n )) ;;
            [1-9]) [ "$key" -le "$n" ] && sel=$(( key - 1 )) ;;
            '') break ;;
        esac
        printf '\033[%dA' "$n" >&2
    done
    printf -v "$var" '%s' "${opts[$sel]}"
}

# ui_run "Label" cmd args...   spinner while running; output kept in a log
ui_run() {
    local label="$1"; shift
    local log; log=$(mktemp)
    if ! ui_interactive; then
        ui_info "$label"
        if "$@" >"$log" 2>&1; then rm -f "$log"; return 0; fi
        ui_err "$label failed:"; sed 's/^/      /' "$log" >&2; rm -f "$log"; return 1
    fi
    "$@" >"$log" 2>&1 &
    local pid=$! i=0 frames='⠋⠙⠹⠸⠼⠴⠦⠧⠇⠏'
    printf '\033[?25l'
    while kill -0 "$pid" 2>/dev/null; do
        printf '\r  %s%s%s %s' "$C_CYAN" "${frames:i++%${#frames}:1}" "$C_RESET" "$label"
        sleep 0.1
    done
    printf '\033[?25h'
    if wait "$pid"; then
        printf '\r\033[K  %s✔%s %s\n' "$C_GREEN" "$C_RESET" "$label"; rm -f "$log"; return 0
    fi
    printf '\r\033[K  %s✘%s %s\n' "$C_RED" "$C_RESET" "$label"
    sed 's/^/      /' "$log" >&2; rm -f "$log"; return 1
}

env_get() { # FILE KEY
    [ -f "$1" ] && sed -n "s/^$2=//p" "$1" | tail -n1
}

env_set() { # FILE KEY VALUE — replace in place, or append
    local file="$1" key="$2" value="$3" tmp
    touch "$file"
    if grep -q "^$key=" "$file"; then
        tmp=$(mktemp)
        awk -v k="$key" -v v="$value" 'BEGIN{FS=OFS="="} $1==k {print k "=" v; next} {print}' "$file" >"$tmp"
        cat "$tmp" >"$file"; rm -f "$tmp"   # keep the file's inode/perms (bind mounts)
    else
        printf '%s=%s\n' "$key" "$value" >>"$file"
    fi
}
