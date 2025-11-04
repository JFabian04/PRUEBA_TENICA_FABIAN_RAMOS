# Sistema de Gestión de Archivos

Este sistema permite la gestión de archivos con validaciones avanzadas, incluyendo control de cuotas de almacenamiento, bloqueo de extensiones y análisis de contenido de archivos comprimidos.

## Decisiones de Diseño

1. **Arquitectura Limpia (Clean Architecture):**
   - Se implementó una separación clara entre las capas de lógica de negocio, controladores y vistas para facilitar el mantenimiento y escalabilidad del sistema.

2. **Validaciones en Backend:**
   - Las validaciones críticas, como el control de cuotas y extensiones bloqueadas, se realizan en el backend para garantizar la seguridad y consistencia de los datos.

3. **Uso de Docker:**
   - Se configuró un entorno de desarrollo con Docker para garantizar la portabilidad y consistencia entre entornos.

4. **Interfaz de Usuario Simple:**
   - Se utilizó Tailwind CSS para un diseño limpio y responsivo, enfocado en la usabilidad.

5. **API REST:**
   - Se diseñó una API RESTful para permitir la integración con otros sistemas y facilitar pruebas automatizadas.

## Instrucciones de Instalación y Configuración

### Requisitos Previos
- Docker y Docker Compose instalados.
- Git instalado.

### Pasos de Instalación

1. **Clonar el repositorio:**
   ```bash
   git clone <repo>
   ```

2. **Configurar el archivo `.env`:**
  Crear manualmente el archivo .env
  Copiar el contenido del archivo de ejemplo env.example dentro del archivo .env creado previamente

  O ejecutar
  ```bash
   cp .env.example .env
   ```

3. **Levantar los contenedores con Docker:**
   ```bash
   docker-compose up --build -d
   ```
  Quedará levantado el servidor PHP y su BD Mysql con su Data inicial poblada dentro del contenedor DOCKER

6. **Acceder a la aplicación:**
   Abrir el navegador y visitar:
   ```
   http://localhost:8000
   ```

   Documentación de los servicios en Swagger
   ```
   http://localhost:8000/api/documentation
   ```

## Credenciales de Ejemplo

### Administrador
- **Email:** admin@colsubsidio.com
- **Contraseña:** admin123

### Usuario Regular
- **Email:** usuario@colsubsidio.com
- **Contraseña:** user123

## Funcionalidades

### Usuario
- Subir archivos con arrastrar y soltar.
- Ver listado de archivos.
- Descargar o eliminar archivos.
- Monitor de cuota de almacenamiento.

### Administrador
- Gestión de usuarios: Crear, editar, eliminar y asignar a grupos.
- Gestión de grupos: Crear, editar y eliminar.
- Configuración de cuotas de almacenamiento: Global, por grupo y por usuario.
- Bloqueo de extensiones: Configuración de extensiones no permitidas.

## Troubleshooting

### Ver logs
```bash
docker-compose logs -f app
```

### Reiniciar desde cero
```bash
docker-compose down -v
docker-compose up --build
```

### Permisos de almacenamiento
```bash
docker-compose exec app chmod -R 775 storage bootstrap/cache
```
