# Fatturino (application repo)

Production electronic invoicing app. Local site: `https://fatturino.test` (demo credentials). Sibling control plane: `../fatturino-cloud` (Ploi tenants, Stancl tenancy ops, billing).

## Must-read project memory

Before changing Cloud/tenancy/self-hosted boundaries, read:

- [docs/agent-memory/cloud-boundary-discipline.md](docs/agent-memory/cloud-boundary-discipline.md) — Cloud gates stay at edges; fiscal domain stays Cloud-agnostic; PR review smell and test safety net

Before adding or changing MCP tools or `/api/v1` integration abilities, read:

- [docs/agent-memory/mcp-rest-ability-parity.md](docs/agent-memory/mcp-rest-ability-parity.md) — MCP and REST domain abilities stay in lockstep

On `main` (dev), keep `[Unreleased]` current in both changelogs when shipping meaningful changes:

- [docs/agent-memory/release-changelog-discipline.md](docs/agent-memory/release-changelog-discipline.md) — Unreleased on main; bump only moves notes at release

Before adding or changing UI/user-facing strings for localization:

- [docs/agent-memory/i18n-foundation.md](docs/agent-memory/i18n-foundation.md) — Italian is source of truth; native Laravel `__()` only; residual extraction inventory

Index: [docs/agent-memory/README.md](docs/agent-memory/README.md). ADRs: [docs/decisions/README.md](docs/decisions/README.md).
