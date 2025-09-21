# Talk Proposal Review Application

This is a full-stack application for managing talk proposals, built with Laravel 10 (backend) and Vue.js (frontend).
It allows speakers to submit proposals, reviewers to evaluate them, and administrators to manage their status.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Setup Instructions](#setup-instructions)
  - [1. Backend Setup (Laravel)](#1-backend-setup-laravel)
  - [2. Frontend Setup (Vue.js)](#2-frontend-setup-vuejs)
- [Running the Application](#running-the-application)
- [User Roles and Testing Credentials](#user-roles-and-testing-credentials)
- [Folder Structure](#folder-structure)

## Features

- **Authentication & Authorization**: User registration, login, and role-based access control (Speaker, Reviewer, Administrator).
- **Talk Proposal Submission**: Speakers can submit proposals with title, description, tags, and an optional PDF file (max 4MB).
- **Review System**: Reviewers can view all proposals, set a rating (1-10), and leave comments.
- **Admin Management**: Administrators can change the status of proposals (pending, approved, rejected).
- **Filtering & Search**: Proposals can be filtered by tags and searched by title.
- **Responsive Design**: Adapts to different screen sizes.
- **Data Validation & Error Handling**: Robust validation on both frontend and backend.

## Requirements

Before you begin, ensure you have the following installed on your system:

- **PHP** >= 8.1
- **Composer** (for Laravel dependencies)
- **Node.js** >= 16 (which includes npm)
- **MySQL** or a compatible database
- **XAMPP/WAMP/Laragon** (or similar, for Apache/Nginx and MySQL setup on Windows)
- **PHP's `fileinfo` extension enabled** (crucial for Laravel Sanctum and file uploads)

## Setup Instructions

Follow these steps to get the application up and running on your local machine.

### 1. Backend Setup (Laravel)

1.  **Clone the repository (or navigate to the project root if already cloned):** 

2.  **Install PHP Dependencies:**
    ```bash
    composer install
    ```

3.  **Copy Environment File:**
    ```bash
    cp .env.example .env
    ```

4.  **Generate Application Key:**
    ```bash
    php artisan key:generate
    ```

5.  **Configure Database:**
    Open your `.env` file and update the database credentials. For MySQL, it should look something like this:
    ```dotenv
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=talk_proposal_app # Choose your database name
    DB_USERNAME=root
    DB_PASSWORD=
    ```
    Make sure your database (`talk_proposal_app` in this example) is created in MySQL.

6.  **Run Migrations and Seed Database:**
    This will create all necessary tables and populate the `roles` table with initial data.
    ```bash
    php artisan migrate:fresh --seed
    ```

7.  **Config Laravel Sanctum:**
    ```bash
    php artisan vendor:publish --provider="Laravel\\Sanctum\\SanctumServiceProvider" --tag="sanctum-config"
    php artisan migrate
    ```

8.  **Create Storage Symlink:**
    This is crucial for accessing uploaded files (like PDFs) from the web.
    ```bash
    php artisan storage:link
    ```

### 2. Frontend Setup (Vue.js)

1.  **Navigate to the frontend directory:**
    ```bash
    cd frontend
    ```

2.  **Install Node.js Dependencies:**
    ```bash
    npm install
    ```

3.  **Configure API Base URL (Optional):**
    The frontend is configured to use `http://127.0.0.1:8000/api` by default. If you need to change the API URL, create a `.env.local` file in the frontend directory:
    ```bash
    # frontend/.env.local
    VITE_API_BASE_URL=http://127.0.0.1:8000/api
    ```
    For production, change to your production API URL:
    ```bash
    VITE_API_BASE_URL=https://your-api-domain.com/api
    ```

## Running the Application

1.  **Start Laravel Development Server (Backend):**
    Open a terminal in the project root (`/path/to/your/project`) and run:
    ```bash
    php artisan serve
    ```
    The backend API will be available at `http://localhost:8000`.

2.  **Start Vue.js Development Server (Frontend):**
    Open a **separate** terminal in the `frontend` directory (`/path/to/your/project/frontend`) and run:
    ```bash
    npm run dev
    ```
    The frontend application will typically be available at `http://localhost:5173` (or similar, check your terminal output).

## User Roles and Testing Credentials

After running `php artisan migrate:fresh --seed`, the database will be populated with initial users for each role. You can use the following credentials to test the application:

-   **Speaker**: `speaker@example.com` / `password`
-   **Reviewer**: `reviewer@example.com` / `password`
-   **Administrator**: `admin@example.com` / `password`

-   **Speaker**: Can submit and view their own proposals.
-   **Reviewer**: Can view all proposals, and submit reviews with ratings and comments.
-   **Administrator**: Can view all proposals and change their status.
