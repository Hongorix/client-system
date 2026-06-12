# Internal Customer Support System

Nette PHP 8.2 application for operators to search customers, add customers, review activity history, add activities, and add activity comments without full page reloads. The database target is MariaDB 11.x and list navigation uses keyset paging.

## Start From Zero

```bash
docker compose up --build
```

Open [http://localhost:8080/customers](http://localhost:8080/customers).

The app container waits for MariaDB, runs migrations, and creates a demo dataset when the customer table is empty. The default demo dataset is 5,000 customers with generated activities and comments.

## Useful Commands

```bash
docker compose exec app php bin/console app:migrate
docker compose exec app php bin/console app:generate-data --mode=demo --customers=5000 --activities-per-customer=3 --comments-per-activity=1
docker compose exec app php bin/console app:generate-data --mode=large --customers=50000000 --activities-per-customer=3 --comments-per-activity=1 --batch=100000
docker compose exec app composer validate --strict
docker compose exec app sh -lc "find app bin www -name '*.php' -print0 | xargs -0 -n1 php -l"
rg -n "\\bOFFSET\\b|LIMIT\\s+[0-9]+\\s*," app database www
```

Data generation runs one stored-procedure batch per command loop and prints progress after each finished batch.

Use this to reset all local data:

```bash
docker compose down -v
```

## Architecture

The implementation follows a layered Nette structure:

- `app/Presentation` has HTML and API presenters plus Latte templates
- `app/Domain` has validators, services, cursor/page-key handling, and service contracts
- `app/Infrastructure` has MariaDB repositories, migrations, and generation orchestration
- `database/migrations` has schema, seeds, indexes, and SQL procedures
- `www/assets/app.js` has vanilla JavaScript for theme switching, modal behavior, activity loading, and comment AJAX

More detail is in [docs/architecture.md](docs/architecture.md).

## API

Customer search endpoint:

```http
GET /api/customers
```

Supported query parameters:

- `search-by`: `name`, `email`, or `nickname`
- `search`: prefix search value. For `name`, enter first and last name, for example `Victor Zimmerman`
- `active`: `true`, `false`, or omitted
- `ordering-date`: `desc` or `asc`; default is `desc`
- `limit`: 1 to 100; default is `25`
- `page-index`: boundary customer id returned in `paging.next_params` or `paging.previous_params`
- `page-direction`: `next` or `previous`; default is `next`

No parameter is required. Without query parameters the endpoint returns the first 25 customers ordered by date descending.

Example:

```bash
curl "http://localhost:8080/api/customers?search-by=name&search=Adele%20Adams&active=true&ordering-date=desc&limit=2"
```

Response shape:

```json
{
  "data": [
    {
      "id": 1,
      "first_name": "Adele",
      "last_name": "Adams",
      "nickname": "anchor1",
      "email": "adele.adams.1@example.test",
      "active": true,
      "created_at": "2026-01-01 00:00:01"
    }
  ],
  "paging": {
    "previous_params": null,
    "next_params": {
      "page-index": 1,
      "page-direction": "next"
    },
    "limit": 2,
    "page_count": 1
  },
  "filters": {
    "search-by": "name",
    "search": "adele adams",
    "active": true,
    "ordering-date": "desc"
  }
}
```

To request the next page, keep the same filter and ordering parameters and add the returned `next_params`:

```bash
curl "http://localhost:8080/api/customers?search-by=name&search=Adele%20Adams&active=true&ordering-date=desc&limit=2&page-index=1&page-direction=next"
```

To go back, use `paging.previous_params` from the current response.

## Pagination And Search Strategy

SQL `OFFSET` is not used. Customer search uses keyset paging by customer id with the indexed `created_at, id` ordering. The API accepts only `page-index` and loads the boundary row internally, so clients do not need to send a timestamp. Activity history uses cursor-style paging. Comments are loaded for the activities returned on the current activity page.

Search supports prefix matching only for the selected search mode. Substring and fuzzy search are intentionally excluded because they do not have predictable latency on 50M to 100M customers without a dedicated search engine or separate token index.

Expected indexed access paths:

- name search: `(last_name_norm, first_name_norm, is_active, created_at, id)`
- email search: `(email, is_active, created_at, id)`
- nickname search: `(nickname_norm, is_active, created_at, id)`
- no-filter date listing: `(created_at, id)`
- activity history: `(customer_id, created_at, id)`
- comments: `(activity_id, created_at, id)`

## Data Generation

PHP does not generate `first_name`, `last_name`, `nickname`, or `email` row by row. PHP only calls MariaDB procedures:

- `generate_customers(target, batch)`
- `generate_activities(activities_per_customer, batch)`
- `generate_comments(comments_per_activity, batch)`

MariaDB uses seed tables and set based `INSERT ... SELECT` expansion over digit tables. Names are selected by modulo over seed tables. Emails and nicknames include the generated numeric customer id, so they are unique and deterministic.

This is faster for large datasets because it avoids per row PHP loops, minimizes network round trips, and lets MariaDB create rows close to storage in batches.

Large mode example:

```bash
docker compose exec app php bin/console app:generate-data --mode=large --customers=50000000 --activities-per-customer=3 --comments-per-activity=1 --batch=50000
```

For 50M customers, use a machine with fast SSD storage and enough disk for customer, activity, comment, and secondary index data. Runtime depends heavily on storage and buffer pool size. For stress testing, increase `--batch` up to 1,000,000 and tune MariaDB memory in `docker-compose.yml`.

## Security

- SQL uses prepared statements and bound values
- sort SQL is whitelisted
- search input is length limited and normalized
- customer, activity, and comment input is trimmed or normalized and capped by field limits
- customer, activity, and comment POSTs require a session CSRF token
- Latte escapes template output
- JSON validation errors use `422`
- manager authentication is not implemented yet; current POST actions are public inside the app

CSRF is included on mutating HTML forms because the app already uses a browser session for CSRF tokens and flash messages. It prevents blind cross site form submits from a browser session and keeps the form flow ready for manager authentication. It is not an authorization layer. Until manager authentication is added, write actions must still be treated as internal only.

## Assumptions

- MariaDB 11.x is the supported database engine
- prefix search is sufficient for v1 operator workflows
- customer search supports previous and next page navigation with keyset links
- manager authentication is a planned improvement and comments currently use `Demo Operator`
- Flowbite and Tailwind are loaded from public CDN assets; the layout includes small custom theme override CSS

## Known Limitations

- changing generated activity density after a run only applies to newly generated customers because generation uses high water marks
- substring and typo tolerant search require a future search adapter
- foreign keys are enabled for clarity and integrity but may be relaxed in a sharded high write deployment
- demo startup is intentionally small compared with the 50M plus benchmark path

## Future Improvements

- add manager authentication for HTML pages and API/write endpoints
- add audited operator ids for customers, activities, and comments
- add role checks for manager-only actions
- add read replicas for search and detail reads
- add OpenSearch or Elasticsearch for substring and typo tolerant matching
- add archived activity partitioning for very large history tables
- add a benchmark profile with production sized MariaDB settings
