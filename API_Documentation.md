# API Documentation

The **AI Health Partner** platform integrates a robust **PHP Backend** for core authentication/routing and a fast **Python FastAPI** microservice for AI processing and heavy logic.

## 1. Python AI Microservice (FastAPI)

These endpoints are exposed locally on `http://localhost:8000` (or configured port). They handle all the intensive calculations and AI generation.

### `POST /api/chat`
Interacts with the Google Gemini LLM to answer health-related queries.

- **Content-Type**: `application/json`
- **Request Body Payload**:
    ```json
    {
      "message": "What is a good post-workout snack?"
    }
    ```
- **Success Response (200 OK)**:
    ```json
    {
      "response": "A good post-workout snack combines protein and carbohydrates. For example, a banana with scoop of peanut butter or a protein shake."
    }
    ```
- **Error Response (500 Internal Server Error)**: Returned if the LLM API limit is reached or the key is invalid.

### `POST /api/generate-plan`
Generates a complete, personalized health plan including calories, macros, daily meals, and a workout routine based on the provided user metrics.

- **Content-Type**: `application/json`
- **Request Body Payload**:
    ```json
    {
      "age": 25,
      "gender": "male",
      "weight": 80,
      "height": 180,
      "activity_level": "moderate",
      "goal": "lose"
    }
    ```
- **Success Response (200 OK)**:
    ```json
    {
      "calories": {
        "bmr": 1832,
        "tdee": 2840,
        "target_calories": 2340
      },
      "macros": {
        "protein": 175,
        "carbs": 230,
        "fat": 75
      },
      "diet": [
        {"meal": "Breakfast", "food": "Oatmeal with whey protein", "calories": 400},
        {"meal": "Lunch", "food": "Chicken breast with quinoa", "calories": 600}
      ],
      "workout": [
        {"day": "Monday", "routine": "Push Day: Bench Press, Overhead Press", "duration": "45 mins"}
      ]
    }
    ```

---

## 2. PHP Core Backend Endpoints

The core PHP backend is routed mainly through `public/api.php` utilizing standard HTTP verbs and session authentication.

### Authentication & User Management

#### `POST public/api.php?action=login`
Authenticates a user and starts a PHP session.
- **Form Data**: `email`, `password`
- **Response**: JSON indicating `{ "success": true, "redirect": "dashboard.php" }` or `{ "success": false, "message": "Invalid credentials" }`.

#### `POST public/api.php?action=register`
Creates a new user record and initializes default health metrics.
- **Form Data**: `name`, `email`, `password`, `confirm_password`
- **Response**: JSON indicating `{ "success": true }` or a detailed error message.

#### `GET public/logout.php`
Destroys the active PHP session and redirects to the login page.

### Data Management

#### `POST public/api.php?action=save_metrics`
Saves or updates the user's base health profile (age, weight, goal, etc.).
- **Form Data**: Requires a valid PHP session. Contains demographic inputs.
- **Response**: JSON indicating insertion or update success.

#### `GET public/api.php?action=get_analytics`
Retrieves aggregated data for Chart.js visualizing the user's progress.
- **Parameters**: `range=week` or `range=month` (Optional)
- **Response**: JSON array of dates, caloric intake, and weights.
    ```json
    {
      "dates": ["2026-02-20", "2026-02-21"],
      "weights": [80, 79.5],
      "calories": [2200, 2150]
    }
    ```

## 3. Proxy Integration Layer (`app/api/PythonAPI.php`)
*(Optional but Recommended)*
To prevent CORS issues and hide the internal Python port from the browser, the PHP backend includes a cURL wrapper. 
When the JS UI calls `/api/generate-plan`, the request can hit a PHP controller first (e.g., `api.php?action=generate`). The PHP script then acts as a client, making an internal HTTP request to `localhost:8000`, receives the JSON from Python, and immediately forwards it back to the JS UI.
