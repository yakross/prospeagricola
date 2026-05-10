# 🚀 Guía Rápida - ProspeAgricola Mejorado

## ✅ Estado del Proyecto

**✨ COMPLETAMENTE FUNCIONAL ✨**

Todas las páginas principales han sido migradas a la nueva arquitectura MVC con:
- ✅ Seguridad CSRF en todos los formularios
- ✅ Prepared Statements PDO (protección SQL Injection)
- ✅ XSS Protection con `Security::e()`
- ✅ Arquitectura MVC limpia
- ✅ CSS moderno con variables
- ✅ Diseño responsive

---

## 🏁 Pasos para Probar (3 minutos)

### 1. Crear Base de Datos (1 minuto)

**Opción A - phpMyAdmin:**
1. Abre http://localhost/phpmyadmin
2. Clic en "SQL" pestaña
3. Copia y pega el contenido de `database.sql`
4. Clic en "Continuar"

**Opción B - Línea de comandos:**
```bash
mysql -u root -p
# Luego dentro de MySQL:
CREATE DATABASE prospeagricola CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prospeagricola;
SOURCE C:/Users/LeinerSuarez/Desktop/Proyectos/Portafolio/ProspeAgricola/database.sql;
EXIT;
```

### 2. Configurar (30 segundos)

```bash
# Copiar archivo de configuración
copy .env.example .env
```

Edita `.env` con tu configuración:
```env
DB_HOST=localhost
DB_NAME=prospeagricola
DB_USER=root
DB_PASS=          # Si no tienes password, déjalo vacío
APP_URL=http://localhost/ProspeAgricola
```

### 3. Probar (1 minuto)

Abre tu navegador y visita:
```
http://localhost/ProspeAgricola/
```

---

## 🔑 Credenciales de Prueba

### Administrador
- **Email:** `admin@prospeagricola.com`
- **Password:** `admin123`

### Crear Agricultor
1. Ve a http://localhost/ProspeAgricola/registro.php
2. Completa el formulario
3. Inicia sesión con el nuevo usuario

---

## 📋 Checklist de Funcionalidades

### ✅ Páginas Públicas
- [x] `index.php` - Dashboard con estadísticas
- [x] `login.php` - Login con CSRF
- [x] `registro.php` - Registro de agricultores

### ✅ Páginas de Usuario
- [x] `inventario.php` - Gestión de insumos
  - Agregar insumos
  - Registrar movimientos (entrada/salida)
  - Ver stock y alertas
  - Eliminar insumos (admin)
- [x] `tareas.php` - Gestión de tareas
  - Crear tareas manuales
  - Cambiar estados
  - Alertas automáticas
- [x] `perfil.php` - Perfil de usuario
  - Editar información personal
  - Perfil de agricultor
  - Cambiar contraseña
- [x] `recomendaciones.php` - Guías de insumos
  - Buscar recomendaciones
  - Filtrar por categoría
  - Agregar recomendaciones (admin)

### ✅ Panel Admin
- [x] `admin.php` - Panel de administración
  - Ver estadísticas del sistema
  - Gestión de usuarios
  - Cambiar roles
  - Ver insumos críticos
  - Movimientos recientes

---

## 🧪 Flujo de Prueba Recomendado

1. **Login como Admin**
   - Ve a login.php
   - Usa admin@prospeagricola.com / admin123
   - Verifica que ves el panel de admin

2. **Crear un Agricultor**
   - Cierra sesión
   - Ve a registro.php
   - Crea una cuenta de agricultor
   - Inicia sesión con el agricultor

3. **Agregar Insumo**
   - Ve a inventario.php
   - Completa el formulario
   - Verifica que aparece en la tabla

4. **Crear Tarea**
   - Ve a tareas.php
   - Crea una tarea manual
   - Cambia el estado a "Completada"

5. **Ver Recomendaciones**
   - Ve a recomendaciones.php
   - Busca una recomendación
   - Filtra por categoría

6. **Editar Perfil**
   - Ve a perfil.php
   - Actualiza tu información
   - Cambia la contraseña

---

## 🛠️ Solución de Problemas

### Error "Error de conexión a la base de datos"
```
1. Verifica que MySQL esté corriendo (XAMPP/WAMP/MAMP)
2. Revisa que la base de datos "prospeagricola" exista
3. Verifica usuario y contraseña en .env
4. Asegúrate de haber importado database.sql
```

### Error "Token CSRF inválido"
```
1. Recarga la página (F5)
2. Limpia las cookies del sitio
3. Intenta de nuevo
```

### Página en blanco
```
1. Activa display_errors en php.ini
2. O revisa los logs de Apache/PHP
3. Verifica que todos los archivos de core/ existan
```

### CSS no se aplica
```
1. Verifica que styles/styles.css exista
2. Presiona Ctrl+F5 para limpiar caché
3. Revisa la consola del navegador (F12)
```

---

## 📁 Estructura de Archivos Importantes

```
ProspeAgricola/
├── index.php              → Dashboard principal
├── login.php              → Iniciar sesión
├── registro.php           → Crear cuenta
├── logout.php             → Cerrar sesión
├── inventario.php         → Gestión de insumos ⭐
├── tareas.php             → Gestión de tareas ⭐
├── admin.php              → Panel admin ⭐
├── perfil.php             → Perfil usuario ⭐
├── recomendaciones.php    → Guías de uso ⭐
├── init.php               → Bootstrap (requerido)
├── database.sql           → Estructura BD
├── .env                   → Configuración
├── core/                  → Clases principales
│   ├── Auth.php          → Login/logout
│   ├── Database.php      → Conexión PDO
│   ├── Security.php      → CSRF/XSS
│   ├── Alertas.php       → Alertas auto
│   └── Helper.php        → Utilidades
├── models/                → Modelos MVC
│   ├── User.php
│   ├── Insumo.php
│   ├── Tarea.php
│   ├── Categoria.php
│   └── Recomendacion.php
└── styles/
    └── styles.css         → Estilos modernos
```

---

## 🎯 Características Destacadas

### 🛡️ Seguridad
- ✅ CSRF tokens en TODOS los formularios
- ✅ Prepared statements PDO
- ✅ XSS protection con `Security::e()`
- ✅ Password hashing Argon2id
- ✅ Session security (HttpOnly, Secure, SameSite)

### 🎨 Diseño
- ✅ CSS moderno con variables
- ✅ Grid y Flexbox
- ✅ Responsive (móvil, tablet, desktop)
- ✅ Animaciones suaves
- ✅ Badges de estado coloridos

### ⚡ Funcionalidad
- ✅ Alertas automáticas de vencimiento
- ✅ Alertas de stock bajo
- ✅ Alertas de agotamiento
- ✅ Movimientos de inventario
- ✅ Estadísticas en tiempo real

---

## 🎉 ¡Listo para Usar!

El sistema está completamente funcional y listo para:
- ✅ Usar en producción (con ajustes menores)
- ✅ Extender con nuevas características
- ✅ Agregar más módulos
- ✅ Integrar con APIs externas

---

<p align="center">
  <strong>ProspeAgricola 2.0</strong> - Moderno, Seguro y Escalable 🚀
</p>
