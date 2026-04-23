# AI-Based Health Coach Web Application

This project is a production-grade AI-Based Health Coach built with a robust microservices architecture. It demonstrates a strict separation of concerns, integrating a modern frontend, a secure PHP MVC backend, and a scalable Python FastAPI Python microservice.

## 🏗️ Architecture Stack
- **Frontend**: HTML5, CSS3 (Modern Glassmorphism Design, Vanilla CSS Variables), Vanilla JS.
- **Backend (Auth & Routing)**: Core PHP (PDO, PDO Prepared Statements - MVC Structure).
- **Backend (AI Engine)**: Python FastAPI Microservice.
- **Database**: MySQL.

## 📂 Folder Structure
```
AI Health Patner/
├── app/                  # PHP Core Application Logic (Backend)
│   ├── config/
│   │   └── database.php  # Database Connection Logic
│   ├── controllers/
│   │   └── UserController.php # Controller (Scalable via routing)
│   ├── models/
│   │   └── User.php      # User Model with DB queries
│   └── api/
│       └── PythonAPI.php # HTTP Client (cURL wrapper for API calls to Python)
├── public/               # Frontend Assets (Webroot)
│   ├── index.php         # Main App Interface (HTML Layout)
│   ├── css/
│   │   └── style.css     # Dark/Light Vanilla CSS, Glassmorphism
│   └── js/
│       └── main.js       # App Logic, API calls, Chart.js integrations
├── ai/                   # Python Core Application (Microservice)
│   ├── logic/
│   │   ├── calorie_logic.py # BMR / TDEE Intelligence
│   │   ├── diet_logic.py    # Generates diet parameters
│   │   └── workout_logic.py # Generates routines
│   ├── main.py              # FastAPI Main Initialization
│   └── requirements.txt     # Python Dependencies
├── database.sql          # Full MySQL Schema Setup
└── README.md             # Project Documentation
```

## 🚀 Deployment Instructions

### 1. Database Setup
- Open your MySQL client (phpMyAdmin or CLI).
- Run the SQL script from `database.sql` to initialize the `health_partner` database and tables.
- Update `app/config/database.php` if your local MySQL username/password differs from the defaults (`root` / `""`).

### 2. Python AI Microservice Setup
- Open a terminal and navigate to the `ai/` directory.
- (Optional) Create a virtual environment: `python -m venv venv` and activate it.
- Install the required packages:
  ```bash
  pip install -r requirements.txt
  ```
- Run the API server:
  ```bash
  uvicorn main:app --host 0.0.0.0 --port 8000 --reload
  ```
  *The AI server will spin up at http://localhost:8000*

### 3. PHP Frontend/Backend Setup
- Move the entire parent directory `AI Health Patner` into your local server's web root (e.g., `htdocs` for XAMPP or `www` for WAMP/Nginx).
- Ensure your PHP web server is running.
- Access the application via your browser, e.g., `http://localhost/AI%20Health%20Patner/public/index.php`.

## ✨ Core Features Designed
- **Advanced UI/UX**: Custom-built CSS glassmorphism, slide-up animations, dark mode capabilities.
- **Microservice Interaction**: JavaScript makes asynchronous JSON requests directly against the AI service port (which can easily be proxied through the provided `PythonAPI.php` PHP cURL backend utility for security).
- **FastAPI AI Generation**: Dummy context-aware generators for diets, workouts, and a chatbot engine designed to be easily pluggable with an LLM SDK later.
- **SQL Best Practices**: All tables relational (Foreign Keys & `ON DELETE CASCADE`), `ENUM` usage, and timestamp tracking.

Enjoy your modular, senior-level code base!
