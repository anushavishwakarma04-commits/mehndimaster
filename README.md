# 🌿 MehndiMaster
**Smart Mehndi Event Booking & Artist Management System**

---

## 🚀 Quick Setup

1. Copy this folder to your XAMPP `htdocs` (e.g. `htdocs/mehndimaster/`)
2. Start **Apache** and **MySQL** in XAMPP
3. Open: `http://localhost/mehndimaster/install.php`
4. Done — all tables and demo accounts are created automatically!

---

## 📁 File Structure

```
mehndimaster/
├── index.php               ← Home page
├── install.php             ← One-click database setup
├── php.ini                 ← PHP config (uploads etc.)
├── .htaccess               ← Security & routing
├── config/
│   ├── db.php              ← DB connection (auto-written by install.php)
│   └── layout.php          ← Shared nav, footer, helper functions
├── assets/
│   └── css/main.css        ← Complete design system
├── auth/
│   ├── login.php           ← Sign in
│   ├── register.php        ← Sign up (client or artist)
│   └── logout.php
├── client/
│   ├── dashboard.php       ← Client home
│   ├── search-artists.php  ← Browse & filter artists
│   ├── artist-profile.php  ← Artist detail + packages
│   ├── book.php            ← Book an artist with price calc
│   ├── my-bookings.php     ← View & cancel bookings
│   ├── write-review.php    ← Leave review after completion
│   ├── my-reviews.php      ← View submitted reviews
│   └── profile.php         ← Edit account details
├── artist/
│   ├── dashboard.php       ← Artist home + quick confirm
│   ├── bookings.php        ← All bookings management
│   ├── portfolio.php       ← Upload/delete design images
│   ├── packages.php        ← Create/edit pricing packages
│   └── profile.php         ← Edit bio, specialization, pricing
├── admin/
│   ├── dashboard.php       ← Platform overview
│   ├── users.php           ← Manage all users + role changes
│   ├── bookings.php        ← View/update all bookings
│   └── artists.php         ← View artists, update ratings
└── uploads/
    ├── portfolio/          ← Artist design images
    └── profile/            ← (Reserved for profile photos)
```

---

## 👤 Demo Accounts

| Role   | Email                        | Password    |
|--------|------------------------------|-------------|
| Admin  | admin@mehndimaster.com       | password123 |
| Artist | meera@mehndimaster.com       | password123 |
| Artist | priya.rao@mehndimaster.com   | password123 |
| Client | anjali@email.com             | password123 |

---

## ✨ Features

### For Clients
- Browse and search verified mehndi artists
- Filter by rating, price, experience
- View artist portfolios and reviews
- Select packages with live price calculator
- Book with event date and guest count
- Track booking status (pending → confirmed → completed)
- Write reviews after completed bookings

### For Artists
- Personal dashboard with booking stats
- Confirm / mark complete bookings instantly
- Upload portfolio images (JPG, PNG, WEBP, max 5MB)
- Manage pricing packages (add/edit/delete)
- Edit profile, bio, specialization

### For Admin
- Full platform overview dashboard
- Manage all users (change roles, delete)
- View and update all bookings
- Manage artists and adjust ratings

---

## 🎨 Design System

Earthy luxury aesthetic with:
- **Colors**: Deep terracotta, warm ivory, gold accents, espresso dark
- **Typography**: Playfair Display (headings) + DM Sans (body)
- **Components**: Custom cards, badges, tables, forms, sidebar dashboards
- **Fully responsive** for mobile and desktop

---

## 🔧 Troubleshooting

| Problem | Solution |
|---------|----------|
| DB connection fails | Run `install.php` first. Check XAMPP MySQL is started. |
| Wrong port | `install.php` auto-detects port 3306/3307 and updates `config/db.php` |
| Images not uploading | Check `uploads/portfolio/` folder exists and is writable (chmod 755) |
| Blank page | Enable error display in php.ini or check Apache error log |

---

## 📝 Database Schema

- **users** — All accounts (admin/artist/client)
- **artists** — Artist profiles (bio, experience, rating)
- **pricing** — Packages per artist
- **bookings** — Client-artist bookings
- **portfolio** — Artist design images
- **reviews** — Client reviews with ratings
