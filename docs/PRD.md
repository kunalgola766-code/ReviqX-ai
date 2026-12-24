# AI GOOGLE REVIEW FUNNEL SYSTEM

## Product Requirements Document (PRD) v2.0

---

# 1. PRODUCT OVERVIEW

## Product Name

AI Google Review Funnel System

## Product Type

SaaS Platform

## Product Positioning

The platform helps businesses increase Google reviews through an AI-powered review funnel that converts happy customers into Google reviewers while privately capturing negative feedback.

The platform must be positioned as:

"AI-Powered Google Review Funnel System"

The platform must NOT be positioned as:

* Review Management Software
* Reputation Management Platform
* CRM Software

---

# 2. PRODUCT GOALS

### Primary Goals

* Increase Google reviews for businesses
* Improve review conversion rates
* Capture negative feedback privately
* Simplify review collection process
* Generate AI-powered review content
* Provide review funnel analytics

### Secondary Goals

* Reduce customer friction
* Improve business reputation
* Provide business insights
* Enable agency scalability

---

# 3. USER TYPES

## Admin

Platform owner.

Responsibilities:

* Manage platform
* Manage users
* Manage businesses
* Configure APIs
* Monitor usage

---

## Business Owner

Main customer.

Responsibilities:

* Connect business
* Generate review links
* Monitor performance
* Generate AI reviews
* View customer feedback

---

## Customer

End user leaving reviews.

Responsibilities:

* Rate experience
* Select review
* Submit Google review
* Provide feedback

---

# 4. SYSTEM ARCHITECTURE

## Core Requirement

System must be modular.

Every feature must be isolated and independently editable.

Frontend and backend must remain separated.

---

## Frontend Structure

### Admin Section

Contains only:

* Dashboard
* Users
* Businesses
* Reviews
* Feedback
* Analytics
* Settings
* APIs

---

### Business Owner Section

Contains only:

* Dashboard
* My Business
* Reviews
* Review Link & QR
* Funnel
* AI Reviews
* Feedback
* Settings

---

### Customer Section

Contains only:

* Landing Page
* Rating Page
* Review Selection
* Redirect Page
* Feedback Form

---

# 5. DATABASE REQUIREMENTS

## Preferred Database

Firebase

Reason:

* Easier deployment
* Easier maintenance
* No database setup complexity
* Real-time support

---

## Alternative

MySQL

Only if Firebase is not suitable.

---

## Configuration Requirement

NO installation wizard.

NO setup script.

NO setup page.

Database configuration must be stored in a dedicated configuration file.

System should load settings directly from configuration files.

Developer should only need to edit configuration values.

---

# 6. AUTHENTICATION

## Supported Methods

### Email Authentication

* Signup
* Login
* Logout

### Google Authentication

* Signup
* Login

---

## User Roles

* Admin
* Business Owner

---

# 7. BUSINESS OWNER ONBOARDING

## Step 1

Business Search

Requirements:

* Google Places API integration
* Business autocomplete
* Business search
* Business selection

Store:

* Business Name
* Address
* Place ID
* Coordinates

Manual business entry is NOT allowed.

---

## Step 2

Business Details

Collect:

* Business Type
* Monthly Customers
* Discovery Source

---

## Step 3

Completion

Generate:

* Review Funnel Link
* QR Code

Save business profile.

---

# 8. GOOGLE INTEGRATIONS

## Google Places API

Purpose:

* Business Search
* Autocomplete
* Place ID Retrieval
* Business Information

---

## Google Review Link

Generate:

https://search.google.com/local/writereview?placeid=PLACE_ID

---

## Future Support

Google Business Profile API

Potential Uses:

* Fetch Reviews
* Generate AI Replies
* Review Insights

---

# 9. BUSINESS OWNER DASHBOARD

## Overview

Display:

* Total Clicks
* Total Redirects
* Conversion Rate
* Total Reviews
* Average Rating
* AI Replies Generated
* Pending Replies
* Feedback Count

---

## Advanced Analytics

Display:

* Review Growth
* Click Trends
* Redirect Trends
* Rating Trends
* Funnel Trends
* Weekly Performance
* Monthly Performance

---

## Recent Activity

Display:

* New Reviews
* New Feedback
* New Clicks
* Recent Customer Actions

---

# 10. MY BUSINESS PAGE

Display:

* Business Name
* Address
* Place ID
* Business Type
* Phone
* Website
* Business Description
* Location Details

Allow editing.

---

# 11. REVIEWS PAGE

## Review Analytics

Display:

* Total Reviews
* Average Rating
* Rating Distribution
* Review Growth
* Pending Replies
* AI Replies Generated

---

## Review List

Each review should display:

* Reviewer Name
* Rating
* Review Text
* Date
* Reply Status

---

## AI Reply System

Actions:

* Generate Reply
* Regenerate Reply
* Copy Reply

---

## Demo Data

Until live review fetching is available:

Use realistic demo reviews.

---

# 12. REVIEW LINK & QR PAGE

Display:

* Review Link
* Copy Button
* QR Preview

---

## Download Options

Allow:

* Download QR
* Print QR Page

---

## Printable Design

Must include:

* Platform Logo
* Business Logo
* Business Name
* QR Code
* Instructions
* Review CTA

Professional printable layout.

---

# 13. REVIEW FUNNEL PAGE

Display:

* Clicks
* Redirects
* Conversion %

Show complete funnel:

1. Landing
2. Rating
3. Review Selection
4. Redirect

---

# 14. AI REVIEW GENERATOR

Inputs:

* Rating
* Keywords

Outputs:

* Five Reviews

Actions:

* Generate
* Regenerate
* Copy

---

## AI Providers

Support:

* Gemini
* OpenAI
* Claude

Allow switching provider.

Gemini should be default.

---

# 15. FEEDBACK PAGE

Display negative feedback.

Data:

* Rating
* Message
* Contact

Only ratings 1-3.

---

# 16. SETTINGS

## Business Settings

* Business Info
* Language
* APIs

Languages:

* English
* Hindi
* Assamese

---

## API Settings

Store:

* Gemini Key
* OpenAI Key
* Claude Key

Provider Selection

---

# 17. CUSTOMER REVIEW FLOW

## Landing Page

Display:

* Business Information
* 3-Step Process

1. Rate Experience
2. Select Review
3. Post Review

---

## Rating Page

Allow:

1-5 Star Selection

---

## Routing Logic

### Ratings 4-5

Proceed to:

AI Review Selection

### Ratings 1-3

Proceed to:

Feedback Form

---

## Review Selection

Display:

* Five AI Reviews

Allow:

* Select
* Copy
* Regenerate

---

## Redirect Page

Actions:

* Copy Review
* Show Instructions
* Countdown
* Redirect to Google

---

## Feedback Form

Collect:

* Message
* Contact (Optional)

Store Privately

---

# 18. ADMIN PANEL

## Dashboard

Display:

* Total Users
* Total Businesses
* Total Reviews
* Total Redirects
* Conversion Rate
* Recent Activity

---

## Users

Manage:

* Users
* Status
* Details

---

## Businesses

Manage:

* Businesses
* Performance
* Place IDs

---

## Reviews

View:

* Review Analytics
* Reply Statistics

---

## Feedback

View:

* Negative Feedback

---

## Analytics

Display:

* Platform Usage
* Growth Metrics
* Activity Trends

---

## Settings

Manage:

* Platform Settings
* API Keys

---

# 19. ADMIN ACCOUNT SECURITY

Admin credentials are stored hashed inside the MySQL `users` table (`role = 'admin'`) and managed from **Admin Panel -> Settings -> Admin Account** (or bootstrapped via `REVIEWFLOW_ADMIN_USER` / `REVIEWFLOW_ADMIN_PASS` environment variables). Do not hardcode credentials in version-controlled files.

---

# 20. ANALYTICS TRACKING

Track:

* Link Clicks
* Funnel Visits
* Review Generations
* Review Selections
* Redirect Events
* Conversion Rates
* Feedback Submissions

---

# 21. UI/UX REQUIREMENTS

Design Style:

* Modern SaaS
* Clean
* Premium
* Fast
* Responsive

Requirements:

* Mobile Friendly
* Tablet Friendly
* Desktop Friendly
* Dark Mode Ready
* Professional Analytics Layouts
* Modern Cards
* Smooth Navigation

---

# 22. ERROR HANDLING

Prevent:

* Blank Pages
* Broken Routes
* Crashes
* Missing Data States

Provide:

* Loading States
* Empty States
* Error States

---

# 23. FUTURE ROADMAP

Phase 2:

* Google Business Profile API
* Live Review Fetching
* AI Review Insights
* Review Widgets
* Agency Accounts
* White Label Support
* Team Members
* Subscription Plans
* Credit System

---

# 24. NON-NEGOTIABLE REQUIREMENTS

* Modular Architecture
* Editable Frontend Structure
* Firebase Preferred
* No Installation Wizard
* No Setup Screen
* No Setup Process
* Configuration Through Files
* Production Ready
* Scalable Codebase
* Clean Routing
* Reusable Components
* Maintainable Structure

# GOOGLE API INTEGRATION (CRITICAL UPDATE)

The system has ACTIVE Google API access and MUST use it as a core dependency.

AVAILABLE GOOGLE APIS:
- Google Places API
- Google Maps JavaScript API

These APIs are NOT optional. They are REQUIRED for core functionality.

--------------------------------------------------

# 1. GOOGLE PLACES API (CORE FEATURE)

Must be used in:

- Business onboarding (Step 1)
- Business search system
- Business autocomplete input
- Business selection flow

--------------------------------------------------

REQUIRED BEHAVIOR

When user types a business name:

- Use Google Places API autocomplete
- Fetch real-time matching businesses
- Display results as a selectable list (NOT notifications)
- Show structured results including:
  - Business name
  - Address
  - Rating (if available)
  - Place ID

On selection:

Store and use:
- Business Name
- Place ID
- Address
- Coordinates (lat/lng)

--------------------------------------------------

STRICT RULES

- Do NOT allow manual business entry
- Do NOT simulate or fake results
- Do NOT use placeholder business data when API is available
- Always use real Google Places API data

--------------------------------------------------

# 2. GOOGLE MAPS JAVASCRIPT API (CORE FEATURE)

Must be used in:

- Business profile page
- Admin business details page
- Customer landing page (optional)
- Any location-based display

--------------------------------------------------

REQUIRED BEHAVIOR

- Display interactive map for selected business
- Use Place ID or coordinates
- Show accurate business location
- Allow zoom and navigation
- Render map inside business profile UI

--------------------------------------------------

# 3. BUSINESS DATA ENRICHMENT

After business selection, system must auto-populate:

- Business Name (Google)
- Address (Google Places)
- Location (lat/lng)
- Place ID
- Map preview (Google Maps)
- Rating (if available)

This data becomes the MASTER BUSINESS PROFILE.

--------------------------------------------------

# 4. REVIEW LINK GENERATION (LINKED TO GOOGLE)

Review link must always be generated using Place ID:

https://search.google.com/local/writereview?placeid=PLACE_ID

This is the ONLY valid review link format.

--------------------------------------------------

# 5. DASHBOARD ENHANCEMENT USING GOOGLE DATA

Google API data must be used in dashboards:

- Show real business identity from Places API
- Link all analytics to Place ID
- Connect reviews, clicks, and funnel data to Google business
- Show map preview in business dashboard

--------------------------------------------------

# 6. ANALYTICS ENHANCEMENT (GOOGLE BASED)

Analytics must be enriched using:

- Place ID tracking
- Business-level grouping
- Location-based insights (if available)
- Rating trends (if available from API)

--------------------------------------------------

# 7. SYSTEM BEHAVIOR RULES

- Always prefer live Google API data
- Never override API data with static values
- Always fallback gracefully if API fails
- Do not block UI if API fails
- Show empty state if no results

--------------------------------------------------

# 8. CRITICAL INTEGRATION RULE

Google APIs are CORE INFRASTRUCTURE:

- Places API = Business discovery + onboarding
- Maps JavaScript API = Location visualization + UI enhancement

These APIs define the entire business identity system.

--------------------------------------------------

# 9. SUMMARY

The system MUST behave as a Google-powered business funnel platform where:

- Business selection = Google Places API
- Location display = Google Maps API
- Review link = Google Place ID system
- Analytics = Place ID based tracking

END OF PRD
