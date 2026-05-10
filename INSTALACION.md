# 🚀 Guía de Instalación Rápida - ProspeAgricola

## Paso 1: Configurar MySQL (2 minutos)

### Opción A: Usando phpMyAdmin (recomendado)
1. Abre http://localhost/phpmyadmin
2. Clic en "Nueva" → Crear base de datos: `prospeagricola`
3. Selecciona la base de datos → pestaña "Importar"
4. Selecciona el archivo `database.sql`
5. Clic en "Continuar"

### Opción B: Usando línea de comandos
```bash
# Entrar a MySQL
mysql -u root -p

# Dentro de MySQL:
CREATE DATABASE prospeagricola CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prospeagricola;
SOURCE C:/Users/LeinerSuarez/Desktop/Proyectos/Portafolio/ProspeAgricola/database.sql;
EXIT;
```

## Paso 2: Configurar el Proyecto (1 minuto)

1. Copia el archivo de configuración:
```bash
copy .env.example .env
```

2. Edita el archivo `.env` con tus credenciales:
```env
DB_HOST=localhost
DB_NAME=prospeagricola
DB_USER=root
DB_PASS=          # Deja vacío si no tienes password

APP_URL=http://localhost/ProspeAgricola
```

## Paso 3: Probar el Sistema

Abre tu navegador y visita:
```
http://localhost/ProspeAgricola/
```

## 🔑 Credenciales de Prueba

### Administrador:
- **Email:** `admin@prospeagricola.com`
- **Password:** `admin123`

### Crear usuario agricultor:
1. Ve a http://localhost/ProspeAgricola/registro.php
2. Completa el formulario
3. Inicia sesión con el nuevo usuario

## ⚠️ Solución de Problemas Comunes

### Error: "Error de conexión a la base de datos"
- Verifica que MySQL esté corriendo
- Revisa que el nombre de la BD sea exactamente `prospeagricola`
- Verifica usuario y password en `.env`

### Error: "Acceso denegado"
- Asegúrate de que la carpeta tenga permisos de lectura
- En Windows: clic derecho → Propiedades → Desbloquear si es necesario

### Error 404 (Página no encontrada)
- Verifica que estás en la carpeta correcta
- Asegúrate de que Apache/Nginx esté corriendo
- Prueba con: http://localhost/ProspeAgricola/index.php

## 🧪 Test de Funcionamiento

Una vez instalado, prueba estas funcionalidades:

1. ✅ Login como administrador
2. ✅ Ver dashboard con estadísticas
3. ✅ Registrar un nuevo agricultor
4. ✅ Agregar un insumo al inventario
5. ✅ Crear una tarea
6. ✅ Ver alertas automáticas

## 📁 Ubicación de Archivos Importantes

```
ProspeAgricola/
├── index.php          → Página principal (Dashboard)
├── login.php          → Iniciar sesión
├── registro.php       → Crear cuenta
├── inventario.php     → Gestión de inventario
├── tareas.php         → Gestión de tareas
├── admin.php          → Panel de administración
├── perfil.php         → Perfil de usuario
├── database.sql       → Estructura de BD
├── .env              → Configuración local
└── readme.md         → Documentación completa
```

## 🆘 Soporte

Si tienes problemas:
1. Revisa que todos los archivos estén en la carpeta
2. Verifica que `init.php` exista
3. Comprueba que los archivos de `core/` y `models/` estén presentes
4. Revisa los logs de error de Apache/PHP

---

**¡Listo!** El sistema debería funcionar perfectamente. 🎉
