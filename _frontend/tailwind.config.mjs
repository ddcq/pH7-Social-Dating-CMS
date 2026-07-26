import daisyui from 'daisyui';

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './src/**/*.{astro,html,js,ts}',
  ],
  theme: {
    extend: {
      colors: {
        bg:      '#FFF9F8',
        primary: '#F46A84',
        hover:   '#E5526F',
        dark:    '#2C3550',
        gray:    '#687180',
        border:  '#F1E9E7',
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [daisyui],
  daisyui: {
    themes: ['valentine'],
  },
};
