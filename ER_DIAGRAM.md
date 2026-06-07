# TradeBase ER Diagram

```mermaid
erDiagram
    REGISTRATION ||--o{ TRANSACTIONS : "makes"
    REGISTRATION ||--o{ USER_HOLDINGS : "owns"
    TRANSACTIONS ||--o| PAYMENT_DETAILS : "paid by card"
    TRANSACTIONS ||--o| BANK_DETAILS : "paid by bank transfer"

    REGISTRATION {
        INT id PK
        VARCHAR firstName
        VARCHAR lastName
        VARCHAR email UK
        VARCHAR number
        VARCHAR password
        CHAR gender
        TIMESTAMP created_at
    }

    TRANSACTIONS {
        INT id PK
        VARCHAR user_email FK
        ENUM transaction_type
        ENUM item_type
        VARCHAR item_symbol
        DECIMAL quantity
        DECIMAL price_per_unit
        DECIMAL total_amount
        TIMESTAMP transaction_date
        ENUM status
    }

    USER_HOLDINGS {
        INT id PK
        VARCHAR user_email FK
        ENUM item_type
        VARCHAR item_symbol
        DECIMAL quantity
        DECIMAL purchase_price
        UNIQUE user_email_item_type_item_symbol
    }

    PAYMENT_DETAILS {
        INT id PK
        INT transaction_id FK
        ENUM payment_method
        VARCHAR card_number
        VARCHAR expiry_date
        VARCHAR cvv
        ENUM status
    }

    BANK_DETAILS {
        INT id PK
        INT transaction_id FK
        VARCHAR bank_name
        VARCHAR account_number
        VARCHAR ifsc_code
        VARCHAR account_holder_name
        ENUM status
    }
```

## Relationships

- One registered user can make many transactions.
- One registered user can have many portfolio holdings.
- One transaction can have zero or one card/payment detail record.
- One transaction can have zero or one bank-transfer detail record.
- Deleting a user cascades to their transactions and holdings.
- Deleting a transaction cascades to its payment and bank detail records.

