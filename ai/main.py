from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import uvicorn
import random
import os
import google.generativeai as genai

# Configure actual AI LLM (using Gemini API for incredible AI capabilities)
genai.configure(api_key="AIzaSyDPq4nam33dR9ojVXiEyNpJ5TbJ4l5urs0") # <-- Update this!
model = genai.GenerativeModel('gemini-2.5-flash')

# Logic Modules
from logic.calorie_logic import calculate_tdee
from logic.diet_logic import generate_smart_diet
from logic.workout_logic import generate_smart_workout

app = FastAPI(title="AI Health Partner Core", version="1.0")

# CORS middleware for local frontend development (Allow PHP frontend / JS)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"], 
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Request Models
class AnalyzeReq(BaseModel):
    age: int
    gender: str
    weight_kg: float
    height_cm: float
    activity: str
    goal: str

class DietReq(BaseModel):
    user_id: int
    goal: str
    calories: int

class WorkoutReq(BaseModel):
    user_id: int
    experience: str
    time_available_mins: int

class ChatReq(BaseModel):
    message: str
    context_id: str

# Endpoints
@app.post("/analyze-health")
async def analyze_health(req: AnalyzeReq):
    try:
        tdee = calculate_tdee(req.age, req.gender, req.weight_kg, req.height_cm, req.activity)
        # Adjust for goals
        target = tdee
        if req.goal == "lose":
            target -= 500
        elif req.goal == "gain":
            target += 500
            
        return {
            "status": "success",
            "bmr": round(tdee * 0.7), # rough estimate
            "tdee": round(tdee),
            "recommended_daily_calories": round(target),
            "analysis_notes": f"Based on your goal to {req.goal}, aim for {round(target)} kcal/day."
        }
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@app.post("/generate-diet-plan")
async def get_diet(req: DietReq):
    plan = generate_smart_diet(req.calories, req.goal)
    return {"status": "success", "diet_plan": plan}

@app.post("/generate-workout")
async def get_workout(req: WorkoutReq):
    plan = generate_smart_workout(req.experience, req.time_available_mins)
    return {"status": "success", "workout_plan": plan}

@app.post("/ai-chat")
async def chat(req: ChatReq):
    try:
        # System prompt instructions to force the AI to act specifically as a Coach
        prompt = f"""You are a professional, motivating AI Health & Fitness Coach inside of a massive SaaS platform called 'HealthPro'.
        The user asks: {req.message}
        
        Answer professionally, relatively concisely, and focus completely on health, fitness, or nutrition science. 
        Do not use markdown formatting like **bold** or asterisks if possible, keep it clean text."""
        
        # Call Google Gemini API
        response = model.generate_content(prompt)
        reply = response.text.replace('*', '')  # Basic cleaner
        
    except Exception as e:
        error_msg = str(e)
        if "400" in error_msg or "API key" in error_msg:
            reply = "Google Gemini API Error: Your API key is invalid or was auto-revoked by Google. Please generate a new key from Google AI Studio and place it in ai/main.py."
        else:
            reply = f"System Error: {error_msg}"
        
    return {"status": "success", "reply": reply}

if __name__ == "__main__":
    uvicorn.run("main:app", host="0.0.0.0", port=8000, reload=True)
