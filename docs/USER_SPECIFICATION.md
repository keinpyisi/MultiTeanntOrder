# F-Order System User Specification Document

**Version:** 2.0  
**Date:** February 2026  
**Language:** English  
**Audience:** Business Users, Project Managers, Non-Technical Stakeholders

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Order Management System](#2-order-management-system)
3. [Order Approval Workflows](#3-order-approval-workflows)
4. [Promotional Material Requests](#4-promotional-material-requests)
5. [Dashboard and Analytics](#5-dashboard-and-analytics)
6. [Graphs and Charts](#6-graphs-and-charts)
7. [Custom Settings and Configurations](#7-custom-settings-and-configurations)
8. [User Roles and Permissions](#8-user-roles-and-permissions)
9. [Expense Management](#9-expense-management)
10. [Master Data Management](#10-master-data-management)
11. [Notifications and Communication](#11-notifications-and-communication)
12. [Maintenance Mode](#12-maintenance-mode)
13. [File Storage System](#13-file-storage-system)
14. [Delivery Tracking Integration](#14-delivery-tracking-integration)

---

## 1. System Overview

### 1.1 What is F-Order?

F-Order is a comprehensive order management system designed to handle product orders and promotional material requests for multiple client organizations. Each client (called a "tenant") operates in their own isolated environment with separate data, settings, and configurations.

### 1.2 Key Capabilities

- **Order Management**: Create, track, and manage product orders through approval workflows
- **Promotional Requests**: Handle promotional material creation and ordering
- **Expense Tracking**: Import, track, and analyze expenses by category, store, and area
- **Analytics & Reporting**: Visual dashboards with charts and statistics
- **Multi-Tenant Support**: Each client organization has isolated data and custom settings
- **Role-Based Access**: Different users see different features based on their role
- **Real-Time Notifications**: Instant updates when orders are approved, rejected, or shipped

### 1.3 Who Uses This System?

- **System Administrators**: Overall system management and configuration
- **ASCON Administrators** (全体管理者): Full administrative access across all tenants
- **Client Administrators** (クライアント管理者): Manage tenant-specific settings and users
- **Headquarters Staff** (本部): Review and approve orders, manage product listings
- **Store Managers** (店長): Create orders, manage store operations, approve store-level requests
- **Store Crews/Staff** (スタッフ・クルー): Assist with order creation and basic store operations
- **Suppliers** (業者): Receive orders, confirm deliveries, process shipments
- **Data Analysts** (データ分析): Access analytics and reporting features

---

## 2. Order Management System

### 2.1 What is an Order?

An order represents a request to purchase products. Each order contains:
- **Order Information**: Order number, title, dates, delivery information
- **Products**: List of products with quantities and prices
- **Stores**: Which stores will receive the products
- **Costs**: Estimated and actual costs (posting, printing, delivery, products)
- **Status**: Current state in the approval workflow
- **Approval History**: Who approved/rejected and when

### 2.2 Order Lifecycle

An order goes through several stages:

1. **Draft**: Order is being created (not yet submitted)
2. **Store Manager Approval Pending**: Waiting for store manager to review
3. **Headquarters Approval Pending**: Waiting for headquarters staff to approve
4. **Supplier Approval Pending**: Waiting for supplier to confirm
5. **Shipping Pending**: Approved, waiting for shipping processing
6. **Shipped**: Products have been shipped
7. **Rejected**: Order was rejected at any approval stage

### 2.3 Creating an Order

**Step 1: Add Products to Cart**
- Browse available products
- Select products and quantities
- Add to shopping cart
- Review cart contents

**Step 2: Create Order from Cart**
- Fill in order details:
  - Title/description
  - Flyer sale period (start and end dates)
  - Posting information (if applicable)
  - Store delivery dates
  - Delivery time preferences
- Select stores that will receive products
- Review estimated costs
- Submit order

**Step 3: Order Submission**
- Order receives unique order number (e.g., ORD-2025-00001)
- Status changes to "Store Manager Approval Pending"
- Notifications sent to relevant approvers

### 2.4 Order Information Fields

**Basic Information:**
- Order Number: Auto-generated unique identifier
- Order Date: When the order was created
- Title: Description of the order
- Created By: User who created the order

**Sales Period:**
- Flyer Sale Start Date: When the promotion starts
- Flyer Sale End Date: When the promotion ends

**Posting Information:**
- Will Do Posting: Yes/No checkbox
- Posting Delivery Start Date: When posting begins
- Posting Delivery End Date: When posting ends

**Store Information:**
- Total Store Units: Number of stores
- Store Delivery Date: When products arrive at stores
- Delivery Time: Preferred delivery time slot

**Cost Information:**
- Estimated Posting Cost: Estimated cost for posting
- Estimated Printing Cost: Estimated printing costs
- Estimated Delivery Cost: Estimated delivery costs
- Estimated Product Cost: Estimated product costs
- Total Estimated Cost: Sum of all estimates
- Actual Costs: Updated when actual costs are known
- Tax: Calculated based on tax settings

**Budget Management:**
- Budget Limit: Maximum allowed cost
- Over Budget Flag: Indicates if order exceeds budget
- Limit Budget Flag: Indicates if approaching budget limit

### 2.5 Order Statuses

Orders can have various statuses depending on the workflow:

**Approval Statuses:**
- 下書き (Draft)
- 店長承認待ち (Store Manager Approval Pending)
- 本部承認待ち (Headquarters Approval Pending)
- 業者承認待ち (Supplier Approval Pending)
- 出荷待ち (Shipping Pending)

**Completion Statuses:**
- 出荷完了 (Shipped)
- 発送 (Delivering)
- 配達中 (In Transit)

**Rejection Statuses:**
- 本部却下 (Headquarters Rejected)
- 業者却下 (Supplier Rejected)
- 却下 (Rejected)

**Other Statuses:**
- 確定 (Confirmed)
- キャンセル (Cancelled)
- 製作中 (In Progress)
- 保留 (Pending)
- 処理中 (Processing)
- 差し戻し (Returned)


---

## 3. Order Approval Workflows

### 3.1 What is a Workflow?

A workflow defines the approval process for orders. It specifies:
- **Steps**: Sequence of approval stages
- **Approvers**: Who can approve at each step (by role)
- **Status Transitions**: What status changes occur at each step
- **Rules**: Special conditions or requirements

### 3.2 Standard Approval Flow

The typical order approval process follows these steps:

```
1. Order Created (Draft)
   -> 2. Store Manager Reviews
   - Can Approve -> Moves to Headquarters
   - Can Reject -> Order Rejected
   -> 3. Headquarters Reviews
   - Can Approve -> Moves to Supplier
   - Can Reject -> Order Rejected
   -> 4. Supplier Reviews
   - Can Approve -> Moves to Shipping
   - Can Reject -> Order Rejected
   -> 5. Shipping Processing
   - Products prepared and shipped
   -> 6. Order Shipped (Complete)
```

### 3.3 Workflow Steps

Each workflow step has:

**Step Information:**
- **Name**: Descriptive name (e.g., "Store Manager Approval")
- **Type**: Either "approval" or "delivery"
- **Permission Type**: Which role can act (store_manager, hq_manager, supplier, crew)
- **Position**: Order in the sequence (1st, 2nd, 3rd, etc.)

**Status Settings:**
- **Blank Status**: Status when no action taken yet
- **Approved Status**: Status when approved
- **Rejected Status**: Status when rejected
- **All Rejected Status**: Status when all items rejected

**Field Values:**
- **Approve Value**: Status name shown when approved
- **Reject Value**: Status name shown when rejected

### 3.4 Approval Process

**For Approvers:**

1. **View Pending Orders**
   - Dashboard shows orders waiting for your approval
   - Filter by date, store, status, etc.

2. **Review Order Details**
   - View all order information
   - Check products and quantities
   - Review costs and budget
   - See any remarks or notes

3. **Make Decision**
   - **Approve**: Click "Approve" button
     - Order moves to next step
     - Status updates automatically
     - Next approver receives notification
   - **Reject**: Click "Reject" button
     - Enter rejection reason (required)
     - Order status changes to rejected
     - Creator receives notification
   - **Partial Approval**: For suppliers
     - Can approve some products
     - Can reject others
     - Order continues with approved items

4. **Add Remarks** (Optional)
   - Add comments or notes
   - Visible to other approvers and creator

### 3.5 Rejection Handling

**When an Order is Rejected:**

1. **Rejection Notification**
   - Creator receives notification
   - Order status changes to rejected
   - Rejection reason is recorded

2. **Rejection Confirmation**
   - Creator can confirm they've seen the rejection
   - Helps track which rejections need attention

3. **Resubmission**
   - Creator can modify and resubmit order
   - New order number assigned
   - Process starts from beginning

### 3.6 Product-Level Approval

**For Suppliers:**

Suppliers can approve or reject individual products within an order:

- **Approve Product**: Product moves forward in workflow
- **Reject Product**: 
  - Product marked as rejected
  - Cost reduced from total order cost
  - Other products continue in workflow
  - Order can still proceed with approved products

**Status Calculation:**
- If all products approved -> Order status: "Approved"
- If all products rejected -> Order status: "All Rejected"
- If some approved, some rejected -> Order status: "Partially Approved"

### 3.7 Delivery Processing

**Shipping Step:**

1. **Delivery Confirmation**
   - Supplier confirms delivery details
   - Sets confirmed delivery date
   - Enters delivery slip ID
   - Selects delivery method

2. **Invoice Generation**
   - System calculates billing dates
   - Generates invoice codes
   - Sets accounting dates based on rules

3. **Status Update**
   - Order status changes to "Shipped"
   - All stakeholders notified
   - Order marked as complete

### 3.8 Workflow Customization

**Per Product Category:**

Different product categories can have different workflows:

- **Category A**: Store Manager -> Headquarters -> Supplier -> Shipping
- **Category B**: Store Manager -> Supplier -> Shipping (skips headquarters)
- **Category C**: Direct to Supplier (no store manager approval)

**Configuration:**
- Workflows are configured by administrators
- Each product main category can have its own workflow
- Steps can be added, removed, or reordered
- Approval roles can be customized per step

---

## 4. Promotional Material Requests

### 4.1 What are Promotional Material Requests?

Promotional material requests (販促物作成依頼) are requests to create custom promotional materials (flyers, posters, banners, etc.) rather than standard product orders.

### 4.2 Key Differences from Standard Orders

**Dynamic Forms:**
- Each request uses a custom form
- Form fields are configurable
- Different categories have different forms
- Forms can include text, images, dates, numbers, etc.

**Workflow:**
- Similar approval workflow to orders
- Can have different steps
- Same roles: Store Manager, Headquarters, Supplier

**Status Tracking:**
- Separate status system
- Statuses specific to promotional requests
- Can track design, printing, delivery separately

### 4.3 Creating a Promotional Request

**Step 1: Select Form Template**
- Choose appropriate form for the request type
- Forms are organized by category

**Step 2: Fill Form**
- Complete all required fields
- Upload images or files if needed
- Set dates and quantities
- Add special instructions

**Step 3: Submit Request**
- Request enters approval workflow
- Receives unique request number
- Status: "Store Manager Approval Pending"

### 4.4 Promotional Request Workflow

Similar to order workflow but specific to promotional materials:

```
1. Request Created
   -> 2. Store Manager Approval
   -> 3. Headquarters Approval
   -> 4. Supplier Approval
   -> 5. Production/Delivery
   -> 6. Completed
```

### 4.5 Form Customization

**Dynamic Form Builder:**

Administrators can create custom forms with:
- **Text Fields**: Single-line or multi-line text
- **Number Fields**: Quantities, prices, dimensions
- **Date Fields**: Start dates, end dates, deadlines
- **File Uploads**: Images, PDFs, design files
- **Dropdowns**: Predefined options
- **Checkboxes**: Multiple selections
- **Radio Buttons**: Single selection

**Form Rules:**
- Required vs optional fields
- Validation rules (min/max values, formats)
- Conditional fields (show/hide based on other fields)

---

## 5. Dashboard and Analytics

### 5.1 Dashboard Overview

The dashboard provides a comprehensive view of system activity, orders, and key metrics. It's the first screen users see after logging in.

### 5.2 Dashboard Components

**Statistical Cards:**
- Quick-view metrics displayed as cards
- Color-coded for importance
- Clickable to view details
- Auto-refreshes periodically

**Charts:**
- Visual representations of data
- Multiple chart types (line, bar, pie, etc.)
- Interactive (hover for details, zoom, filter)
- Configurable time ranges

**Activity Log:**
- Recent system activities
- User actions
- Order status changes
- Filterable by date, user, type

### 5.3 Statistical Cards

**Available Cards:**

1. **Recent Activity Log**
   - Shows latest system activities
   - User actions, order changes
   - Timestamp for each activity

2. **This Month's Order Count**
   - Total orders created this month
   - Comparison to previous month
   - Trend indicator (up/down)

3. **This Month's Order Cost**
   - Total spending this month
   - Budget comparison
   - Percentage of budget used

4. **Unprocessed Orders Count**
   - Orders waiting for action
   - Broken down by approval step
   - Urgency indicators

5. **Assigned Store Monthly Orders**
   - For users with assigned stores
   - Orders from their stores this month
   - Store-by-store breakdown

6. **Pending Orders by Role**
   - **Store Manager Pending**: Waiting for store manager approval
   - **Headquarters Pending**: Waiting for headquarters approval
   - **Supplier Pending**: Waiting for supplier approval
   - **Shipping Pending**: Waiting for shipping processing

7. **Unconfirmed Rejected Orders**
   - Rejected orders not yet acknowledged
   - Requires creator confirmation
   - Helps track follow-up needed

8. **Promotional Request Metrics**
   - Monthly promotional requests
   - Pending by role
   - Unconfirmed rejections

**Card Display:**
- Cards are shown based on user permissions
- Users only see cards they have permission to view
- Cards can be hidden/shown via settings
- Layout is responsive (adjusts to screen size)

---

## 6. Graphs and Charts

### 6.1 Chart Overview

Charts provide visual analysis of order data, costs, trends, and performance metrics. They help identify patterns, track progress, and make data-driven decisions.

### 6.2 Available Charts

**1. Order Volume Trends (発注件数の推移)**
- **Type**: Line chart
- **Shows**: Number of orders over time
- **Time Ranges**: Daily, weekly, monthly
- **Use Case**: Track order frequency, identify busy periods
- **Features**: 
  - Multiple time period comparisons
  - Trend lines
  - Annotations for significant events

**2. Cost Breakdown (コスト内訳の推移)**
- **Type**: Bar chart
- **Shows**: Costs by category or date
- **Breakdown**: Posting, printing, delivery, products
- **Use Case**: Understand cost distribution, identify cost drivers
- **Features**:
  - Stacked or grouped bars
  - Category filters
  - Date range selection

**3. Estimate vs Actual Cost (見積 vs 実績コスト)**
- **Type**: Bar chart (comparison)
- **Shows**: Estimated costs vs actual costs
- **Use Case**: Track budget accuracy, identify estimation issues
- **Features**:
  - Side-by-side comparison
  - Variance calculation
  - Percentage difference display

**4. Orders by Status (ステータス別の注文数)**
- **Type**: Pie chart
- **Shows**: Distribution of orders by current status
- **Use Case**: See workflow bottlenecks, track order distribution
- **Features**:
  - Color-coded by status
  - Percentage and count labels
  - Click to filter orders by status

**5. Order Log Timeline (発注ログタイムライン)**
- **Type**: Line chart
- **Shows**: Order creation timeline
- **Use Case**: Track order creation patterns, identify trends
- **Features**:
  - Time-based visualization
  - Multiple series (different order types)
  - Zoom and pan

**6. Activity Timeline (アクティビティタイムライン)**
- **Type**: Line chart
- **Shows**: User activity over time
- **Use Case**: Monitor system usage, identify peak activity times
- **Features**:
  - User activity counts
  - Action type breakdown
  - Time-based filtering

**7. Active vs Idle Users (アクティブ vs 非アクティブユーザー)**
- **Type**: Donut chart
- **Shows**: User engagement levels
- **Use Case**: Understand user adoption, identify inactive users
- **Features**:
  - Active user count
  - Idle user count
  - Percentage breakdown

**8. Order Lifecycle (注文ライフサイクル)**
- **Type**: Area chart
- **Shows**: Orders at each stage over time
- **Use Case**: Track workflow efficiency, identify bottlenecks
- **Features**:
  - Multiple status series
  - Stacked area visualization
  - Time progression

**9. Cost Efficiency by Store (店舗ごとのコスト効率)**
- **Type**: Bar chart
- **Shows**: Cost per order by store
- **Use Case**: Compare store efficiency, identify optimization opportunities
- **Features**:
  - Store comparison
  - Average cost calculation
  - Efficiency metrics

**10. Approval Delay (承認遅延)**
- **Type**: Bar chart
- **Shows**: Average time from submission to approval
- **Use Case**: Measure approval process efficiency, identify delays
- **Features**:
  - Average delay calculation
  - Breakdown by approval step
  - Target vs actual comparison

### 6.3 How Charts Work

**Data Collection:**
- Charts pull data from order records
- Data is aggregated by time period (day/week/month)
- Calculations performed in real-time
- Cached for performance

**Display Logic:**
1. **Permission Check**: User must have permission to view the chart
2. **Data Fetch**: System retrieves relevant order data
3. **Aggregation**: Data grouped by selected time period
4. **Calculation**: Metrics calculated (sums, averages, counts)
5. **Rendering**: Chart library draws visualization
6. **Interaction**: User can hover, click, zoom, filter

**Time Periods:**
- **Daily**: Data grouped by day
- **Weekly**: Data grouped by week
- **Monthly**: Data grouped by month
- **Custom Range**: User selects start and end dates

**Filters:**
- **Date Range**: Start and end dates
- **Store**: Filter by specific stores
- **Status**: Filter by order status
- **Category**: Filter by product category
- **Supplier**: Filter by supplier

**Interactivity:**
- **Hover**: Shows detailed values
- **Click**: Can drill down to details
- **Zoom**: Focus on specific time periods
- **Export**: Download chart as image or data

### 6.4 Chart Configuration

**Tenant-Specific Charts:**

Each tenant can configure which charts to display:
- Enable/disable specific charts
- Set default time ranges
- Configure permissions
- Customize chart appearance

**Configuration File:**
Located at: `/tenant/{tenant_name}/settings/charts/metrics.json`

**Example Configuration:**
```json
{
  "label": "発注件数の推移",
  "keys": "order_volume",
  "description": "日・週・月ごとの発注数の推移",
  "type": "line",
  "duration": "daily",
  "permission": [
    "(グラフ)発注件数の推移",
    "管理者",
    "サプライヤー"
  ]
}
```

**Settings:**
- **label**: Chart title displayed to users
- **keys**: Internal identifier for chart type
- **description**: Help text explaining the chart
- **type**: Chart visualization type (line, bar, pie, etc.)
- **duration**: Default time period (daily, weekly, monthly)
- **permission**: Required permissions to view chart

---

## 7. Custom Settings and Configurations

### 7.1 Overview

Each tenant (client organization) can customize various aspects of the system to match their business needs. These settings are stored in configuration files and affect how the system behaves for that tenant.

### 7.2 Tenant Settings

**Location**: `/tenant/{tenant_name}/settings/`

**Main Settings File**: `settings.json`

**Contains:**
- Client name and branding
- Logo path
- Account/domain information
- Theme colors
- Default tax settings

**Example:**
```json
{
  "client_name": "富士",
  "logo": "fuji/logo/logo.png",
  "account_name": "fuji",
  "domain": "fuji",
  "database": "fuji",
  "tenant_color": "bg-emerald-800",
  "brand_primary": "bg-emerald-800",
  "ui_header_bg": "bg-emerald-800",
  "tax": {
    "tax_id": 1,
    "tax_name": "消費税",
    "tax_percentage": 0
  }
}
```

### 7.3 UI Customization

**Theme Colors:**
- **Brand Primary**: Main brand color (buttons, links)
- **UI Header Background**: Header background color
- **Status Colors**: Success, warning, danger, info colors
- **Neutral Hue**: Base color for UI elements

**Visual Settings:**
- **Border Radius**: Roundness of UI elements (sm, md, lg, xl, 2xl, full, none)
- **Surface Base**: Background color for panels
- **Category Layout**: How product categories are displayed

### 7.4 Order Settings

**Location**: `/tenant/{tenant_name}/settings/order/`

**Files:**
- `order_settings.json`: General order configuration
- `category_layout.json`: Category display settings
- `request_order_status.json`: Status definitions for promotional requests

**Order Settings Include:**
- Default delivery times
- Default tax rates
- Budget limits
- Approval requirements
- Status definitions

### 7.5 Product Settings

**Location**: `/tenant/{tenant_name}/settings/product/`

**Files:**
- `product_status.json`: Product status definitions
- `product_import.json`: Import configuration

**Product Settings Include:**
- Status definitions
- Import field mappings
- Validation rules
- Default values

### 7.6 Chart Configuration

**Location**: `/tenant/{tenant_name}/settings/charts/`

**File**: `metrics.json`

**Configures:**
- Which charts to display
- Chart permissions
- Default time ranges
- Chart types and descriptions

### 7.7 Widget Configuration

**Location**: `/tenant/{tenant_name}/settings/`

**File**: `widget.json`

**Configures:**
- Which statistical cards to show
- Card permissions
- Card display order
- Card visibility rules

### 7.8 Expense Settings

**Location**: `/tenant/{tenant_name}/settings/expense/`

**File**: `expense_status.json`

**Configures:**
- Expense status definitions
- Category mappings
- Import/export settings

### 7.9 Integration Settings

**Google Tag Manager (GTM):**
- **File**: `gtm.json`
- **Contains**: GA4 ID and tracking configuration
- **Purpose**: Web analytics integration

**Firebase:**
- **File**: `firebase.json`
- **Contains**: Firebase project credentials
- **Purpose**: Push notifications and real-time features

**Teams Integration:**
- **File**: `teams_automate.json`
- **Contains**: Microsoft Teams webhook configuration
- **Purpose**: Send notifications to Teams channels

**Zoom Integration:**
- **File**: `zooms.json`
- **Contains**: Zoom meeting configuration
- **Purpose**: Schedule meetings from system

### 7.10 Maintenance Settings

**Location**: `/tenant/{tenant_name}/files/_settings/`

**File**: `maintenance.json`

**Configures:**
- Maintenance mode (on/off)
- Frontend/backend separate control
- Maintenance period (start/end dates)
- Allowed IP addresses
- Custom maintenance messages

**Example:**
```json
{
  "front_site": "frontend",
  "back_site": "backend",
  "maintenance_0": "off",
  "maintenance_term": {
    "maintanence_term_start": "2025-01-15 00:00:00",
    "maintanence_term_end": "2025-01-15 23:59:59"
  },
  "allow_ip": ["192.168.1.1", "10.0.0.1"],
  "front_main_message": "Frontend is under maintenance",
  "back_main_message": "Backend is under maintenance"
}
```

### 7.11 Visibility Settings

**File**: `visibility.json`

**Controls:**
- Which features are visible to users
- Feature toggles
- UI element visibility
- Menu item display

### 7.12 Template Settings

**File**: `templates.json`

**Contains:**
- Email templates
- Document templates
- Form templates
- Notification templates

### 7.13 Custom Field Definitions

**Order Custom Fields:**
- Up to 100 custom fields per order (item_1 through item_100)
- Defined in tenant settings
- Can be text, number, date, etc.
- Visible in order lists and details

**Product Custom Fields:**
- Up to 100 custom fields per product
- Defined per tenant
- Used for tenant-specific product information
- Visible in product lists and details

**Order Product Custom Fields:**
- Custom fields specific to products within orders
- Can differ from product master fields
- Used for order-specific product information

### 7.14 Table Column Configuration

**Order Table Columns:**
- Configurable column display
- Show/hide specific columns
- Column order customization
- Column width settings

**Product Table Columns:**
- Similar to order columns
- Product-specific fields
- Category information
- Supplier information

**Store Table Columns:**
- Store-specific fields
- Address information
- Contact details
- Delivery settings

### 7.15 Invoice Layout Configuration

**File**: Invoice template settings

**Configures:**
- Invoice template design
- Field placement
- Logo and branding
- Billing information layout
- Accounting date calculations

### 7.16 Tax Configuration

**Default Tax:**
- Tax rate percentage
- Tax name
- Effective dates
- Calculation rules

**Tax Rules:**
- Product-level tax overrides
- Supplier-level tax settings
- Order-level tax calculations
- Tax-inclusive vs tax-exclusive pricing

### 7.17 Billing and Accounting Rules

**Billing Rules:**
- **Billing Date Calculation**: Based on delivery date and rules
- **Billing Target Month**: Which month to bill
- **Billing Closing Day**: Cut-off day for billing period
- **Billing Rule**: Calculation method (same month, next month, etc.)

**Accounting Rules:**
- **Accounting Date**: When to record in accounting
- **Accounting Target Month**: Which month to account
- **Accounting Closing Day**: Cut-off day for accounting period
- **Accounting Rule**: Calculation method

**Rule Types:**
- Same month as delivery
- Next month after delivery
- Specific day of month
- End of month
- Custom calculation

---

## 8. User Roles and Permissions

### 8.1 User Roles (Role Enum)

The system uses 7 distinct user roles defined in the Role enum. Each role has specific access levels and responsibilities.

| Role Code | Display Name (JP) | Description |
|-----------|-------------------|-------------|
| **ADMIN** | システム管理者 | **System Administrator**: Full system access, manages all tenants and system-wide settings. |
| **ASCON** | 全体管理者(アスコン営業) | **ASCON Administrator**: Overall administrator for the operating company (ASCON), with full administrative access across tenants. |
| **CLIENT** | クライアント管理者(営業企画部) | **Client Administrator**: Manages a specific tenant's users, settings, and master data (Sales Planning Department). |
| **HEADQUARTER** | 本部(商品部) | **Headquarters**: Validates and approves orders from stores, manages product listings (Product Department). |
| **STORE** | 店舗(店長) | **Store Manager**: Responsible for store operations, creating orders, and approving staff requests. |
| **SUPPLIER** | 業者(サプライヤー) | **Supplier**: External vendor who receives orders, confirms shipping, and manages delivery status. |
| **DATA_ANALYTICS**| データ分析 | **Data Analyst**: Read-only access to dashboards, charts, and reports for analysis purposes. |

### 8.2 Store Staff/Crew (Special Permission)

**Staff/Crew** (CREW permission) is not a separate role but a permission level assigned to users (typically with a STORE role or similar base access) to distinguish them from Store Managers.

- **Permission**: スタッフクルー (CREW)
- **Capabilities**:
    - Can create orders (if permitted)
    - View data for their assigned store only
    - **Cannot** approve orders (requires Store Manager)
    - **Cannot** change store settings
- **Use Case**: Part-time staff or regular employees who need to place orders but require manager approval.

### 8.3 Permissions Overview

Permissions control specific actions within the system. They are grouped by feature:

**1. Standard Order Management (定番商品発注)**
- VIEW_STANDARD_ORDER: View product info for assigned department.
- CREATE_STANDARD_ORDER: Create new standard orders.
- STORE_MANAGER_APPROVAL: Approve orders as a Store Manager.
- HEADQUARTER_APPROVAL: Approve orders as Headquarters.
- SUPPLIER_APPROVAL: Approve orders as a Supplier.
- PROCESS_SHIPPING: Process shipments (Supplier).

**2. Promotional Requests (販促物作成依頼)**
- CREATE_PROMO_REQUEST: Submit new promotional material requests.
- PROMO_STORE_MANAGER_APPROVAL: Approve promo requests (Store Manager).
- PROMO_HEADQUARTER_APPROVAL: Approve promo requests (Headquarters).
- PROMO_SUPPLIER_APPROVAL: Approve promo requests (Supplier).

**3. Expense Management (経費集計)**
- VIEW_EXPENSE_SUMMARY: View expense data for assigned stores.
- IMPORT_EXPENSE_DATA: Import expense CSV data.
- VIEW_MONTHLY_GRAPH: View monthly expense trends.

**4. Master Data Management (マスタ管理)**
- EDIT_PRODUCT_MASTER: Create/Edit/Delete products.
- EDIT_STORE_MASTER: Create/Edit/Delete store data.
- EDIT_USER_MASTER: Create/Edit/Delete user accounts.
- EDIT_SUPPLIER_MASTER: Create/Edit/Delete supplier data.

**5. Charts & Analytics (グラフ統計)**
- CHART_ORDER_VOLUME: View order volume trends.
- CHART_COST_BREAKDOWN: View cost breakdowns.
- STAT_THIS_MONTH_ORDER_COST: View "This Month's Order Cost" card.

### 8.4 Role-Permission Matrix (Typical Capabilities)

| Feature | ADMIN | CLIENT | HQ | STORE (Mgr) | CREW | SUPPLIER |
|---------|:-----:|:------:|:--:|:-----------:|:----:|:--------:|
| **User Mgmt** | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Master Data** | ✅ | ✅ | ⚠️ | ❌ | ❌ | ⚠️ |
| **Create Order**| ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |
| **Approve (Mgr)**| ✅ | ✅ | ✅ | ✅ | ❌ | ❌ |
| **Approve (HQ)** | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| **Recv Order** | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Ship Order** | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Analytics** | ✅ | ✅ | ✅ | ⚠️ | ❌ | ⚠️ |

*(Key:  = Yes,  = No,  = Limited/Specific)*

**Notes:**
- **CREW** users can typically *create* orders/requests but cannot *approve* them.
- **SUPPLIER** users have access primarily to orders assigned to them and their own master data.
- **DATA_ANALYTICS** role (not shown) has read-only access to Analytics features.
--------|-------------------|-------------|
| **ADMIN** | システム管理者 | **System Administrator**: Full system access, manages all tenants and system-wide settings. |
| **ASCON** | 全体管理者(アスコン営業) | **ASCON Administrator**: Overall administrator for the operating company (ASCON), with full administrative access across tenants. |
| **CLIENT** | クライアント管理者(営業企画部) | **Client Administrator**: Manages a specific tenant's users, settings, and master data (Sales Planning Department). |
| **HEADQUARTER** | 本部(商品部) | **Headquarters**: Validates and approves orders from stores, manages product listings (Product Department). |
| **STORE** | 店舗(店長) | **Store Manager**: Responsible for store operations, creating orders, and approving staff requests. |
| **SUPPLIER** | 業者(サプライヤー) | **Supplier**: External vendor who receives orders, confirms shipping, and manages delivery status. |
| **DATA_ANALYTICS**| データ分析 | **Data Analyst**: Read-only access to dashboards, charts, and reports for analysis purposes. |

### 8.2 Store Staff/Crew (Special Permission)

**Staff/Crew** (`CREW` permission) is not a separate role but a permission level assigned to users (typically with a STORE role or similar base access) to distinguish them from Store Managers.

- **Permission**: `スタッフ・クルー` (CREW)
- **Capabilities**:
    - Can create orders (if permitted)
    - View data for their assigned store only
    - **Cannot** approve orders (requires Store Manager)
    - **Cannot** change store settings
- **Use Case**: Part-time staff or regular employees who need to place orders but require manager approval.

### 8.3 Permissions Overview

Permissions control specific actions within the system. They are grouped by feature:

**1. Standard Order Management (定番商品発注)**
- `VIEW_STANDARD_ORDER`: View product info for assigned department.
- `CREATE_STANDARD_ORDER`: Create new standard orders.
- `STORE_MANAGER_APPROVAL`: Approve orders as a Store Manager.
- `HEADQUARTER_APPROVAL`: Approve orders as Headquarters.
- `SUPPLIER_APPROVAL`: Approve orders as a Supplier.
- `PROCESS_SHIPPING`: Process shipments (Supplier).

**2. Promotional Requests (販促物作成依頼)**
- `CREATE_PROMO_REQUEST`: Submit new promotional material requests.
- `PROMO_STORE_MANAGER_APPROVAL`: Approve promo requests (Store Manager).
- `PROMO_HEADQUARTER_APPROVAL`: Approve promo requests (Headquarters).
- `PROMO_SUPPLIER_APPROVAL`: Approve promo requests (Supplier).

**3. Expense Management (経費集計)**
- `VIEW_EXPENSE_SUMMARY`: View expense data for assigned stores.
- `IMPORT_EXPENSE_DATA`: Import expense CSV data.
- `VIEW_MONTHLY_GRAPH`: View monthly expense trends.

**4. Master Data Management (マスタ管理)**
- `EDIT_PRODUCT_MASTER`: Create/Edit/Delete products.
- `EDIT_STORE_MASTER`: Create/Edit/Delete store data.
- `EDIT_USER_MASTER`: Create/Edit/Delete user accounts.
- `EDIT_SUPPLIER_MASTER`: Create/Edit/Delete supplier data.

**5. Charts & Analytics (グラフ・統計)**
- `CHART_ORDER_VOLUME`: View order volume trends.
- `CHART_COST_BREAKDOWN`: View cost breakdowns.
- `STAT_THIS_MONTH_ORDER_COST`: View "This Month's Order Cost" card.

### 8.4 Role-Permission Matrix (Typical Capabilities)

|Feature | ADMIN | CLIENT | HQ | STORE (Mgr) | CREW | SUPPLIER |
|---------|:-----:|:------:|:--:|:-----------:|:----:|:--------:|
| **User Mgmt** | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Master Data** | ✅ | ✅ | ⚠️ | ❌ | ❌ | ⚠️ |
| **Create Order**| ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |
| **Approve (Mgr)**| ✅ | ✅ | ✅ | ✅ | ❌ | ❌ |
| **Approve (HQ)** | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| **Recv Order** | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Ship Order** | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Analytics** | ✅ | ✅ | ✅ | ⚠️ | ❌ | ⚠️ |

*(Key: ✅ = Yes, ❌ = No, ⚠️ = Limited/Specific)*

**Notes:**
- **CREW** users can typically *create* orders/requests but cannot *approve* them.
- **SUPPLIER** users have access primarily to orders assigned to them and their own master data.
- **DATA_ANALYTICS** role (not shown) has read-only access to Analytics features.

---
## 9. Expense Management

### 9.1 Overview

The expense management system allows tracking and analysis of expenses related to orders, operations, and other business activities.

### 9.2 Expense Data Import

**Import Process:**

1. **Prepare CSV File**
   - Format: CSV with specific columns
   - Required fields: Date, Amount, Category, Store
   - Optional fields: Description, Notes

2. **Upload File**
   - Navigate to Expense Management
   - Click "Import" button
   - Select CSV file
   - Preview data
   - Confirm import

3. **Data Validation**
   - System validates format
   - Checks for duplicates
   - Validates store/category codes
   - Shows errors if any

4. **Import Completion**
   - Data imported to database
   - Summary shown (records imported, errors)
   - Can view imported data immediately

### 9.3 Expense Views

**By Category:**
- Expenses grouped by category
- Total per category
- Percentage of total
- Trend over time

**By Store:**
- Expenses per store
- Store comparison
- Store ranking
- Store trends

**By Area:**
- Expenses by geographic area
- Area comparison
- Regional analysis
- Area trends

**Monthly Trends:**
- Expenses over time
- Month-to-month comparison
- Year-over-year comparison
- Trend identification

### 9.4 Expense Reports

**Summary Reports:**
- Total expenses
- By category breakdown
- By store breakdown
- By area breakdown
- Time period selection

**Detailed Reports:**
- Individual expense records
- Filterable by date, category, store
- Exportable to CSV/Excel
- Printable format

**Graphical Reports:**
- Charts and graphs
- Visual comparisons
- Trend analysis
- Interactive exploration

### 9.5 Expense Export

**Export Options:**
- CSV format
- Excel format
- Date range selection
- Filter by category/store/area
- Include/exclude specific fields

**Export Process:**
1. Select date range
2. Apply filters
3. Choose export format
4. Click "Export"
5. Download file

### 9.6 Expense Deletion

**Rules:**
- Can only delete imported data
- Cannot delete manually entered data
- Requires appropriate permission
- Deletion is permanent (with confirmation)

**Process:**
1. Filter to imported expenses
2. Select expenses to delete
3. Confirm deletion
4. Expenses removed from system

---

## 10. Master Data Management

### 10.1 Product Master

**Product Information:**
- Product ID and code
- Product name
- Description
- Size and specifications
- Material information
- Lot sizes
- Shipping days
- Inventory levels
- Safety inventory levels
- Status (active/inactive)
- Supplier association
- Categories (up to 5 levels)
- Images
- Paper types
- Departments
- Custom fields (up to 100)

**Product Management:**
- Create new products
- Edit existing products
- Deactivate products (soft delete)
- Import products from CSV
- Export products to CSV
- Bulk updates
- Category assignment
- Supplier assignment

### 10.2 Store Master

**Store Information:**
- Store ID and code
- Official store name
- Address
- Contact information (phone, email)
- Store area/region
- Delivery settings
- Store groups
- Status (active/inactive)
- Custom fields

**Store Management:**
- Create new stores
- Edit store information
- Assign stores to users
- Group stores
- Set delivery preferences
- Manage store areas

### 10.3 User Master

**User Information:**
- User ID and login ID
- Name
- Email
- Phone
- Department assignment
- Store assignments
- Role assignments
- Permission assignments
- Supplier association (if supplier user)
- Status (active/inactive)

**User Management:**
- Create new users
- Edit user information
- Assign roles and permissions
- Assign departments and stores
- Reset passwords
- Deactivate users
- View login history

### 10.4 Supplier Master

**Supplier Information:**
- Supplier ID and code
- Supplier name
- Contact information
- Address
- Billing information
- Billing closing day
- Billing rules
- Tax settings
- Status (active/inactive)
- Custom fields

**Supplier Management:**
- Create new suppliers
- Edit supplier information
- Configure billing rules
- Set tax settings
- Associate with products
- Manage supplier users

### 10.5 Category Master

**Category Structure:**
- Up to 5 levels of categories
- Hierarchical organization
- Category names and codes
- Category types (for pricing)
- Store group associations
- Status (active/inactive)

**Category Management:**
- Create categories
- Organize hierarchy
- Assign to products
- Set category types
- Associate store groups

### 10.6 Other Masters

**Tax Master:**
- Tax rates
- Tax names
- Effective dates
- Calculation methods

**Delivery Time Master:**
- Delivery time slots
- Time descriptions
- Availability

**Posting Area Master:**
- Posting areas
- Area names and codes
- Geographic information

**Prefecture/City Master:**
- Japanese prefectures
- Cities within prefectures
- Geographic hierarchy

**Expense Category Master:**
- Expense categories
- Category names and codes
- Category hierarchy

**Status Master:**
- Order statuses
- Product statuses
- Request statuses
- Status definitions and keys

**Workflow Master:**
- Workflow definitions
- Workflow steps
- Approval rules
- Status transitions

---

## 11. Notifications and Communication

### 11.1 Notification Types

**Order Notifications:**
- Order created
- Order approved
- Order rejected
- Order status changed
- Order shipped
- Delivery confirmed

**Approval Notifications:**
- Approval request received
- Approval completed
- Rejection received
- Rejection confirmed

**System Notifications:**
- Maintenance scheduled
- System updates
- Important announcements
- Error alerts

### 11.2 Notification Channels

**In-App Notifications:**
- Real-time notifications in system
- Notification bell icon
- Unread count indicator
- Click to view details
- Mark as read

**Email Notifications:**
- Email sent to user's email address
- Contains order details
- Links back to system
- Configurable frequency

**WebSocket (Real-Time):**
- Instant notifications
- No page refresh needed
- Private channels per user
- Tenant-specific channels

**Teams Integration:**
- Notifications to Microsoft Teams
- Channel-specific messages
- Rich formatting
- Action buttons

**Firebase Push Notifications:**
- Mobile app notifications
- Browser push notifications
- Configurable per user
- Tenant-specific configuration

### 11.3 Notification Settings

**User Preferences:**
- Enable/disable notification types
- Choose notification channels
- Set notification frequency
- Quiet hours configuration

**Tenant Settings:**
- Default notification preferences
- Notification templates
- Channel configuration
- Integration settings

### 11.4 Notification Patterns

**Workflow-Based:**
- Notifications triggered by workflow steps
- Different notifications per step
- Role-specific notifications
- Configurable per workflow

**Event-Based:**
- Notifications on specific events
- Order creation, approval, rejection
- Status changes
- Delivery confirmations

---

## 12. Maintenance Mode

### 12.1 What is Maintenance Mode?

Maintenance mode allows temporarily disabling access to the system (or parts of it) for maintenance, updates, or other system work.

### 12.2 Maintenance Configuration

**Separate Control:**
- **Frontend**: Customer-facing frontend can be disabled separately
- **Backend**: Internal backend can be disabled separately
- **Both**: Can disable both simultaneously

**Maintenance Period:**
- **Start Date/Time**: When maintenance begins
- **End Date/Time**: When maintenance ends
- **Automatic**: System enables/disables automatically
- **Manual**: Can be enabled/disabled manually

**IP Whitelist:**
- **Allowed IPs**: Specific IP addresses that can access during maintenance
- **Purpose**: Allow administrators to access during maintenance
- **Format**: List of IP addresses (one per line)

**Custom Messages:**
- **Frontend Message**: Message shown on frontend during maintenance
- **Backend Message**: Message shown on backend during maintenance
- **HTML Support**: Can include HTML formatting
- **Multilingual**: Can be in different languages

### 12.3 Maintenance Mode Behavior

**When Enabled:**
- Regular users see maintenance message
- Cannot access system features
- Whitelisted IPs can still access
- Scheduled maintenance runs automatically

**When Disabled:**
- Normal access restored
- All users can access system
- Maintenance message removed
- System fully operational

### 12.4 Maintenance Settings Location

**File**: `/tenant/{tenant_name}/files/_settings/maintenance.json`

**Managed Via:**
- Admin panel interface
- JSON file editing (advanced)
- API (for automation)

---

## Appendix A: Common Scenarios

### Scenario 1: Creating and Approving an Order

1. **Store Manager creates order**
   - Adds products to cart
   - Fills in order details
   - Submits order
   - Order status: "Store Manager Approval Pending"
## 13. File Storage System

### 13.1 Overview

The F-Order system includes an advanced multi-tier file storage system that automatically selects the optimal storage location for uploaded files based on configuration and file type.

### 13.2 Storage Tiers

The system supports three storage options:

**1. SQLite Database Storage**
- **Purpose**: High-performance storage for frequently accessed images
- **File Types**: Images (JPG, PNG, GIF, WEBP) and PDFs
- **Advantage**: Fast retrieval, doesn't create files on filesystem
- **Path Format**: `db:{id}/{filename}` (e.g., `db:123/product.jpg`)

**2. Amazon S3 Cloud Storage**
- **Purpose**: Scalable cloud storage for all file types
- **File Types**: All supported files
- **Advantage**: Unlimited storage, global CDN, automatic backups
- **Path Format**: `s3::{path}` (e.g., `s3::tenant/uploads/file.pdf`)

**3. Local Filesystem Storage**
- **Purpose**: Fallback when SQLite and S3 are notconfigured
- **File Types**: All supported files
- **Advantage**: Simple, no external dependencies
- **Path Format**: Standard file path (e.g., `tenant/uploads/file.pdf`)

### 13.3 Automatic Storage Selection

The system automatically selects storage tier using priority: SQLite (for images/PDFs) -> S3 (if configured) -> Local (fallback)

### 13.4 S3 Configuration

To enable S3 cloud storage, configure these environment variables:
- `AWS_ACCESS_KEY_ID`
- `AWS_SECRET_ACCESS_KEY`
- `AWS_DEFAULT_REGION`
- `AWS_BUCKET`

### 13.5 SQLite Configuration

Enable via `USE_SQLITE_STORAGE=true` for high-performance image storage.

---

## 14. Delivery Tracking Integration

### 14.1 Overview

The system integrates with delivery companies to automatically track shipped orders and update delivery statuses in real-time.

### 14.2 Supported Delivery Companies

**Sagawa Express (佐川急便)**
- Automatic tracking number lookup
- Real-time delivery status updates
- Delivery date and time information

### 14.3 Delivery Tracking Process

1. **Order Shipment**: Supplier enters tracking number
2. **Automatic Tracking**: Hourly job queries delivery status
3. **Status Updates**: System updates order delivery information
4. **Notifications**: Users notified of delivery progress

### 14.4 Tracking Information

- Tracking number and delivery company
- Current status (shipped, in transit, delivered)
- Expected and actual delivery dates
- Delivery time and recipient information

### 14.5 Delivery Statuses

- **発送** (Shipped): Package picked up
- **配送中** (In Transit): Package in transit
- **配送完了** (Delivered): Package delivered
- **不在** (Absent): Delivery attempted, recipient absent
- **保管中** (Held): Package held at depot

---

2. **Store Manager approves own order**
   - Reviews order details
   - Clicks "Approve"
   - Order status: "Headquarters Approval Pending"
   - Headquarters receives notification

3. **Headquarters reviews**
   - Views order in dashboard
   - Checks costs and budget
   - Approves order
   - Order status: "Supplier Approval Pending"
   - Supplier receives notification

4. **Supplier processes**
   - Reviews order
   - Confirms can fulfill
   - Approves order
   - Order status: "Shipping Pending"

5. **Shipping processed**
   - Supplier confirms delivery
   - Sets delivery date
   - Enters delivery slip ID
   - Order status: "Shipped"
   - Order complete

### Scenario 2: Rejecting an Order

1. **Order submitted for approval**
   - Status: "Headquarters Approval Pending"

2. **Headquarters reviews**
   - Identifies issue (e.g., over budget)
   - Clicks "Reject"
   - Enters rejection reason: "Exceeds monthly budget limit"

3. **Rejection processed**
   - Order status: "Headquarters Rejected"
   - Creator receives notification
   - Rejection reason recorded

4. **Creator responds**
   - Views rejection reason
   - Confirms rejection (marks as seen)
   - Can modify and resubmit if needed

### Scenario 3: Partial Product Approval

1. **Supplier receives order**
   - Order has 5 products
   - Status: "Supplier Approval Pending"

2. **Supplier reviews products**
   - Product A: Available, approves
   - Product B: Available, approves
   - Product C: Out of stock, rejects
   - Product D: Available, approves
   - Product E: Discontinued, rejects

3. **Partial approval processed**
   - Products A, B, D: Approved, continue in workflow
   - Products C, E: Rejected, cost reduced from total
   - Order status: "Partially Approved"
   - Order continues with approved products only

### Scenario 4: Viewing Dashboard Analytics

1. **User logs in**
   - Dashboard loads automatically
   - Shows statistical cards user has permission to view
   - Shows charts user has permission to view

2. **User views statistics**
   - Sees "This Month's Order Count: 45"
   - Sees "Pending Orders: 12"
   - Clicks on card to see details

3. **User views charts**
   - Sees "Order Volume Trends" chart
   - Changes time range to "Last 3 Months"
   - Hovers over data points to see exact values
   - Clicks chart to filter orders

4. **User exports data**
   - Filters to specific date range
   - Clicks "Export" button
   - Downloads CSV file with order data

---

## Appendix B: Glossary

**Tenant**: A client organization using the system. Each tenant has isolated data and settings.

**Workflow**: A defined sequence of approval steps that orders must go through.

**Status**: The current state of an order in the workflow (e.g., "Pending Approval", "Shipped").

**Approver**: A user with permission to approve or reject orders at a specific workflow step.

**Product Main Category**: Top-level product category that determines which workflow to use.

**Store Manager**: User role responsible for creating orders and first-level approval.

**Headquarters**: User role responsible for second-level approval, typically product/buying department.

**Supplier**: External vendor who fulfills orders and confirms deliveries.

**Promotional Request**: Request for custom promotional materials (different from standard product orders).

**Dynamic Form**: Customizable form used for promotional requests, configurable per category.

**Statistical Card**: Dashboard component showing a single metric (e.g., order count, pending items).

**Chart**: Visual representation of data (line, bar, pie, etc.) showing trends or distributions.

**Master Data**: Reference data such as products, stores, users, suppliers that don't change frequently.

**Expense**: Cost record imported or entered manually for tracking and analysis.

**Maintenance Mode**: System state where access is restricted for maintenance work.

**Permission**: Granular access control determining what a user can see or do.

**Role**: Collection of permissions assigned to users (e.g., Store Manager, Headquarters).

**Custom Field**: Additional data field beyond standard fields, configurable per tenant.

**Workflow Step**: Single stage in the approval process (e.g., "Store Manager Approval").

**Billing Rule**: Rule determining when and how to bill for delivered products.

**Accounting Rule**: Rule determining when and how to record expenses in accounting.

**Invoice**: Billing document generated for delivered products based on billing rules.

**Delivery Slip**: Shipping document with delivery information and tracking ID.

---

## Document History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | January 2025 | Initial user specification document |`n| 2.0 | February 2026 | Added File Storage System section, Delivery Tracking Integration section |

---

**End of User Specification Document**



