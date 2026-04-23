import random

def generate_smart_diet(calories, goal):
    """
    Generates a daily diet split based on requested calories.
    Future: Replace with LLM/ML implementation.
    """
    
    protein_ratio = 0.3 if goal == "lose" else 0.25
    fats_ratio = 0.3
    carbs_ratio = 1 - protein_ratio - fats_ratio

    p_cals = calories * protein_ratio
    f_cals = calories * fats_ratio
    c_cals = calories * carbs_ratio

    # Mock DB of foods
    breakfast_opt = ["Oats & Greek Yogurt", "Eggs & Whole Wheat Toast", "Protein Smoothie"]
    lunch_opt = ["Chicken & Rice Bowl", "Lentil Soup & Quinoa", "Grilled Tofu Salad"]
    dinner_opt = ["Salmon & Asparagus", "Lean Beef & Sweet Potato", "Chickpea Curry"]
    snack_opt = ["Almonds & Apple", "Protein Shake", "Cottage Cheese"]

    # Simple text generation logic
    plan = f"[Daily Diet Goal: ~{calories} kcal]\n"
    plan += f"- Macros: {round(p_cals/4)}g Protein, {round(c_cals/4)}g Carbs, {round(f_cals/9)}g Fats.\n\n"
    
    plan += f"🌅 Breakfast (~{round(calories*0.25)} kcal):\n   {random.choice(breakfast_opt)}\n"
    plan += f"☀️ Lunch (~{round(calories*0.35)} kcal):\n   {random.choice(lunch_opt)}\n"
    plan += f"🌙 Dinner (~{round(calories*0.25)} kcal):\n   {random.choice(dinner_opt)}\n"
    plan += f"🍏 Snack (~{round(calories*0.15)} kcal):\n   {random.choice(snack_opt)}\n"
    
    return plan
