# Zakerly (ذاكرلي)

A RAG-based study assistant. Students upload their course files, then ask questions and take exams based only on their own material.

## Features

- Register and login with token auth (Laravel Sanctum)
- Subjects: organize files by subject
- Upload PDF, TXT, DOCX files (up to 20 MB)
- Background processing: text extraction, chunking, and embeddings
- Chat with your files (RAG): answers come from the uploaded material
- Exams generated from the files, with grading
- Study packs and document summaries
- Plans and usage tracking with manual payment requests
- Admin panel: users, payments, stats, reports
- Arabic and English UI, dark mode

## Tech Stack

- Backend: Laravel 13, PHP 8.4
- AI: Gemini through laravel/ai (embeddings and generation)
- Frontend: Vue 3 + Vite
- Database: MySQL 8.4
- Queue and cache: Redis
- Auth: Sanctum
- Authorization: Policies and Gate
- Infra: Docker Compose (app, worker, mysql, redis)

## How RAG works here

1. The user uploads a file.
2. A queued job (`ProcessDocument`) extracts the text and splits it into chunks.
3. Each chunk gets an embedding, stored in the database.
4. When the user asks a question, the question is embedded and the most similar chunks are found with cosine similarity.
5. The chunks are sent to the model as context, and the model answers from them.

## Project Structure

```
zakerly/
  backend/    Laravel API (controllers, services, policies, jobs)
  frontend/   Vue 3 app
```

Backend layers: Route -> Form Request -> Controller (+ Policy) -> Service -> Model -> Resource.
Errors use a custom `ApiException`.

## Run with Docker

1. Copy the env file and add your Gemini key:

```
cd backend
cp .env.example .env
```

2. Set `GEMINI_API_KEY` in `backend/.env`, then run:

```
docker compose up -d
```

The API runs at `http://localhost:8000/api/v1`. Migrations run automatically.

3. Run the frontend:

```
cd frontend
npm install
npm run dev
```

Open `http://localhost:5173`.

Stop everything with `docker compose down` (add `-v` to delete the data).

## Run tests

```
docker compose exec app php artisan test
```

## Roadmap

- Cache repeated answers
- S3 storage for uploads
- Vector search with pgvector
- Deploy to a VPS with HTTPS

## Author

Yehia Kamel Yehia
