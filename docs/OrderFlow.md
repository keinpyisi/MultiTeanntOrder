# Order Flow Documentation

This document outlines the lifecycle of an order in the F-Order system, from creation to final delivery.

## Order Status Workflow

The F-Order system uses a status-based workflow to manage orders. The flow differs slightly depending on the tenant configuration, but the standard flow matches the diagram below.

```mermaid
stateDiagram-v2
    direction TB

    %% Initial State
    [*] --> Draft: Order Created (by Crew/Manager)

    %% Approval Flow
    state "Approval Process" as Approval {
        Draft: 下書き / 店長承認待ち (Draft / Wait for Manager)
        Manager_Check: 店長承認済み / 本部承認待ち (Wait for HQ)
        HQ_Check: 本部承認済み / 業者承認待ち (Wait for Supplier)
        
        %% Crew to Manager
        Draft --> Manager_Check: Store Manager Approve
        Draft --> Rejected: Reject (店長却下)

        %% Manager to HQ
        Manager_Check --> HQ_Check: HQ Approve
        Manager_Check --> Rejected: Reject (本部却下)
        
        %% HQ to Supplier
        HQ_Check --> Supplier_Check: Supplier Approve
        HQ_Check --> Rejected: Reject (業者却下)
        
        Supplier_Check: 業者承認済み / 出荷待ち (Wait for Shipping)
        Supplier_Check --> Shipping_Process: Ship
    }

    %% Shipping & Delivery Flow
    state "Delivery Process (Sagawa Integration)" as Delivery {
        Shipping_Process: 出荷完了 (Shipped)
        
        Shipping_Process --> In_Transit: Carrier Pick Up
        In_Transit: 配送中 (In Transit)
        
        In_Transit --> Delivered: Delivery Complete
        In_Transit --> Absent: Customer Absent
        In_Transit --> Held: Held at Depot
        
        Absent: 不在 (Absent)
        Held: 保管中 (Held)
        Delivered: 配送完了 (Delivered)
        
        Absent --> In_Transit: Retry Delivery
        Held --> In_Transit: Retry Delivery
    }

    %% Final States
    Rejected: 却下 (Rejected)
    
    Delivery --> [*]
    Rejected --> [*]

    %% Styling
    classDef main fill:#dbeafe,stroke:#2563eb,stroke-width:2px;
    classDef reject fill:#fee2e2,stroke:#dc2626,stroke-width:2px;
    classDef delivery fill:#d1fae5,stroke:#059669,stroke-width:2px;
    
    class Draft,Manager_Check,HQ_Check,Supplier_Check main;
    class Rejected reject;
    class Shipping_Process,In_Transit,Delivered,Absent,Held delivery;
```

---

## Status Definitions

### Approval Phase

| Status Code           | Japanese                   | Definition                                           | Action Required                       |
| :-------------------- | :------------------------- | :--------------------------------------------------- | :------------------------------------ |
| **Draft**             | 下書き / 店長承認待ち      | Order created by Crew, waiting for Manager approval. | **Manager**: Review & Approve/Reject  |
| **Manager_Check**     | 本部承認待ち               | Approved by Manager, waiting for HQ approval.        | **HQ**: Review & Approve/Reject       |
| **HQ_Approved**       | 業者承認待ち               | Approved by HQ, sent to Supplier.                    | **Supplier**: Confirm stock & Approve |
| **Supplier_Approved** | 出荷待ち                   | Accepted by Supplier, waiting for shipment.          | **Supplier**: Prepare & Ship          |
| **Rejected**          | 却下 / 本部却下 / 業者却下 | Order was rejected at some stage.                    | **User**: Review reason & Re-order    |

### Delivery Phase (Automated Tracking)

| Status         | Japanese        | Definition                               | Trigger                          |
| :------------- | :-------------- | :--------------------------------------- | :------------------------------- |
| **Shipped**    | 出荷完了 / 発送 | Goods have left the warehouse.           | Supplier inputs tracking number. |
| **In Transit** | 配送中          | Package is with the carrier (Sagawa).    | Automated API update.            |
| **Delivered**  | 配送完了        | Package successfully delivered.          | Automated API update.            |
| **Absent**     | 不在            | Delivery attempted but recipient absent. | Automated API update.            |
| **Held**       | 保管中          | Package held at carrier depot.           | Automated API update.            |