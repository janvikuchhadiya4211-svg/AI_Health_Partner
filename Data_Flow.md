# Application Data Flow

This document illustrates the data flow within the **AI Health Partner** ecosystem.

## 1. System Integration Flow (Overall)

```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant PHP_Router
    participant PHP_Auth
    participant Database
    participant FastAPI

    User->>Browser: Enters credentials (Email/Password)
    Browser->>PHP_Router: POST /login
    PHP_Router->>PHP_Auth: Verify password_hash
    PHP_Auth->>Database: Selective Query
    Database-->>PHP_Auth: User Record
    PHP_Auth-->>PHP_Router: Session Started
    PHP_Router-->>Browser: Redirect Dashboard
    
    User->>Browser: Opens Dashboard
    Browser->>PHP_Router: GET /dashboard
    PHP_Router->>Database: Fetch Initial Metrics
    Database-->>PHP_Router: Health Metrics
    PHP_Router-->>Browser: Render HTML + JS
    
    User->>Browser: Clicks "Generate Plan"
    Browser->>FastAPI: POST /api/generate
    note over FastAPI: Executes ML Logic & AI Chat
    FastAPI-->>Browser: JSON Response (Diet/Workout)
    Browser->>Browser: Update UI via DOM
```

## 2. Artificial Intelligence Core Logic (FastAPI)

```mermaid
flowchart TD
    subgraph Client
        Req[JSON Post Payload]
    end

    subgraph Service
        API[FastAPI Endpoint]
        CALC[BMR & TDEE Engine]
        DIET[Diet Logic Parser]
        WORKOUT[Workout Logic Parser]
        LLM[Google Gemini Chatbot]
    end

    subgraph Output
        Res[Generated Final JSON]
    end

    Req -->|Receives POST /generate| API
    
    API -->|Sends weight/height/age| CALC
    CALC -->|Total Daily Calories| API
    
    API -->|Sends TDEE + Goal| DIET
    DIET -->|Creates Macros & Meals| API

    API -->|Sends Activity Level| WORKOUT
    WORKOUT -->|Creates Exercises| API

    API -->|User Text Prompt| LLM
    LLM -->|Custom AI Response| API

    API -->|Aggregates Logic| Res
```

## Detailed Flow Breakdown

### 1. The Authentication Lifecycle
- **Step 1**: The user accesses `index.php` and enters their credentials.
- **Step 2**: The form data is POSTed to a dedicated PHP controller (via `api.php` or `UserController`).
- **Step 3**: The PHP Controller prepares a PDO query to prevent SQL injections.
- **Step 4**: The `password_verify` function confirms the entered string matches the securely hashed password in MySQL.
- **Step 5**: If valid, a `$_SESSION` variable is populated with the user ID, creating stateful tracking across page refreshes.
- **Step 6**: The browser receives a standard `302 Redirect` to `dashboard.php`.

### 2. The Dashboard and Analytics Engine
- **Step 1**: The `dashboard.php` file validates that a PHP session exists. If not, it halts execution and redirects.
- **Step 2**: The page mounts core user metrics retrieved from the database, pre-filling JavaScript datasets using `json_encode()`.
- **Step 3**: The `main.js` file detects the DOMContentLoaded event and triggers `Chart.js` methods to paint dynamic graphs tracking progress visually.
- **Step 4**: Any new inputs (e.g., logging today's water intake) fire asynchronous `fetch()` API calls back to the PHP router, updating records without reloading the view.

### 3. The AI Generation & Real-time Integration
- **Step 1**: The user clicks "Generate New AI Plan".
- **Step 2**: The Native JS engine prevents default behavior and gathers necessary elements from hidden DOM nodes (like current weight/goal).
- **Step 3**: The client attempts to connect either directly to the Python Microservice running locally or through a PHP cURL proxy (`PythonAPI.php`) for abstraction.
- **Step 4**: FastAPI decrypts the JSON payload utilizing **Pydantic Models**. 
- **Step 5**: Internal Python hooks (Calorie, Diet, and Workout logic) execute mathematical algorithms.
- **Step 6**: For free text inquiries, the asynchronous flow hits `google.generativeai` APIs to obtain language models completions.
- **Step 7**: Python bundles an asynchronous response back to the JS.
- **Step 8**: JS traverses the DOM and paints the personalized results seamlessly.
