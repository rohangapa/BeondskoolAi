import asyncio
import datetime
from flask import Flask, redirect, render_template, request, jsonify, session, url_for
from flask_cors import CORS
from pymongo import MongoClient
from dotenv import load_dotenv
import os, random, json
from groq import Groq


# Load environment variables
load_dotenv()

load_dotenv()
api_key = os.getenv("GROQ_API_KEY")
clientApi = Groq(api_key=os.getenv("GROQ_API_KEY "))
print(f"GROQ key: {api_key}") 
print("KEY:", os.getenv("GROQ_API_KEY "))

app = Flask(__name__)
app.secret_key = os.getenv("SECRET_KEY", "fallback-secret-key")  # ✅ Added this line
CORS(app)



# MongoDB setup
client = MongoClient(os.getenv("MONGO_URI"))

# Aptitude
aptitude_db = client['aptitude_db3']
aptitude_questions = aptitude_db['aptitude_questions2']
aptitude_responses = aptitude_db['aptitude_responses3']

# student_login
login_db = client['login_db2']
students_collection = login_db['students_new'] 

wrong_answers_collection = login_db['wrong_answers_log']
learning_materials_collection = login_db['concept_learning_materials']
level_performance = login_db['level_performance_logs']

import json

# Master Concept Map for Grades 1–12
grade_concepts_map = {
    1: [
        "Addition and subtraction within 20"
        "Understanding the equal sign" ,
        "Place value (tens and ones)"
        "Counting to 20"
        "Ordering numbers (ascending/descending)",
        "Addition and subtraction within 100" ,
        "Counting to 500",
        "Addition and subtraction within 500" ,
        "Multiplication basic within 20",
        "Counting to 120",
        "Identifying and composing shapes",

    ],
    2: [
        "Addition and subtraction within 100",
        "Two-step word problems",
        "Place value to 1000",
        "Skip-counting by 5s/10s/100s",
        "Measuring lengths",
        "Working with time and money",
        "Partitioning shapes into equal parts",
        "Picture and bar graphs",
        "Expanded form and number comparison",
        "Odd and even numbers"
    ],
    3: [
        "Multiplication and division within 100",
        "Properties of operations",
        "Rounding and multi-digit arithmetic",
        "Understanding fractions",
        "Comparing fractions",
        "Area and perimeter",
        "Graphing and interpretation",
        "Classifying shapes",
        "Elapsed time",
        "Multi-step word problems"
    ],
    4: [
        "Multi-step word problems",
        "Factors and multiples",
        "Place value to 1,000,000",
        "Multi-digit multiplication and division",
        "Equivalent fractions",
        "Add and subtract fractions",
        "Decimals and conversions",
        "Unit conversions",
        "Area/perimeter/geometry",
        "Lines, angles, and symmetry"
    ],
    5: [
        "Numerical expressions and order of operations",
        "Patterns and relationships",
        "Decimals to thousandths",
        "Multi-digit division",
        "Fraction multiplication and division",
        "Volume",
        "Measurement conversions",
        "Line plots",
        "Coordinate planes",
        "Classifying 2D shapes"
    ],
    6: [
        "Ratios and proportional reasoning",
        "Unit rates and prices",
        "Operations with fractions and decimals",
        "Dividing fractions",
        "Negative numbers",
        "Algebraic expressions",
        "Area of polygons",
        "Statistical variability",
        "Data distribution",
        "Coordinate graphing"
    ],
    7: [
        "Proportional relationships",
        "Percent increase and discounts",
        "Operations with rational numbers",
        "Solving linear equations",
        "Scale drawings",
        "Volume and surface area",
        "Probability basics",
        "Random sampling and inference",
        "Angles and triangle rules",
        "Integer rules and inequalities"
    ],
    8: [
        "Linear equations and systems",
        "Transformations",
        "Slope and graphing",
        "Pythagorean Theorem",
        "Volume of solids",
        "Scientific notation",
        "Irrational numbers",
        "Functions",
        "Scatter plots",
        "Real-world applications"
    ],
    9: [
        "Algebraic expressions and polynomials",
        "Quadratic equations",
        "Graphing functions",
        "Factoring",
        "Systems of equations",
        "Radical expressions",
        "Inequalities",
        "Geometry theorems",
        "Distance and midpoint",
        "Probability and statistics"
    ],
    10: [
        "Functions and inverses",
        "Complex numbers",
        "Rational equations",
        "Trigonometry",
        "Modeling functions",
        "Circle theorems",
        "Combinatorics",
        "Sequences and series",
        "Transformations",
        "Proofs and constructions"
    ],
    11: [
        "Exponential and logarithmic functions",
        "Polynomial and rational expressions",
        "Limits and continuity",
        "Trigonometric identities",
        "Probability distributions",
        "Vectors and matrices",
        "Complex graphs",
        "Conic sections",
        "Regression and data modeling",
        "Advanced statistics"
    ],
    12: [
        "Limits and continuity",
        "Derivatives",
        "Integrals",
        "Differential equations",
        "Infinite series",
        "Advanced trigonometry",
        "Polar coordinates",
        "Linear algebra",
        "Statistical inference",
        "Real-world calculus problems"
    ]
}


def generate_questions(level, grade):
    to_generate = 5

    # Validate grade and level
    try:
        grade = int(grade)
    except:
        raise ValueError("Grade must be an integer between 1 and 12.")

    concept_list = grade_concepts_map.get(grade)
    if not concept_list:
        raise ValueError(f"Grade {grade} not supported. Please provide a grade between 1 and 12.")

    if level < 1 or level > len(concept_list):
        raise ValueError(f"Invalid level {level} for grade {grade}. It must be between 1 and {len(concept_list)}.")

    selected_concept = concept_list[level - 1]
    difficulty = "Easy" if grade <= 2 else "Medium" if grade <= 6 else "Hard"
    
    # System prompt
    system_prompt = {
        "role": "system",
        "content": (
            f"You are a JSON-based math question generator for Grade {grade} students.\n"
            f"Generate {to_generate} engaging and age-appropriate math questions.\n"
            f"Each question must be based on this concept: \"{selected_concept}\".\n"
            f"Use emojis if the grade is 1–3 to keep it fun.\n"
            f"Return only a valid JSON array, no markdown, no extra text.\n"
            f"Each JSON object must include:\n"
            f"- 'question': the text of the question\n"
            f"- 'concept': \"{selected_concept}\"\n"
            f"- 'topic': domain name (e.g., 'Number System', 'Geometry')\n"
            f"- 'grade': \"Grade {grade}\"\n"
            f"- 'level': {level}\n"
            f"- 'difficulty': \"{difficulty}\"\n"
            f"- 'options': list of 4 options\n"
            f"- 'answer': correct option (check answer first)\n"
            f"- 'hint': a small helpful tip\n"
        )
    }

    # User prompt
    user_prompt = (
        f"Generate {to_generate} unique questions for Grade {grade}, Level {level}.\n"
        f"Concept: {selected_concept}\n"
        f"Difficulty: {difficulty}\n\n"
        f"⚠️ Return only a JSON array with all required fields."
    )

    try:
        response = clientApi.chat.completions.create(
            model="llama3-70b-8192",  # Change as needed
            messages=[
                system_prompt,
                {"role": "user", "content": user_prompt}
            ],
            temperature=0.7
        )

        content = response.choices[0].message.content.strip()

        # Strip markdown if any
        if content.startswith("```json"):
            content = content.split("```json")[1].split("```")[0].strip()
        elif content.startswith("```"):
            content = content.split("```")[1].strip()
        print("✅ Generated Questions:\n", json.dumps(content, indent=2))

        return json.loads(content)

    except json.JSONDecodeError as e:
        print("❌ JSON parse error:", e)
        return []

    except Exception as e:
        print("❌ Error generating questions:", e)
        return []

# ================= ROUTES =================
@app.route('/test-groq/<int:level>')
def test_groq(level):
    questions = generate_questions(level)
    return jsonify(questions)

@app.route('/')
def student_logins():
    return render_template('student_login.html')


# Indian state code map
STATE_CODES = {
    'Andhra Pradesh': 'AP', 'Arunachal Pradesh': 'AR', 'Assam': 'AS',
    'Bihar': 'BR', 'Chhattisgarh': 'CG', 'Goa': 'GA', 'Gujarat': 'GJ',
    'Haryana': 'HR', 'Himachal Pradesh': 'HP', 'Jharkhand': 'JH',
    'Karnataka': 'KA', 'Kerala': 'KL', 'Madhya Pradesh': 'MP',
    'Maharashtra': 'MH', 'Manipur': 'MN', 'Meghalaya': 'ML',
    'Mizoram': 'MZ', 'Nagaland': 'NL', 'Odisha': 'OR',
    'Punjab': 'PB', 'Rajasthan': 'RJ', 'Sikkim': 'SK',
    'Tamil Nadu': 'TN', 'Telangana': 'TG', 'Tripura': 'TR',
    'Uttar Pradesh': 'UP', 'Uttarakhand': 'UK', 'West Bengal': 'WB',
    'Delhi': 'DL', 'Jammu and Kashmir': 'JK', 'Ladakh': 'LD'
}

@app.route('/student_login', methods=['GET', 'POST'])
def student_login():
    
    if request.method == 'GET':
        return render_template('student_login.html')

    if request.method == 'POST':
        try:
           

            data = request.get_json(force=True)
            name = data.get("name", "").strip()
            email = data.get("email", "").strip()
            grade = data.get("grade", "").strip()
            state = data.get("state", "").strip()
            city = data.get("city", "").strip()
            address = data.get("address", "").strip()
            school = data.get("school", "").strip()

            if not all([name, email, grade, state, city, address, school]):
                return jsonify({"status": "error", "message": "All fields are required"}), 400

            session['grade'] = int(grade)
            # Check if already registered
            existing = students_collection.find_one({"email": email})
            if existing:
                return jsonify({
                    "status": "exists",
                    "message": "You are already registered.",
                    "student_id": existing.get("student_id")
                }), 200

            # Generate student ID
            state_code = STATE_CODES.get(state, "XX")
            grade_code = f"G{grade.split()[-1]}" if " " in grade else grade
            prefix = f"{state_code}-{grade_code}"

            latest_student = students_collection.find_one(
                {"student_id": {"$regex": f"^{prefix}-"}},
                sort=[("student_id", -1)]
            )

            if latest_student:
                try:
                    last_num = int(latest_student["student_id"].split("-")[-1])
                except:
                    last_num = 0
            else:
                last_num = 0

            new_id = str(last_num + 1).zfill(3)
            student_id = f"{prefix}-{new_id}"

            # Save student
            students_collection.insert_one({
                "student_id": student_id,
                "name": name,
                "email": email,
                "grade": grade,
                "state": state,
                "city": city,
                "address": address,
                "school": school,
                "login_time": datetime.datetime.utcnow()
            })

            return jsonify({
                "status": "success",
                "student_id": student_id,
                "message": f"Login successful. Your Student ID is {student_id}"
            }), 200

        except Exception as e:
            return jsonify({"status": "error", "message": str(e)}), 500




@app.route('/logout')
def logout():
    session.clear()
    return redirect('/')

@app.route('/dashboard')
def home():
    return render_template('home.html')

@app.route('/dashboard2')
def home2():
    return render_template('home2.html')

@app.route('/adventure-map')
def adventure_map():
    return render_template('quiz_adventure_map.html')

@app.route('/aptitude-set')
def show_aptitude_set():
    return render_template('index.html')

@app.route('/select_grade', methods=['POST'])
def select_grade():
    data = request.get_json()
    grade = data.get('grade')
    if grade:
        session['grade'] = int(grade)
        return jsonify({"status": "grade stored"}), 200
    return jsonify({"error": "Grade not provided"}), 400

@app.route('/start_g5tog12/<int:level>')
def start_aptitude_test_g5tog12(level):
    grade = session.get('grade')
    if grade is None:
        return "Grade not selected. Please log in first.", 400
    return render_template('level2.html', level=level, grade=grade)
@app.route('/start/<int:level>')
def start_aptitude_test(level):
    grade = session.get('grade')
    if grade is None:
        return "Grade not selected. Please log in first.", 400
    return render_template('level.html', level=level, grade=grade)


@app.route('/start_new/<int:level>')
def start_aptitude_test2(level):
    return render_template('quiz_adventure_map.html', level=level)
from flask import request, jsonify
import random

@app.route('/api/questions/<int:level>')
def get_dynamic_questions(level):
    try:
        grade = request.args.get('grade', 1)
        fresh_questions = generate_questions(level, grade)
        random.shuffle(fresh_questions)
        return jsonify({
        "status": "success",
        "level": level,
        "grade": grade,
        "questions": fresh_questions
    })
    except Exception as e:
        print(f"[ERROR] Failed to generate questions: {str(e)}")
        return jsonify({
            "status": "error",
            "message": str(e)
        }), 500
@app.route('/submit_answer', methods=['POST'])
def submit_aptitude_answer():
    data = request.json
    aptitude_questions.insert_one({
        "level": data.get("level"),
        "grade": data.get("grade"),
        "question": data.get("question"),
        "options": data.get("options"),
        "correctAnswer": data.get("correctAnswer"),
        "userAnswer": data.get("userAnswer"),
        "isCorrect": data.get("isCorrect"),
        "timestamp": datetime.now()
    })
    if not data:
        return jsonify({"status": "error", "message": "No data received"}), 400

    wrong_answers = []
    level = data.get('level')
    grade = data.get('grade')
    student_id = data.get('studentId')  # Optional, for tracking per student

    for q in data.get('questions', []):
        if q.get('userAnswer') != q.get('answer'):
            # Check if this question already exists for this student, grade, level
            existing = aptitude_responses.find_one({
                "grade": grade,
                "level": level,
                "wrongAnswers.question": q.get('question')
            })

            # Default wrongCount = 1
            wrong_count = 1
            if existing:
                for w in existing.get('wrongAnswers', []):
                    if w['question'] == q.get('question'):
                        wrong_count = w.get('wrongCount', 1) + 1
                        break

            wrong_entry = {
                'question': q.get('question'),
                'userAnswer': q.get('userAnswer'),
                'correctAnswer': q.get('answer'),
                'concept': q.get('concept'),
                'hint': q.get('hint'),
                'wrongCount': wrong_count,
                'timestamp': datetime.datetime.now()
            }

            wrong_answers.append(wrong_entry)

    response_data = {
        **data,
        'wrongAnswers': wrong_answers,
        'wrongCount': len(wrong_answers),
        'totalQuestions': len(data.get('questions', [])),
        'timestamp': datetime.datetime.now()
    }

    aptitude_responses.insert_one(response_data)

    return jsonify({
        "status": "saved",
        "wrongAnswersCount": len(wrong_answers),
        "totalQuestions": len(data.get('questions', []))
    }), 200


@app.route('/get_recommendations/<user_id>')
def get_recommendations(user_id):
    # Get user's weak areas
    pipeline = [
        {"$match": {"userId": user_id}},
        {"$unwind": "$wrongAnswers"},
        {"$group": {
            "_id": "$wrongAnswers.concept",
            "count": {"$sum": 1},
            "lastAttempt": {"$max": "$timestamp"}
        }},
        {"$sort": {"count": -1}}
    ]
    weak_areas = list(aptitude_responses.aggregate(pipeline))
    
    # Get recommended resources
    recommendations = []
    for area in weak_areas[:3]:  # Top 3 weak areas
        concept = area['_id']
        # Find learning materials for this concept
        materials = list(aptitude_db.learning_materials.find(
            {"concept": concept},
            {"_id": 0, "title": 1, "url": 1, "type": 1}
        ).limit(2))
        if materials:
            recommendations.append({
                "concept": concept,
                "materials": materials
            })
    
    return jsonify(recommendations)

@app.route('/result')
def result():
    return render_template('result.html')

@app.route('/api/result')
def get_result():
    try:
        recent = list(aptitude_responses.find({}, {'_id': 0}).sort([('_id', -1)]).limit(45))
        recent.reverse()

        level_data = {1: [], 2: [], 3: []}
        for r in recent:
            lvl = int(r.get("level", 0))
            if lvl in level_data:
                level_data[lvl].append(r)

        result_by_level = {}
        total_correct = total_questions = 0

        for level in [1, 2, 3]:
            questions = level_data[level]
            correct = sum(1 for q in questions if q.get("isCorrect") is True)
            count = len(questions)
            total_correct += correct
            total_questions += count
            result_by_level[f"Level {level}"] = {
                "total": count,
                "correct": correct,
                "score": correct
            }

        overall = {
            "total": total_questions,
            "correct": total_correct,
            "score": total_correct
        }

        return jsonify({
            "levels": result_by_level,
            "overall": overall
        })

    except Exception as e:
        return jsonify({"status": "error", "message": str(e)}), 500


#for concepts
@app.route('/aptitude_question_concept_start/<int:level>')
def concept_start_aptitude_test(level):
    grade = session.get('grade')
    if grade is None:
        return "Grade not selected. Please log in first.", 400
    return render_template('concept.html', level=level, grade=grade)
@app.route('/view_concepts')
def view_concepts():
    return render_template('concept.html', grade_concepts_map=grade_concepts_map)


@app.route('/grade/<int:grade_number>')
def grade_detail(grade_number):
    concepts = grade_concepts_map.get(grade_number, [])
    return render_template('grade_details.html', grade_number=grade_number, concepts=concepts)
from urllib.parse import quote, unquote
import re

@app.route("/concepts/<int:grade>/<path:concept>")
def show_concept_questions(grade, concept):
    print("Original Concept Received:", concept)
    level = int(request.args.get("level", 1))

    # Decode and clean concept
    decoded_concept = unquote(concept)
    cleaned_concept = re.sub(r'[^\w\s(),]', '', decoded_concept)
    cleaned_concept = re.sub(r'\s+', ' ', cleaned_concept).strip()
    print("Cleaned Concept:", cleaned_concept)

    # Map level to difficulty
  
   
    difficulty = "easy" if level == 1 else "medium" if level == 2 else "hard"

    

    # Construct valid JSON prompt
    prompt = f"""
Generate 5 unique multiple-choice math questions for Grade {grade} students on the topic "{cleaned_concept}".
Each question must have:
- A clear question statement.
- Exactly 4 options (strings).
- One correct answer (exact match from options).
- A hint.
- A difficulty tag ("{difficulty}").
Note:- You have to strictly genearte the questions as per the difficulty.
Return ONLY valid JSON. No text before or after the JSON block.

Example format:
[
  {{
    "question": "What is 2 + 3?",
    "options": ["4", "5", "6", "7"],
    "answer": "5",
    "difficulty": "{difficulty}",
    "hint": "Basic addition"
  }},
  ...
]
"""

    try:
        response = clientApi.chat.completions.create(
            model="llama3-70b-8192",
            messages=[{"role": "user", "content": prompt}],
            temperature=0.7,
            max_tokens=2048
        )
        content = response.choices[0].message.content.strip()

        try:
            # Try direct JSON parsing
            questions = json.loads(content)
        except json.JSONDecodeError:
            # Try extracting JSON block if surrounded by text
            match = re.search(r'\[\s*{.*}\s*\]', content, re.DOTALL)
            if match:
                questions = json.loads(match.group(0))
            else:
                raise Exception("Invalid JSON format returned by model.")

    except Exception as e:
        questions = [{
            "question": f"Error generating questions: {str(e)}",
            "options": [],
            "answer": "",
            "difficulty": difficulty,
            "hint": ""
        }]

    return render_template(
        "concept_questions.html",
        concept=decoded_concept,
        grade=grade,
        level=level,
        questions=questions
    )
from flask import request, jsonify
import datetime
from flask import jsonify, request, url_for
import datetime
@app.route("/api/log-wrong-answer", methods=["POST"])
def log_wrong_answer():
    data = request.json
    concept = data["concept"]
    grade = data["grade"]
    level = data["level"]
    question = data["question"]

    # Insert the wrong attempt
    wrong_answers_collection.insert_one({
        "concept": concept,
        "grade": grade,
        "level": level,
        "question": question,
        "selected": data["selected"],
        "correct": data["correct"],
        "timestamp": datetime.datetime.utcnow()
    })

    # Count wrong attempts for this specific question
    question_wrong_attempts = wrong_answers_collection.count_documents({
        "concept": concept,
        "grade": grade,
        "level": level,
        "question": question
    })

    # Count total wrong attempts for this concept
    concept_wrong_attempts = wrong_answers_collection.count_documents({
        "concept": concept,
        "grade": grade,
        "level": level
    })

    # If 2+ wrong attempts on same question OR more than half questions wrong
    if question_wrong_attempts >= 2 or concept_wrong_attempts > (5 / 2):  # Assuming 5 questions per level
        return jsonify({
            "force_learn": True,
            "redirect_url": f"/learn/{grade}/{quote(concept)}?level={level}"
        })
    
    return jsonify({"status": "logged", "force_learn": False})
@app.route("/learn/<int:grade>/<path:concept>")
def learn_concept(grade, concept):
    level = request.args.get("level", 1)
    
    # Generate detailed learning content based on concept and grade
    prompt = f"""
    Create a comprehensive, textbook-style learning guide for Grade {grade} students about '{concept}'.
    The content should include:
    1. Clear definition and basic explanation
    2. Key concepts and formulas (if applicable)
    3. Step-by-step examples (3-5 examples)
    4. Common mistakes to avoid
    5. Practice tips
    6. Real-world applications
    
    Format the output in HTML with proper headings and sections.
    Difficulty level: {level} (1=easy, 5=advanced)
    """
    
    try:
        response = clientApi.chat.completions.create(
            model="llama3-70b-8192",
            messages=[{"role": "user", "content": prompt}],
            temperature=0.5,
            max_tokens=2048
        )
        learning_content = response.choices[0].message.content
    except Exception as e:
        learning_content = f"<p>Error generating learning content: {str(e)}</p>"
    
    return render_template("learn_concept.html", 
                         grade=grade, 
                         concept=concept,
                         level=level,
                         learning_content=learning_content)

@app.route("/admin/wrong-answers")
def view_wrong_answers():
    wrongs = list(wrong_answers_collection.find().sort("timestamp", -1))
    return render_template("admin_wrong_answers.html", wrongs=wrongs)

@app.template_filter("clean_concept")
def clean_concept(text):
    # Remove anything inside parentheses
    cleaned = re.sub(r"\([^)]*\)", "", text)
    # Remove extra commas and whitespace
    cleaned = re.sub(r"\s*,\s*", ", ", cleaned).strip()
    return cleaned
#chat
@app.route('/beyondskoolai')
def beyondskoolai():
    return render_template('beyondskoolai.html')
@app.route('/chat', methods=['GET', 'POST'])
def chat():
    if request.method == 'POST':
        user_message = request.form['message']
        
        try:
            # Enhanced system prompt for structured responses
            system_prompt = """You are an expert educational assistant for BeyondSkool.AI. Follow these guidelines:
1. Always provide clear, well-structured responses
2. Use markdown formatting for better readability:
   - Use **bold** for important terms
   - Use bullet points for lists
   - Use numbered steps for processes
   - Separate paragraphs with line breaks
3. For complex topics:
   - Start with a concise definition
   - Provide examples
   - Offer analogies if helpful
   - Summarize key points
4. Maintain a friendly but professional tone
5. If a question is unclear, ask for clarification
6. Keep responses comprehensive but concise (3-5 paragraphs max)
7. Take some time to response like a seconds and the user should think that you are typing and responding."""
            
            # Get response from Groq API
            chat_completion = clientApi.chat.completions.create(
                messages=[
                    {
                        "role": "system",
                        "content": system_prompt
                    },
                    {
                        "role": "user",
                        "content": user_message
                    }
                ],
                model="llama3-70b-8192",
                temperature=0.5,  # Lower temperature for more focused responses
                max_tokens=1024,
                top_p=0.9,
                frequency_penalty=0.2,  # Slightly reduce repetition
                presence_penalty=0.2   # Encourage new concepts
            )
            
            bot_response = chat_completion.choices[0].message.content
            return jsonify({'response': bot_response})
        
        except Exception as e:
            error_message = "I encountered an issue processing your request. Please try again shortly."
            return jsonify({'error': error_message}), 500
    
    return render_template('chat.html')
if __name__ == '__main__':
    app.run(debug=True)
