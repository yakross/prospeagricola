# 🌾 ProspeAgricola - Sistema de Control de Inventario Agrícola

Sistema inteligente de gestión de inventario agrícola con alertas automáticas, control de insumos y gestión de tareas.

## ✨ Características

- 📦 **Control de Inventario**: Gestión completa de insumos agrícolas
- ⚠️ **Alertas Automáticas**: Notificaciones de vencimiento, stock bajo y productos agotados
- 💡 **Recomendaciones**: Guías profesionales sobre uso de insumos
- 📋 **Gestión de Tareas**: Organización de actividades agrícolas
- 👥 **Multi-Usuario**: Roles de Administrador y Agricultor
- 📊 **Dashboard**: Estadísticas y métricas en tiempo real

## 🛠️ Requisitos

- PHP 8.0 o superior
- MySQL 5.7 o superior
- Extensiones PHP: PDO, PDO_MySQL
- Servidor web (Apache/Nginx)

## 📦 Instalación

### 1. Clonar/Descargar el proyecto

```bash
cd ProspeAgricola
```

### 2. Configurar la base de datos

Importar el archivo SQL de estructura de base de datos:

```bash
mysql -u root -p prospeagricola < database.sql
```

### 3. Configurar variables de entorno

Copiar el archivo de ejemplo y configurar:

```bash
cp .env.example .env
```

Editar `.env` con tus credenciales:

```env
DB_HOST=localhost
DB_NAME=prospeagricola
DB_USER=root
DB_PASS=tu_password

SMTP_HOST=smtp.gmail.com
SMTP_USER=tu-email@gmail.com
SMTP_PASS=tu-app-password

APP_URL=http://localhost/prospeagricola
```

### 4. Permisos (Linux/Mac)

```bash
chmod 755 -R .
chmod 777 -R uploads/  # Si existe directorio de uploads
```

## 🏗️ Arquitectura del Proyecto

```
ProspeAgricola/
├── config/                 # Configuración
│   ├── App.php            # Configuración central
│   └── email.php          # Configuración email
├── core/                   # Núcleo del sistema
│   ├── Auth.php           # Autenticación
│   ├── Database.php       # Conexión PDO
│   ├── Security.php       # Seguridad (CSRF, XSS)
│   ├── Alertas.php        # Alertas automáticas
│   └── Helper.php         # Funciones utilitarias
├── models/                 # Modelos de datos
│   ├── User.php
│   ├── Insumo.php
│   ├── Tarea.php
│   ├── Categoria.php
│   └── Recomendacion.php
├── views/                  # Vistas
│   ├── layout/
│   │   ├── header.php
│   │   └── footer.php
│   └── partials/
│       ├── stats-card.php
│       └── badge.php
├── styles/                 # CSS
│   ├── styles.css
│   └── styles-new.css     # CSS moderno
├── .env                   # Variables de entorno
├── .env.example           # Ejemplo de configuración
├── init.php              # Inicialización
├── index.php             # Dashboard
├── login.php             # Login
├── registro.php          # Registro
├── logout.php            # Logout
├── inventario.php        # Inventario
├── tareas.php            # Tareas
├── admin.php             # Panel Admin
├── perfil.php            # Perfil de usuario
├── recomendaciones.php   # Recomendaciones
└── readme.md             # Este archivo
```

## 🔒 Seguridad Implementada

- ✅ **CSRF Tokens**: Protección contra Cross-Site Request Forgery
- ✅ **Prepared Statements**: Prevención de SQL Injection
- ✅ **XSS Protection**: Escapado de output con `htmlspecialchars()`
- ✅ **Password Hashing**: Argon2id para contraseñas seguras
- ✅ **Session Security**: Cookies seguras, regeneración de IDs
- ✅ **Rate Limiting**: Protección contra fuerza bruta
- ✅ **Security Headers**: X-Frame-Options, CSP, etc.

## 🎨 Estilos CSS

El sistema incluye dos hojas de estilos:

- **styles.css**: Estilos originales
- **styles-new.css**: Estilos modernos con CSS Variables, grid y flexbox

Para usar los estilos nuevos, cambiar en los archivos PHP:
```html
<link rel="stylesheet" href="styles/styles-new.css">
```

## 👨‍💼 Usuario Administrador por Defecto

```
Email: admin@prospeagricola.com
Password: admin123
```

> ⚠️ **Importante**: Cambiar la contraseña del administrador después del primer login.

## 🗄️ Estructura de Base de Datos

### Tablas Principales

- **usuarios**: Usuarios del sistema (administradores y agricultores)
- **perfiles_agricultor**: Información adicional de agricultores
- **categorias_insumos**: Categorías de insumos
- **insumos**: Inventario de insumos
- **movimientos_inventario**: Historial de entradas y salidas
- **tareas**: Tareas y alertas
- **recomendaciones**: Guías de uso de insumos

## 🚀 API Interna

Los modelos proporcionan métodos para operaciones CRUD:

```php
// Usuarios
User::findById($id);
User::findByEmail($email);
User::getAll(['rol' => 'agricultor']);
User::register($data);
User::update($id, $data);

// Insumos
Insumo::findById($id);
Insumo::getAll(['usuario_id' => $id]);
Insumo::create($data);
Insumo::update($id, $data);
Insumo::delete($id);
Insumo::procesarMovimiento($id, 'entrada', $cantidad, $motivo, $userId);

// Tareas
Tarea::findById($id);
Tarea::getAll(['estado' => 'pendiente']);
Tarea::create($data);
Tarea::cambiarEstado($id, 'completada');
```

## 📱 Responsive Design

El sistema es completamente responsive y funciona en:
- 💻 Desktop (1200px+)
- 📱 Tablet (768px - 1199px)
- 📱 Móvil (< 768px)

## 🔧 Desarrollo

### Agregar Nuevas Características

1. Crear modelo en `/models/`
2. Crear vistas en `/views/`
3. Crear archivo PHP en raíz
4. Agregar enlace en navegación

### Hooks Disponibles

```php
// init.php - Cargado en cada petición
require_once 'init.php';

// Acceso a clases principales
Auth::isLoggedIn();
Security::csrfField();
Helper::formatDate($fecha);
Database::query($sql, $params);
```

## 🐛 Debugging

Activar modo debug en `.env`:
```env
APP_DEBUG=true
```

## 📄 Licencia

Este proyecto es de código abierto. Puedes usarlo, modificarlo y distribuirlo libremente.

## 👥 Contacto

Para soporte o consultas, contactar al desarrollador.

---

<p align="center">
  <strong>ProspeAgricola</strong> - Optimizando la agricultura colombiana 🇨🇴
</p>
