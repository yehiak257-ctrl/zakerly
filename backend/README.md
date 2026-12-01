# Zakerly Backend

Laravel 13 REST API for Zakerly, a RAG study assistant.

## Stack

- PHP 8.4, Laravel 13
- MySQL 8.4
- Redis (queue and cache, via predis)
- Sanctum for token auth
- Gemini through laravel/ai
- Docker Compose

## Architecture

```
Route -> Form Request -> Controller (+ Policy) -> Service -> Model -> Resource
```

- `app/Http/Controllers/Api/V1`: thin controllers
- `app/Http/Requests`: validation
- `app/Services`: business logic (`ChatService`, `DocumentService`, `ExamService`, `PaymentService`, ...)
- `app/Jobs/ProcessDocument.php`: extracts text, chunks it, creates embeddings
- `app/Policies`: ownership rules (Subject, Conversation, ExamAttempt)
- `app/Exceptions/ApiException.php`: one exception type for API errors
- `app/Http/Resources`: JSON response shape

## API

Base URL: `/api/v1`

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/register`, `/login` | Auth (rate limited) |
| POST | `/logout` | Logout |
| GET | `/me` | Current user |
| GET, POST, DELETE | `/subjects` | Subjects |
| POST | `/subjects/{subject}/documents` | Upload a file |
| GET | `/subjects/{subject}/documents` | List files |
| GET | `/documents/{document}` | File status |
| POST | `/documents/{document}/retry` | Retry processing |
| POST | `/subjects/{subject}/chat` | Ask a question |
| GET | `/subjects/{subject}/conversations` | List conversations |
| GET | `/conversations/{conversation}/messages` | Messages |
| DELETE | `/conversations/{conversation}` | Delete conversation |
| POST | `/documents/{document}/study-pack` | Generate a study pack |
| POST | `/documents/{document}/exam-bank` | Generate exam questions |
| POST | `/documents/{document}/exams` | Start an exam |
| POST | `/exams/{examAttempt}/submit` | Submit answers |
| GET | `/plans` | Subscription plans |
| GET, POST | `/payment-requests` | Manual payment requests |

Admin only (`/admin`): stats, payment requests (approve and reject), users and subscriptions, reports.

Rate limits: chat 10/min, uploads 5/min, auth 5/min per IP.

## Run with Docker

```
cp .env.example .env
```

Add this to `.env`:

```
GEMINI_API_KEY=your_key
```

Then:

```
docker compose up -d
```

Services: `app` (API on port 8000), `worker` (queue), `mysql`, `redis`. Migrations run when `app` starts.

## Run tests

```
docker compose exec app php artisan test
```

## Notes

- Embeddings are stored as JSON and compared with cosine similarity in PHP. Moving to a vector database is on the roadmap.
- Update CORS in `config/cors.php` before deploying.
