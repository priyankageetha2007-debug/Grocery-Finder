# Grocery Finder System Diagrams

This file contains the **System Architecture Diagram**, **Entity-Relationship (ER) Diagram**, and **Data Flow Diagrams (DFD Level 0 & Level 1)** for the **Grocery Finder in Supermarket Web Application**.

> **Note**: All diagrams are styled with explicit white background (`#ffffff`) for clean viewing, printing, and documentation.

---

## 1. System Architecture Diagram

```mermaid
%%{init: {
  'theme': 'base',
  'themeVariables': {
    'background': '#ffffff',
    'mainBkg': '#ffffff',
    'secondBkg': '#f8fafc',
    'primaryColor': '#eff6ff',
    'primaryBorderColor': '#2563eb',
    'primaryTextColor': '#1e293b',
    'lineColor': '#64748b',
    'fontFamily': 'arial',
    'fontSize': '14px',
    'clusterBkg': '#ffffff',
    'clusterBorder': '#cbd5e1'
  }
}}%%
graph TB
    subgraph ClientLayer ["1. Presentation Layer (Client & User Interfaces)"]
        style ClientLayer fill:#ffffff,stroke:#0284c7,stroke-width:2px,color:#0f172a
        
        CUST["🛒 Customer Storefront<br/>(index.php, products.php, cart.php, bill.php)"]
        EMP["📦 Employee Portal<br/>(/employee/dashboard.php, stock-update.php)"]
        ADM["⚙️ Administrator Portal<br/>(/admin/dashboard.php, products.php, staff.php)"]
        
        UI_ASSETS["🎨 UI & Layout Engine<br/>(Bootstrap 5, claymorphism.css, script.js)"]
    end

    subgraph AppLayer ["2. Application / Business Logic Layer (PHP 8.x Engine)"]
        style AppLayer fill:#ffffff,stroke:#16a34a,stroke-width:2px,color:#0f172a
        
        AUTH["🔒 Auth & Access Control<br/>(auth-functions.php, requireRole, password_verify)"]
        SEARCH["🔍 Catalog & Navigation Engine<br/>(Aisle Location Guide, Live Search)"]
        CART_ENG["🛍️ Session Cart Manager<br/>(cart-functions.php, Real-time Stock Verification)"]
        TRANS["💳 Atomic Billing & Checkout Engine<br/>(beginTransaction, FOR UPDATE, Invoice Generator)"]
        AUDIT["📝 Stock Audit Logger<br/>(stock_logs audit trail for inventory & location)"]
        SEC["🛡️ Security & Helper Services<br/>(functions.php, CSRF tokens, PDO Prepared Statements)"]
    end

    subgraph DataLayer ["3. Data Access & Persistence Layer"]
        style DataLayer fill:#ffffff,stroke:#9333ea,stroke-width:2px,color:#0f172a
        
        PDO["🔌 PDO Connection Driver<br/>(config/database.php)"]
        
        subgraph DB ["MySQL Database (grocery_finder)"]
            style DB fill:#f8fafc,stroke:#a855f7,stroke-width:1px,color:#0f172a
            TBL_STAFF[("staff<br/>(Admin & Employees)")]
            TBL_CAT[("categories<br/>(Product Categories)")]
            TBL_PROD[("products<br/>(Catalog & Aisle Loc)")]
            TBL_CART[("cart<br/>(Session Shopping Cart)")]
            TBL_BILLS[("bills & bill_items<br/>(Invoices & Sales Ledger)")]
            TBL_LOGS[("stock_logs<br/>(Audit Trails)")]
        end

        STORAGE["📁 File System Storage<br/>(/uploads/ product images)"]
    end

    %% Client to App Connections
    CUST -->|"HTTP GET/POST (Search, Cart, Checkout)"| SEARCH
    CUST --> CART_ENG
    CUST --> TRANS
    EMP -->|"Login & Restock Request"| AUTH
    EMP --> AUDIT
    ADM -->|"Full System Management"| AUTH
    ADM --> AUDIT
    
    UI_ASSETS -.-> CUST
    UI_ASSETS -.-> EMP
    UI_ASSETS -.-> ADM

    %% App Layer Internal & Security Connections
    AUTH --> SEC
    CART_ENG --> SEC
    TRANS --> SEC
    AUDIT --> SEC

    %% App to Data Layer Connections
    AUTH --> PDO
    SEARCH --> PDO
    CART_ENG --> PDO
    TRANS --> PDO
    AUDIT --> PDO
    
    ADM -->|"Product Image Upload"| STORAGE

    %% PDO to Database Tables
    PDO --> TBL_STAFF
    PDO --> TBL_CAT
    PDO --> TBL_PROD
    PDO --> TBL_CART
    PDO --> TBL_BILLS
    PDO --> TBL_LOGS
```

---

## 2. Entity-Relationship (ER) Diagram

```mermaid
%%{init: {
  'theme': 'base',
  'themeVariables': {
    'background': '#ffffff',
    'mainBkg': '#ffffff',
    'primaryColor': '#ffffff',
    'primaryBorderColor': '#1e293b',
    'primaryTextColor': '#0f172a',
    'lineColor': '#334155',
    'fontFamily': 'arial',
    'fontSize': '13px'
  }
}}%%
erDiagram
    STAFF {
        int id PK "AUTO_INCREMENT"
        string name "VARCHAR(100)"
        string username "VARCHAR(50) UNIQUE"
        string email "VARCHAR(100) UNIQUE"
        string password_hash "VARCHAR(255)"
        enum role "'admin', 'employee'"
        enum status "'active', 'inactive'"
        datetime created_at
    }

    CATEGORIES {
        int id PK "AUTO_INCREMENT"
        string name "VARCHAR(100) UNIQUE"
        string icon "VARCHAR(50)"
        text description
        enum status "'active', 'inactive'"
        datetime created_at
    }

    PRODUCTS {
        int id PK "AUTO_INCREMENT"
        int category_id FK "REFERENCES categories(id)"
        string name "VARCHAR(150)"
        text description
        decimal price "DECIMAL(10,2)"
        int stock_quantity "DEFAULT 0"
        string aisle_number "VARCHAR(20)"
        string section_name "VARCHAR(50)"
        string shelf_number "VARCHAR(50)"
        string image "VARCHAR(255)"
        datetime created_at
    }

    CART {
        int id PK "AUTO_INCREMENT"
        string session_id "VARCHAR(128)"
        int product_id FK "REFERENCES products(id)"
        int quantity "DEFAULT 1"
        datetime updated_at
    }

    BILLS {
        int id PK "AUTO_INCREMENT"
        string invoice_number "VARCHAR(50) UNIQUE"
        string customer_name "VARCHAR(100)"
        string customer_phone "VARCHAR(20)"
        string customer_email "VARCHAR(100)"
        decimal total_amount "DECIMAL(10,2)"
        int item_count "DEFAULT 0"
        datetime created_at
    }

    BILL_ITEMS {
        int id PK "AUTO_INCREMENT"
        int bill_id FK "REFERENCES bills(id)"
        int product_id FK "REFERENCES products(id)"
        string product_name "VARCHAR(150)"
        decimal unit_price "DECIMAL(10,2)"
        int quantity
        decimal subtotal "DECIMAL(10,2)"
    }

    STOCK_LOGS {
        int id PK "AUTO_INCREMENT"
        int product_id FK "REFERENCES products(id)"
        int staff_id FK "REFERENCES staff(id)"
        string field_changed "VARCHAR(50)"
        string old_value "VARCHAR(255)"
        string new_value "VARCHAR(255)"
        datetime created_at
    }

    CATEGORIES ||--o{ PRODUCTS : "contains (1:N)"
    PRODUCTS ||--o{ CART : "added_to (1:N)"
    PRODUCTS ||--o{ BILL_ITEMS : "purchased_in (1:N)"
    BILLS ||--1{ BILL_ITEMS : "has_lines (1:N)"
    PRODUCTS ||--o{ STOCK_LOGS : "audited_in (1:N)"
    STAFF ||--o{ STOCK_LOGS : "modified_by (1:N)"
```

---

## 3. Data Flow Diagram - Level 0 (Context Diagram)

```mermaid
%%{init: {
  'theme': 'base',
  'themeVariables': {
    'background': '#ffffff',
    'mainBkg': '#ffffff',
    'primaryColor': '#eff6ff',
    'primaryBorderColor': '#2563eb',
    'primaryTextColor': '#1e293b',
    'lineColor': '#475569',
    'fontFamily': 'arial',
    'fontSize': '14px'
  }
}}%%
graph TD
    subgraph ExternalEntities ["External Entities"]
        CUST["👤 Customer<br/>(Shopper / Guest)"]
        EMP["🧑‍💼 Floor Employee<br/>(Store Staff)"]
        ADM["👑 Administrator<br/>(Store Manager)"]
    end

    SYS(("0.0<br/>Grocery Finder &<br/>Supermarket Navigation System"))
    style SYS fill:#dbeafe,stroke:#1d4ed8,stroke-width:3px,color:#1e3a8a

    %% Customer Flow
    CUST -->|"Product Search, Category Filter,<br/>Cart Selection, Checkout Info"| SYS
    SYS -->|"Product Catalog, Aisle/Shelf Location Map,<br/>Live Cart Updates, Printable Invoice (GF-2026-XXXX)"| CUST

    %% Employee Flow
    EMP -->|"Employee Login Credentials,<br/>Stock Quantity Updates, Aisle Location Changes"| SYS
    SYS -->|"Restock Warning Dashboard,<br/>Stock Log Confirmation, Sales Ledger View"| EMP

    %% Admin Flow
    ADM -->|"Admin Login Credentials, Product CRUD,<br/>Category CRUD, Employee Account CRUD"| SYS
    SYS -->|"Revenue Reports, Master Sales Ledger,<br/>Complete Stock Audit Trail"| ADM
```

---

## 4. Data Flow Diagram - Level 1 (Decomposition Diagram)

```mermaid
%%{init: {
  'theme': 'base',
  'themeVariables': {
    'background': '#ffffff',
    'mainBkg': '#ffffff',
    'primaryColor': '#ffffff',
    'primaryBorderColor': '#3b82f6',
    'primaryTextColor': '#0f172a',
    'lineColor': '#64748b',
    'fontFamily': 'arial',
    'fontSize': '13px'
  }
}}%%
graph TB
    %% External Entities
    subgraph Entities ["External Entities"]
        CUST["👤 Customer"]
        EMP["🧑‍💼 Employee"]
        ADM["👑 Admin"]
    end

    %% Data Stores
    subgraph Stores ["Data Stores"]
        style Stores fill:#ffffff,stroke:#64748b,stroke-width:1px
        D1[("D1: staff")]
        D2[("D2: categories")]
        D3[("D3: products")]
        D4[("D4: cart")]
        D5[("D5: bills & bill_items")]
        D6[("D6: stock_logs")]
    end

    %% Processes
    P1(("1.0<br/>User Auth &<br/>Role Guards"))
    P2(("2.0<br/>Product Search &<br/>Location Guide"))
    P3(("3.0<br/>Session Cart &<br/>Stock Check"))
    P4(("4.0<br/>Atomic Checkout &<br/>Bill Generation"))
    P5(("5.0<br/>Inventory &<br/>Location Manager"))
    P6(("6.0<br/>Admin Management &<br/>Reporting"))

    style P1 fill:#e0f2fe,stroke:#0284c7,stroke-width:2px
    style P2 fill:#e0e7ff,stroke:#4338ca,stroke-width:2px
    style P3 fill:#fef3c7,stroke:#d97706,stroke-width:2px
    style P4 fill:#dcfce7,stroke:#15803d,stroke-width:2px
    style P5 fill:#ffedd5,stroke:#c2410c,stroke-width:2px
    style P6 fill:#f3e8ff,stroke:#7e22ce,stroke-width:2px

    %% Process 1.0 Connections
    EMP -->|"Login Credentials"| P1
    ADM -->|"Login Credentials"| P1
    P1 -->|"Query Credentials & Role"| D1
    D1 -->|"Auth Status & Staff Info"| P1
    P1 -->|"Session & Token Granted"| EMP
    P1 -->|"Session & Token Granted"| ADM

    %% Process 2.0 Connections
    CUST -->|"Keyword, Category Filter"| P2
    P2 -->|"Fetch Categories & Active Status"| D2
    D2 -->|"Category Details"| P2
    P2 -->|"Fetch Products & Aisle/Shelf Loc"| D3
    D3 -->|"Product & Location Data"| P2
    P2 -->|"Display Catalog & Floor Map"| CUST

    %% Process 3.0 Connections
    CUST -->|"Add to Cart / Change Qty"| P3
    P3 -->|"Verify Stock Quantity"| D3
    D3 -->|"Available Stock Count"| P3
    P3 -->|"Store / Update Cart Items"| D4
    D4 -->|"Cart State & Totals"| P3
    P3 -->|"Render Session Cart"| CUST

    %% Process 4.0 Connections
    CUST -->|"Submit Order (Name, Phone, Email)"| P4
    P4 -->|"Fetch Active Session Items"| D4
    D4 -->|"Cart Product List"| P4
    P4 -->|"Atomic Lock (FOR UPDATE) & Decrement Stock"| D3
    P4 -->|"Insert Header & Itemized Lines"| D5
    P4 -->|"Clear Session Cart"| D4
    P4 -->|"Generate Invoice (GF-2026-XXXX)"| CUST

    %% Process 5.0 Connections
    EMP -->|"Update Quantity / Aisle Location"| P5
    P5 -->|"Update Stock & Location Data"| D3
    P5 -->|"Log Change (Old/New Value, Staff ID)"| D6
    P5 -->|"Stock Logs Audit Records"| EMP

    %% Process 6.0 Connections
    ADM -->|"Manage Categories, Products, Staff Accounts"| P6
    P6 -->|"CRUD Operations"| D1
    P6 -->|"CRUD Operations & Dependency Guard"| D2
    P6 -->|"CRUD Operations & Stock Audit Log"| D3
    P6 -->|"Read Sales Ledger & Revenue Analytics"| D5
    P6 -->|"Read Audit History"| D6
    P6 -->|"Dashboard Metrics & Analytics"| ADM
```
