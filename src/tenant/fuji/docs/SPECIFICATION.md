# Tenant Specification: Fuji (フジ)

## 1. Overview
| Item              | Value                                  |
| :---------------- | :------------------------------------- |
| **Client Name**   | フジ (Fuji)                            |
| **Account Name**  | fuji                                   |
| **Domain**        | fuji                                   |
| **Database**      | fuji                                   |
| **Unique Key**    | `34e41b5d-f8dc-4f0d-a857-2d94c2993aa7` |
| **Theme Color**   | `bg-emerald-800`                       |
| **Brand Primary** | `bg-emerald-800`                       |

## 2. Modules & Features
This tenant utilizes the following core modules:

### 2.1 Order Management
- **Standard Orders**: Configured via `order_status.json`.
- **Rental System**: **Enabled**.
    - **Lead Time Rules**:
        1.  **7日固定**: 7 days (Min 1).
        2.  **数量により変動**: 15 days (1-10 qty), 30 days (11+ qty).
        3.  **30日固定**: 30 days.
    - **Delivery Days**: Monday, Tuesday, Wednesday, Thursday, Friday.
    - **HQ Order Weekdays**: Monday, Thursday.
    - **Lead Time Default**: 3 days.
    - **Buffer**: 2 days.

### 2.2 Expense Management
- Configured via `expense_status.json`.
- **Visible Columns**:
    - Main Category (`mainCategory.name`)
    - Parent Category (`parent_category_names`)
    - Title (`title`)
    - Invoice Month (`invoice_accounting_target_month`)
    - Store Name (`primary_store_name`)
    - Total Cost (`total_cost`)

## 3. Data Visibility & Field Definitions
Field visibility is controlled by `visibility.json` and labeled via `langs/ja.json`.

### 3.1 Order Product (Standard & Rental)
These fields are enabled in the `order_product` context:

| Item Key | Label (JP)     | Description             |
| :------- | :------------- | :---------------------- |
| `item_1` | 使用開始日     | Start Date              |
| `item_2` | 返却日         | Return Date             |
| `item_3` | 最短納期       | Shortest Delivery Date  |
| `item_4` | 最短使用開始日 | Shortest Start Date     |
| `item_5` | 希望使用開始日 | Requested Start Date    |
| `item_6` | 予定納期       | Scheduled Delivery Date |

### 3.2 Third Party Order
| Item Key | Label (JP)   | Value             |
| :------- | :----------- | :---------------- |
| `item_1` | フリー項目_1 | Free Text Field 1 |

*Note: Order items (`order`) are currently all disabled.*

## 4. UI/UX Customizations

### 4.1 Dashboard Widgets
The following widgets are active on the dashboard:
- **HOME Type**:
    - Standard Product Orders: Monthly Count, Manager Approval Wait, HQ Approval Wait, Vendor Approval Wait, Shipping Wait, Rejected.
    - Promotional Requests: Monthly Count, Vendor Approval Wait, Shipping Wait, Rejected, Manager Approval Wait.
    - Financials: Monthly Order Amount (Promotional/POP/Banner/Construction/Rental).
- **ORDER Type**:
    - Monthly Order Count & Amount.
    - Standard Product: Order Count & Manager Approval Wait.

### 4.2 Custom Layouts
This tenant uses the `template` layout directory with the following presets:
- **Rental Template**: Optimized for rental item workflows, including date calculations for start/return dates.
- **hansoku**: Specialized layout for promotional material orders.

## 5. Calculations & Logic
- **Rental Logic**:
    - `item_1` (Start) and `item_2` (Return) are critical for rental fee calculation.
    - Logic enforces `Start Date >= Shortest Start Date`.
    - Rental fees are calculated based on tiers (e.g., 30-day fixed price vs daily rates).
