# CLAUDE.md — SiteCheck Field Inspection API (Laravel)

## Project Overview

REST API backend for SiteCheck, a field inspection mobile app.
Serves a Flutter mobile client used by technicians inspecting
infrastructure (BTS towers, facilities, etc.) in areas with
unstable connectivity.

The mobile app is offline-first — data is created on-device
before syncing. The API must handle this gracefully.

---

## Stack

- Laravel 11
- MySQL
- Laravel Sanctum (token-based auth — no sessions, no cookies)
- PHP 8.2+

---

## Folder Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── AuthController.php
│   │       ├── InspectionController.php
│   │       ├── PhotoController.php
│   │       └── SyncController.php
│   └── Requests/
│       ├── LoginRequest.php
│       ├── SyncInspectionRequest.php
│       └── UploadPhotoRequest.php
├── Models/
│   ├── User.php
│   ├── Inspection.php
│   ├── InspectionItem.php
│   └── Photo.php
└── ...

database/
└── migrations/
    ├── xxxx_create_users_table.php
    ├── xxxx_create_inspections_table.php
    ├── xxxx_create_inspection_items_table.php
    └── xxxx_create_photos_table.php

routes/
└── api.php

storage/
└── app/
    └── public/
        └── photos/       ← uploaded inspection photos
```

---

## Database Schema — Do Not Change Without Confirmation

### users
| column     | type                              | notes               |
|------------|-----------------------------------|---------------------|
| id         | uuid, primary key                 |                     |
| name       | string                            |                     |
| email      | string, unique                    |                     |
| password   | string, hashed                    |                     |
| role       | enum: technician, admin           | default: technician |
| timestamps |                                   |                     |

### inspections
| column       | type                                        | notes            |
|--------------|---------------------------------------------|------------------|
| id           | uuid, primary key                           | from device      |
| title        | string                                      |                  |
| location_name| string, nullable                            |                  |
| latitude     | decimal(10,7), nullable                     |                  |
| longitude    | decimal(10,7), nullable                     |                  |
| status       | enum: assigned, in_progress, completed      | default: assigned|
| assigned_to  | uuid, FK → users.id                         |                  |
| assigned_by  | uuid, FK → users.id, nullable               |                  |
| deadline     | timestamp, nullable                         |                  |
| timestamps   |                                             |                  |

### inspection_items
| column        | type                               | notes            |
|---------------|------------------------------------|------------------|
| id            | uuid, primary key                  | from device      |
| inspection_id | uuid, FK → inspections.id          | cascade delete   |
| label         | string                             |                  |
| sort_order    | integer                            | default: 0       |
| status_result | enum: ok, attention, critical      | nullable         |
| notes         | text, nullable                     |                  |
| latitude      | decimal(10,7), nullable            |                  |
| longitude     | decimal(10,7), nullable            |                  |
| completed_at  | timestamp, nullable                |                  |
| timestamps    |                                    |                  |

### photos
| column              | type                               | notes          |
|---------------------|------------------------------------|----------------|
| id                  | uuid, primary key                  | generated here |
| inspection_item_id  | uuid, FK → inspection_items.id     | cascade delete |
| file_path           | string                             |                |
| file_size           | integer                            | default: 0     |
| sort_order          | integer                            | default: 0     |
| timestamps          |                                    |                |

---

## Architecture Decisions — Do Not Change Without Discussion

### UUID primary keys
All tables use UUID primary keys.
- inspection.id and inspection_item.id come from the device
  (created offline before sync) — use updateOrCreate, not insert.
- photo.id is generated server-side via Str::uuid().

### Photos are separate from inspection sync
Inspection data syncs via POST /inspections/sync (lightweight JSON).
Photos sync via POST /photos/upload (multipart, one photo at a time).
Reason: if combined and the connection drops mid-upload,
everything fails. With separation, text data is safe first,
photos follow as connectivity allows.

### Sanctum token-based auth
No sessions, no cookies, no OAuth.
One active token per user — delete old tokens on new login.
Only technician role can log in via the mobile API.

### Authorization enforced in controllers
Technicians can only access inspections where assigned_to = their id.
This is checked per-controller, not in middleware.

---

## API Endpoints

All endpoints except /login require:
`Authorization: Bearer {token}`

```
POST   /api/login
POST   /api/logout                        [auth:sanctum]
GET    /api/me                            [auth:sanctum]

GET    /api/inspections                   [auth:sanctum]
GET    /api/inspections/updates           [auth:sanctum]  ?since={iso8601}
GET    /api/inspections/{id}              [auth:sanctum]
POST   /api/inspections/sync              [auth:sanctum]
PATCH  /api/inspections/{id}/status       [auth:sanctum]

POST   /api/photos/upload                 [auth:sanctum]
DELETE /api/photos/{id}                   [auth:sanctum]

GET    /api/sync/last                     [auth:sanctum]
```

---

## Request Headers

Every request must include:
```
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

Exception — photo upload:
```
Authorization: Bearer {token}
Accept: application/json
Content-Type: multipart/form-data
```

---

## Request & Response Payloads

### POST /api/login
Request:
```json
{
  "email": "technician@example.com",
  "password": "password"
}
```

Response 200:
```json
{
  "data": {
    "token": "1|abc123...",
    "user": {
      "id": "uuid",
      "name": "John",
      "email": "technician@example.com",
      "role": "technician"
    }
  }
}
```

### POST /api/inspections/sync
Request:
```json
{
  "inspection_id": "uuid",
  "status": "completed",
  "items": [
    {
      "id": "uuid",
      "status_result": "ok",
      "notes": "Looks good",
      "latitude": -8.6705,
      "longitude": 115.2126,
      "completed_at": "2026-04-20T10:30:00Z"
    }
  ],
  "updated_at": "2026-04-20T10:40:00Z"
}
```

Response 200:
```json
{
  "data": {
    "synced_at": "2026-04-20T10:40:05Z"
  },
  "message": "Sync successful"
}
```

### POST /api/photos/upload
Request: multipart/form-data
```
item_id: uuid (required)
photo: file (required, max 5MB, jpeg/png)
```

Response 201:
```json
{
  "data": {
    "id": "uuid",
    "url": "https://yourdomain.com/storage/photos/filename.jpg",
    "file_size": 204800
  }
}
```

---

## Response Format — Always Consistent

Success:
```json
{
  "data": {},
  "message": "optional"
}
```

Validation error (422):
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

Other errors (401, 403, 404, 500):
```json
{
  "message": "Descriptive error message here"
}
```

HTTP status codes used:
- 200 OK
- 201 Created
- 401 Unauthorized — invalid or missing token
- 403 Forbidden — valid token but no access to this resource
- 404 Not Found
- 422 Unprocessable Entity — validation error
- 500 Server Error

---

## Business Rules — Enforce in Controllers

- Technician can only access inspections assigned to them.
- Max 3 photos per inspection item.
- Inspection status cannot go backwards:
  completed → in_progress is not allowed.
- Only technician role can authenticate via mobile API.

---

## What Claude Should NOT Do

- Do not change migration files after they have been created
  without explicit confirmation.
- Do not use session-based auth — Sanctum token only.
- Do not return HTML error pages — always return JSON.
  Ensure APP_DEBUG=false in production and
  $middleware->statefulApi() is NOT called.
- Do not use Route::resource — define routes explicitly
  so each endpoint is intentional.
- Do not generate photo.id from the device —
  always Str::uuid() server-side.
- Do not use insert() for inspections and inspection_items —
  always updateOrCreate() because IDs come from the device.
- Do not store photos outside storage/app/public/photos.
- Do not add new packages to composer.json without asking first.

---

## Useful Commands

```bash
# Run migrations
php artisan migrate

# Run migrations fresh with seeders
php artisan migrate:fresh --seed

# Create storage symlink (run once)
php artisan storage:link

# Run local dev server
php artisan serve

# List all routes
php artisan route:list --path=api
```

---

## Seeder — Required for Testing

Seed the following accounts:

| name          | email                      | password | role        |
|---------------|----------------------------|----------|-------------|
| Admin User    | admin@sitecheck.com        | password | admin       |
| John Tech     | john@sitecheck.com         | password | technician  |
| Jane Tech     | jane@sitecheck.com         | password | technician  |

Seed at least 3 inspections assigned to John Tech,
each with 3-5 inspection items, for local testing.