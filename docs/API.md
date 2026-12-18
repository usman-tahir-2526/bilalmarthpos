# Bilalmarthpos API Documentation — Auth + Roles

Frontend developer ke liye. Sirf roles hain, permissions nahi.

## Base URL

```
http://localhost:8000/api
```

Production par domain change hoga, baqi sab same rahe ga.

## Headers

Har request mein ye headers bhejo:

```
Accept: application/json
Content-Type: application/json
```

Login ke baad wali requests mein token bhi bhejo:

```
Authorization: Bearer YOUR_TOKEN
```

Token login/register ke response mein `data.token` mein milta hai. Usay save karke har protected request mein bhejo.

## Response format

Har API ka jawab isi format mein ayega:

```json
{
  "success": true,
  "message": "User logged in successfully.",
  "data": { }
}
```

Error ki surat mein:

```json
{
  "success": false,
  "message": "Invalid email or password."
}
```

Validation error (422) mein `errors` bhi ayega, har field ke messages ke sath:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "email": ["The email field must be a valid email address."],
    "password": ["The password field is required."]
  }
}
```

## Roles

| Role name | Slug |
|---|---|
| Admin | `admin` |
| CRC Management | `crc-management` |

User object mein role is tarah ata hai, ya `null` agar role assign nahi hua:

```json
"role": { "id": 2, "name": "CRC Management", "slug": "crc-management" }
```

Frontend par screen/menu dikhane ke liye `user.role.slug` check karo.

## Endpoints

### 1. Register — `POST /register` (public)

Request:

```json
{
  "name": "Ali Raza",
  "email": "ali@example.com",
  "password": "secret123",
  "password_confirmation": "secret123",
  "role_id": 2
}
```

`role_id` optional hai, na bhejo to user bina role ke bane ga.

Response `201`:

```json
{
  "success": true,
  "message": "User registered successfully.",
  "data": {
    "user": {
      "id": 3,
      "name": "Ali Raza",
      "email": "ali@example.com",
      "role": { "id": 2, "name": "CRC Management", "slug": "crc-management" },
      "created_at": "2026-12-18T13:30:00.000000Z"
    },
    "token": "1|abc123...",
    "token_type": "Bearer"
  }
}
```

### 2. Login — `POST /login` (public)

Request:

```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

Response `200`: register jaisa hi, `data.user`, `data.token`, `data.token_type`.

Galat email/password par `401`:

```json
{ "success": false, "message": "Invalid email or password." }
```

### 3. Me — `GET /me` (token required)

Response `200`:

```json
{
  "success": true,
  "message": "User fetched successfully.",
  "data": {
    "user": {
      "id": 1,
      "name": "Admin",
      "email": "admin@example.com",
      "role": { "id": 1, "name": "Admin", "slug": "admin" },
      "created_at": "2026-12-18T13:30:00.000000Z"
    }
  }
}
```

### 4. Logout — `POST /logout` (token required)

Response `200`:

```json
{ "success": true, "message": "User logged out successfully.", "data": null }
```

Logout ke baad wohi token dobara kaam nahi kare ga, frontend par token delete kar do.

### 5. Roles list — `GET /roles` (Admin only)

Response `200`:

```json
{
  "success": true,
  "message": "Roles fetched successfully.",
  "data": {
    "roles": [
      { "id": 1, "name": "Admin", "slug": "admin", "users_count": 1, "created_at": "...", "updated_at": "..." },
      { "id": 2, "name": "CRC Management", "slug": "crc-management", "users_count": 0, "created_at": "...", "updated_at": "..." }
    ]
  }
}
```

### 6. Role create — `POST /roles` (Admin only)

Request (`slug` optional hai, na bhejo to name se khud ban jayega):

```json
{ "name": "Warehouse" }
```

Response `201`: `data.role` mein naya role.

### 7. Role detail — `GET /roles/{id}` (Admin only)

Response `200`: `data.role`. Role na mile to `404`.

### 8. Role update — `PUT /roles/{id}` (Admin only)

Request (jo field bhejo ge wohi update hoga):

```json
{ "name": "CRC Team", "slug": "crc-team" }
```

Response `200`: `data.role`.

### 9. Role delete — `DELETE /roles/{id}` (Admin only)

Response `200`:

```json
{ "success": true, "message": "Role deleted successfully.", "data": null }
```

Agar us role ke users mojood hain to `422`:

```json
{
  "success": false,
  "message": "This role cannot be deleted because users are assigned to it. Pehle un users ka role change karein."
}
```

### 10. Users list — `GET /users` (Admin only)

Query params (sab optional): `?page=1&per_page=15&role_id=2&search=ali`

Response `200`:

```json
{
  "success": true,
  "message": "Users fetched successfully.",
  "data": {
    "users": [
      { "id": 1, "name": "Admin", "email": "admin@example.com", "role": { "id": 1, "name": "Admin", "slug": "admin" }, "created_at": "..." }
    ],
    "pagination": { "current_page": 1, "per_page": 15, "total": 1, "last_page": 1 }
  }
}
```

### 11. User detail — `GET /users/{id}` (Admin only)

Response `200`: `data.user`. User na mile to `404`.

### 12. Assign role — `POST /users/{id}/assign-role` (Admin only)

Request (`role_id: null` bhejne se role hat jayega):

```json
{ "role_id": 2 }
```

Response `200`: `data.user` updated role ke sath.

## Error codes summary

| Code | Matlab | Frontend kya kare |
|---|---|---|
| 401 | Login nahi hai, token galat/expire hai, ya login credentials galat hain | Token delete karke login screen par bhejo |
| 403 | User ka role is kaam ke liye allowed nahi | "Access nahi hai" wala message dikhao |
| 404 | Record nahi mila | Not found message dikhao |
| 422 | Validation fail ya role delete nahi ho sakta | `errors` ke messages fields ke neeche dikhao, ya `message` dikhao |

403 ki misal (CRC Management user roles list kholne ki koshish kare):

```json
{ "success": false, "message": "You do not have access to this resource." }
```

401 ki misal (token nahi bheja):

```json
{ "success": false, "message": "Unauthenticated." }
```
