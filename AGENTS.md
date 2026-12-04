# Fatturino (application repo)

Production electronic invoicing app. Local site: `https://fatturino.test` (demo credentials). Sibling control plane: `../fatturino-cloud` (Ploi tenants, Stancl tenancy ops, billing).

## Must-read project memory

Before changing Cloud/tenancy/self-hosted boundaries, read:

- [docs/agent-memory/cloud-boundary-discipline.md](docs/agent-memory/cloud-boundary-discipline.md) — Cloud gates stay at edges; fiscal domain stays Cloud-agnostic; PR review smell and test safety net

Index: [docs/agent-memory/README.md](docs/agent-memory/README.md). ADRs: [docs/decisions/README.md](docs/decisions/README.md).
