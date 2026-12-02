# SanTrabaho

A web-based recruitment and job placement platform developed for **PESO Santa Rosa City**, connecting job seekers, employers, and PESO administrators in one system.

> Group capstone project, Bachelor of Science in Information Technology, Asia Technological School of Science and Arts.

**Live demo:**
https://santrabaho.freepage.cc/?i=3

## Screenshots

![Landing Page](docs/screenshots/home.PNG)
![Job Listings](docs/screenshots/job-listings.PNG)
![Admin dashboard](docs/screenshots/admin-dashboard.PNG)

## Features

- Job listings and online job applications
- Separate access for job seekers, employers, and PESO administrators
- Notifications
- Percentage-match referrals between job seekers and job postings
- Labor Market Information (LMI) reports with charts
- Google sign-in (OAuth2)

[Dagdagan o bawasan ayon sa totoong features ng system]

## Tech Stack

| Category | Technologies |
|---|---|
| Back-end | PHP |
| Database | MySQL |
| Front-end | HTML, TailwindCSS, JavaScript (AJAX) |
| Libraries | Chart.js, Dompdf |
| Authentication | Google OAuth2 |
| Development | XAMPP, Sublime Text |
| Hosting | InfinityFree |

## My Role

- **Developer:** Built the back-end, database, and system logic (UI/UX design was handled separately)
- **Project Manager:** Defined the business logic and the step-by-step user flows of the system

## Evaluation Results

The system was evaluated using **ISO/IEC 25010** by 179 respondents:

| Respondent Group | Count | Overall Rating |
|---|---|---|
| Job seekers | 149 | 4.32 |
| Employers | 21 | 4.46 |
| IT professionals | 9 | 4.31 |

## Running Locally (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this project folder into `C:\xampp\htdocs\santrabaho`.
3. Open `http://localhost/phpmyadmin`, create a database, then import `database/santrabaho.sql`.
4. Copy `config.example.php` to `config.php` and fill in your own database credentials and Google OAuth keys.
5. Open `http://localhost/santrabaho` in your browser.

## Development Notes

This system was developed using XAMPP and later deployed to InfinityFree, where later updates were made directly. This repository is the **final snapshot** of the system, uploaded to GitHub after deployment. Sensitive files (credentials, API keys, and user uploads) are intentionally excluded.

## Team

- John Emmanuel Paliza
- Nikko Fadul
- Patrick John Claud

## Contact

John Emmanuel Paliza | johnemmanuelpaliza@gmail.com | [LinkedIn](https://www.linkedin.com/in/johnemmanuelpaliza/)