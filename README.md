# 🌱 KindBridge – Donation Management System

KindBridge is a **Donation Management System** developed to connect donors with donation centers and make the donation process simple, organized, and transparent.

The system allows users to donate items such as **Food, Clothes, Money, Shelter, and Other essentials**. Donation centers can review donation requests and **accept or reject** them. Once a donation is accepted, the pickup process can be managed through the system.

---

## 📌 Project Overview

KindBridge provides a platform where:

* 👤 Donors can submit donation requests.
* 🏢 Donation centers can manage donation requests.
* ✅ Centers can accept or reject donations.
* 🚚 Pickup can be managed after donation approval.
* 📊 Admin can monitor and manage the overall system.
* 🗂️ Donation information is stored in a database.

The main goal of KindBridge is to make the donation process **easier, more organized, and accessible**.

---

## ✨ Features

### 👤 Donor Module

* Register/Login
* Submit donation requests
* Select donation category
* Add donation details
* Track donation status

### 🏢 Donation Center Module

* View incoming donation requests
* Accept or reject donations
* Manage approved donations
* Manage pickup information

### 👨‍💼 Admin Module

* Dashboard
* Manage users
* Manage donation requests
* Monitor donation activities
* Manage donation categories and records

### 🎁 Donation Categories

* 🍚 Food
* 👕 Clothes
* 💰 Money
* 🏠 Shelter
* 📦 Others

---

## 🛠️ Technologies Used

### Frontend

* HTML
* CSS
* JavaScript

### Backend

* PHP

### Database

* MySQL / MariaDB

### Development Environment

* XAMPP
* Apache
* MySQL / MariaDB
* phpMyAdmin

### Version Control

* Git
* GitHub

---

## ⚙️ Installation & Setup

### 1. Install XAMPP

Download and install XAMPP on your computer.

Start:

```text
Apache
MySQL
```

from the XAMPP Control Panel.

---

### 2. Clone the Repository

Open Command Prompt or PowerShell and run:

```bash
git clone YOUR_GITHUB_REPOSITORY_URL
```

Then move into the project folder:

```bash
cd KindBridge
```

---

### 3. Move Project to XAMPP

Copy the project folder into:

```text
C:\xampp\htdocs\
```

For example:

```text
C:\xampp\htdocs\kindbridge1
```

---

### 4. Create the Database

Open:

```text
http://localhost/phpmyadmin
```

Create a database:

```text
donation_db
```

Import the provided SQL database file if available.

---

### 5. Configure Database Connection

Open the database connection file and update the database details:

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "donation_db";
```

Make sure these values match your local MySQL/MariaDB configuration.

---

### 6. Run the Project

Open your browser and visit:

```text
http://localhost/kindbridge1/
```

The KindBridge application should now run locally.

---

## 🗄️ Database

The project uses **MySQL/MariaDB** for storing:

* User information
* Donation requests
* Donation categories
* Donation status
* Center information
* Pickup information
* Administrative data

---

## 🔄 Donation Workflow

```text
Donor
  ↓
Submit Donation Request
  ↓
Donation Center Reviews Request
  ↓
Accept / Reject
  ↓
If Accepted
  ↓
Pickup Management
  ↓
Donation Completed
```

---

## 🎯 Project Objectives

* To simplify the donation process.
* To connect donors with donation centers.
* To organize donation requests digitally.
* To reduce manual management of donation records.
* To provide better tracking of donations.
* To encourage people to contribute useful resources to society.

---

## 🚀 Future Enhancements

Some possible future improvements are:

* 📍 Live location tracking
* 🔔 Email/SMS notifications
* 💳 Online payment integration
* 📱 Mobile application
* 📊 Advanced analytics dashboard
* ⭐ Donor feedback and rating system
* 🗺️ Nearby donation center finder
* 🔐 Improved authentication and security

---

## 👩‍💻 Project Type

**Academic / Educational Project**

KindBridge was developed as a practical project to demonstrate the use of **web development, PHP, MySQL, database management, and CRUD operations** in a real-world social-service application.

---

## 📄 License

This project is created for educational purposes.

---

## ❤️ KindBridge

**Donate what you can.
Help where you can.
Make a difference.**
