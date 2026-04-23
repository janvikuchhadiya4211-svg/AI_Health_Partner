# System Architecture

The AI Health Partner application utilizes a modern, decoupled microservices-oriented architecture to deliver an optimal experience, ensure scalability, and separate concerns effectively.

## High-Level Architecture

The system consists of four main tiers:
1. **Frontend Presentation Layer**: HTML5, CSS3, Vanilla JS
2. **Backend Application Layer**: PHP (Auth & Routing)
3. **AI Microservice Layer**: Python FastAPI
4. **Data Persistence Layer**: MySQL Database

```mermaid
graph TD
    %% Define Layers
    subgraph Client [Client Tier]
        UI[Web Browser / User Interface]
    end

    subgraph Presentation [Frontend Presentation Layer]
        JS[Vanilla JavaScript]
        CSS[Glassmorphism CSS Variables]
        HTML[Responsive HTML5]
    end

    subgraph Backend [PHP Backend & API Gateway]
        Router[PHP Router/Endpoints]
        Auth[Authentication Module]
        Controllers[Controllers]
    end

    subgraph Microservice [AI Python Microservice]
        FastAPI[FastAPI Server]
        BMR[BMR & Calories Engine]
        Diet[Diet Generation Logic]
        Workout[Workout Routine Logic]
        LLM[Gemini AI Integration]
    end

    subgraph Database [Database Tier]
        MySQL[(MySQL Database)]
    end

    %% Connections
    UI <-->|HTTP/HTTPS| Presentation
    JS <-->|AJAX / Fetch API| Router
    Router <-->|Internal PHP Calls| Auth
    Router <-->|Internal PHP Calls| Controllers
    Controllers <-->|PDO SQL Queries| MySQL
    JS <-->|REST API Calls (CORS)| FastAPI
    FastAPI <-->|Internal Hooks| BMR
    FastAPI <-->|Internal Hooks| Diet
    FastAPI <-->|Internal Hooks| Workout
    FastAPI <-->|External API| LLM
```

## Description of Components

### 1. Frontend Presentation Layer
The client interface is highly dynamic. Using **Vanilla JS**, it handles asynchronous operations (AJAX) to seamlessly swap content, show loading states, and update charts using **Chart.js** without full page reloads. The styling uses native **CSS Variables** and advanced techniques like **Glassmorphism** for a premium look and feel.

### 2. PHP Backend (Gateway & Auth)
PHP acts as the core engine for user management and secure routing. 
- Handles user registration, sessions, and login states using **PDO prepared statements** for security.
- Contains the business logic for serving dynamic pages.
- Can act as a proxy layer `PythonAPI.php` if direct client-to-python communication needs to be masked.

### 3. AI Python Microservice
A standalone **FastAPI** application running on port 8000. It is stateless and extremely fast.
- Receives HTTP POST requests with user parameters (age, weight, height, goal).
- Generates personalized diet and workout logic dynamically.
- Interfaces with **Google Gemini AI** to power an intelligent chatbot that gives health tips and feedback.

### 4. Data Persistence
A relational **MySQL** database ensuring data integrity.
- Tables are strictly relational using **Foreign Keys**.
- Cascading deletes ensure orphan records do not exist.
- Standardized `ENUM` types for statuses.
