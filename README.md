# TaskFlow — Full-Stack Web Application

A complete 3-tier web application integrating **HTML5**, **CSS3**, **JavaScript (Fetch API)**, **PHP 8 REST API**, **MySQL (PDO)**, **Git version control**, and **Deployment configurations**.

## Project Structure

```text
taskflow-fullstack/
├── api/
│   └── tasks.php              # RESTful JSON API (GET, POST, PUT, DELETE)
├── config/
│   └── database.php           # Environment loader & PDO MySQL connection
├── public/
│   ├── css/
│   │   └── styles.css         # Responsive CSS3 Grid & Flexbox UI
│   ├── js/
│   │   └── app.js             # Async Fetch API client & DOM state
│   └── index.html             # Semantic HTML5 frontend
├── sql/
│   └── schema.sql             # MySQL database schema & seed data
├── .github/workflows/
│   └── ci.yml                 # Automated CI syntax check on Git push
├── .env.example               # Environment variable template
├── .gitignore                 # Excludes .env, logs, and IDE files
├── Dockerfile                 # Apache + PHP 8.2 production container
├── docker-compose.yml         # Multi-container Web + MySQL stack
└── README.md                  # Setup, Git workflow, and deployment guide
```

## 1. Local Setup (XAMPP / Laragon / LAMP)

1. Copy the project folder into your web server root (e.g., `htdocs/taskflow-fullstack`).
2. Duplicate `.env.example` as `.env` and update your MySQL credentials.
3. Import `sql/schema.sql` into MySQL via phpMyAdmin or CLI:
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
4. Open `http://localhost/taskflow-fullstack/public/` in your browser.

## 2. REST API Endpoints (`api/tasks.php`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/tasks.php` | Retrieve all tasks (supports `?status=` and `?q=`) |
| `GET` | `/api/tasks.php?id=1` | Retrieve a single task by ID |
| `POST` | `/api/tasks.php` | Create a new task from JSON payload |
| `PUT` | `/api/tasks.php?id=1` | Update an existing task from JSON payload |
| `DELETE` | `/api/tasks.php?id=1` | Delete a task by ID |

## 3. Git Version Control Workflow

```bash
git init
git add .
git commit -m "feat: initial full-stack TaskFlow application"
git checkout -b feature/task-filters
# Make changes, stage, and commit
git checkout main
git merge feature/task-filters
```

## 4. Deployment Options

### Option A: Docker Compose (Containerized Deployment)
```bash
cp .env.example .env
# Set DB_HOST=db and DB_PASS=rootpassword in .env
docker-compose up -d --build
```
Access the app at `http://localhost:8080/public/`.

### Option B: Linux VPS (Apache/Nginx + MySQL)
1. Upload files to `/var/www/taskflow` (excluding `.env` from Git; create `.env` directly on the server).
2. Point the web server DocumentRoot or alias to the application directory and enable HTTPS via Certbot/Let's Encrypt.
3. Restrict file permissions (`chmod 640 .env`).
