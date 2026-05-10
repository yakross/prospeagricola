# ACTIVIDAD DE CONSTRUCCIÓN APLICADA
## Administración de Bases de Datos

---

**Estudiante:** Leiner Jackson Suarez Colina  
**Curso:** Administración de Bases de Datos  
**Docente:** Sergio Alexander Mora Novoa  
**Opción elegida:** Opción 2 – Aplicación con interfaz gráfica y conexión a MySQL  
**Tema:** Sistema de Inventario de Productos (Adaptado: Inventario Agrícola)  
**Fecha de entrega:** 10/05/2026  
**Repositorio:** https://github.com/yakross/prospeagricola

---

## 1. PORTADA

**CORPORACIÓN UNIFICADA NACIONAL DE EDUCACIÓN SUPERIOR - CUN**

**Programa:** Ingeniería de Sistemas / Tecnología  
**Asignatura:** Administración de Bases de Datos  
**Actividad:** Actividad de Construcción Aplicada (ACA)  

**Proyecto:** ProspeAgricola - Sistema de Control de Inventario Agrícola  

**Presentado por:**  
Leiner Jackson Suarez Colina  

**Docente:**  
Sergio Alexander Mora Novoa  

**2026**

---

## 2. INTRODUCCIÓN

ProspeAgricola es un sistema web de gestión de inventario agrícola desarrollado en PHP con conexión a MySQL, diseñado para ayudar a agricultores colombianos a controlar sus insumos de forma eficiente. El sistema implementa una arquitectura por capas (Modelo-Vista-Controlador simplificado) con operaciones CRUD completas, interfaz gráfica responsive y buenas prácticas de programación como Prepared Statements, protección CSRF, hashing seguro de contraseñas y patrón Singleton para la conexión a base de datos.

El proyecto corresponde al **Tema 4: Sistema de Inventario de Productos**, adaptado al contexto agrícola colombiano, donde se administran insumos como fertilizantes, pesticidas, semillas y herramientas. Se eligió la **Opción 2** del proyecto, que requiere una aplicación con interfaz gráfica conectada a MySQL para realizar operaciones CRUD.

### Tecnologías utilizadas:
- **Backend:** PHP 8.0+ con PDO
- **Base de datos:** MySQL 5.7+
- **Frontend:** HTML5, CSS3 (responsive), JavaScript
- **Seguridad:** CSRF Tokens, Prepared Statements, Argon2id Password Hashing, XSS Prevention
- **Arquitectura:** MVC simplificado con patrón Singleton

---

## 3. ENLACE DEL VIDEO EXPLICATIVO

> **[PENDIENTE: Insertar aquí el enlace del video de YouTube o Drive]**
> 
> El video debe tener entre 8 y 10 minutos y debe demostrar:
> 1. Estructura de la base de datos en MySQL Workbench (tablas, relaciones PK/FK)
> 2. Código de conexión a la base de datos (`core/Database.php`)
> 3. Las 4 operaciones CRUD funcionando:
>    - **CREATE**: Agregar un nuevo insumo desde el formulario
>    - **READ**: Visualizar listado de insumos con filtros por categoría
>    - **UPDATE**: Registrar movimientos (entrada/salida) que actualizan cantidades
>    - **DELETE**: Eliminar un insumo del sistema
> 4. Interfaz gráfica navegando por la aplicación
> 5. Estructura de carpetas y arquitectura del código
> 6. Validaciones de formularios y mensajes al usuario

---

## 4. CONCLUSIONES

1. **Sobre la conexión PHP-MySQL:** Se implementó exitosamente una conexión robusta usando PDO con Prepared Statements, lo cual previene ataques de SQL Injection y garantiza la seguridad de los datos. El patrón Singleton asegura que solo exista una conexión activa a la base de datos.

2. **Sobre las operaciones CRUD:** Las cuatro operaciones fundamentales (Crear, Leer, Actualizar, Eliminar) fueron implementadas completamente para la gestión de insumos agrícolas, con validaciones tanto en el frontend como en el backend.

3. **Sobre la arquitectura:** La separación en capas (modelos, vistas, núcleo) facilita el mantenimiento del código y permite escalar la aplicación sin afectar componentes existentes.

4. **Sobre la interfaz gráfica:** Se diseñó una interfaz responsive que funciona en dispositivos de escritorio, tablets y móviles, con mensajes claros al usuario y una experiencia fluida.

5. **Sobre la seguridad:** Se implementaron múltiples capas de seguridad incluyendo protección CSRF, escapado de output contra XSS, hashing de contraseñas con Argon2id y limitación de intentos de login.

---

## 5. REFERENCIAS

Date, C. J. (2003). *An introduction to database systems* (8th ed.). Pearson Education.

Elmasri, R., & Navathe, S. B. (2016). *Fundamentals of database systems* (7th ed.). Pearson.

Gilmore, W. J. (2010). *Beginning PHP and MySQL: From novice to professional* (4th ed.). Apress.

MySQL. (2026). *MySQL 8.0 Reference Manual*. Oracle Corporation. https://dev.mysql.com/doc/refman/8.0/en/

PHP Group. (2026). *PHP Manual*. https://www.php.net/manual/es/

Silberschatz, A., Korth, H. F., & Sudarshan, S. (2019). *Database system concepts* (7th ed.). McGraw-Hill Education.

Welling, L., & Thomson, L. (2017). *PHP and MySQL web development* (5th ed.). Addison-Wesley Professional.
