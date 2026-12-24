# Google API Integration & Diagnostics — Admin Setup Guide

This guide provides step-by-step instructions for configuring, authenticating, validating, and troubleshooting all Google Cloud Platform (GCP) and Google Business Profile (GBP) APIs integrated into the platform.

---

## 1. Overview of Required Google APIs

The system connects to **5 core Google API groups**, separated by authentication method:

### A. API Key Based Services (Places & Maps Platform)
1. **Places API (Classic)** (`maps.googleapis.com`):
   - Handles place search, business text queries, and place ID resolution.
2. **Places API (New v1)** (`places.googleapis.com/v1`):
   - Next-generation enterprise place search and rich place details endpoint.
3. **Maps JavaScript API** (`maps.googleapis.com/maps/api/js`):
   - Renders interactive maps and visual previews in business profile pages.

### B. OAuth 2.0 Based Services (Google Business Profile)
4. **My Business Account Management API** (`mybusinessaccountmanagement.googleapis.com/v1`):
   - Lists and manages the authenticated user's linked Google Business accounts (`accounts/{accountId}`).
5. **My Business Business Information API** (`mybusinessbusinessinformation.googleapis.com/v1`):
   - Manages location data, store addresses, categories, operating hours, and business attributes (`accounts/{accountId}/locations`).
6. **Business Profile Performance API** (`businessprofileperformance.googleapis.com/v1`):
   - Fetches historical metrics including search keyword impressions, direction requests, phone calls, and website clicks.

---

## 2. Google Cloud Console Setup (Step-by-Step)

### Step 1: Create or Select a Google Cloud Project
1. Navigate to the [Google Cloud Console](https://console.cloud.google.com/).
2. In the top navigation bar, click the project dropdown and select **New Project**.
3. Name your project (e.g. `ReviewFlow-Production`) and click **Create**.

---

### Step 2: Enable Required APIs
In your Google Cloud Console, go to **APIs & Services** → **Library** and search for and **Enable** each of the following APIs:

- [x] **Places API**
- [x] **Places API (New)**
- [x] **Maps JavaScript API**
- [x] **My Business Account Management API**
- [x] **My Business Business Information API**
- [x] **Business Profile Performance API**

> **Important Note on Google Business Profile APIs:**  
> Google Business Profile APIs require access authorization from Google. If an API says "Request Access", submit Google's [Business Profile API Access Request Form](https://developers.google.com/my-business/content/prereqs#request-access) using your Google Cloud Project number.

---

### Step 3: Create and Configure API Keys
1. Go to **APIs & Services** → **Credentials**.
2. Click **Create Credentials** → **API Key**.
3. Copy the generated key.
4. *(Recommended)* Click **Edit API Key**:
   - Under **API restrictions**, choose **Restrict key**.
   - Check **Places API**, **Places API (New)**, and **Maps JavaScript API**.
   - Click **Save**.

---

### Step 4: Configure OAuth 2.0 Consent Screen
1. Go to **APIs & Services** → **OAuth consent screen**.
2. Select **External** and click **Create**.
3. Enter App Information:
   - **App name**: `ReviewFlow AI` (or your brand name)
   - **User support email**: Your support email
   - **Developer contact information**: Your technical email
4. Under **Scopes**, click **Add or Remove Scopes** and add:
   - `openid`
   - `https://www.googleapis.com/auth/userinfo.email`
   - `https://www.googleapis.com/auth/userinfo.profile`
   - `https://www.googleapis.com/auth/business.manage`
5. Save and proceed to **Test Users**. While the app is in "Testing" publishing status, add the Google accounts that will connect their business profiles.

---

### Step 5: Create OAuth 2.0 Client Credentials
1. Go to **APIs & Services** → **Credentials**.
2. Click **Create Credentials** → **OAuth client ID**.
3. Select **Application type**: **Web application**.
4. Set **Name**: `ReviewFlow Web Client`.
5. Under **Authorized redirect URIs**, click **Add URI** and enter:
   ```text
   https://yourdomain.com/index.php?route=auth/google-callback
   ```
   *(For local development in XAMPP: `http://localhost/AI%20Vibe%20Coding/Google%20Review%20System/index.php?route=auth/google-callback`)*
6. Click **Create**. Copy your **Client ID** and **Client Secret**.

---

## 3. Configuring Credentials in the Platform

1. Log in to the platform as an **Administrator**.
2. In the Admin Sidebar, click **API Settings** (`index.php?route=admin/api-settings`).
3. Under the **Google Services & OAuth** tab:
   - Enter your **Google Places API Key**.
   - Enter your **Google Maps Javascript API Key** *(can be the same key)*.
   - Enter your **Google OAuth Client ID** (ends with `.apps.googleusercontent.com`).
   - Enter your **Google OAuth Client Secret**.
   - Verify that **OAuth Scopes** includes:
     `openid email profile https://www.googleapis.com/auth/business.manage`
4. Click **Save API Configurations**.

---

## 4. Running Live Diagnostics & Validating APIs

At the top of the **API Settings** page is the **Google API Diagnostics & Validation** panel.

### Testing Individual APIs
Click the **Test API** button on any API card to run an isolated, read-only diagnostic for that specific service.

### Testing All APIs in Batch
Click the green **Test All Google APIs** button to sequentially test every API and receive real-time status updates.

---

## 5. Diagnostic Status Indicators & Troubleshooting

| Status Badge | Meaning | Resolution |
|---|---|---|
| `✅ Working` | API authenticated, enabled, and responding with valid data. | No action required. Operational. |
| `🔗 Connected` | Credentials format is valid, ready for business accounts to connect. | Connect a business Google account to verify live OAuth token calls. |
| `○ Not Configured` | Credentials or API keys have not been entered yet. | Fill in the corresponding field in the settings form below and save. |
| `○ No OAuth Token` | No business has connected their Google account yet. | Log in as a business user and complete the Google Business connection. |
| `⚠️ API Not Enabled` | The specific API is disabled in your Google Cloud Project. | Go to GCP Console → APIs & Services → Library, search for the API name, and click **Enable**. |
| `🔒 Access Not Granted` | The authenticated account lacks GBP API access rights. | Submit Google's GBP API access request form or verify account ownership. |
| `❌ Auth Failed` | Access token or API key is invalid / expired / rejected. | Re-authenticate Google account or check OAuth Client Secret / API Key. |
| `🚫 Permission Denied` | Cloud project lacks permission to access the specified resource. | Verify that the authenticated user is an Owner/Manager of the GBP listing. |
| `⏱️ Quota Exceeded` | Google API rate limit or billing quota has been exceeded. | Check quota limits in GCP Console → APIs & Services → Quotas. |
| `❌ Invalid Credential` | Format of API Key or Client ID is malformed. | Verify that the Client ID ends with `.apps.googleusercontent.com` and API Key is correct. |

---

## 6. Architecture & Code Structure

The Google API integration is architected for modularity and maintainability:

```text
Google Review System/
├── modules/
│   └── google/
│       ├── api_tester.php    # Isolated, removable diagnostic test harness (Admin only)
│       ├── gbp_client.php    # Clean production API client for future GBP features
│       ├── places.php        # Client-facing Places search & autocomplete handler
│       └── google_oauth.php  # OAuth 2.0 authorization & token exchange module
├── pages/
│   └── admin/
│       └── api_settings.php  # Visual diagnostic dashboard + configuration forms
└── index.php                 # Core router containing api/google-api-test endpoint
```

### Key Architectural Safeguards:
1. **Zero Breaking Changes**: Core business panel features, review funnels, and QR systems remain completely untouched.
2. **Removability**: `modules/google/api_tester.php` is isolated. Deleting it will not break production features or `gbp_client.php`.
3. **Non-Destructive Testing**: All test routines execute read-only queries (e.g. `findplacefromtext`, `tokeninfo`, `GET /accounts`).
4. **Persistent Diagnostic Logs**: Results are saved directly into the `app_settings` table and errors are logged under the `API_TEST` tag in the Admin Debug Center.
