import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Vazirmatn', 'Tahoma', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                soft: '0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.05)',
                float: '0 10px 30px -10px rgba(16, 24, 40, 0.18)',
            },
            keyframes: {
                shimmer: {
                    '100%': { transform: 'translateX(-100%)' },
                },
            },
            animation: {
                shimmer: 'shimmer 1.6s infinite',
            },
        },
    },
};
