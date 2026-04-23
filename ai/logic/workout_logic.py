import random

def generate_smart_workout(experience, time_available_mins):
    """
    Generate split workouts based on experience and available time.
    Future: Adaptive recommendation based on user fatigue logs.
    """
    
    plan = f"[Workout Mode: {experience.capitalize()} | Target Time: {time_available_mins} mins]\n\n"
    
    warmup = ["5 mins Jumping Jacks", "5 mins Light Jog", "Dynamic Stretching"]
    plan += f"🔥 Warmup: {random.choice(warmup)}\n\n"

    # Mock exercises
    if experience.lower() == "beginner":
        routines = [
            "3x10 Bodyweight Squats\n3x10 Pushups (on knees)\n3x20 sec Planks",
            "3x10 Lunges\n3x10 Dumbbell Rows\n3x15 Crunches"
        ]
    elif experience.lower() == "intermediate":
        routines = [
            "4x10 Goblet Squats\n4x10 Standard Pushups\n3x45 sec Planks\n3x10 Dumbbell Press",
            "4x8 Deadlifts\n4x10 Pull-ups\n3x15 Leg Raises"
        ]
    else: # Advanced
        routines = [
            "5x5 Barbell Squats\n4x8 Bench Press\n4x10 Weighted Pull-ups\n3x1 min Weighted Planks",
            "4x8 Overhead Press\n5x5 Barbell Rows\n3x15 Dips"
        ]

    chosen = random.choice(routines)
    plan += f"💪 Routine:\n{chosen}\n\n"
    
    plan += "🧘🏻 Cooling Down: 5 mins static stretching."
    return plan
