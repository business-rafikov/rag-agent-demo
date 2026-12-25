# Cloud development environment (checked 2026-12-25)

| Item | Result |
|---|---|
| Docker 29.10.2, Compose 5.8.1 | Works, but `dockerd` must be started by hand in each session |
| Resources | 4 CPUs, 15 GB memory, no GPU, about 60 GB free disk |
| Push to `main` | Allowed: branch unprotected, dry run succeeded |
| Docker Hub, Packagist, npm, PyPI, GitHub | Reachable |
| Claude API | Reachable; no API key configured |
| Voyage API | Blocked by network settings; no API key |
| Hugging Face (BGE-M3 download) | Blocked by network settings |
| deb.debian.org (OCR and fonts in images) | Blocked by network settings, image build fails |
| Storage | Temporary: only pushed work survives |

- Image builds need `--network=host` plus the proxy address and CA certificate as build input. These must stay optional, so that `docker compose up` works unchanged on a normal machine.
- "Starts on an empty machine" can be tested here only from a clean clone, not on a separate computer.
