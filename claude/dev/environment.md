# Cloud development environment (checked 2026-12-25)

| Item | Result |
|---|---|
| Docker 29.10.2, Compose 5.8.1 | Works, but `dockerd` must be started by hand in each session |
| Resources | 4 CPUs, 15 GB memory, no GPU, about 60 GB free disk |
| Push to `main` | Technically possible, because the branch is unprotected, but forbidden by the rule in [CLAUDE.md](../../CLAUDE.md) |
| Docker Hub, Packagist, npm, PyPI, GitHub | Reachable |
| Paid AI APIs | No key configured |
| Debian packages | Reachable since the owner allowed it. Test image built with Tesseract 5.5.0 and all 8 languages (Amharic added and tried on one sample scan) |
| Hugging Face (BGE-M3) | Reachable, model files included |
| MariaDB packages (`archive.mariadb.org`, `hasky.mariadb.org`) | Reachable since the owner allowed them; image with Mroonga built |
| Storage | Temporary: only pushed work survives |

- Image builds need `--network=host` plus the proxy address and CA certificate as build input. These must stay optional, so that `docker compose up` works unchanged on a normal machine.
- "Starts on an empty machine" can be tested here only from a clean clone, not on a separate computer.
