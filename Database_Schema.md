# Database Schema

The **AI Health Partner** system utilizes a relational MySQL database to ensure data integrity, maintain relationships between users and their health data, and optimize query performance. 

## Entity-Relationship (ER) Diagram

```mermaid
erDiagram
    USERS ||--o{ HEALTH_METRICS : "has"
    USERS ||--o{ PROGRESS_TRACKING : "tracks"
    USERS ||--o{ WORKOUT_LOGS : "logs"
    USERS ||--o{ DIET_LOGS : "logs"

    USERS {
        int id PK
        varchar name
        varchar email "UNIQUE"
        varchar password_hash
        varchar api_token
        timestamp created_at
    }

    HEALTH_METRICS {
        int id PK
        int user_id FK
        int age
        enum gender "male, female, other"
        decimal weight_kg
        decimal height_cm
        enum activity_level "sedentary, light, moderate, active, very_active"
        enum goal "lose, maintain, gain"
        timestamp recorded_at
    }

    PROGRESS_TRACKING {
        int id PK
        int user_id FK
        date date
        int calories_consumed
        int calories_burned
        decimal weight_kg
    }

    WORKOUT_LOGS {
        int id PK
        int user_id FK
        date date
        varchar workout_type
        int duration_minutes
        int calories_burned
    }

    DIET_LOGS {
        int id PK
        int user_id FK
        date date
        enum meal_type "breakfast, lunch, dinner, snack"
        text food_items
        int total_calories
    }
```

## Table Descriptions

### `users`
Stores core user authentication credentials.
- **id**: Primary Key, auto-incremented.
- **name**: Full name of the user.
- **email**: Unique email address used for login.
- **password_hash**: Securely hashed password (e.g., via PHP `password_hash()`).
- **api_token**: Optional token for potential API authentication or session tracking.
- **created_at**: Auto-populated timestamp of account creation.

### `health_metrics`
Contains the demographic and biological data needed for the AI microservice to calculate BMR and generate personalized diets/workouts.
- **user_id**: Foreign Key linked to `users(id)`. Deletes on cascade.
- **age, weight_kg, height_cm**: Core metrics.
- **gender**: Used for specialized BMR calculations (Mifflin-St Jeor Equation).
- **activity_level**: Multiplier constraint for calculating Total Daily Energy Expenditure (TDEE).
- **goal**: Determines the ultimate caloric deficit or surplus.

### `progress_tracking`
A high-level summary table used mainly by the dashboard analytics to graph user progress over time.
- **date**: The day the metrics were recorded.
- **calories_consumed**: Aggregated from DIET_LOGS (or entered manually).
- **calories_burned**: Aggregated from WORKOUT_LOGS (or entered manually).
- **weight_kg**: Allows tracking weight fluctuations dynamically.

### `workout_logs` & `diet_logs`
Granular tables to record daily activities.
- Includes `user_id` constrained via Foreign Keys (`ON DELETE CASCADE`) to prevent orphaned data if a user deletes their account.
- **workout_type** / **meal_type**: Categorizes the entries.
- Provides historical data that can be used later to refine AI predictions based on past behaviors.
