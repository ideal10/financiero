# Contributing

## Branches

Branch off `main` and name the branch `<type>/<short-topic>` in kebab-case:

| Prefix      | Use for                                           | Example                    |
|-------------|---------------------------------------------------|----------------------------|
| `feature/`  | New functionality                                 | `feature/multi-tenancy`    |
| `fix/`      | Bug fixes                                         | `fix/recibo-caja-estado`   |
| `refactor/` | Restructuring without behavior change             | `refactor/predial-routes`  |
| `chore/`    | Tooling, dependencies, CI, housekeeping           | `chore/upgrade-php-8.5`    |
| `docs/`     | Documentation only                                | `docs/local-development`   |

Use `feature/`, not `feat/`. To rename a pushed branch, use GitHub's rename
(the branch settings page, or
`gh api -X POST repos/ideal10/financiero/branches/<old>/rename -f new_name=<new>`)
so open pull requests follow it; pushing a new branch and deleting the old one
closes them.

## Commits

Commit subjects follow [Conventional Commits](https://www.conventionalcommits.org/):
`<type>(<optional scope>): <summary>`, e.g. `feat(api): book AMS agreement payments in accounting`.
Common types: `feat`, `fix`, `refactor`, `chore`, `build`, `docs`, `ci`.

Note the commit type is `feat`, while the branch prefix is `feature/`.

CI checks every pushed commit with commitlint (`commitlint.config.cjs`:
English only, header up to 100 characters, lower-case subject, no AI
trailers). Check before pushing with `just commitlint`, which lints the
commits not on `origin/main` (or `just commitlint <from> <to>`). It runs on
the host, not through `./sail`: the repository is a submodule of ams and git
does not work in the container.

## Deployment

Pushes to `main` build and publish a staging image
(`.github/workflows/deploy-staging.yml`), which triggers a staging
deployment. Production deploys (`.github/workflows/deploy.yml`) are disabled
for automatic runs for now; use the workflow's manual dispatch to trigger one.
