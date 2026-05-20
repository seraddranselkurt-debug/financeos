================================================
  FinanceOS — Setup Guide (Read Me First!)
  Folder name: dransel
================================================

WHAT YOU NEED (free downloads):
  1. XAMPP  → https://www.apachefriends.org
  2. VS Code → https://code.visualstudio.com

================================================
  STEP-BY-STEP SETUP
================================================

STEP 1 — INSTALL XAMPP
  1. Download XAMPP from https://www.apachefriends.org
  2. Install it (default settings are fine)
  3. Open "XAMPP Control Panel"
  4. Click START next to "Apache"
  5. Click START next to "MySQL"
  6. Both should turn GREEN ✅

STEP 2 — COPY THE FOLDER
  1. Open File Explorer
  2. Go to:  C:\xampp\htdocs\
  3. Paste the entire "dransel" folder there
  4. Final path should be: C:\xampp\htdocs\dransel\

STEP 3 — OPEN IN VS CODE
  1. Open VS Code
  2. Click File → Open Folder
  3. Navigate to C:\xampp\htdocs\dransel
  4. Click "Select Folder"
  5. You will see all the files in the left panel ✅

STEP 4 — IMPORT THE DATABASE
  1. Open your browser
  2. Go to: http://localhost/phpmyadmin
  3. Click "New" (left sidebar) to create a database
     OR just click the "SQL" tab at the top
  4. Click "Import" tab at the top
  5. Click "Choose File"
  6. Select the file: dransel/financeos.sql
  7. Click "Go" at the bottom
  8. You should see "Import has been successfully finished" ✅

STEP 5 — CHECK THE CONFIG (optional)
  Open: dransel/includes/config.php
  
  Default values (works with XAMPP out of the box):
    DB_HOST = 'localhost'
    DB_USER = 'root'
    DB_PASS = ''          ← blank password, XAMPP default
    DB_NAME = 'financeos'
    BASE_URL = 'http://localhost/dransel'
  
  ⚠️ IMPORTANT: Change BASE_URL to match your folder name!
     Since the folder is "dransel":
     define('BASE_URL', 'http://localhost/dransel');

STEP 6 — OPEN THE APP
  1. Open your browser (Chrome recommended)
  2. Go to: http://localhost/dransel/
  3. You will see the LOGIN page ✅

================================================
  HOW TO LOG IN
================================================

1. Type any email address (e.g. demo@gmail.com)
2. Click "Continue with Gmail →"
3. The OTP code will appear on screen (Demo Mode)
   ← In production you would receive it by email
4. Type the 6-digit code into the boxes
5. Click "Verify & Sign In"
6. You are now inside the app! ✅

================================================
  HOW TO USE EACH FEATURE
================================================

📊 DASHBOARD
  - See your income, expenses, balance, savings rate
  - View spending trend chart (last 6 months)
  - See top expense categories
  - Recent transactions listed at the bottom

↕ TRANSACTIONS
  - Click "+ Add" or the top-right "+ Add Entry" button
  - Choose Expense or Income
  - Fill in category, amount, description, date, tags
  - Click "Add Entry" to save
  - Edit: click the pencil ✎ icon on any row
  - Delete: click the ✕ icon on any row
  - Filter by Income/Expense using the tabs
  - Search by description or category
  - Filter by month using the month picker

◫ REPORTS
  - Select any month to see a full financial report
  - See expense breakdown by category with % bars
  - See income sources
  - Click "Print / Save PDF" to print the report

◎ BUDGETS
  - Click "+ New Budget" to set a spending limit per category
  - Progress bar turns AMBER at 70%, RED at 90%+
  - Edit or delete budgets using the icons
  - Change month to see different budget periods

◆ GOALS
  - Click "+ New Goal" to create a savings target
  - Enter goal name, target amount, current savings, color
  - Click the "+" button on a goal to add more savings
  - Progress bar fills as you save more
  - 🎉 appears when you reach 100%

↻ SUBSCRIPTIONS
  - Track recurring payments (Netflix, Spotify, etc.)
  - See total monthly and annual cost
  - Click "+ Add Subscription" to track a new one
  - Click ✕ to remove a cancelled subscription

◷ BILLS
  - OVERDUE bills shown in RED 🔴
  - DUE SOON bills shown in AMBER 🟡  
  - UPCOMING bills shown in GREEN 🟢
  - Click "Mark Paid" when you pay a bill
  - The system auto-detects overdue bills by date
  - Red dot on sidebar = you have overdue bills

✦ AI ANALYSIS
  - Automatically analyzes your real data
  - Shows spending overview and savings rate rating
  - Identifies your top spending category
  - Subscription audit with yearly cost warning
  - Goal progress summary
  - Bill alerts
  - Personalized recommendations
  - Change month and click Refresh to re-analyze

◉ PROFILE
  - Click the camera icon to upload a profile photo
  - Update your name, currency preference, monthly income
  - Click "Save Changes" to save
  - Click "Sign Out" to log out

🖨 PRINT RECEIPT
  - Click "Print Receipt" button (top right, any page)
  - A print preview modal appears
  - Click "Print / Save as PDF"
  - Browser print dialog opens
  - Choose "Save as PDF" to save a PDF copy

================================================
  FILE STRUCTURE (for VS Code)
================================================

dransel/
├── index.php          ← LOGIN PAGE (start here)
├── dashboard.php      ← MAIN APP after login
├── transactions.php   ← Add/Edit/Delete transactions
├── reports.php        ← Monthly financial reports
├── budgets.php        ← Set & track budgets
├── goals.php          ← Savings goals tracker
├── subscriptions.php  ← Subscription tracker
├── bills.php          ← Bill reminders
├── ai.php             ← AI spending analysis
├── profile.php        ← Profile + photo upload
├── api.php            ← BACKEND (all DB actions)
│
├── includes/
│   ├── config.php     ← DB settings (edit this!)
│   ├── auth.php       ← OTP login logic
│   ├── header.php     ← Sidebar + topbar layout
│   └── footer.php     ← Closing tags + JS loader
│
├── assets/
│   ├── css/app.css    ← All styles
│   └── js/app.js      ← All shared JavaScript
│
├── uploads/           ← Profile photos saved here
└── financeos.sql      ← Database setup file

================================================
  TROUBLESHOOTING
================================================

❌ "DB Error" on screen
  → Check config.php — make sure DB_HOST, DB_USER,
    DB_PASS, DB_NAME are correct
  → Make sure MySQL is STARTED in XAMPP
  → Make sure you imported financeos.sql

❌ Page shows "Not authenticated"
  → Go back to http://localhost/dransel/ and log in

❌ Can't upload profile photo
  → Make sure the "uploads/" folder exists
  → Right-click uploads/ → Properties → make sure
    it's not read-only

❌ OTP says "Invalid or expired"
  → OTP expires in 10 minutes — request a new one
  → Make sure you're typing the correct 6 digits

❌ Blank page or PHP errors
  → Make sure Apache is running in XAMPP
  → Check that your folder is in C:\xampp\htdocs\dransel

================================================
  DEMO ACCOUNT
================================================

Email:    demo@gmail.com
Password: (no password — OTP only)
The SQL file pre-loads sample data for this account.

================================================
  MADE BY: FinanceOS
  STACK: PHP + MySQL + Vanilla JS + CSS
================================================
