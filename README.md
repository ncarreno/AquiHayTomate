# Aquí Hay Tomate

Juego web para parejas adultas. Un pase de 2 € abre el acceso durante 24 horas.

## Requisitos

- PHP 8.3+
- Composer
- Node.js 22+

## Arranque local

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

En local, `PAYMENT_DRIVER=fake` activa el pase sin cobrar una tarjeta. El contenido adulto no puede cobrarse con Stripe; producción necesitará un procesador especializado.

## Tests

```bash
php artisan test
```
