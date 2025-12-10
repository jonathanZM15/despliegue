# 💘 TAMATS - Backend API

<div align="center">

![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![API](https://img.shields.io/badge/API-RESTful-009688?style=for-the-badge&logo=fastapi&logoColor=white)

### *La API que conecta corazones* 💕

</div>

---

## 👥 Equipo de Desarrollo

<table>
  <tr>
    <td align="center">
      <img src="https://github.com/YenderMejia.png" width="100px;" alt="Yender Mejia"/><br />
      <sub><b>Yender David Mejía Parraga</b></sub><br />
      <a href="https://github.com/YenderMejia">@YenderMejia</a>
    </td>
    <td align="center">
      <img src="https://github.com/jonathanZM15.png" width="100px;" alt="Jonathan"/><br />
      <sub><b>Jonathan Leonardo Zamora</b></sub><br />
      <a href="https://github.com/jonathanZM15">@jonathanZM15</a>
    </td>
    <td align="center">
      <img src="https://github.com/ArielJCC.png" width="100px;" alt="Ariel"/><br />
      <sub><b>Ariel Joel Choez Cedeño</b></sub><br />
      <a href="https://github.com/ArielJCC">@ArielJCC</a>
    </td>
    <td align="center">
      <img src="https://github.com/kellycevallos15.png" width="100px;" alt="Kelly"/><br />
      <sub><b>Kelly Juleidy Cevallos Macías</b></sub><br />
      <a href="https://github.com/kellycevallos15">@kellycevallos15</a>
    </td>
  </tr>
</table>

---

## 📝 Descripción

**TAMATS** es una aplicación de citas moderna que conecta personas a través de un sistema de matching inteligente. Este repositorio contiene el backend desarrollado en Laravel, proporcionando una API RESTful robusta y segura para gestionar usuarios, matches, chats y notificaciones en tiempo real.

---

## ✨ Características Principales

### 🔐 Autenticación y Seguridad
- **Registro de usuarios** con validación de datos
- **Inicio de sesión** con Laravel Sanctum
- **Recuperación de contraseña** vía email
- **Tokens de autenticación** seguros
- **Validación de email** para activación de cuenta

### 👤 Gestión de Perfiles
- **Creación y edición** de perfiles personalizados
- **Carga de fotos** con validación y optimización
- **Información personal** (bio, intereses, edad, ubicación)
- **Preferencias de búsqueda** configurables

### 💖 Sistema de Matching
- **Algoritmo de sugerencias** basado en preferencias
- **Swipe funcionalidad** (Like, Nope, Super Like)
- **Match bidireccional** para habilitar el chat
- **Historial de interacciones**

### 💬 Sistema de Chat
- **Mensajería en tiempo real** entre matches
- **Notificaciones push** de nuevos mensajes
- **Estado de lectura** de mensajes
- **Historial de conversaciones**

### 🔔 Notificaciones
- **Notificaciones de nuevo match**
- **Alertas de mensajes nuevos**
- **Notificaciones personalizables**
- **Push notifications** para móvil

### 📊 Sistema de Anuncios
- **Gestión de ads** para monetización
- **Visualización controlada** de publicidad
- **Seguimiento de impresiones**

---

## 🛠️ Tecnologías Utilizadas

| Tecnología | Propósito |
|------------|-----------|
| **Laravel 11** | Framework PHP principal |
| **Sanctum** | Autenticación API |
| **MySQL** | Base de datos relacional |
| **Redis** | Cache y sesiones |
| **Pusher/Laravel Echo** | WebSockets para chat en tiempo real |
| **Queue Jobs** | Procesamiento asíncrono |
| **Storage** | Gestión de archivos y fotos |
| **Mail** | Envío de correos (recuperación, verificación) |

---

## 📦 Instalación

### Prerrequisitos
- PHP >= 8.2
- Composer
- MySQL >= 8.0
- Node.js >= 18 (para compilar assets)
- Redis (opcional, para cache)

### Pasos de Instalación

1. **Clonar el repositorio**
```bash
git clone https://github.com/jonathanZM15/TAMATS-BACK.git
cd TAMATS-BACK
```

2. **Instalar dependencias**
```bash
composer install
npm install
```

3. **Configurar variables de entorno**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Configurar base de datos** en `.env`
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tamats_db
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña
```

5. **Ejecutar migraciones**
```bash
php artisan migrate --seed
```

6. **Crear storage link**
```bash
php artisan storage:link
```

7. **Iniciar servidor**
```bash
php artisan serve
```

La API estará disponible en `http://localhost:8000`

---

## 🔌 Endpoints Principales

### Autenticación
```
POST   /api/register          - Registro de usuario
POST   /api/login             - Inicio de sesión
POST   /api/logout            - Cerrar sesión
POST   /api/forgot-password   - Solicitar recuperación
POST   /api/reset-password    - Restablecer contraseña
POST   /api/verify-email      - Verificar email
```

### Perfiles
```
GET    /api/profile           - Obtener perfil propio
PUT    /api/profile           - Actualizar perfil
POST   /api/profile/photos    - Subir fotos
DELETE /api/profile/photos/{id} - Eliminar foto
```

### Explorador (Discovery)
```
GET    /api/discover          - Obtener usuarios sugeridos
POST   /api/swipe             - Registrar acción (like/nope)
GET    /api/matches           - Obtener lista de matches
```

### Chat
```
GET    /api/chats             - Listar conversaciones
GET    /api/chats/{id}        - Obtener mensajes de un chat
POST   /api/chats/{id}/messages - Enviar mensaje
PUT    /api/chats/{id}/read   - Marcar como leído
```

### Notificaciones
```
GET    /api/notifications     - Obtener notificaciones
PUT    /api/notifications/{id}/read - Marcar como leída
DELETE /api/notifications/{id} - Eliminar notificación
```

---

## 📁 Estructura del Proyecto

```
laravel-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/    # Controladores de la API
│   │   ├── Middleware/     # Middleware personalizado
│   │   └── Requests/       # Form requests y validaciones
│   ├── Models/             # Modelos Eloquent
│   ├── Services/           # Lógica de negocio
│   └── Events/             # Eventos del sistema
├── database/
│   ├── migrations/         # Migraciones de BD
│   ├── seeders/           # Seeders de datos
│   └── factories/         # Factories para testing
├── routes/
│   ├── api.php            # Rutas de la API
│   └── web.php            # Rutas web
├── config/                # Archivos de configuración
├── storage/               # Almacenamiento de archivos
└── tests/                 # Tests unitarios e integración
```

---

## 🧪 Testing

```bash
# Ejecutar todos los tests
php artisan test

# Ejecutar tests con coverage
php artisan test --coverage

# Ejecutar tests específicos
php artisan test --filter AuthTest
```

---

## 🚀 Despliegue

### Variables de Entorno de Producción
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio.com

# Configurar servicios externos
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=

# Email
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
```

### Comandos de Optimización
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

---

## 🤝 Contribución

Las contribuciones son bienvenidas. Por favor:

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

---

## 📄 Licencia

Este proyecto es privado y está desarrollado para fines académicos/comerciales.

---

## 📞 Contacto

Para consultas y soporte, contactar al equipo de desarrollo a través de GitHub.

---

<div align="center">

### Hecho con ❤️ por el equipo TAMATS

**[Backend](https://github.com/jonathanZM15/TAMATS-BACK)** • **[Frontend](https://github.com/jonathanZM15/TAMATS-FRONT)**

</div>
