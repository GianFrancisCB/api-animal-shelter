## INSTALACION Y PUESTA EN MARCHA DEL PROYECTO

usamos la terminal de windows (CMD), Powershell o Git Bash para ejecutar los siguientes comandos: 

1. Copia el archivo de entorno:
    cp .env.example .env

2. Instala las dependencias de PHP:
    composer install

3. Genera la clave de la aplicacion:
    php artisan key:generate

4. Ejecuta las migraciones de base de datos:
    php artisan migrate

5. Instala las dependencia del frontend:
    npm install

6. Inicia el servidor:
    php artisan serve

7. Inicia los assets en desarrollo:
    npm run dev