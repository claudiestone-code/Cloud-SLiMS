# Cloud-SLiMS

Cloud-SLiMS adapts the open-source SLiMS 9 Bulian library system for SMPN 174 Jakarta. The local demonstration supports public catalog search and staff workflows for books, copies, membership, loans, returns, and database export.

**Submission environment.** The runnable build uses Docker with demonstration records. Implementation at the school remains pending. Jagoan Hosting shared hosting is the planned production environment.

## Dependencies

- Git and Docker Desktop, or Docker Engine with the Docker Compose plugin
- A web browser and free local application and database ports
- Internet access for the first image build. Docker installs the PHP extensions and Composer dependencies.

The Docker build uses PHP 8.3.13 with Apache, and Compose uses the `mariadb:lts` image. The 3 December verification used MariaDB 12.3.3.

## Configure and run

1. Clone the full repository history and check out the submission branch.

   ```sh
   git clone --branch design-revisions https://github.com/claudiestone-code/Cloud-SLiMS.git
   cd Cloud-SLiMS
   ```

2. From the repository root, copy the example configuration on a fresh checkout.

   ```sh
   cp .env.example .env
   ```

   | Setting | Local demonstration |
   |---|---|
   | `HTTP_PORT` | Browser port. Default `8881`. |
   | `DB_PORT` | Host-side database port. Default `3307`. The app uses port `3306` inside Docker. |
   | `APP_ENV` | Use `production` for a demo with normal error handling. |
   | `DB_USER` | The supplied local Compose setup uses `root`. |
   | `DB_PASS` | Replace the example value with a local database password. |
   | `DB_NAME` | Default `senayan`. |

   Keep .env local. The two published ports bind to loopback. Stop another SLiMS Compose instance using the service names `slims` and `db` before starting this one.

3. Build and start the application.

   ```sh
   docker compose config --quiet
   docker compose up -d --build
   docker compose ps
   ```

4. Open [the local catalog](http://localhost:8881/) using the port set in `HTTP_PORT`. On the first start with fresh volumes, wait for Apache to be ready, then retrieve the generated password for the `admin` account.

   ```sh
   docker compose exec -T --user root slims cat /run/slims/initial-admin-password
   ```

   Sign in and change it before recreating the container. On an existing installation, sign in with the password already set for that installation. Keep the password out of the repository and team notes.

5. Try a catalog search for **Linux In a Nutshell** or copy barcode **B00009**. To stop the services while retaining demo data, run `docker compose stop`. Use `docker compose up -d` to start them again.

### Sample data

The database container loads [the SLiMS schema](install/senayan.sql) and [the demo catalog](install/sampledata.sql) the first time it initializes an empty database volume. Existing volumes keep their records and do not reload the sample SQL. Create synthetic members for checkout demonstrations using the user guide. School records and credentials are excluded from the submission.

If startup fails, check `docker compose ps`, then review `docker compose logs --tail=60 db slims`. For port conflicts, change the local host ports in .env and run `docker compose up -d` again.

## Part B documentation

| Deliverable | Document |
|---|---|
| Full software usage | [Cloud-SLiMS user guide](docs/USER_GUIDE.md) |
| Test documentation | [Local verification and outstanding tests](docs/TESTING.md) |
| Defect log | [Defects and retest status](docs/DEFECT_LOG.md) |
| One-page maintenance note | [School IT handover](docs/MAINTENANCE_HANDOVER.pdf) |

The test record identifies the exact code revision used for the 25 recorded checks. The project history is available from the repository’s commit view or through `git log --oneline`. The project reuses SLiMS under the [GNU GPL v3](LICENSE).
