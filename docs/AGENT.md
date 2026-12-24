# AGENT.md

# AI GOOGLE REVIEW FUNNEL SYSTEM

## PROJECT MISSION

Build a fully functional SaaS platform called:

AI Google Review Funnel System

The objective is to create a working, modular, maintainable, scalable application that helps businesses collect more Google reviews using an AI-powered review funnel.

Focus on functionality first.

Do NOT spend time on advanced styling, animations, or visual polish during initial development.

The goal is a fully working SaaS platform.

UI can be improved later.

---

# DEVELOPMENT PHILOSOPHY

Always prioritize:

1. Functionality
2. Stability
3. Maintainability
4. Modularity
5. Scalability

Never prioritize styling over functionality.

Every feature should work before visual improvements are made.

---

# PRIMARY OBJECTIVE

Create a complete SaaS application that allows:

Business Owners to:

* Connect their business
* Generate review links
* Generate QR codes
* Collect Google reviews
* Capture private negative feedback
* Generate AI reviews
* Generate AI replies
* View funnel performance

Admins to:

* Manage users
* Manage businesses
* Manage platform settings
* Manage API keys
* View analytics

Customers to:

* Leave ratings
* Select AI-generated reviews
* Submit Google reviews
* Submit private feedback

---

# PROJECT STRUCTURE RULES

The entire application must be modular.

Every major feature must exist inside a dedicated module.

No large monolithic code files.

No business logic mixed across unrelated sections.

---

# REQUIRED ROOT STRUCTURE

The AI may choose the final architecture.

However the system MUST contain:

/modules
/pages

as primary organizational areas.

Additional folders may be created as needed.

---

# MODULE REQUIREMENTS

Every major feature must be isolated into its own module.

Examples include:

* Authentication
* Users
* Businesses
* Reviews
* Feedback
* Analytics
* AI
* Settings
* APIs
* QR
* Notifications

Each module should contain everything needed for that feature.

Modules must be reusable.

Modules must be independently maintainable.

Modules must be independently testable.

---

# PAGE REQUIREMENTS

All user-facing screens must exist inside the pages structure.

Pages must be organized by user type.

User types:

* Admin
* Business Owner
* Customer

The AI may create additional page organization as needed.

Pages must remain easy to locate and edit.

---

# DATABASE REQUIREMENTS

Preferred:

Firebase

If Firebase cannot satisfy requirements:

Use MySQL.

The application should be designed so database providers can be changed later.

Database logic should remain isolated.

Avoid tightly coupling business logic to database implementation.

---

# CONFIGURATION REQUIREMENTS

Do NOT create:

* Installation wizard
* Setup page
* Setup workflow

Do NOT require manual database setup through the UI.

Use configuration files.

All environment settings should be editable through configuration.

Developer should only need to update configuration values.

---

# AUTHENTICATION

Required:

* Email Login
* Email Registration
* Google Login
* Logout

Roles:

* Admin
* Business Owner

Protected routes required.

Role-based access required.

---

# ONBOARDING FLOW

Business Owner onboarding:

STEP 1

Business Search

Requirements:

* Google Places API
* Autocomplete
* Search results
* Business selection

Store:

* Business Name
* Address
* Place ID
* Coordinates

Manual business creation is not allowed.

---

STEP 2

Business Information

Collect:

* Business Type
* Monthly Customers
* Discovery Source

---

STEP 3

Completion

Generate:

* Review Link
* QR Code

Save Business Profile

---


# AI SYSTEM

Primary AI Provider:

Gemini

Additional Providers:

* OpenAI
* Claude

Provider switching required.

API keys configurable.

AI features:

* Review Generation
* Reply Generation

---

# BUSINESS OWNER FEATURES

Dashboard

Display:

* Clicks
* Redirects
* Conversion Rate
* Reviews
* Average Rating
* Feedback Count

---

Reviews

Display:

* Reviews List
* Demo Reviews Initially
* AI Replies
* Pending Replies
* Review Analytics

---

My Business

Display:

* Business Details
* Address
* Place ID
* Business Information

---

Review Link

Display:

* Funnel Link
* QR Code
* Copy Button

---

Printable QR

Generate printable assets containing:

* Platform Branding
* Business Name
* QR Code
* Instructions

---

Feedback

Display:

* Negative Feedback
* Customer Messages

---

Settings

Manage:

* Languages
* APIs
* Business Information

---

# CUSTOMER FUNNEL

Landing Page

Display:

* Business Information
* Review Funnel Process

---

Rating Page

Ratings:

1-5

Logic:

4-5

→ Review Generation

1-3

→ Feedback

---

Review Selection

Display:

* Five Reviews

Actions:

* Select
* Copy
* Regenerate

---

Redirect Page

Display:

* Instructions
* Countdown

Redirect to Google Review Page

---

Feedback Form

Collect:

* Feedback
* Optional Contact

---

# ADMIN FEATURES

Dashboard

Display:

* Total Users
* Total Businesses
* Total Reviews
* Total Redirects
* Conversion Metrics

---

Users

Manage Users

---

Businesses

Manage Businesses

---

Reviews

Review Analytics

---

Feedback

Negative Feedback

---

Analytics

Platform Statistics

---

Settings

Platform Configuration

---

APIs

Manage:

* Google API
* Gemini API
* OpenAI API
* Claude API

---

# ANALYTICS REQUIREMENTS

Track:

* Clicks
* Redirects
* Review Generation Events
* Review Selections
* Feedback Submissions
* Conversion Rates

Analytics logic must remain isolated.

---

# ERROR HANDLING

Prevent:

* Blank Pages
* Broken Routes
* Unhandled Exceptions

Provide:

* Loading States
* Error States
* Empty States

The application must fail gracefully.

---

# CODE QUALITY RULES

Always:

* Use clean architecture
* Use modular design
* Reuse code
* Avoid duplication
* Keep files manageable
* Keep functions focused

Never:

* Create giant files
* Mix unrelated logic
* Hardcode configuration values

---

# DEMO DATA REQUIREMENTS

Create demo content for:

* Reviews
* Analytics
* Dashboard Statistics

This allows testing before live integrations are completed.

---

# FUTURE EXPANSION

Design system to support:

* Google Business Profile API
* Agency Accounts
* Team Members
* Subscription Billing
* Credit System
* White Label Mode
* Review Widgets

Do not build these yet.

Simply ensure architecture can support them later.

---

# FINAL OBJECTIVE

Deliver a working SaaS platform.

Functionality first.

Modular architecture.

Clean code.

Maintainable structure.

Production-ready foundation.

UI styling and advanced design improvements can be completed after core functionality is stable.


# GOOGLE API REQUIREMENTS (IMPORTANT UPDATE)

The system already has active Google API access.

AVAILABLE GOOGLE APIS:
- Google Places API
- Google Maps JavaScript API

These APIs MUST be actively used in the system.

--------------------------------------------------

REQUIRED USAGE

## 1. GOOGLE PLACES API (MANDATORY)

Must be used in:

- Business onboarding search
- Business selection flow
- Autocomplete search input
- Business discovery system

Behavior:

- When user types business name:
  → Use Places API autocomplete
  → Show real-time suggestions
  → Display structured list of results

- On selection:
  → Store:
    - Place ID
    - Business name
    - Address
    - Coordinates

- Do NOT allow manual business entry

- Do NOT simulate results

- Only use real API response data

--------------------------------------------------

## 2. GOOGLE MAPS JAVASCRIPT API (MANDATORY)

Must be used in:

- Business location display
- Business profile page
- Admin business details page
- Customer landing page (optional map view)

Behavior:

- Show embedded interactive map using Place ID or coordinates
- Display business location visually
- Allow zoom and basic map interaction

--------------------------------------------------

## 3. BUSINESS PROFILE ENRICHMENT USING GOOGLE DATA

Use Google API data to populate:

- Business name
- Address
- Location
- Coordinates
- Map preview
- Public rating (if available)

This data must automatically sync after business selection.

--------------------------------------------------

## 4. DASHBOARD INTEGRATION

Use Google API data to enhance analytics display:

- Show real business identity from Places API
- Link reviews and funnel metrics to Place ID
- Ensure all business tracking is tied to Google Place ID

--------------------------------------------------

## 5. STRICT RULE

- Do NOT fake Google data
- Do NOT use placeholder business info when API is available
- Always prefer live Google API data first
- Use fallback only if API fails

--------------------------------------------------

## SUMMARY

Google APIs are now a CORE dependency of the system:
- Places API = business discovery + selection
- Maps JavaScript API = location visualization

These are NOT optional features.
They are core system infrastructure.