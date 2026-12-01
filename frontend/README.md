# Zakerly Frontend

Vue 3 + Vite single page app for Zakerly.

## Features

- Register and login
- Upload files by subject and see their processing status
- Chat with your files
- Take exams generated from your files
- Plans, usage, and manual payment requests
- Admin panel
- Arabic and English (RTL and LTR), dark mode

## Structure

```
src/
  views/        Home, Login, Register, Files, Chat, Exam, Usage, Buy, Admin, NotFound
  components/   ExamRunner, Icon, Logo
  api.js        API calls
  store.js      shared state
  i18n.js       translations
  main.js       app entry
```

## Run

The backend must be running at `http://localhost:8000/api/v1`.

```
npm install
npm run dev
```

Open `http://localhost:5173`.

## Build

```
npm run build
```

The output is in `dist/`.
