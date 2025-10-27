# Race Participants API Documentation

## Overview
The Race Participants API provides comprehensive functionality for managing race participants, including registration, tracking, statistics, and real-time monitoring.

## Base URL
```
/api/v1/races/{race_id}/participants
```

## Authentication
All endpoints require authentication via Bearer token:
```
Authorization: Bearer {token}
```

## Endpoints

### 1. Get Race Participants
**GET** `/api/v1/races/{race_id}/participants`

Retrieve all participants for a specific race with advanced filtering and pagination.

#### Query Parameters
- `status` (string, optional): Filter by participant status (`paid`, `unpaid`, `completed`, `disqualified`)
- `racer_id` (integer, optional): Filter by specific racer
- `search` (string, optional): Search by pigeon name, ring number, or racer name
- `sort_by` (string, optional): Sort by field (`registration_date`, `position`, `arrival_time`, `speed`)
- `sort_order` (string, optional): Sort order (`asc`, `desc`)
- `per_page` (integer, optional): Items per page (max 100, default 20)

#### Response
```json
{
  "success": true,
  "data": {
    "participants": [
      {
        "id": 1,
        "race_id": 1,
        "racer_id": 5,
        "pigeon_id": 12,
        "pigeon_name": "النسر الذهبي",
        "pigeon_ring_number": "SA-2024-001",
        "registration_date": "2024-01-15T10:30:00Z",
        "is_paid": true,
        "notes": "First time participating",
        "status": "confirmed",
        "racer": {
          "id": 5,
          "name": "أحمد محمد",
          "email": "ahmed@example.com",
          "phone": "+966501234567"
        },
        "pigeon": {
          "id": 12,
          "name": "النسر الذهبي",
          "ring_number": "SA-2024-001",
          "gender": "male",
          "breed": "racing_homer",
          "color": "blue",
          "age_months": 18,
          "image": "pigeon_image.jpg"
        },
        "result": {
          "id": 1,
          "position": 3,
          "arrival_time": "2024-01-20T14:30:00Z",
          "flight_time": "02:15:30",
          "speed": 65.5,
          "distance": 300.0,
          "points": 85,
          "is_disqualified": false
        }
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 3,
      "per_page": 20,
      "total": 45,
      "from": 1,
      "to": 20
    },
    "race_info": {
      "id": 1,
      "name": "سباق الرياض الكبير",
      "status": "in_progress",
      "total_participants": 45,
      "max_participants": 50
    }
  },
  "message": "Race participants retrieved successfully"
}
```

### 2. Register for Race
**POST** `/api/v1/races/{race_id}/participants/register`

Register a pigeon for a race.

#### Request Body
```json
{
  "pigeon_id": 12,
  "notes": "First time participating in this type of race"
}
```

#### Response
```json
{
  "success": true,
  "data": {
    "id": 1,
    "race_id": 1,
    "racer_id": 5,
    "pigeon_id": 12,
    "pigeon_name": "النسر الذهبي",
    "pigeon_ring_number": "SA-2024-001",
    "registration_date": "2024-01-15T10:30:00Z",
    "is_paid": false,
    "notes": "First time participating in this type of race",
    "status": "registered"
  },
  "message": "Successfully registered for race"
}
```

### 3. Unregister from Race
**POST** `/api/v1/races/{race_id}/participants/unregister`

Unregister a pigeon from a race.

#### Request Body
```json
{
  "pigeon_id": 12
}
```

#### Response
```json
{
  "success": true,
  "message": "Successfully unregistered from race"
}
```

### 4. Get Participant Details
**GET** `/api/v1/races/{race_id}/participants/{participant_id}`

Get detailed information about a specific participant.

#### Response
```json
{
  "success": true,
  "data": {
    "id": 1,
    "race_id": 1,
    "racer_id": 5,
    "pigeon_id": 12,
    "pigeon_name": "النسر الذهبي",
    "pigeon_ring_number": "SA-2024-001",
    "registration_date": "2024-01-15T10:30:00Z",
    "is_paid": true,
    "notes": "First time participating",
    "status": "confirmed",
    "payment_date": "2024-01-15T11:00:00Z",
    "payment_amount": 100.00,
    "payment_method": "credit_card",
    "payment_reference": "PAY-ABC123",
    "racer": {
      "id": 5,
      "name": "أحمد محمد",
      "email": "ahmed@example.com",
      "phone": "+966501234567"
    },
    "pigeon": {
      "id": 12,
      "name": "النسر الذهبي",
      "ring_number": "SA-2024-001",
      "gender": "male",
      "breed": "racing_homer",
      "color": "blue",
      "age_months": 18,
      "image": "pigeon_image.jpg"
    },
    "result": {
      "id": 1,
      "position": 3,
      "arrival_time": "2024-01-20T14:30:00Z",
      "flight_time": "02:15:30",
      "speed": 65.5,
      "distance": 300.0,
      "points": 85,
      "is_disqualified": false
    }
  },
  "message": "Participant details retrieved successfully"
}
```

### 5. Update Participant
**PUT** `/api/v1/races/{race_id}/participants/{participant_id}`

Update participant information (admin/organizer only).

#### Request Body
```json
{
  "is_paid": true,
  "notes": "Updated notes"
}
```

#### Response
```json
{
  "success": true,
  "data": {
    "id": 1,
    "race_id": 1,
    "racer_id": 5,
    "pigeon_id": 12,
    "is_paid": true,
    "notes": "Updated notes"
  },
  "message": "Participant updated successfully"
}
```

### 6. Remove Participant
**DELETE** `/api/v1/races/{race_id}/participants/{participant_id}`

Remove a participant from a race (admin/organizer only).

#### Response
```json
{
  "success": true,
  "message": "Participant removed successfully"
}
```

### 7. Get Race Statistics
**GET** `/api/v1/races/{race_id}/participants/statistics`

Get comprehensive statistics and analytics for a race.

#### Response
```json
{
  "success": true,
  "data": {
    "race_info": {
      "id": 1,
      "name": "سباق الرياض الكبير",
      "status": "finished",
      "race_date": "2024-01-20T12:00:00Z",
      "distance": 300.0,
      "max_participants": 50
    },
    "statistics": {
      "total_participants": 45,
      "paid_participants": 42,
      "unpaid_participants": 3,
      "completed_participants": 38,
      "disqualified_participants": 4,
      "pending_participants": 3,
      "registration_rate": 90.0,
      "payment_rate": 93.3,
      "completion_rate": 84.4
    },
    "distributions": {
      "age": {
        "0-1 year": 12,
        "1-2 years": 18,
        "2-3 years": 10,
        "3+ years": 5
      },
      "breed": {
        "racing_homer": 25,
        "homing_pigeon": 15,
        "carrier_pigeon": 5
      },
      "gender": {
        "male": 28,
        "female": 17
      }
    },
    "top_performers": [
      {
        "position": 1,
        "racer_name": "محمد أحمد",
        "pigeon_name": "الصقر الذهبي",
        "arrival_time": "14:15:30",
        "speed": 75.2
      }
    ],
    "last_updated": "2024-01-20T16:00:00Z"
  },
  "message": "Race statistics retrieved successfully"
}
```

### 8. Live Tracking
**GET** `/api/v1/races/{race_id}/participants/live-tracking`

Get real-time tracking data for race participants.

#### Response
```json
{
  "success": true,
  "data": {
    "race_id": 1,
    "race_name": "سباق الرياض الكبير",
    "race_status": "in_progress",
    "participants": [
      {
        "participant_id": 1,
        "racer_id": 5,
        "racer_name": "أحمد محمد",
        "pigeon_id": 12,
        "pigeon_name": "النسر الذهبي",
        "pigeon_ring_number": "SA-2024-001",
        "position": 3,
        "arrival_time": "2024-01-20T14:30:00Z",
        "speed": 65.5,
        "distance_covered": 250.0,
        "is_finished": true,
        "is_disqualified": false,
        "last_update": "2024-01-20T14:30:00Z"
      }
    ],
    "total_participants": 45,
    "finished_participants": 38,
    "last_update": "2024-01-20T16:00:00Z"
  },
  "message": "Live tracking data retrieved successfully"
}
```

## Error Responses

### 400 Bad Request
```json
{
  "success": false,
  "message": "Race registration is closed or race is full",
  "errors": {
    "pigeon_id": ["The pigeon id field is required."]
  }
}
```

### 403 Forbidden
```json
{
  "success": false,
  "message": "Unauthorized to view race participants"
}
```

### 404 Not Found
```json
{
  "success": false,
  "message": "You are not registered for this race with this pigeon"
}
```

### 422 Validation Error
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "pigeon_id": ["The pigeon id field is required."],
    "notes": ["The notes field must not be greater than 500 characters."]
  }
}
```

## Status Codes

- `registered`: Participant has registered but not confirmed
- `confirmed`: Participant is confirmed and ready to race
- `disqualified`: Participant has been disqualified
- `withdrawn`: Participant has withdrawn from the race

## Permissions

### View Participants
- Race organizer
- Federation users (for federation races)
- Company users
- Club users (for their club races)
- Racers (for races they're participating in)

### Manage Participants
- Race organizer
- Company users
- Federation users (for federation races)

## Rate Limiting

- 60 requests per minute per user
- 1000 requests per hour per user

## Webhooks

The system supports webhooks for the following events:
- `participant.registered`
- `participant.confirmed`
- `participant.disqualified`
- `participant.withdrawn`
- `race.full`
- `race.completed`

## Examples

### Register Multiple Pigeons
```bash
# Register first pigeon
curl -X POST /api/v1/races/1/participants/register \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{"pigeon_id": 12, "notes": "Primary pigeon"}'

# Register second pigeon
curl -X POST /api/v1/races/1/participants/register \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{"pigeon_id": 13, "notes": "Backup pigeon"}'
```

### Get Statistics with Filters
```bash
curl -X GET "/api/v1/races/1/participants/statistics" \
  -H "Authorization: Bearer {token}"
```

### Live Tracking Polling
```bash
# Poll every 30 seconds for live updates
curl -X GET "/api/v1/races/1/participants/live-tracking" \
  -H "Authorization: Bearer {token}"
```
