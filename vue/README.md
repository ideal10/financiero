# `vue/` — vendored Vue 2.6.11 (repo root)

This directory is a **second, independent vendored copy of Vue 2** (`vue.js` /
`vue.min.js`, version 2.6.11), separate from the npm-managed `vue` package
(`node_modules/vue`, version 2.5.16) that most pages actually rely on today.
It predates the multi-tenancy/Vue migration work done in commit `8e022bb09`
on `refactor/docker`, which moved the old `Librerias/vue/vue.min.js` (2.5.16)
to `node_modules/vue` but left this directory untouched.

## Do not delete without checking usage first

PHP pages reference this file directly via `<script src="vue/vue.min.js">`.
Because script tags execute in order and each one redefines the global
`Vue`, pages fall into two groups:

- **Dual-load pages**: load `vue/vue.min.js` (2.6.11) first, then later load
  `node_modules/vue/dist/vue.min.js` (2.5.16). The later tag wins, so these
  pages actually run on 2.5.16 today — the 2.6.11 load is currently a no-op
  at runtime, but removing it silently changes the page's history/safety net.
- **Exclusive-load pages**: load only `vue/vue.min.js` (2.6.11), with no
  npm-Vue fallback. These genuinely depend on 2.6.11 behavior. Deleting this
  directory breaks them immediately.

Do not treat this directory as redundant dead weight just because the old
`Librerias/vue` copy was migrated to npm — that migration did not cover this
directory.

## Reproducing the current file lists

Numbers drift as pages change, so don't trust a hardcoded count — regenerate
these lists from the repo root before making any decision:

```bash
# Files loading root vue/vue.min.js at all
grep -rl "vue/vue\.min\.js" --include="*.php" . | sort

# Files loading the npm-managed Vue (node_modules/vue)
grep -rl "node_modules/vue" --include="*.php" . | sort

# Exclusive-load: root vue/vue.min.js only, no node_modules/vue fallback
# (these break immediately if this directory is deleted)
comm -23 \
  <(grep -rl "vue/vue\.min\.js" --include="*.php" . | sort) \
  <(grep -rl "node_modules/vue" --include="*.php" . | sort)

# Dual-load: both scripts present (node_modules/vue silently wins today)
comm -12 \
  <(grep -rl "vue/vue\.min\.js" --include="*.php" . | sort) \
  <(grep -rl "node_modules/vue" --include="*.php" . | sort)
```

As of 2026-07-23 this was 22 exclusive-load files and 435 dual-load files.

## Before deleting this directory

1. Run the "exclusive-load" grep above and migrate/verify each file works on
   Vue 2.5.16 (`node_modules/vue`), or otherwise handle the 2.6.11 dependency.
2. Only then remove the `vue/vue.min.js` (and `vue/vue.js`) script tags and
   this directory.
