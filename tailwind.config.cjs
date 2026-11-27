/**
 * Tailwind v3 para el CRM (reemplaza el Play CDN cdn.tailwindcss.com).
 * Compilar:  npm run build:css   →  public/css/crm.css
 * Volver a compilar SIEMPRE que se agreguen clases nuevas en las vistas.
 */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                // Color de marca como color de Tailwind: así existen sus variantes
                // (focus:ring-reversso, hover:text-reversso, peer-checked:border-reversso…).
                // Antes solo había .bg-/.text-/.border-reversso escritas a mano en el
                // layout, y esas variantes no se generaban.
                reversso: '#E8960C',
                orange: {
                    50:  '#fef6e8',
                    100: '#fde9c4',
                    200: '#fbd48e',
                    300: '#f5b94d',
                    400: '#f0a520',
                    500: '#E8960C',
                    600: '#c97d08',
                    700: '#a66306',
                    800: '#7d4b05',
                    900: '#5c3704',
                    950: '#3a2202',
                },
            },
        },
    },
    plugins: [],
};
