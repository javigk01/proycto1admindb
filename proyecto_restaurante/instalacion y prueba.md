## Paso a paso: instalación y prueba

### 1. Preparar los directorios para los tablespaces

```bash
sudo mkdir -p /var/lib/postgresql/ts_datos1
sudo mkdir -p /var/lib/postgresql/ts_datos2
sudo chown postgres: /var/lib/postgresql/ts_datos1
sudo chown postgres: /var/lib/postgresql/ts_datos2
```

---

### 2. Crear la base de datos

```bash
sudo -u postgres psql -c "CREATE DATABASE restaurante;"
```

---

### 3. Cargar el esquema completo

```bash
sudo -u postgres psql -d restaurante -f /home/javieraldana/Documents/proyecto_restaurante/sql/sentencias.sql
```

Debe terminar sin errores. Verás las tablas, particiones, triggers y funciones PL/pgSQL crearse.

---

### 4. Cargar los datos de prueba

```bash
sudo -u postgres psql -d restaurante -f /home/javieraldana/Documents/proyecto_restaurante/sql/datos_prueba.sql
```

Al final imprime una tabla de resumen con todas las tablas y sus conteos.

---

### 5. Verificar la contraseña de postgres para PHP

El archivo etc/parametros.php usa `password = "restaurante123"`. Si tu postgres tiene otra contraseña:

```bash
sudo -u postgres psql -c "ALTER USER postgres PASSWORD 'restaurante123';"
```

O edita parametros.php con tu contraseña actual.

---

### 6. Levantar el servidor PHP

```bash
cd /home/javieraldana/Documents/proyecto_restaurante/public_html
php -S localhost:8080
```

Abre el navegador en **`http://localhost:8080`**

---

### 7. Plan de pruebas por rol

Todos los usuarios tienen **clave `password`**.

| Login | Rol | Qué probar |
|---|---|---|
| `admin` | Administrador | Mesas (agregar/editar/eliminar) · Menú (agregar plato) · Usuarios (registrar) · Especialidades (asignar plato a cocinero) · Reporte |
| `maitre1` | Maitre | Ver reservaciones del día · Crear nueva reservación · Modificar una · Cancelar una · Reporte |
| `mesero1` | Mesero | Seleccionar mesa → elegir platos → Registrar pedido · Ver panel Entregas |
| `cocinero1` | Cocinero | Ver panel Cocina (solo sus platos) · Marcar orden "Listo" |
| `mesero1` | Mesero | Ir a Entregas → ver la orden preparada → clic "Entregar" |

---

### 8. Flujo completo de prueba de extremo a extremo

```
1. admin   → Menú > Mesas > agregar mesa con 6 sillas
2. admin   → Menú > Especialidades > asignar un plato a cocinero1
3. maitre1 → Gestión Reservas > crear reservación para cliente1 en esa mesa (hora +1h)
4. mesero1 → Realizar Pedidos > seleccionar la mesa > elegir platos > Registrar Pedido
5. cocinero1 → Panel Cocina > ver la orden > clic "Listo"
6. mesero1 → Entregas > ver la orden preparada > clic "Entregar"
7. admin   → Reporte Estadístico > verificar que aparece la reserva y la venta
```

---

### 9. Si hay error de conexión PHP-PostgreSQL

Verificar que `pg_connect` esté habilitado:

```bash
php -m | grep pgsql
```

Si no aparece:
```bash
sudo apt install php-pgsql   # Debian/Ubuntu
sudo phpenmod pgsql
```