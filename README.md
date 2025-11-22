# LibraryOS API

A Symfony 6.1 + API Platform 3.2 project for managing a library and e-commerce system.

## 🚀 Getting Started

### Prerequisites
- **Docker** and **Docker Compose** installed on your machine.

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd symfony-ApiPlatform
   ```

2. **Start the project**
   The project uses Docker for all services (PHP, Nginx, PostgreSQL).
   ```bash
   docker compose up -d
   ```

3. **Install Dependencies**
   ```bash
   docker compose exec app composer install
   ```
   
   For the Frontend:
   ```bash
   cd pwa
   npm install
   npm run dev
   ```

4. **Setup Database & Fixtures**
   Create the database schema and load sample data:
   ```bash
   # Create schema
   docker compose exec app php bin/console doctrine:schema:update --force
   
   # Load fixtures (Users, Books, Orders, etc.)
   docker compose exec app php bin/console doctrine:fixtures:load -n
   ```

## 🔌 Access Points

| Service | URL | Description |
|---------|-----|-------------|
| **Frontend** | [http://localhost:8085/home](http://localhost:8085/home) | React Dashboard |
| **API Platform** | [http://localhost:8085/api](http://localhost:8085/api) | Main API Entrypoint & Swagger UI |
| **Adminer** | [http://localhost:8082](http://localhost:8082) | Database Management Interface |

## 🧪 Running Tests

The project includes Unit tests for Entities.

```bash
docker compose exec app php bin/phpunit
```

## 🛠 Tech Stack
- **Framework**: Symfony 6.1
- **API**: API Platform 3.2
- **Frontend**: React + Vite
- **Database**: PostgreSQL
- **Server**: Nginx
