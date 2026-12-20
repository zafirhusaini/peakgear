# Contributing to PeakGear Rent

## GitHub Workflow

### Branch strategy

| Branch | Purpose |
| --- | --- |
| `main` | Integrated project maintained by the Project Manager |
| `customer_catalogue` | Member 1 — Customer Catalogue |
| `customer_booking` | Member 2 — Customer Booking |
| `admin_inventory` | Member 3 — Administrator Inventory |
| `admin_rentals` | Member 4 — Administrator Rentals |

### Development and submission

1. Open your local Git clone and switch to your assigned branch. Example for Member 1:

   ```bash
   git fetch origin
   git switch customer_catalogue
   git pull --ff-only origin customer_catalogue
   ```

2. Study your assigned files, implement improvements and test on localhost.
3. Review your changes and stage only the files you intentionally modified:

   ```bash
   git status
   git diff
   git add app/Views/catalogue.php
   git diff --cached
   git commit -m "fix: improve equipment catalogue filtering"
   git push origin customer_catalogue
   ```

   The branch, file and commit message are examples; replace them with your own assigned branch and actual changes.

4. Open GitHub and create a pull request with `main` as the base and your assigned branch as the compare branch.
5. Describe the changes, affected files, testing performed and any remaining issues. Include screenshots where useful.
6. Wait for the Project Manager to review and integrate the contribution. Do not merge your own pull request.

Members using GitHub's web interface may upload individual modified files to their original paths on their assigned branch, as permitted by the group instructions. Do not upload the complete application archive.

## Contribution Guidelines

- Use your own GitHub account and work only on your assigned module and branch.
- Maintain existing filenames, folder structure, MVC conventions and coding style.
- Keep code clean, structured and appropriately commented.
- Coordinate changes to shared controllers, models, styles, scripts, database schema and security configuration with the Project Manager.
- Commit only intentional changes with descriptive commit messages.
- Test normal and invalid inputs, relevant CRUD operations, search/filtering, responsive layouts and PDF exports where applicable.
- Capture screenshots as functional testing evidence and for the assignment report.
- Review and understand any AI-assisted code before committing it. Every member must be able to explain their contribution during the presentation.
- Do not commit directly to `main` or merge your own pull request.

## Security Guidelines

### Files and data that must not be committed

- Actual `.env` files, database credentials, API keys and other secrets.
- Private SQL dumps, customer information, contact details and password hashes.
- Runtime logs, cache and session contents.
- The generated `vendor/` directory and complete project ZIP archives.
- Private or sensitive uploaded files and unredacted testing screenshots.

Maintain appropriate `.gitignore` rules. Keep `composer.json`, `composer.lock`, safe environment templates and approved sanitised schema/seed files under version control. Check staged changes before every commit.

### Application and deployment security

- Preserve password hashing, input validation and role-based access controls.
- Do not bypass authentication or authorisation to resolve bugs.
- Use synthetic test data and share test credentials privately.
- Keep development mode and local database credentials restricted to localhost.
- For online hosting, use production settings, HTTPS and hosting-specific credentials. Configure the web root to expose only `public/` where possible and protect private application files.
- Refer to [deployment security guidance](#application-and-deployment-security) for production packaging and rollback instructions.

### Academic use and support

PeakGear Rent is an academic group project. Third-party images, assets and dependencies remain subject to their respective licences and attribution requirements. Contact the Project Manager through the group's agreed communication channel for installation, access, integration and technical support.
