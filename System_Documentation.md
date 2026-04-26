# BFP-ALERT SYSTEM DOCUMENTATION

## 1. Introduction

BFP-Alert is a web-based Fire Incident Reporting and Response System designed to assist the Bureau of Fire Protection (BFP) and the general public in reporting, monitoring, and responding to fire incidents efficiently. The system emphasizes accessibility, real-time coordination, offline awareness, and public safety, especially during emergency situations common in both urban and rural areas.

This documentation serves as a complete guide for capstone team members, explaining how the system works, its features, user roles, data flow, and design decisions. It is intended to help the team during wireframing, development, testing, and thesis defense.

---

## 2. System Objectives

The primary objectives of the BFP-Alert system are:

- To allow citizens to report fire incidents quickly and without login barriers
- To support real-time monitoring and response coordination for BFP personnel
- To function under limited or no internet connectivity scenarios
- To assist responders using map-based routing and navigation
- To reduce misinformation while respecting data privacy and ethics
- To complement existing emergency mechanisms such as 911

---

## 3. System Scope

### Included in the System

- Guest and registered user fire incident reporting
- Real-time incident visualization
- Offline report capture with delayed synchronization
- BFP administrative dashboard
- Route optimization and alternative routing
- Chatbot assistance for public inquiries
- Manual encoding of 911 and walk-in reports

### Excluded from the System

- Automatic dispatch of fire units
- Direct system-to-system integration with 911
- Continuous or background user tracking
- Paid third-party emergency services

---

## 4. User Roles Overview

The system supports four (4) main user roles:

1. **Guest User** (No Login Required)
2. **Registered User** (Citizen)
3. **BFP Personnel / Admin**
4. **System Administrator** (Optional)

Each role has defined access rights and responsibilities to ensure security and usability.

---

## 5. Public Pages (Guest Access - No Login Required)

These pages are accessible to all users without authentication.

### 5.1 Home Page (`/`)

**Route:** `/`  
**Component:** `HomeView.vue`  
**File Path:** `frontend/src/views/Home.vue`

**Functions:**
- Display hero section with BFP-Alert branding and quick action buttons
- Show "Report Incident Now" button that redirects to `/report`
- Show "Call 911" emergency button
- Display real-time incident statistics:
  - Active Incidents count
  - Pending Response count
  - Resolved Today count
- Interactive live incident map showing all incidents
- Recent incidents sidebar feed (last 5 incidents)
- Map legend showing incident status colors (Pending, Responding, Resolved)
- Key features section highlighting system capabilities:
  - Quick Reporting
  - Location-Based
  - Real-Time Updates
  - Offline Support
  - Incident Map
  - AI Assistant
- "How It Works" section with 4-step process (Report, Notify, Respond, Track)
- Fire Safety Tips section with practical prevention advice
- BFP Personnel section displaying chief and officers
- Call-to-action buttons for registration and incident reporting

---

### 5.2 Login Page (`/login`)

**Route:** `/login`  
**Component:** `LoginView.vue`  
**File Path:** `frontend/src/views/Login.vue`

**Functions:**
- User authentication form with email and password fields
- Password visibility toggle (show/hide)
- Client-side form validation
- Error message display for failed login attempts
- Loading state during authentication
- "Register here" link for new users
- "Back to home" navigation link
- Demo credentials functionality for testing

---

### 5.3 Register Page (`/register`)

**Route:** `/register`  
**Component:** `RegisterView.vue`  
**File Path:** `frontend/src/views/Register.vue`

**Functions:**
- User registration form with fields:
  - Full Name
  - Email Address
  - Password
  - Confirm Password
- Password strength validation
- Password visibility toggle
- Terms and conditions acceptance checkbox
- Client-side form validation
- Error handling for existing emails
- Success redirect to login or dashboard
- "Login here" link for existing users

---

### 5.4 Report Incident Page (`/report`)

**Route:** `/report`  
**Component:** `ReportView.vue`  
**File Path:** `frontend/src/views/Report.vue`

**Functions:**
- Fire incident reporting form (accessible without login)
- Incident type selection (Fire, Smoke, Chemical, Other)
- Location capture:
  - GPS auto-detection button
  - Manual address input
  - Map pin placement
- Incident description textarea
- Photo upload (optional)
- Severity level selection (Low, Medium, High, Critical)
- Contact information (optional for guests)
- Submit button with loading state
- Confirmation modal after successful submission
- Offline capability indicator

---

### 5.5 Terms & Privacy Page (`/terms-privacy`)

**Route:** `/terms-privacy`  
**Component:** `TermsPrivacy.vue`  
**File Path:** `frontend/src/views/TermsPrivacy.vue`

**Functions:**
- Display Terms of Service
- Display Privacy Policy
- Data collection disclosure
- User rights information
- Contact information for inquiries

---

### 5.6 Not Found Page (404)

**Route:** `/:pathMatch(.*)*`  
**Component:** `NotFoundView.vue`  
**File Path:** `frontend/src/views/NotFound.vue`

**Functions:**
- Display 404 error message
- "Go Home" button to redirect to homepage
- User-friendly error handling

---

### 5.7 Easter Egg Page (`/easter-egg`)

**Route:** `/easter-egg`  
**Component:** `EasterEgg.vue`  
**File Path:** `frontend/src/views/EasterEgg.vue`

**Functions:**
- Hidden easter egg page for fun/bonus content
- Accessible via specific URL

---

## 6. Admin Pages (BFP Personnel - Protected Routes)

These pages are accessible only to users with Admin role. Access is controlled via AdminMiddleware.

### 6.1 Admin Dashboard (`/admin/dashboard`)

**Route:** `/admin/dashboard`  
**Component:** `AdminDashboard.vue`  
**File Path:** `frontend/src/views/AdminDashboard.vue`

**Functions:**
- Display system-wide statistics:
  - Total incidents count
  - Active incidents count
  - Resolved incidents count
  - Total users count
  - Total reports count
- Real-time incident map with all markers
- Recent incidents list
- Quick action buttons
- Analytics charts (if available)
- System health indicators

---

### 6.2 Admin Incidents (`/admin/incidents`)

**Route:** `/admin/incidents`  
**Component:** `AdminIncidents.vue`  
**File Path:** `frontend/src/views/AdminIncidents.vue`

**Functions:**
- List all fire incidents in table/card format
- Filter incidents by:
  - Status (Pending, Responding, Contained, Resolved)
  - Date range
  - Location/Barangay
  - Severity
- Search incidents by ID, title, or location
- View incident details
- Update incident status
- Assign personnel to incidents
- View incident photos and reports
- Delete/archive incidents

---

### 6.3 Admin Reports (`/admin/reports`)

**Route:** `/admin/reports`  
**Component:** `AdminReports.vue`  
**File Path:** `frontend/src/views/AdminReports.vue`

**Functions:**
- View all submitted reports from citizens
- Filter reports by status
- View report details and location
- Mark reports as verified/unverified
- Export reports data
- Print report details

---

### 6.4 Admin Users (`/admin/users`)

**Route:** `/admin/users`  
**Component:** `AdminUsers.vue`  
**File Path:** `frontend/src/views/AdminUsers.vue`

**Functions:**
- List all registered users
- Search users by name or email
- Filter users by role (Citizen, Admin)
- View user details
- Edit user information
- Activate/deactivate user accounts
- Delete user accounts
- View user's report history

---

### 6.5 Admin Stations (`/admin/stations`)

**Route:** `/admin/stations`  
**Component:** `AdminStations.vue`  
**File Path:** `frontend/src/views/AdminStations.vue`

**Functions:**
- List all BFP fire stations
- Add new fire station
- Edit station details:
  - Station name
  - Station address
  - Contact number
  - Latitude/Longitude coordinates
- Delete fire station
- View station on map
- Assign personnel to stations

---

### 6.6 Admin Barangays (`/admin/barangays`)

**Route:** `/admin/barangays`  
**Component:** `AdminBarangays.vue`  
**File Path:** `frontend/src/views/AdminBarangays.vue`

**Functions:**
- List all barangays in the system
- Add new barangay
- Edit barangay details:
  - Barangay name
  - Municipality/City
  - Province
  - Coordinates
- Delete barangay
- View barangay statistics (incidents count)
- Assign stations to barangays

---

### 6.7 Admin Announcements (`/admin/announcements`)

**Route:** `/admin/announcements`  
**Component:** `AdminAnnouncements.vue`  
**File Path:** `frontend/src/views/AdminAnnouncements.vue`

**Functions:**
- List all announcements
- Create new announcement:
  - Title
  - Content/Description
  - Priority level (Normal, Important, Urgent)
  - Target audience (All, Citizens, Personnel)
  - Schedule publish date
- Edit existing announcements
- Delete announcements
- Toggle announcement visibility
- View announcement analytics (views count)

---

### 6.8 Admin Personnel (`/admin/personnel`)

**Route:** `/admin/personnel`  
**Component:** `AdminPersonnel.vue`  
**File Path:** `frontend/src/views/AdminPersonnel.vue`

**Functions:**
- List all BFP personnel
- Add new personnel member:
  - Full name
  - Position/Rank
  - Assignment (Station)
  - Contact information
  - Photo
- Edit personnel details
- Remove personnel
- Assign personnel to incidents
- Set personnel as "Chief" (displayed on homepage)
- View personnel activity log

---

### 6.9 Admin Notifications (`/admin/notifications`)

**Route:** `/admin/notifications`  
**Component:** `AdminNotifications.vue`  
**File Path:** `frontend/src/views/AdminNotifications.vue`

**Functions:**
- View all system notifications
- Filter notifications by type
- Mark notifications as read
- Delete notifications
- View notification details
- Notification preferences settings

---

### 6.10 Admin Logs (`/admin/logs`)

**Route:** `/admin/logs`  
**Component:** `AdminLogs.vue`  
**File Path:** `frontend/src/views/AdminLogs.vue`

**Functions:**
- View system activity logs
- Filter logs by:
  - Date range
  - User
  - Action type
- Search logs
- Export logs
- Log categories:
  - User logins
  - Report submissions
  - Status changes
  - System errors

---

### 6.11 Admin Profile (`/admin/profile`)

**Route:** `/admin/profile`  
**Component:** `AdminProfile.vue`  
**File Path:** `frontend/src/views/AdminProfile.vue`

**Functions:**
- View admin profile information
- Edit profile details:
  - Full name
  - Email
  - Contact number
  - Profile photo
- Change password
- View activity history

---

### 6.12 Admin Settings (`/admin/settings`)

**Route:** `/admin/settings`  
**Component:** `AdminSettings.vue`  
**File Path:** `frontend/src/views/AdminSettings.vue`

**Functions:**
- System configuration
- Notification preferences
- Theme settings (Light/Dark mode)
- API configuration
- Backup settings
- User management settings
- System maintenance options

---

## 7. Citizen Pages (Registered User - Protected Routes)

These pages are accessible to registered citizens after login.

### 7.1 Citizen Dashboard (`/citizen/dashboard`)

**Route:** `/citizen/dashboard`  
**Component:** `CitizenDashboard.vue`  
**File Path:** `frontend/src/views/CitizenDashboard.vue`

**Functions:**
- Display personal dashboard
- Show user's submitted incidents
- Quick access to report new incident
- View nearby incidents map
- Display recent announcements
- Show safety tips
- Personal statistics (total reports, resolved count)

---

### 7.2 Citizen Report Incident (`/citizen/report`)

**Route:** `/citizen/report`  
**Component:** `CitizenReportIncident.vue`  
**File Path:** `frontend/src/views/CitizenReportIncident.vue`

**Functions:**
- Submit fire incident report (logged-in user)
- Incident form with:
  - Incident type selection
  - Location capture (GPS or manual)
  - Description
  - Photo upload
  - Severity level
- Auto-fill user contact information
- Save as draft functionality
- Submit and receive confirmation

---

### 7.3 Citizen My Reports (`/citizen/my-reports`)

**Route:** `/citizen/my-reports`  
**Component:** `CitizenMyReports.vue`  
**File Path:** `frontend/src/views/CitizenMyReports.vue`

**Functions:**
- List all reports submitted by the user
- Filter by status (Pending, Responding, Resolved)
- Search reports
- View report details
- Track incident status
- View incident timeline/history

---

### 7.4 Citizen Nearby Incidents (`/citizen/nearby`)

**Route:** `/citizen/nearby`  
**Component:** `CitizenNearbyIncidents.vue`  
**File Path:** `frontend/src/views/CitizenNearbyIncidents.vue`

**Functions:**
- Display map showing nearby incidents
- User location detection
- Filter by incident type
- Filter by status
- Filter by distance radius
- View incident details on marker click
- Get directions to incident location
- Real-time incident updates

---

### 7.5 Citizen Incident Details (`/citizen/incident/:id`)

**Route:** `/citizen/incident/:id`  
**Component:** `CitizenIncidentDetails.vue`  
**File Path:** `frontend/src/views/CitizenIncidentDetails.vue`

**Functions:**
- Display detailed incident information
- Show incident location on map
- Display incident status and timeline
- View photos (if any)
- Get directions to incident
- Share incident information
- Related safety tips

---

### 7.6 Citizen History (`/citizen/history`)

**Route:** `/citizen/history`  
**Component:** `CitizenHistory.vue`  
**File Path:** `frontend/src/views/CitizenHistory.vue`

**Functions:**
- Complete history of user's reports
- Chronological list of all submissions
- Filter by date range
- Filter by incident type
- Filter by status
- Search functionality
- Export history

---

### 7.7 Citizen Safety Tips (`/citizen/safety-tips`)

**Route:** `/citizen/safety-tips`  
**Component:** `CitizenSafetyTips.vue`  
**File Path:** `frontend/src/views/CitizenSafetyTips.vue`

**Functions:**
- Display fire safety tips and guidelines
- Link to detailed safety tip pages:
  - Evacuation Planning (Tip 1)
  - Smoke Detectors (Tip 2)
  - Fire Extinguisher (Tip 3)
  - Emergency Kit (Tip 4)
  - Meeting Place (Tip 5)
  - Fire Escape Plan (Tip 6)
- Interactive safety checklist
- Downloadable safety guides
- Video tutorials (if available)

---

### 7.8 Citizen Announcements (`/citizen/announcements`)

**Route:** `/citizen/announcements`  
**Component:** `CitizenAnnouncements.vue`  
**File Path:** `frontend/src/views/CitizenAnnouncements.vue`

**Functions:**
- View official announcements from BFP
- Filter by priority level
- Search announcements
- Mark announcements as read
- Share announcements
- View announcement details

---

### 7.9 Citizen Help (`/citizen/help`)

**Route:** `/citizen/help`  
**Component:** `CitizenHelp.vue`  
**File Path:** `frontend/src/views/CitizenHelp.vue`

**Functions:**
- FAQ section
- System usage guide
- How to report an incident tutorial
- Emergency contacts
- Chatbot assistance
- Contact support option

---

### 7.10 Citizen Profile (`/citizen/profile`)

**Route:** `/citizen/profile`  
**Component:** `CitizenProfile.vue`  
**File Path:** `frontend/src/views/CitizenProfile.vue`

**Functions:**
- View profile information
- Edit profile details:
  - Full name
  - Email
  - Phone number
  - Address
  - Profile photo
- Change password
- Account activity log

---

### 7.11 Citizen Settings (`/citizen/settings`)

**Route:** `/citizen/settings`  
**Component:** `CitizenSettings.vue`  
**File Path:** `frontend/src/views/CitizenSettings.vue`

**Functions:**
- Account settings
- Notification preferences
  - Email notifications
  - Push notifications
  - SMS alerts
- Theme preferences (Light/Dark mode)
- Privacy settings
- Language preferences
- Data management (export/delete data)

---

## 8. Safety Tip Detail Pages

These are individual pages for each safety tip topic.

### 8.1 Evacuation Planning (`/citizen/safety-tip/1`)

**Route:** `/citizen/safety-tip/1`  
**Component:** `SafetyTipEvacuation.vue`  
**File Path:** `frontend/src/views/SafetyTipEvacuation.vue`

**Functions:**
- Detailed evacuation planning guide
- Step-by-step instructions
- Evacuation route planning tips
- Practice drill recommendations

---

### 8.2 Smoke Detectors (`/citizen/safety-tip/2`)

**Route:** `/citizen/safety-tip/2`  
**Component:** `SafetyTipSmokeDetectors.vue`  
**File Path:** `frontend/src/views/SafetyTipSmokeDetectors.vue`

**Functions:**
- Smoke detector importance information
- Installation guidelines
- Maintenance instructions
- Testing recommendations

---

### 8.3 Fire Extinguisher (`/citizen/safety-tip/3`)

**Route:** `/citizen/safety-tip/3`  
**Component:** `SafetyTipFireExtinguisher.vue`  
**File Path:** `frontend/src/views/SafetyTipFireExtinguisher.vue`

**Functions:**
- Fire extinguisher types guide
- Usage instructions (PASS method)
- Placement recommendations
- Maintenance tips

---

### 8.4 Emergency Kit (`/citizen/safety-tip/4`)

**Route:** `/citizen/safety-tip/4`  
**Component:** `SafetyTipEmergencyKit.vue`  
**File Path:** `frontend/src/views/SafetyTipEmergencyKit.vue`

**Functions:**
- Emergency kit checklist
- Essential items list
- Kit maintenance tips
- Customization for family needs

---

### 8.5 Meeting Place (`/citizen/safety-tip/5`)

**Route:** `/citizen/safety-tip/5`  
**Component:** `SafetyTipMeetingPlace.vue`  
**File Path:** `frontend/src/views/SafetyTipMeetingPlace.vue`

**Functions:**
- Importance of meeting places
- Choosing a safe meeting point
- Multiple exit planning
- Family coordination tips

---

### 8.6 Fire Escape Plan (`/citizen/safety-tip/6`)

**Route:** `/citizen/safety-tip/6`  
**Component:** `SafetyTipFireEscape.vue`  
**File Path:** `frontend/src/views/SafetyTipFireEscape.vue`

**Functions:**
- Creating a fire escape plan
- Drawing floor plans
- Identifying escape routes
- Practice and review tips

---

## 9. Reusable Components

### 9.1 Layouts

| Component | File Path | Description |
|-----------|-----------|-------------|
| MainLayout | `frontend/src/layouts/MainLayout.vue` | Main public layout with navigation |
| AdminLayout | `frontend/src/layouts/AdminLayout.vue` | Admin dashboard layout with sidebar |
| CitizenLayout | `frontend/src/layouts/CitizenLayout.vue` | Citizen dashboard layout with sidebar |

### 9.2 Common Components

| Component | File Path | Description |
|-----------|-----------|-------------|
| Map | `frontend/src/components/Map.vue` | Interactive map component for displaying incidents |
| Navbar | `frontend/src/components/Navbar.vue` | Top navigation bar |
| Sidebar | `frontend/src/components/Sidebar.vue` | Admin sidebar navigation |
| CitizenSidebar | `frontend/src/components/CitizenSidebar.vue` | Citizen sidebar navigation |
| IncidentCard | `frontend/src/components/IncidentCard.vue` | Card component for displaying incident summary |
| IncidentForm | `frontend/src/components/IncidentForm.vue` | Reusable incident reporting form |
| Modal | `frontend/src/components/Modal.vue` | Generic modal component |
| ChatBot | `frontend/src/components/ChatBot.vue` | AI chatbot assistant |
| PageHeaderBar | `frontend/src/components/PageHeaderBar.vue` | Page header with title and actions |
| NotificationModal | `frontend/src/components/NotificationModal.vue` | Notification display component |
| ConfirmationModal | `frontend/src/components/ConfirmationModal.vue` | Confirmation dialog component |

---

## 10. Backend API Endpoints

### 10.1 Authentication (Guest/User)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/login` | User login |
| POST | `/api/register` | User registration |
| POST | `/api/logout` | User logout |
| GET | `/api/user` | Get current user |

### 10.2 Incidents (Admin)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/incidents` | List all incidents |
| POST | `/api/admin/incidents` | Create new incident |
| GET | `/api/admin/incidents/{id}` | Get incident details |
| PUT | `/api/admin/incidents/{id}` | Update incident |
| DELETE | `/api/admin/incidents/{id}` | Delete incident |

### 10.3 Reports (Admin)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/reports` | List all reports |
| PUT | `/api/admin/reports/{id}` | Update report status |

### 10.4 Users (Admin)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/users` | List all users |
| POST | `/api/admin/users` | Create user |
| PUT | `/api/admin/users/{id}` | Update user |
| DELETE | `/api/admin/users/{id}` | Delete user |

### 10.5 Stations (Admin)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/stations` | List all stations |
| POST | `/api/admin/stations` | Create station |
| PUT | `/api/admin/stations/{id}` | Update station |
| DELETE | `/api/admin/stations/{id}` | Delete station |

### 10.6 Dashboard (User)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/user/dashboard` | Get user dashboard data |
| GET | `/api/user/incidents` | Get user's incidents |

### 10.7 Guest Reports

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/guest/reports` | Submit guest report |

---

## 11. Database Models

### 11.1 User Model

**Table:** `users`  
**File:** `backend/app/Models/User.php`

**Fields:**
- id
- name
- email
- password
- role (admin/user)
- phone
- address
- profile_photo
- created_at
- updated_at

### 11.2 Incident Model

**Table:** `incidents`  
**File:** `backend/app/Models/Incident.php`

**Fields:**
- id
- title
- description
- type (fire, smoke, chemical, other)
- location
- latitude
- longitude
- severity (low, medium, high, critical)
- status (pending, responding, contained, resolved)
- reported_by (user_id or null for guest)
- created_at
- updated_at

### 11.3 Report Model

**Table:** `reports`  
**File:** `backend/app/Models/Report.php`

**Fields:**
- id
- incident_id
- user_id
- title
- description
- location
- photo_path
- status
- verified
- created_at
- updated_at

### 11.4 Station Model

**Table:** `stations`  
**File:** `backend/app/Models/Station.php`

**Fields:**
- id
- name
- address
- latitude
- longitude
- contact_number
- created_at
- updated_at

### 11.5 Announcement Model

**Table:** `announcements`  
**File:** `backend/app/Models/Announcement.php`

**Fields:**
- id
- title
- content
- priority (normal, important, urgent)
- target_audience
- published_at
- created_at
- updated_at

---

## 12. Middleware

### 12.1 AdminMiddleware

**File:** `backend/app/Http/Middleware/AdminMiddleware.php`

**Purpose:** Restricts access to admin routes for authenticated users with admin role only.

### 12.2 UserMiddleware

**File:** `backend/app/Http/Middleware/UserMiddleware.php`

**Purpose:** Restricts access to user routes for authenticated users only.

---

## 13. System Workflow Overview

1. **User submits a fire incident report**
   - Guest: Direct submission to `/report`
   - Citizen: Login and submit via `/citizen/report`

2. **Location and incident details are captured**
   - GPS coordinates (if permitted)
   - Manual address entry
   - Incident type and severity

3. **Data is stored:**
   - **MySQL** - User accounts, permanent records
   - Real-time sync for live updates

4. **BFP dashboard updates instantly**
   - Admin sees new incident in real-time
   - Incident appears on map

5. **BFP validates and responds**
   - Admin reviews incident
   - Updates status (Pending → Responding → Contained → Resolved)
   - Assigns personnel

6. **Incident status updates propagate**
   - Citizens can track status
   - Notifications sent to relevant users

---

## 14. Emergency Hotline (911) Integration

- The system includes a **Call 911** feature on the homepage
- Calls to 911 are toll-free and do not require load or internet
- No direct data integration with 911 systems
- Incidents received via 911 can be manually encoded by BFP personnel

---

## 15. Data Privacy and Security

- Complies with the Data Privacy Act of 2012 (RA 10173)
- Collects only necessary data
- Location data is captured only during report submission
- No background or continuous tracking
- Limited technical metadata (IP address, timestamp) for validation
- Role-based access control for sensitive data

---

## 16. Handling Fake or Malicious Reports

To mitigate false or malicious reporting:

- Guest reports are marked as **Unverified**
- CAPTCHA and rate-limiting mechanisms are applied
- Technical metadata is logged for accountability
- BFP validation is required before action

---

## 17. System Limitations

- Reports cannot be transmitted without any connectivity
- Offline mode supports delayed submission only
- Traffic-based routing depends on third-party services
- Government system integrations are beyond the scope of this project

---

## 18. Summary

BFP-Alert is a practical, ethical, and emergency-focused capstone system designed to enhance fire incident reporting and response coordination. It complements existing emergency infrastructures while addressing real-world constraints such as limited connectivity and privacy concerns.

This documentation provides a unified reference for understanding the system and serves as a foundation for wireframing, development, testing, and defense presentation.

---

## Appendix A: Route Summary Table

| Route | Page Name | Role | Description |
|-------|-----------|------|-------------|
| `/` | Home | Public | Landing page with incident map |
| `/login` | Login | Public | User login |
| `/register` | Register | Public | User registration |
| `/report` | Report | Public | Guest incident reporting |
| `/terms-privacy` | TermsPrivacy | Public | Legal pages |
| `/:pathMatch(.*)*` | NotFound | Public | 404 error page |
| `/easter-egg` | EasterEgg | Public | Hidden easter egg |
| `/admin/dashboard` | AdminDashboard | Admin | Admin overview |
| `/admin/incidents` | AdminIncidents | Admin | Incident management |
| `/admin/reports` | AdminReports | Admin | Report management |
| `/admin/users` | AdminUsers | Admin | User management |
| `/admin/stations` | AdminStations | Admin | Station management |
| `/admin/barangays` | AdminBarangays | Admin | Barangay management |
| `/admin/announcements` | AdminAnnouncements | Admin | Announcement management |
| `/admin/personnel` | AdminPersonnel | Admin | Personnel management |
| `/admin/notifications` | AdminNotifications | Admin | Notification viewing |
| `/admin/logs` | AdminLogs | Admin | System logs |
| `/admin/profile` | AdminProfile | Admin | Admin profile |
| `/admin/settings` | AdminSettings | Admin | System settings |
| `/citizen/dashboard` | CitizenDashboard | User | User dashboard |
| `/citizen/report` | CitizenReportIncident | User | Submit report |
| `/citizen/my-reports` | CitizenMyReports | User | View my reports |
| `/citizen/nearby` | CitizenNearbyIncidents | User | Nearby incidents |
| `/citizen/incident/:id` | CitizenIncidentDetails | User | Incident details |
| `/citizen/history` | CitizenHistory | User | Report history |
| `/citizen/safety-tips` | CitizenSafetyTips | User | Safety tips list |
| `/citizen/announcements` | CitizenAnnouncements | User | View announcements |
| `/citizen/help` | CitizenHelp | User | Help page |
| `/citizen/profile` | CitizenProfile | User | User profile |
| `/citizen/settings` | CitizenSettings | User | User settings |
| `/citizen/safety-tip/1` | SafetyTipEvacuation | User | Evacuation guide |
| `/citizen/safety-tip/2` | SafetyTipSmokeDetectors | User | Smoke detectors |
| `/citizen/safety-tip/3` | SafetyTipFireExtinguisher | User | Fire extinguisher |
| `/citizen/safety-tip/4` | SafetyTipEmergencyKit | User | Emergency kit |
| `/citizen/safety-tip/5` | SafetyTipMeetingPlace | User | Meeting place |
| `/citizen/safety-tip/6` | SafetyTipFireEscape | User | Fire escape plan |

---

_End of Documentation_
