// tailwind.panel.config.js -- estilos del PANEL del personal (css/tailwind-built.css).
// Mismos colores que la tienda (tailwind.config.js), pero lee las vistas del panel y NO usa el
// complemento de formularios (los campos del panel tienen su propio estilo).
// Cuando agregues o cambies clases de Tailwind en el panel, vuelve a generar el CSS:
//   npx tailwindcss@3.4.17 -c tailwind.panel.config.js -o css/tailwind-built.css --minify
//
// Colores claro/oscuro: ver tailwind.colores.js (la misma paleta de la tienda).
const tienda = require('./tailwind.config.js');
const paleta = require('./tailwind.colores.js');

module.exports = {
    content: ['./vista/**/*.php', './*.php', './controlador/**/*.php', './modelo/**/*.php', './config/**/*.php', './js/**/*.js'],
    darkMode: tienda.darkMode,
    // El panel conserva sus esquinas mas redondeadas y la fuente base Inter (como el CSS que ya tenia).
    theme: { ...tienda.theme, extend: { ...tienda.theme.extend,
        borderRadius: { DEFAULT: '0.5rem', lg: '1rem', xl: '1.5rem', full: '9999px' },
        fontFamily: { ...tienda.theme.extend.fontFamily, sans: ['Inter'] } } },
    plugins: [paleta.plugin],
};
