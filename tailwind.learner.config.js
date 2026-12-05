/**
 * Tailwind for the learner pages (layouts/project), built by Vite.
 * Same theme the old CDN script had; no forms plugin (these pages style their own fields).
 * public/js and app/ are scanned too: the learner scripts and GuideText add classes at run time.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './public/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            colors: { deep: '#502D55', mauve: '#935073', peach: '#F6DBC0', ink: '#0F172A' },
            fontFamily: {
                serif: ['Newsreader', 'Georgia', 'serif'],
                sans: ['Inter', 'system-ui', 'sans-serif'],
            },
        },
    },
};
