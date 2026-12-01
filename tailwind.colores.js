// tailwind.colores.js -- paleta de Deportivos MICEL, compartida por la tienda (tailwind.config.js) y el panel
// (tailwind.panel.config.js). Cada color es una variable CSS (--c-primary, --c-surface...) con su valor claro en
// :root y el oscuro en html.dark: asi CUALQUIER clase (bg-, text-, border-, ring-, /30...) cambia sola con el tema.
const claros = {
    "on-primary-container": "#007273", "on-secondary-container": "#694000",
    "inverse-primary": "#00dcdd", "surface-container-highest": "#e0e3e5",
    surface: "#f7fafc", "surface-container-lowest": "#ffffff",
    "tertiary-container": "#91ff62", "on-primary-fixed-variant": "#004f50",
    primary: "#006a6a", "on-tertiary": "#ffffff", "outline-variant": "#b9cac9",
    "on-primary": "#ffffff", "on-primary-fixed": "#002020",
    "on-surface-variant": "#3a4a49", "inverse-surface": "#2d3133",
    "surface-variant": "#e0e3e5", "inverse-on-surface": "#eef1f3",
    "on-background": "#181c1e", "on-error": "#ffffff",
    "primary-fixed-dim": "#00dcdd", "secondary-fixed-dim": "#ffb963",
    outline: "#5f6f6f", "on-secondary-fixed": "#2b1700",
    "surface-container-low": "#f1f4f6", "on-secondary": "#ffffff",
    "on-secondary-fixed-variant": "#663e00", "secondary-container": "#ffa522",
    "on-surface": "#181c1e", "on-error-container": "#93000a",
    "surface-tint": "#006a6a", "primary-fixed": "#17fbfc",
    "error-container": "#ffdad6", error: "#ba1a1a", tertiary: "#246d00",
    "primary-container": "#21feff", "tertiary-fixed": "#7dff46",
    "surface-container": "#ebeef0", "surface-dim": "#d7dadc",
    "surface-bright": "#f7fafc", "surface-container-high": "#e5e9eb",
    "on-tertiary-fixed-variant": "#195200", "on-tertiary-container": "#287500",
    "on-tertiary-fixed": "#062100", background: "#f7fafc",
    "tertiary-fixed-dim": "#54e300", "secondary-fixed": "#ffddb9", secondary: "#865300",
};

// Paleta oscura (tonos "dark" del mismo sistema Material). Lo que no aparece aqui conserva su valor claro
// (los "fixed" son iguales en ambos temas a proposito: el cian de la marca no cambia).
const oscuros = {
    background: '#14181a', surface: '#14181a', 'surface-bright': '#2c3335', 'surface-dim': '#14181a',
    'surface-container-lowest': '#1e2224', 'surface-container-low': '#22282a', 'surface-container': '#262d2f',
    'surface-container-high': '#2c3335', 'surface-container-highest': '#3a4a49', 'surface-variant': '#3a4a49',
    'on-background': '#eef1f3', 'on-surface': '#eef1f3', 'on-surface-variant': '#a9bdbb',
    outline: '#8fa3a2', 'outline-variant': '#3a4a49',
    primary: '#00dcdd', 'on-primary': '#003737', 'surface-tint': '#4ff0f1',
    'primary-container': '#004f50', 'on-primary-container': '#6ffbfb',
    secondary: '#ffb963', 'on-secondary': '#472a00', 'secondary-container': '#663e00', 'on-secondary-container': '#ffddb9',
    tertiary: '#54e300', 'on-tertiary': '#0b3900', 'tertiary-container': '#195200', 'on-tertiary-container': '#7dff46',
    error: '#ffb4ab', 'on-error': '#690005', 'error-container': '#93000a', 'on-error-container': '#ffdad6',
};

const canales = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(' ');
const variables = (paleta) => Object.fromEntries(Object.entries(paleta).map(([k, v]) => ['--c-' + k, canales(v)]));

module.exports = {
    colores: Object.fromEntries(Object.keys(claros).map((k) => [k, `rgb(var(--c-${k}) / <alpha-value>)`])),
    plugin: ({ addBase }) => addBase({
        ':root': { ...variables(claros), colorScheme: 'light' },
        'html.dark': { ...variables(oscuros), colorScheme: 'dark' },
    }),
};
