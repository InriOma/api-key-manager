# API Key Manager - Fintech Platform

Prueba técnica para Backend PHP Senior. Sistema de gestión de API Keys robusto, seguro y escalable.

## 🚀 Arquitectura

El proyecto sigue una arquitectura en capas (Layered Architecture) con principios de Clean Architecture ligera:

- **HTTP Layer**: Controllers y Middleware (utilizando `nikic/fast-route`).
- **Application Layer**: Services (`ApiKeyService`, `AuditService`) que contienen la lógica de negocio.
- **Domain Layer**: Models (`Eloquent`), Enums y DTOs.
- **Infrastructure Layer**: Repositories, Database (MySQL) y Cache (Redis).

## 🛠 Stack Tecnológico

- **PHP 8.2+** (Typed properties, readonly classes, enums, constructor property promotion).
- **MySQL 8.0** para persistencia.
- **Redis** para Rate Limiting.
- **Composer** para gestión de dependencias.
- **Docker & Docker Compose** para el entorno de desarrollo.

## 📦 Instalación y Uso

### 1. Levantar el entorno
```bash
docker compose up -d
```

### 2. Ejecutar migraciones y seeders
```bash
docker exec -it api-key-manager-app php bin/migrate.php
docker exec -it api-key-manager-app php bin/seed.php
```

### 3. Ejecutar tests
```bash
docker exec -it api-key-manager-app ./vendor/bin/phpunit
```

## 🔐 Seguridad

- **Hasing de API Keys**: Las claves nunca se guardan en texto plano. Se utiliza `HMAC SHA256` con una `APP_KEY` secreta.
- **Visibilidad única**: La API Key en texto plano solo se devuelve una vez al momento de la creación/rotación.
- **JWT**: Autenticación administrativa protegida por tokens JWT.
- **Rate Limiting**: El endpoint de validación está protegido por un límite de 100 peticiones por minuto por API Key utilizando Redis.
- **Audit Log**: Todas las acciones sensibles (creación, revocación, rotación, fallos) quedan registradas en la tabla `audit_logs`.

## 🛣 Endpoints Principales

### Panel de Administración (Dashboard)
El sistema incluye una interfaz gráfica moderna para gestionar el ecosistema sin necesidad de herramientas externas:
- **Acceso:** Abrir `http://localhost:8080/index.html` en el navegador.
- **Login:** Se requiere autenticación (Usuario: `admin` / Contraseña: `admin123`).
- **Funcionalidades:** Listado de comercios, estadísticas en tiempo real, creación de merchants y gestión completa de API Keys (generar, rotar, revocar).

### Documentación
- `GET /api/docs` -> Documentación interactiva con Swagger UI.
- `GET /api/docs/json` -> Especificación OpenAPI en formato YAML.

### Auth
- `POST /api/admin/login` -> Login administrativo para obtener JWT.

### Merchants (Requiere JWT)
- `POST /api/merchants` -> Crear merchant.
- `GET /api/merchants` -> Listar merchants (paginado).
- `GET /api/merchants/{id}` -> Detalle de merchant.

### API Keys (Requiere JWT)
- `POST /api/merchants/{id}/keys` -> Generar nueva API Key.
- `GET /api/merchants/{id}/keys` -> Listar claves de un merchant.
- `GET /api/keys/{id}` -> Detalle de clave.
- `POST /api/keys/{id}/revoke` -> Revocar clave.
- `POST /api/keys/{id}/rotate` -> Rotar clave (revoca la actual y genera una nueva).

### Public
- `POST /api/keys/validate` -> Validar una API Key (Rate limited).

## 📝 Decisiones Técnicas

1. **Framework-agnostic**: Se seleccionaron librerías específicas (`php-di`, `fast-route`, `illuminate/database`) para evitar el overhead de un framework completo y demostrar capacidad de integración.
2. **Repository Pattern**: Abstracción de la capa de datos para facilitar el testing y posibles cambios de persistencia.
3. **Strict Typing**: Uso de `declare(strict_types=1)` y tipado fuerte para minimizar errores en tiempo de ejecución.
4. **UUIDs**: Uso de RAMSEY UUID para identificadores públicos, mejorando la seguridad y escalabilidad.

## 🧪 Mejoras Futuras

- Implementar un sistema de "Scopes" para las API Keys.
- Mejorar la cobertura de tests de integración con una base de datos de pruebas dedicada.
- Implementar Swagger/OpenAPI para documentación automática.
- Añadir un Service Discovery o sistema de eventos para desacoplar el Audit Log.
