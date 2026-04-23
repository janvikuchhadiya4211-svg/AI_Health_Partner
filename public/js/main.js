document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // SPA Tab Navigation Logic
    // ==========================================
    const tabLinks = document.querySelectorAll('.tab-link');
    const tabPanels = document.querySelectorAll('.tab-panel');
    const pageTitleArea = document.getElementById('page-title-area');

    const pageTitles = {
        'tab-dashboard': { breadcrumb: 'Pages / Dashboard', title: 'Main Dashboard' },
        'tab-diet': { breadcrumb: 'Pages / AI Diet Plan', title: 'Diet Engine' },
        'tab-workout': { breadcrumb: 'Pages / AI Workout', title: 'Hypertrophy Engine' },
        'tab-chat': { breadcrumb: 'Pages / Health Assistant', title: 'Health Assistant' },
        'tab-analytics': { breadcrumb: 'Pages / Analytics', title: 'Health Analytics' },
        'tab-settings': { breadcrumb: 'Pages / Settings', title: 'Settings' }
    };

    tabLinks.forEach(link => {
        link.addEventListener('click', () => {
            const target = link.getAttribute('data-tab');

            // Deactivate all links and panels
            tabLinks.forEach(l => l.classList.remove('active'));
            tabPanels.forEach(p => p.style.display = 'none');

            // Activate chosen link and panel
            link.classList.add('active');
            const targetPanel = document.getElementById(target);
            if (targetPanel) {
                targetPanel.style.display = 'block';
            }

            // Update page title
            if (pageTitleArea && pageTitles[target]) {
                pageTitleArea.querySelector('p').textContent = pageTitles[target].breadcrumb;
                pageTitleArea.querySelector('h1').textContent = pageTitles[target].title;
            }

            // Load analytics data when analytics tab is opened
            if (target === 'tab-analytics') {
                loadAnalytics();
            }
        });
    });

    // ==========================================
    // Theme Toggle Logic
    // ==========================================
    const themeBtn = document.getElementById('toggle-theme-btn');
    const themeIcon = themeBtn.querySelector('i');
    const body = document.body;

    // Check local storage for preference (override server setting for instant response)
    if (localStorage.getItem('theme') === 'dark') {
        body.classList.add('dark-mode');
        body.classList.remove('light-mode');
        themeIcon.classList.replace('fa-moon', 'fa-sun');
    } else if (localStorage.getItem('theme') === 'light') {
        body.classList.remove('dark-mode');
        body.classList.add('light-mode');
        themeIcon.classList.replace('fa-sun', 'fa-moon');
    }

    themeBtn.addEventListener('click', () => {
        if (body.classList.contains('dark-mode')) {
            body.classList.remove('dark-mode');
            body.classList.add('light-mode');
            themeIcon.classList.replace('fa-sun', 'fa-moon');
            localStorage.setItem('theme', 'light');
            // Save to server
            saveSettingsToServer({ theme_preference: 'light' });
        } else {
            body.classList.remove('light-mode');
            body.classList.add('dark-mode');
            themeIcon.classList.replace('fa-moon', 'fa-sun');
            localStorage.setItem('theme', 'dark');
            saveSettingsToServer({ theme_preference: 'dark' });
        }
    });

    // ==========================================
    // PHP Gateway API Base URL
    // ==========================================
    const PHP_API_URL = "api.php/";

    // ==========================================
    // Helper: Save settings silently
    // ==========================================
    async function saveSettingsToServer(data) {
        try {
            await fetch(`${PHP_API_URL}save-settings`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(data)
            });
        } catch (e) {
            console.error('Failed to save settings:', e);
        }
    }

    // Helper: Show status message
    function showStatus(elementId, message, isSuccess) {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = message;
            el.className = 'settings-status ' + (isSuccess ? 'success' : 'error');
            setTimeout(() => { el.textContent = ''; el.className = 'settings-status'; }, 4000);
        }
    }

    // ==========================================
    // Dashboard Chart (Real Data via API)
    // ==========================================
    const ctx = document.getElementById('progressChart');
    let progressChart = null;

    if (ctx) {
        const ctxCtx = ctx.getContext('2d');
        const gradientLine = ctxCtx.createLinearGradient(0, 0, 800, 0);
        gradientLine.addColorStop(0, '#4318ff');
        gradientLine.addColorStop(1, '#ff56f6');

        const gradientFill = ctxCtx.createLinearGradient(0, 0, 0, 400);
        gradientFill.addColorStop(0, 'rgba(67, 24, 255, 0.3)');
        gradientFill.addColorStop(1, 'rgba(67, 24, 255, 0.0)');

        const gradientFill2 = ctxCtx.createLinearGradient(0, 0, 0, 400);
        gradientFill2.addColorStop(0, 'rgba(255, 86, 246, 0.3)');
        gradientFill2.addColorStop(1, 'rgba(255, 86, 246, 0.0)');

        progressChart = new Chart(ctxCtx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Consumed',
                    data: [],
                    borderColor: gradientLine,
                    backgroundColor: gradientFill,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#4318ff',
                    pointBorderWidth: 3,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }, {
                    label: 'Burned',
                    data: [],
                    borderColor: '#ff56f6',
                    backgroundColor: gradientFill2,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#ff56f6',
                    pointBorderWidth: 3,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: '#a3aed1',
                            font: { family: 'Outfit', size: 13 },
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(11, 20, 55, 0.9)',
                        titleFont: { family: 'Outfit', size: 14 },
                        bodyFont: { family: 'Inter', size: 13 },
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(163, 174, 209, 0.1)', drawBorder: false },
                        ticks: { color: '#a3aed1', font: { family: 'Inter' } }
                    },
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: { color: '#a3aed1', font: { family: 'Inter' } }
                    }
                }
            }
        });

        // Load initial dashboard chart data
        loadDashboardChart();
    }

    async function loadDashboardChart() {
        try {
            const response = await fetch(`${PHP_API_URL}get-analytics`);
            const data = await response.json();
            if (data.status === 'success' && data.calorie_history && progressChart) {
                const labels = data.calorie_history.map(d => {
                    const dt = new Date(d.date);
                    return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                });
                const consumed = data.calorie_history.map(d => d.calories_consumed);
                const burned = data.calorie_history.map(d => d.calories_burned);

                progressChart.data.labels = labels.length > 0 ? labels : ['No data yet'];
                progressChart.data.datasets[0].data = consumed.length > 0 ? consumed : [0];
                progressChart.data.datasets[1].data = burned.length > 0 ? burned : [0];
                progressChart.update();
            }
        } catch (e) {
            console.error('Failed to load dashboard chart:', e);
        }
    }

    // ==========================================
    // Daily Progress Log Form
    // ==========================================
    const dailyLogForm = document.getElementById('daily-log-form');
    if (dailyLogForm) {
        dailyLogForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = {
                calories_consumed: document.getElementById('log-cal-in').value || null,
                calories_burned: document.getElementById('log-cal-out').value || null,
                weight_kg: document.getElementById('log-weight').value || null,
                steps: document.getElementById('log-steps').value || null,
                water_ml: document.getElementById('log-water').value || null,
                sleep_hours: document.getElementById('log-sleep').value || null
            };

            const statusEl = document.getElementById('log-status');

            try {
                const response = await fetch(`${PHP_API_URL}save-daily-progress`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(formData)
                });
                const data = await response.json();
                if (data.status === 'success') {
                    statusEl.textContent = '✓ Progress saved successfully!';
                    statusEl.className = 'log-status-msg success';
                    // Update dashboard stats
                    if (formData.calories_burned) document.getElementById('dash-cal-burned').textContent = Number(formData.calories_burned).toLocaleString();
                    if (formData.calories_consumed) document.getElementById('dash-cal-consumed').textContent = Number(formData.calories_consumed).toLocaleString();
                    loadDashboardChart();
                } else {
                    statusEl.textContent = '✗ ' + (data.message || 'Failed to save.');
                    statusEl.className = 'log-status-msg error';
                }
            } catch (e) {
                statusEl.textContent = '✗ Network error. Please try again.';
                statusEl.className = 'log-status-msg error';
            }
            setTimeout(() => { statusEl.textContent = ''; statusEl.className = 'log-status-msg'; }, 4000);
        });
    }

    // ==========================================
    // Diet Logic
    // ==========================================
    const btnDiet = document.getElementById('btn-gen-diet');
    if (btnDiet) {
        btnDiet.addEventListener('click', async () => {
            const originalHtml = btnDiet.innerHTML;
            btnDiet.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Analyzing Metrics...';
            btnDiet.style.opacity = '0.8';

            const resBox = document.getElementById('diet-result');
            resBox.classList.remove('hidden');
            resBox.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Computing optimal macro split via Python Model...';

            try {
                const response = await fetch(`${PHP_API_URL}generate-diet-plan`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ "user_id": 1, "goal": "lose", "calories": 1800 })
                });
                const data = await response.json();
                resBox.textContent = data.diet_plan || JSON.stringify(data);
            } catch (e) {
                resBox.textContent = "API Error. Ensure FastAPI server is running.";
            }

            btnDiet.innerHTML = originalHtml;
            btnDiet.style.opacity = '1';
        });
    }

    // ==========================================
    // Workout Logic
    // ==========================================
    const btnWorkout = document.getElementById('btn-gen-workout');
    if (btnWorkout) {
        btnWorkout.addEventListener('click', async () => {
            const originalHtml = btnWorkout.innerHTML;
            btnWorkout.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Curating Set...';

            const resBox = document.getElementById('workout-result');
            resBox.classList.remove('hidden');
            resBox.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Compiling hypertrophy routine...';

            try {
                const response = await fetch(`${PHP_API_URL}generate-workout`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ "user_id": 1, "experience": "intermediate", "time_available_mins": 45 })
                });
                const data = await response.json();
                resBox.textContent = data.workout_plan || JSON.stringify(data);
            } catch (e) {
                resBox.textContent = "API Error. Ensure FastAPI server is running.";
            }

            btnWorkout.innerHTML = originalHtml;
        });
    }

    // ==========================================
    // AI Chat Interface
    // ==========================================
    const chatInput = document.getElementById('chat-input');
    const btnChatSend = document.getElementById('btn-chat-send');
    const chatWindow = document.getElementById('chat-window');

    async function sendChat() {
        const text = chatInput.value.trim();
        if (!text) return;

        const userDiv = document.createElement('div');
        userDiv.className = 'msg-bubble msg-user';
        userDiv.innerHTML = `<strong>You:</strong> ${text}`;
        chatWindow.appendChild(userDiv);
        chatInput.value = '';
        chatWindow.scrollTop = chatWindow.scrollHeight;

        const aiDiv = document.createElement('div');
        aiDiv.className = 'msg-bubble msg-ai';
        aiDiv.innerHTML = '<i class="fa-solid fa-ellipsis fa-fade"></i>';
        chatWindow.appendChild(aiDiv);
        chatWindow.scrollTop = chatWindow.scrollHeight;

        try {
            const response = await fetch(`${PHP_API_URL}ai-chat`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ "message": text, "context_id": "usr123" })
            });
            const data = await response.json();
            aiDiv.innerHTML = `<strong>AI:</strong> ${data.reply || "Connection lost."}`;
        } catch (e) {
            aiDiv.innerHTML = '<strong>Error:</strong> FastAPI gateway disconnected.';
        }
        chatWindow.scrollTop = chatWindow.scrollHeight;
    }

    if (btnChatSend) {
        btnChatSend.addEventListener('click', sendChat);
        chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendChat();
        });
    }

    // ==========================================
    // Analytics Tab - Charts & Data
    // ==========================================
    let weightChart = null;
    let calorieChart = null;
    let workoutTypesChart = null;
    let analyticsLoaded = false;

    async function loadAnalytics() {
        if (analyticsLoaded) return;

        try {
            const response = await fetch(`${PHP_API_URL}get-analytics`);
            const data = await response.json();

            if (data.status !== 'success') return;

            analyticsLoaded = true;

            // Update stat numbers
            if (data.weekly_avg) {
                const el1 = document.getElementById('analytics-avg-steps');
                const el2 = document.getElementById('analytics-avg-water');
                const el3 = document.getElementById('analytics-avg-sleep');
                const el4 = document.getElementById('analytics-avg-cal-burn');
                if (el1) el1.textContent = Number(data.weekly_avg.avg_steps || 0).toLocaleString();
                if (el2) el2.textContent = Number(data.weekly_avg.avg_water || 0).toLocaleString();
                if (el3) el3.textContent = data.weekly_avg.avg_sleep || '0';
                if (el4) el4.textContent = Number(data.weekly_avg.avg_calories_burned || 0).toLocaleString();
            }

            // Workout Summary
            if (data.workout_summary) {
                const ws = data.workout_summary;
                document.getElementById('ws-total').textContent = ws.total_workouts || 0;
                document.getElementById('ws-minutes').textContent = ws.total_minutes || 0;
                document.getElementById('ws-calories').textContent = Number(ws.total_calories_burned || 0).toLocaleString();
            }

            // Weight Trend Chart
            const weightCtx = document.getElementById('weightTrendChart');
            if (weightCtx) {
                const wCtx = weightCtx.getContext('2d');
                const wGrad = wCtx.createLinearGradient(0, 0, 0, 280);
                wGrad.addColorStop(0, 'rgba(67, 24, 255, 0.2)');
                wGrad.addColorStop(1, 'rgba(67, 24, 255, 0.0)');

                const wLabels = (data.weight_history || []).map(d => {
                    const dt = new Date(d.date);
                    return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                });
                const wData = (data.weight_history || []).map(d => d.weight_kg);

                weightChart = new Chart(wCtx, {
                    type: 'line',
                    data: {
                        labels: wLabels.length > 0 ? wLabels : ['No data'],
                        datasets: [{
                            label: 'Weight (kg)',
                            data: wData.length > 0 ? wData : [0],
                            borderColor: '#4318ff',
                            backgroundColor: wGrad,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#4318ff',
                            pointBorderWidth: 3,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: false, grid: { color: 'rgba(163,174,209,0.1)' }, ticks: { color: '#a3aed1' } },
                            x: { grid: { display: false }, ticks: { color: '#a3aed1' } }
                        }
                    }
                });
            }

            // Calorie Balance Chart
            const calCtx = document.getElementById('calorieBalanceChart');
            if (calCtx) {
                const cLabels = (data.calorie_history || []).map(d => {
                    const dt = new Date(d.date);
                    return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                });

                calorieChart = new Chart(calCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: cLabels.length > 0 ? cLabels : ['No data'],
                        datasets: [{
                            label: 'Consumed',
                            data: (data.calorie_history || []).map(d => d.calories_consumed),
                            backgroundColor: 'rgba(67, 24, 255, 0.7)',
                            borderRadius: 8,
                            barPercentage: 0.6
                        }, {
                            label: 'Burned',
                            data: (data.calorie_history || []).map(d => d.calories_burned),
                            backgroundColor: 'rgba(255, 86, 246, 0.7)',
                            borderRadius: 8,
                            barPercentage: 0.6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                labels: { color: '#a3aed1', font: { family: 'Outfit' }, usePointStyle: true }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, grid: { color: 'rgba(163,174,209,0.1)' }, ticks: { color: '#a3aed1' } },
                            x: { grid: { display: false }, ticks: { color: '#a3aed1' } }
                        }
                    }
                });
            }

            // Workout Types Doughnut
            const wtCtx = document.getElementById('workoutTypesChart');
            if (wtCtx && data.workout_types && data.workout_types.length > 0) {
                const wtLabels = data.workout_types.map(w => w.workout_type || 'Unknown');
                const wtData = data.workout_types.map(w => w.count);
                const wtColors = ['#4318ff', '#ff56f6', '#05cd99', '#ffce20', '#6ad2ff'];

                workoutTypesChart = new Chart(wtCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: wtLabels,
                        datasets: [{
                            data: wtData,
                            backgroundColor: wtColors.slice(0, wtData.length),
                            borderWidth: 0,
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: '#a3aed1', font: { family: 'Outfit', size: 12 }, usePointStyle: true, padding: 12 }
                            }
                        }
                    }
                });
            } else if (wtCtx) {
                // Show empty state
                workoutTypesChart = new Chart(wtCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['No workouts logged'],
                        datasets: [{
                            data: [1],
                            backgroundColor: ['rgba(163,174,209,0.2)'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: '#a3aed1', font: { family: 'Outfit', size: 12 } }
                            }
                        }
                    }
                });
            }

        } catch (e) {
            console.error('Failed to load analytics:', e);
        }
    }

    // ==========================================
    // Settings Forms
    // ==========================================

    // 1. Profile Form
    const profileForm = document.getElementById('profile-form');
    if (profileForm) {
        profileForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('setting-name').value.trim();
            const email = document.getElementById('setting-email').value.trim();

            try {
                const response = await fetch(`${PHP_API_URL}update-profile`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ name, email })
                });
                const data = await response.json();
                showStatus('profile-status', data.message || (data.status === 'success' ? 'Profile updated!' : 'Error'), data.status === 'success');
            } catch (e) {
                showStatus('profile-status', 'Network error.', false);
            }
        });
    }

    // 2. Health Goals Form
    const goalsForm = document.getElementById('goals-form');
    if (goalsForm) {
        goalsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const settings = {
                daily_calorie_goal: document.getElementById('setting-cal-goal').value,
                daily_water_goal_ml: document.getElementById('setting-water-goal').value,
                daily_steps_goal: document.getElementById('setting-steps-goal').value,
                daily_sleep_goal: document.getElementById('setting-sleep-goal').value
            };
            try {
                const response = await fetch(`${PHP_API_URL}save-settings`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(settings)
                });
                const data = await response.json();
                showStatus('goals-status', data.message || 'Goals saved!', data.status === 'success');
            } catch (e) {
                showStatus('goals-status', 'Network error.', false);
            }
        });
    }

    // 3. Health Metrics Form
    const metricsForm = document.getElementById('metrics-form');
    if (metricsForm) {
        metricsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const metricsData = {
                age: document.getElementById('setting-age').value,
                gender: document.getElementById('setting-gender').value,
                weight_kg: document.getElementById('setting-weight').value,
                height_cm: document.getElementById('setting-height').value,
                activity_level: document.getElementById('setting-activity').value,
                goal: document.getElementById('setting-goal').value
            };
            try {
                const response = await fetch(`${PHP_API_URL}save-metrics`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(metricsData)
                });
                const data = await response.json();
                showStatus('metrics-status', data.message || 'Metrics saved!', data.status === 'success');
            } catch (e) {
                showStatus('metrics-status', 'Network error.', false);
            }
        });
    }

    // 4. Notifications Form
    const notificationsForm = document.getElementById('notifications-form');
    if (notificationsForm) {
        notificationsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const settings = {
                notification_diet: document.getElementById('notif-diet').checked ? 1 : 0,
                notification_workout: document.getElementById('notif-workout').checked ? 1 : 0,
                notification_water: document.getElementById('notif-water').checked ? 1 : 0,
                notification_weekly_report: document.getElementById('notif-report').checked ? 1 : 0
            };
            try {
                const response = await fetch(`${PHP_API_URL}save-settings`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(settings)
                });
                const data = await response.json();
                showStatus('notifications-status', data.message || 'Notifications saved!', data.status === 'success');
            } catch (e) {
                showStatus('notifications-status', 'Network error.', false);
            }
        });
    }

    // 5. Appearance Form
    const appearanceForm = document.getElementById('appearance-form');
    if (appearanceForm) {
        appearanceForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const themePref = document.getElementById('setting-theme').value;
            const settings = {
                theme_preference: themePref,
                units: document.getElementById('setting-units').value,
                language: document.getElementById('setting-language').value
            };

            // Apply theme immediately
            if (themePref === 'dark') {
                body.classList.add('dark-mode');
                body.classList.remove('light-mode');
                themeIcon.classList.replace('fa-moon', 'fa-sun');
                localStorage.setItem('theme', 'dark');
            } else {
                body.classList.remove('dark-mode');
                body.classList.add('light-mode');
                themeIcon.classList.replace('fa-sun', 'fa-moon');
                localStorage.setItem('theme', 'light');
            }

            try {
                const response = await fetch(`${PHP_API_URL}save-settings`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(settings)
                });
                const data = await response.json();
                showStatus('appearance-status', data.message || 'Appearance saved!', data.status === 'success');
            } catch (e) {
                showStatus('appearance-status', 'Network error.', false);
            }
        });
    }

    // 6. Security Form (Password Change)
    const securityForm = document.getElementById('security-form');
    if (securityForm) {
        securityForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const currentPw = document.getElementById('setting-current-pw').value;
            const newPw = document.getElementById('setting-new-pw').value;
            const confirmPw = document.getElementById('setting-confirm-pw').value;

            if (newPw !== confirmPw) {
                showStatus('security-status', 'New passwords do not match.', false);
                return;
            }
            if (newPw.length < 6) {
                showStatus('security-status', 'Password must be at least 6 characters.', false);
                return;
            }

            try {
                const response = await fetch(`${PHP_API_URL}change-password`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ current_password: currentPw, new_password: newPw })
                });
                const data = await response.json();
                showStatus('security-status', data.message || 'Password changed!', data.status === 'success');
                if (data.status === 'success') {
                    document.getElementById('setting-current-pw').value = '';
                    document.getElementById('setting-new-pw').value = '';
                    document.getElementById('setting-confirm-pw').value = '';
                }
            } catch (e) {
                showStatus('security-status', 'Network error.', false);
            }
        });
    }

});
