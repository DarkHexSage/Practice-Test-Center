# Linux Practice Test Center

A browser-based Linux skills test: a real terminal on the left, timed challenges on the right, and **Verify** buttons that check the candidate's work on the server.

![image](https://github.com/user-attachments/assets/b879a3de-155e-468c-a0b2-318161719266)

## How it works

```
Browser ──HTTPS + login──> Caddy ──┬─> /terminal/*  ttyd (web terminal, user "candidate")
                                   └─> everything else  Apache + PHP (exam page + checkers)
                                             │ both mount
                                             ▼
                                   /challenge  (256 MB RAM disk, rebuilt on every start)
```

| Part | What it does |
|---|---|
| **terminal/** | Ubuntu 24.04 + [ttyd](https://github.com/tsl0922/ttyd). On start, `setup-challenges.sh` builds a fresh `/challenge` tree, then ttyd serves a `bash` shell as the unprivileged `candidate` user. |
| **web/** | `easy-test.php` (the exam page), `testcenter.js` (timer + Verify buttons) and the checkers `verify-challenge-easy1.php` / `verify-challenge-easy2.php`. These mount `/challenge` **read-only**. |

## Challenges

1. **Needle in a haystack**: find the flag buried in `/challenge` and write it to `/challenge/flag1.txt`.
2. **Compress the big file**: find the 118 MB `bigfile.txt` and compress it with one algorithm to **under 30 KB**, saved as `/challenge/bigfile.txt.xz` or `.7z`. Only LZMA gets there: bzip2 gives about 44 KB and gzip about 400 KB.

The checker for challenge 2 **decompresses** the archive and compares the content with the known SHA-256 of the original. A correct answer passes whatever xz/7z version or level was used. Symlinks, partial or padded files and decompression bombs are rejected.

## Security model

This app hands visitors a real shell, so it's built to be safe on a shared server:

| Control | Detail |
|---|---|
| **Login required** | Caddy basic auth protects the page *and* the terminal. `deploy.sh` generates the password. |
| **No internet from the shell** | The Docker network is `internal`, so the shell can't download tools, mine crypto or attack other hosts. |
| **Can't fill your disk** | The only writable space is a 256 MB RAM disk (`/challenge`) plus small tmpfs dirs. The system filesystem is read-only. |
| **Can't exhaust the server** | 512 MB memory, 0.75 CPU, 200 processes (stops fork bombs). |
| **No root** | `candidate` has no sudo. All capabilities are dropped and `no-new-privileges` is set. Apache runs as `www-data`. |
| **No cross-site terminal hijacking** | ttyd rejects WebSocket connections from other origins (`--check-origin`). |
| **Checkers trust nothing** | No shell strings (`proc_open` with argument arrays), symlinks rejected, size and time limits. |
| **Strict CSP** on the exam page | Only same-origin scripts. No inline JS. |

All terminal sessions share the same `/challenge` files, so run **one candidate at a time** and reset between them.

## Deploy (behind an existing Caddy)

Requires a Caddy container serving your domains (default name `stocky-caddy-1`) and a DNS A record for the new domain.

```bash
./deploy.sh testcenter.example.com
```

The script:
1. Generates the login and saves it in `.env`.
2. Builds and starts the containers.
3. Connects Caddy to the `practice_default` network.
4. Appends a site block with the login to your Caddyfile (after taking a backup).
5. Validates the Caddyfile and reloads Caddy.

At the end it prints the URL, user and password.

**Reset the exam** (fresh `/challenge`, ends open sessions):
```bash
docker compose restart terminal
```

**Change the password:** edit `ACCESS_PASSWORD` in `.env`. Then remove the site's block from your Caddyfile and run `./deploy.sh <domain>` again.

## Run locally

```bash
docker compose -f docker-compose.yml -f docker-compose.local.yml up -d --build
open http://localhost:8080/
```
There's no password locally. The port is bound to `127.0.0.1` only.
