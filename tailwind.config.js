// tailwind.config.js -- estilos de la TIENDA (css/tienda.css).
// La tienda antes armaba sus estilos en el navegador con el "Tailwind CDN" (solo para desarrollo,
// y sin internet la tienda se veia sin diseño). Ahora se generan una sola vez con este archivo.
//
// Cuando agregues o cambies clases de Tailwind en la tienda, vuelve a generar el CSS (requiere Node.js):
//   npx tailwindcss@3.4.17 -c tailwind.config.js -o css/tienda.css --minify
// (la primera vez: npm i -D tailwindcss@3.4.17 @tailwindcss/forms@0.5.9 @tailwindcss/container-queries@0.1.1)
// El panel usa su propio css/tailwind-built.css (ver tailwind.panel.config.js).
const paleta = require('./tailwind.colores.js');
module.exports = {
    content: ['./cliente/**/*.php', './*.php', './controlador/**/*.php', './modelo/**/*.php', './config/**/*.php'],
    plugins: [require('@tailwindcss/forms'), require('@tailwindcss/container-queries'), paleta.plugin],
    darkMode: "class",
    theme: {
        extend: {
            colors: paleta.colores, // claro y oscuro: ver tailwind.colores.js
            borderRadius: { DEFAULT: "0.25rem", lg: "0.5rem", xl: "0.75rem", full: "9999px" },
            fontFamily: { headline: ["Inter"], display: ["Inter"], body: ["Inter"], label: ["Inter"] }
        }
    }
};
