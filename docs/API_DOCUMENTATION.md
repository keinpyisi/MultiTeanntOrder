# F-Order API Usage Guide

This document provides a guide on how to interact with the F-Order Tenant Backend API using the accompanying Postman collection.

## 1. Overview

The F-Order API provides programmatic access to the backend features found in the Tenant Management system, such as Orders, Products, and Master Data.

*   **Base URL**: `http://{your-domain}/api/backend/{tenant}`
*   **Response Format**: JSON

## 2. Authentication

The API uses a session-based or token-based authentication mechanism depending on the configuration.

### Login
To start a session, send a `POST` request to the login endpoint.

*   **Endpoint**: `POST /api/backend/{tenant}/login`
*   **Body**:
    ```json
    {
        "login_id": "your_login_id",
        "password": "your_password"
    }
    ```

**Note**: Ensure your HTTP client handles Cookies/Sessions. For stateless interactions (if configured), an API Token header (e.g., `Authorization: Bearer <token>`) would be required. Check the `check.api.auth` middleware implementation for specific token logic if session auth is not used.

## 3. Standard Response Format

Most endpoints return data in a standard JSON envelope or a paginate interface.

### Success (200 OK)
```json
{
    "data": [ ... ],
    "current_page": 1,
    "last_page": 5,
    "total": 100
}
```

### Error (4xx, 5xx)
Errors often follow a standard structure, especially validation errors (422).

**Validation Error (422 Unprocessable Entity)**
```json
{
    "message": "バリデーションエラーが発生しました。",
    "errors": {
        "field_name": [
            "Error message for this field"
        ]
    }
}
```

**Forbidden (403)**
```json
{
    "message": "権限がありません。"
}
```

## 4. Key Endpoints

### Orders
*   `GET /orders`: List orders (supports filtering by `page`, `per_page`, `sort_by`, `search`).
*   `POST /orders`: Create a new standard order.
*   `GET /orders/{id}`: Get details of a specific order.

### Products
*   `GET /products`: List products.
*   `GET /products/{id}`: Detailed product view.
*   `POST /products`: Create a new product.

### Masters
*   `GET /suppliers`: List all suppliers.
*   `GET /categories`: List product categories.

## 5. Using the Postman Collection

1.  **Import**: Import `f-order-tenant-api.postman_collection.json` (for Tenant Backend) or `f-order-api.postman_collection.json` (for General API) into Postman.
2.  **Variables**: Set the Collection Variables:
    *   `base_url`: Your application URL (e.g., `http://localhost`).
    *   `tenant`: The tenant slug (e.g., `demo`).
3.  **Login**: Run the "Login" request first to authenticate. Postman's cookie jar will handle the session.
4.  **Explore**: Run other requests to fetch data.
