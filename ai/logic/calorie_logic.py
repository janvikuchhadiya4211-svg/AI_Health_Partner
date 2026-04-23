def calculate_tdee(age, gender, weight_kg, height_cm, activity):
    """
    Calculate Total Daily Energy Expenditure using Mifflin-St Jeor Equation
    """
    if gender.lower() == 'male':
        bmr = (10 * weight_kg) + (6.25 * height_cm) - (5 * age) + 5
    else:
        bmr = (10 * weight_kg) + (6.25 * height_cm) - (5 * age) - 161

    multipliers = {
        'sedentary': 1.2,
        'light': 1.375,
        'moderate': 1.55,
        'active': 1.725,
        'very_active': 1.9
    }
    
    return bmr * multipliers.get(activity.lower(), 1.2)
